<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\DeliveryOrder;
use App\Models\GoodsReceipt;
use App\Models\Grade;
use App\Models\ProcessStage;
use App\Models\Product;
use App\Models\ProductionBatch;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Models\ShrimpSize;
use App\Models\StockLot;
use App\Models\StockOpname;
use App\Models\StockTransfer;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\DocNumber;
use App\Services\PostingService;
use Illuminate\Database\Seeder;

class DemoTransactionSeeder extends Seeder
{
    protected function d(int $daysAgo): string
    {
        return now()->subDays($daysAgo)->toDateString();
    }

    public function run(): void
    {
        if (GoodsReceipt::exists()) {
            return; // demo sudah ada
        }

        $prod = fn ($c) => Product::where('code', $c)->value('id');
        $size = fn ($c) => ShrimpSize::where('code', $c)->value('id');
        $grade = fn ($c) => Grade::where('code', $c)->value('id');
        $sup = fn ($c) => Supplier::where('code', $c)->value('id');
        $cus = fn ($c) => Customer::where('code', $c)->value('id');
        $wh = fn ($c) => Warehouse::where('code', $c)->value('id');
        $stage = fn ($c) => ProcessStage::where('code', $c)->first();

        // ===== PO =====
        $po = function (string $supplier, int $ago, array $items, string $status) use ($sup) {
            $po = PurchaseOrder::create([
                'number' => DocNumber::next('PO', PurchaseOrder::class, $this->d($ago)),
                'date' => $this->d($ago), 'supplier_id' => $sup($supplier), 'expected_date' => $this->d(max($ago - 1, 0)), 'status' => $status,
            ]);
            foreach ($items as $i) {
                $po->items()->create($i);
            }

            return $po;
        };
        $po1 = $po('SUP-001', 14, [['product_id' => $prod('RM-VN-HOSO'), 'shrimp_size_id' => $size('50/kg'), 'qty_kg' => 3000, 'price_per_kg' => 62000]], 'disetujui');
        $po2 = $po('SUP-004', 9, [['product_id' => $prod('RM-VN-HOSO'), 'shrimp_size_id' => $size('40/kg'), 'qty_kg' => 2500, 'price_per_kg' => 72000]], 'disetujui');
        $po('SUP-002', 0, [['product_id' => $prod('RM-BT-HOSO'), 'shrimp_size_id' => $size('30/kg'), 'qty_kg' => 1500, 'price_per_kg' => 112000]], 'draft');

        // ===== PENERIMAAN =====
        $gr = function (string $supplier, int $ago, ?PurchaseOrder $po, array $items, bool $post = true, array $extra = []) use ($sup, $wh) {
            $g = GoodsReceipt::create(array_merge([
                'number' => DocNumber::next('GR', GoodsReceipt::class, $this->d($ago)),
                'date' => $this->d($ago), 'supplier_id' => $sup($supplier), 'purchase_order_id' => $po?->id,
                'warehouse_id' => $wh('CHL'), 'arrival_temperature_c' => 2.5,
            ], $extra));
            foreach ($items as $i) {
                $g->items()->create($i);
            }
            $g->update(['gross_weight_kg' => $g->items()->sum('qty_kg') + 180, 'deduction_kg' => 180]);
            if ($post) {
                PostingService::postGoodsReceipt($g);
            }

            return $g->fresh('items');
        };
        $vn = $prod('RM-VN-HOSO');
        $gr1 = $gr('SUP-001', 13, $po1, [
            ['product_id' => $vn, 'shrimp_size_id' => $size('50/kg'), 'grade_id' => $grade('A'), 'qty_kg' => 1800, 'price_per_kg' => 62000],
            ['product_id' => $vn, 'shrimp_size_id' => $size('50/kg'), 'grade_id' => $grade('B'), 'qty_kg' => 950, 'price_per_kg' => 58000],
            ['product_id' => $vn, 'shrimp_size_id' => $size('60/kg'), 'grade_id' => $grade('A'), 'qty_kg' => 300, 'price_per_kg' => 56000],
        ], true, ['vehicle_no' => 'P 8123 UK']);
        $gr2 = $gr('SUP-004', 8, $po2, [
            ['product_id' => $vn, 'shrimp_size_id' => $size('40/kg'), 'grade_id' => $grade('A'), 'qty_kg' => 2420, 'price_per_kg' => 72000],
        ], true, ['vehicle_no' => 'BE 9012 AB']);
        $gr3 = $gr('SUP-003', 5, null, [
            ['product_id' => $vn, 'shrimp_size_id' => $size('70/kg'), 'grade_id' => $grade('A'), 'qty_kg' => 1500, 'price_per_kg' => 50000],
            ['product_id' => $vn, 'shrimp_size_id' => $size('80/kg'), 'grade_id' => $grade('B'), 'qty_kg' => 700, 'price_per_kg' => 45000],
        ]);
        $gr4 = $gr('SUP-002', 2, null, [
            ['product_id' => $prod('RM-BT-HOSO'), 'shrimp_size_id' => $size('30/kg'), 'grade_id' => $grade('A'), 'qty_kg' => 900, 'price_per_kg' => 110000],
        ]);
        $gr('SUP-001', 0, null, [
            ['product_id' => $vn, 'shrimp_size_id' => $size('50/kg'), 'grade_id' => $grade('A'), 'qty_kg' => 1200, 'price_per_kg' => 63000],
        ], false);

        $lot = fn (GoodsReceipt $g, int $idx) => StockLot::find($g->items[$idx]->stock_lot_id);

        // ===== PRODUKSI =====
        $batch = function (int $ago, string $target, array $inputs, array $chain, array $outputs, bool $complete = true, string $shift = 'Pagi') use ($prod, $wh, $stage) {
            $b = ProductionBatch::create([
                'number' => DocNumber::next('PRD', ProductionBatch::class, $this->d($ago)),
                'date' => $this->d($ago), 'target_product_id' => $prod($target), 'output_warehouse_id' => $wh('CS1'),
                'shift' => $shift, 'supervisor' => 'Agus Produksi', 'status' => 'proses',
            ]);
            $inKg = 0;
            foreach ($inputs as [$lot, $qty]) {
                $b->inputs()->create(['stock_lot_id' => $lot->id, 'qty_kg' => $qty]);
                $inKg += $qty;
            }
            $prev = $inKg;
            $i = 0;
            foreach ($chain as $code => $out) {
                $s = $stage($code);
                $b->stages()->create([
                    'process_stage_id' => $s->id, 'sort_order' => ++$i, 'input_kg' => $prev, 'output_kg' => $out,
                    'standard_yield_percent' => $s->standard_yield_percent, 'operator' => 'Regu ' . chr(64 + $i),
                ]);
                $prev = $out ?? $prev;
            }
            $outKg = 0;
            foreach ($outputs as [$code, $qty, $cartons]) {
                $p = Product::where('code', $code)->first();
                $b->outputs()->create([
                    'product_id' => $p->id, 'shrimp_size_id' => $p->shrimp_size_id, 'grade_id' => $p->grade_id,
                    'qty_kg' => $qty, 'cartons' => $cartons, 'is_byproduct' => $p->category === 'by_product',
                ]);
                if ($p->category !== 'by_product') {
                    $outKg += $qty;
                }
            }
            $b->update(['labor_cost' => round($inKg * 2500), 'overhead_cost' => round($inKg * 1500), 'packaging_cost' => round($outKg * 1200)]);
            if ($complete) {
                PostingService::completeProduction($b);
            }

            return $b;
        };

        $batch(12, 'FG-HLSO-3140-A', [[$lot($gr1, 0), 1500]],
            ['CUCI' => 1487, 'POTONG' => 968, 'SORTIR' => 964, 'BEKU' => 952, 'KEMAS' => 952],
            [['FG-HLSO-3140-A', 952, 88], ['BP-KEPALA', 480, null]]);
        $batch(10, 'FG-PD-4150-A', [[$lot($gr1, 1), 900]],
            ['CUCI' => 891, 'POTONG' => 576, 'SORTIR' => 573, 'KUPAS' => 476, 'SOAK' => 490, 'BEKU' => 482, 'KEMAS' => 482],
            [['FG-PD-4150-A', 470, 47], ['BP-BROKEN', 12, null], ['BP-KEPALA', 300, null], ['BP-KULIT', 85, null]], true, 'Siang');
        $batch(7, 'FG-HLSO-2630-A', [[$lot($gr2, 0), 2000]],
            ['CUCI' => 1982, 'POTONG' => 1296, 'SORTIR' => 1290, 'BEKU' => 1272, 'KEMAS' => 1272],
            [['FG-HLSO-2630-A', 1080, 100], ['FG-HLSO-2125-A', 192, 17], ['BP-KEPALA', 640, null]]);
        $batch(4, 'FG-PUD-5160-A', [[$lot($gr3, 0), 1400]],
            ['CUCI' => 1385, 'POTONG' => 898, 'SORTIR' => 894, 'KUPAS' => 752, 'SOAK' => 775, 'BEKU' => 763, 'KEMAS' => 763],
            [['FG-PUD-5160-A', 640, 64], ['FG-PUD-6170-B', 123, 12], ['BP-KEPALA', 470, null], ['BP-KULIT', 128, null]]);
        $batch(3, 'FG-PD-3140-A', [[$lot($gr2, 0), 420]],
            ['CUCI' => 416, 'POTONG' => 271, 'SORTIR' => 270, 'KUPAS' => 227, 'SOAK' => 234, 'BEKU' => 230, 'KEMAS' => 230],
            [['FG-PD-3140-A', 230, 23], ['BP-KEPALA', 140, null]], true, 'Malam');
        $batch(1, 'FG-BT-HLSO-1620-A', [[$lot($gr4, 0), 900]],
            ['CUCI' => 892, 'POTONG' => 601, 'SORTIR' => null, 'BEKU' => null, 'KEMAS' => null],
            [], false);

        $fgLot = fn ($code) => StockLot::where('product_id', $prod($code))->where('warehouse_id', $wh('CS1'))->where('qty_kg', '>', 0)->orderBy('id')->first();

        // ===== MUTASI =====
        $tr = StockTransfer::create(['number' => DocNumber::next('MUT', StockTransfer::class, $this->d(2)), 'date' => $this->d(2),
            'from_warehouse_id' => $wh('CS1'), 'to_warehouse_id' => $wh('CS2'), 'notes' => 'Pindah ke CS2 untuk stuffing kontainer']);
        $tr->items()->create(['stock_lot_id' => $fgLot('FG-HLSO-3140-A')->id, 'qty_kg' => 400]);
        PostingService::postTransfer($tr);

        // ===== PENJUALAN =====
        $so1 = SalesOrder::create(['number' => DocNumber::next('SO', SalesOrder::class, $this->d(6)), 'date' => $this->d(6), 'customer_id' => $cus('CUS-001'),
            'customer_po' => 'PST-PO-88120', 'delivery_date' => $this->d(2), 'currency' => 'USD', 'exchange_rate' => 15850, 'status' => 'dikonfirmasi']);
        $i1 = $so1->items()->create(['product_id' => $prod('FG-HLSO-2630-A'), 'qty_kg' => 1000, 'cartons' => 93, 'price_per_kg' => 7.50]);
        $i2 = $so1->items()->create(['product_id' => $prod('FG-HLSO-3140-A'), 'qty_kg' => 500, 'cartons' => 46, 'price_per_kg' => 6.90]);
        $do1 = DeliveryOrder::create(['number' => DocNumber::next('DO', DeliveryOrder::class, $this->d(2)), 'date' => $this->d(2),
            'sales_order_id' => $so1->id, 'customer_id' => $so1->customer_id, 'warehouse_id' => $wh('CS1'),
            'vehicle_no' => 'L 9921 XY', 'driver' => 'Slamet', 'container_no' => 'MSKU 482193-7', 'seal_no' => 'ID887412']);
        $do1->items()->create(['sales_order_item_id' => $i1->id, 'stock_lot_id' => $fgLot('FG-HLSO-2630-A')->id, 'qty_kg' => 1000, 'cartons' => 93]);
        $do1->items()->create(['sales_order_item_id' => $i2->id, 'stock_lot_id' => $fgLot('FG-HLSO-3140-A')->id, 'qty_kg' => 500, 'cartons' => 46]);
        PostingService::postDelivery($do1);

        $so2 = SalesOrder::create(['number' => DocNumber::next('SO', SalesOrder::class, $this->d(1)), 'date' => $this->d(1), 'customer_id' => $cus('CUS-003'),
            'delivery_date' => $this->d(-3), 'currency' => 'IDR', 'exchange_rate' => 1, 'status' => 'dikonfirmasi']);
        $so2->items()->create(['product_id' => $prod('FG-PD-4150-A'), 'qty_kg' => 200, 'cartons' => 20, 'price_per_kg' => 130000]);
        $so2->items()->create(['product_id' => $prod('FG-PUD-5160-A'), 'qty_kg' => 300, 'cartons' => 30, 'price_per_kg' => 115000]);

        $so3 = SalesOrder::create(['number' => DocNumber::next('SO', SalesOrder::class, $this->d(0)), 'date' => $this->d(0), 'customer_id' => $cus('CUS-002'),
            'delivery_date' => $this->d(-14), 'currency' => 'USD', 'exchange_rate' => 15850, 'status' => 'draft']);
        $so3->items()->create(['product_id' => $prod('FG-PDTO-2630-A'), 'qty_kg' => 2000, 'cartons' => 200, 'price_per_kg' => 9.80]);

        // ===== OPNAME (draft) =====
        $op = StockOpname::create(['number' => DocNumber::next('OPN', StockOpname::class, $this->d(0)), 'date' => $this->d(0), 'warehouse_id' => $wh('CHL'), 'notes' => 'Opname harian chilling room']);
        foreach (StockLot::where('warehouse_id', $wh('CHL'))->where('qty_kg', '>', 0)->get() as $l) {
            $op->items()->create(['stock_lot_id' => $l->id, 'system_qty_kg' => $l->qty_kg, 'actual_qty_kg' => max(0, (float) $l->qty_kg - 3)]);
        }
    }
}
