<?php

namespace App\Services;

use App\Models\DeliveryOrder;
use App\Models\GoodsReceipt;
use App\Models\ProductionBatch;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Models\StockOpname;
use App\Models\StockTransfer;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PostingService
{
    // ================= PENERIMAAN BAHAN BAKU =================
    public static function postGoodsReceipt(GoodsReceipt $gr): void
    {
        DB::transaction(function () use ($gr) {
            $gr = GoodsReceipt::lockForUpdate()->with('items.product')->findOrFail($gr->id);
            if ($gr->status !== 'draft') {
                throw new RuntimeException('Penerimaan sudah diposting.');
            }
            if ($gr->items->isEmpty()) {
                throw new RuntimeException('Belum ada detail hasil grading.');
            }

            $seq = 0;
            $totalQty = 0;
            $totalAmount = 0;
            foreach ($gr->items as $item) {
                $seq++;
                $lot = StockService::receive([
                    'lot_number' => 'RM' . str_replace('-', '', substr($gr->number, 3)) . '-' . str_pad($seq, 2, '0', STR_PAD_LEFT),
                    'product_id' => $item->product_id,
                    'warehouse_id' => $gr->warehouse_id,
                    'shrimp_size_id' => $item->shrimp_size_id ?? $item->product->shrimp_size_id,
                    'grade_id' => $item->grade_id ?? $item->product->grade_id,
                    'unit_cost' => $item->price_per_kg,
                    'lot_date' => $gr->date,
                    'source_type' => $gr->getMorphClass(),
                    'source_id' => $gr->id,
                ], (float) $item->qty_kg, 'penerimaan', $gr, $gr->number, $gr->date);

                $item->update([
                    'stock_lot_id' => $lot->id,
                    'subtotal' => round((float) $item->qty_kg * (float) $item->price_per_kg, 2),
                ]);
                $totalQty += (float) $item->qty_kg;
                $totalAmount += (float) $item->qty_kg * (float) $item->price_per_kg;
            }

            $gr->update([
                'status' => 'diposting',
                'posted_at' => now(),
                'total_qty_kg' => $totalQty,
                'total_amount' => round($totalAmount, 2),
            ]);

            if ($gr->purchase_order_id) {
                self::refreshPurchaseOrderStatus($gr->purchaseOrder);
            }
        });
    }

    public static function refreshPurchaseOrderStatus(PurchaseOrder $po): void
    {
        $ordered = (float) $po->items()->sum('qty_kg');
        $received = (float) $po->goodsReceipts()->where('status', 'diposting')->sum('total_qty_kg');
        if ($received <= 0) {
            return;
        }
        $po->update(['status' => $received + 0.001 >= $ordered ? 'selesai' : 'sebagian']);
    }

    // ================= PRODUKSI =================
    public static function completeProduction(ProductionBatch $batch): void
    {
        DB::transaction(function () use ($batch) {
            $batch = ProductionBatch::lockForUpdate()->with(['inputs.stockLot', 'outputs.product', 'stages'])->findOrFail($batch->id);
            if (! in_array($batch->status, ['draft', 'proses'])) {
                throw new RuntimeException('Batch sudah selesai atau dibatalkan.');
            }
            if ($batch->inputs->isEmpty()) {
                throw new RuntimeException('Bahan baku (input) belum diisi.');
            }
            if ($batch->outputs->where('is_byproduct', false)->isEmpty()) {
                throw new RuntimeException('Hasil produksi (output utama) belum diisi.');
            }

            // 1. Pakai bahan baku
            $inputKg = 0;
            $inputCost = 0;
            foreach ($batch->inputs as $in) {
                $lot = $in->stockLot;
                StockService::issue($lot, (float) $in->qty_kg, 'produksi_keluar', $batch, $batch->number, $batch->date);
                $subtotal = round((float) $in->qty_kg * (float) $lot->unit_cost, 2);
                $in->update(['unit_cost' => $lot->unit_cost, 'subtotal' => $subtotal]);
                $inputKg += (float) $in->qty_kg;
                $inputCost += $subtotal;
            }

            // 2. Hitung HPP
            $totalCost = $inputCost + (float) $batch->labor_cost + (float) $batch->overhead_cost + (float) $batch->packaging_cost;
            $mainKg = (float) $batch->outputs->where('is_byproduct', false)->sum('qty_kg');
            $hpp = $mainKg > 0 ? round($totalCost / $mainKg, 2) : 0;

            // 3. Masukkan hasil ke stok
            $seq = 0;
            $compact = str_replace('-', '', substr($batch->number, 4));
            foreach ($batch->outputs as $out) {
                $seq++;
                $unitCost = $out->is_byproduct ? 0 : $hpp;
                $lot = StockService::receive([
                    'lot_number' => 'FG' . $compact . '-' . str_pad($seq, 2, '0', STR_PAD_LEFT),
                    'product_id' => $out->product_id,
                    'warehouse_id' => $batch->output_warehouse_id,
                    'shrimp_size_id' => $out->shrimp_size_id ?? $out->product->shrimp_size_id,
                    'grade_id' => $out->grade_id ?? $out->product->grade_id,
                    'unit_cost' => $unitCost,
                    'lot_date' => $batch->date,
                    'expiry_date' => $batch->date->copy()->addMonths(24),
                    'source_type' => $batch->getMorphClass(),
                    'source_id' => $batch->id,
                ], (float) $out->qty_kg, 'produksi_masuk', $batch, $batch->number, $batch->date);
                $out->update(['unit_cost' => $unitCost, 'stock_lot_id' => $lot->id]);
            }

            // 4. Yield aktual vs standar
            $standard = null;
            $stdStages = $batch->stages->whereNotNull('standard_yield_percent');
            if ($stdStages->isNotEmpty()) {
                $standard = round($stdStages->reduce(fn ($c, $s) => $c * ((float) $s->standard_yield_percent / 100), 1) * 100, 2);
            }

            $batch->update([
                'status' => 'selesai',
                'completed_at' => now(),
                'total_input_kg' => $inputKg,
                'total_output_kg' => (float) $batch->outputs->sum('qty_kg'),
                'total_input_cost' => $inputCost,
                'total_cost' => round($totalCost, 2),
                'hpp_per_kg' => $hpp,
                'yield_percent' => $inputKg > 0 ? round($mainKg / $inputKg * 100, 2) : null,
                'standard_yield_percent' => $standard,
            ]);
        });
    }

    // ================= MUTASI ANTAR GUDANG =================
    public static function postTransfer(StockTransfer $tr): void
    {
        DB::transaction(function () use ($tr) {
            $tr = StockTransfer::lockForUpdate()->with('items.stockLot')->findOrFail($tr->id);
            if ($tr->status !== 'draft') {
                throw new RuntimeException('Mutasi sudah diposting.');
            }
            if ($tr->from_warehouse_id === $tr->to_warehouse_id) {
                throw new RuntimeException('Gudang asal dan tujuan tidak boleh sama.');
            }
            foreach ($tr->items as $item) {
                $lot = $item->stockLot;
                if ($lot->warehouse_id !== $tr->from_warehouse_id) {
                    throw new RuntimeException("Lot {$lot->lot_number} bukan dari gudang asal.");
                }
                StockService::issue($lot, (float) $item->qty_kg, 'mutasi_keluar', $tr, $tr->number, $tr->date);
                StockService::receive([
                    'lot_number' => $lot->lot_number,
                    'product_id' => $lot->product_id,
                    'warehouse_id' => $tr->to_warehouse_id,
                    'shrimp_size_id' => $lot->shrimp_size_id,
                    'grade_id' => $lot->grade_id,
                    'unit_cost' => $lot->unit_cost,
                    'lot_date' => $lot->lot_date,
                    'expiry_date' => $lot->expiry_date,
                    'source_type' => $lot->source_type,
                    'source_id' => $lot->source_id,
                ], (float) $item->qty_kg, 'mutasi_masuk', $tr, $tr->number, $tr->date);
            }
            $tr->update(['status' => 'diposting', 'posted_at' => now()]);
        });
    }

    // ================= STOK OPNAME =================
    public static function postOpname(StockOpname $op): void
    {
        DB::transaction(function () use ($op) {
            $op = StockOpname::lockForUpdate()->with('items.stockLot')->findOrFail($op->id);
            if ($op->status !== 'draft') {
                throw new RuntimeException('Opname sudah diposting.');
            }
            foreach ($op->items as $item) {
                StockService::adjust($item->stockLot, (float) $item->actual_qty_kg, $op, $op->number, $op->date, $item->notes);
            }
            $op->update(['status' => 'diposting', 'posted_at' => now()]);
        });
    }

    // ================= PENGIRIMAN (DO) =================
    public static function postDelivery(DeliveryOrder $do): void
    {
        DB::transaction(function () use ($do) {
            $do = DeliveryOrder::lockForUpdate()->with('items.stockLot')->findOrFail($do->id);
            if ($do->status !== 'draft') {
                throw new RuntimeException('Surat jalan sudah diposting.');
            }
            if ($do->items->isEmpty()) {
                throw new RuntimeException('Detail pengiriman masih kosong.');
            }
            $total = 0;
            foreach ($do->items as $item) {
                $lot = $item->stockLot;
                StockService::issue($lot, (float) $item->qty_kg, 'pengiriman', $do, $do->number, $do->date);
                $item->update(['unit_cost' => $lot->unit_cost]);
                $total += (float) $item->qty_kg;
                if ($item->sales_order_item_id) {
                    $item->salesOrderItem->increment('delivered_kg', (float) $item->qty_kg);
                }
            }
            $do->update(['status' => 'diposting', 'posted_at' => now(), 'total_qty_kg' => $total]);

            if ($do->sales_order_id) {
                self::refreshSalesOrderStatus($do->salesOrder);
            }
        });
    }

    public static function refreshSalesOrderStatus(SalesOrder $so): void
    {
        $so->load('items');
        $ordered = (float) $so->items->sum('qty_kg');
        $delivered = (float) $so->items->sum('delivered_kg');
        if ($delivered <= 0) {
            return;
        }
        $so->update(['status' => $delivered + 0.001 >= $ordered ? 'selesai' : 'sebagian']);
    }
}
