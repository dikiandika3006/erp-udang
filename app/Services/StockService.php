<?php

namespace App\Services;

use App\Models\StockLot;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Model;
use RuntimeException;

class StockService
{
    /** Tambah stok ke lot (buat lot baru jika belum ada di gudang tsb). */
    public static function receive(array $lotData, float $qty, string $type, ?Model $reference = null, ?string $refNumber = null, $date = null, ?string $notes = null): StockLot
    {
        $lot = StockLot::query()
            ->where('lot_number', $lotData['lot_number'])
            ->where('warehouse_id', $lotData['warehouse_id'])
            ->where('product_id', $lotData['product_id'])
            ->lockForUpdate()
            ->first();

        if ($lot) {
            // rata-rata tertimbang biaya
            $newQty = (float) $lot->qty_kg + $qty;
            if ($newQty > 0 && isset($lotData['unit_cost'])) {
                $lot->unit_cost = round(((float) $lot->qty_kg * (float) $lot->unit_cost + $qty * (float) $lotData['unit_cost']) / $newQty, 2);
            }
            $lot->qty_kg = $newQty;
            $lot->initial_qty_kg = (float) $lot->initial_qty_kg + $qty;
            $lot->save();
        } else {
            $lot = StockLot::create(array_merge([
                'lot_date' => $date ?? now(),
                'initial_qty_kg' => $qty,
                'qty_kg' => $qty,
            ], $lotData));
        }

        self::log($lot, $qty, $type, $reference, $refNumber, $date, $notes);

        return $lot;
    }

    /** Kurangi stok dari lot. */
    public static function issue(StockLot $lot, float $qty, string $type, ?Model $reference = null, ?string $refNumber = null, $date = null, ?string $notes = null): StockLot
    {
        $lot = StockLot::query()->lockForUpdate()->findOrFail($lot->id);

        if ($qty > (float) $lot->qty_kg + 0.0005) {
            throw new RuntimeException(sprintf(
                'Stok lot %s (%s) tidak cukup: tersedia %s kg, diminta %s kg.',
                $lot->lot_number, $lot->product?->name, self::kg($lot->qty_kg), self::kg($qty)
            ));
        }

        $lot->qty_kg = round((float) $lot->qty_kg - $qty, 3);
        $lot->save();

        self::log($lot, -$qty, $type, $reference, $refNumber, $date, $notes);

        return $lot;
    }

    /** Set saldo lot ke nilai tertentu (opname). */
    public static function adjust(StockLot $lot, float $newQty, ?Model $reference = null, ?string $refNumber = null, $date = null, ?string $notes = null): void
    {
        $lot = StockLot::query()->lockForUpdate()->findOrFail($lot->id);
        $diff = round($newQty - (float) $lot->qty_kg, 3);
        if (abs($diff) < 0.0005) {
            return;
        }
        $lot->qty_kg = $newQty;
        $lot->save();
        self::log($lot, $diff, 'opname', $reference, $refNumber, $date, $notes);
    }

    protected static function log(StockLot $lot, float $qty, string $type, ?Model $reference, ?string $refNumber, $date, ?string $notes): void
    {
        StockMovement::create([
            'date' => $date ?? now(),
            'stock_lot_id' => $lot->id,
            'product_id' => $lot->product_id,
            'warehouse_id' => $lot->warehouse_id,
            'type' => $type,
            'qty_kg' => $qty,
            'unit_cost' => $lot->unit_cost,
            'reference_type' => $reference?->getMorphClass(),
            'reference_id' => $reference?->getKey(),
            'reference_number' => $refNumber,
            'notes' => $notes,
            'user_id' => auth()->id(),
        ]);
    }

    public static function kg($v): string
    {
        return number_format((float) $v, 2, ',', '.');
    }
}
