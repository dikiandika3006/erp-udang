<?php

namespace App\Services;

class DocNumber
{
    /** Contoh: PO-2612-0001 (prefix-YYMM-urut, reset tiap bulan) */
    public static function next(string $prefix, string $modelClass, $date = null, string $column = 'number'): string
    {
        $base = $prefix . '-' . ($date ? \Illuminate\Support\Carbon::parse($date) : now())->format('ym') . '-';
        $last = $modelClass::query()->where($column, 'like', $base . '%')->orderByDesc($column)->value($column);
        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $base . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
