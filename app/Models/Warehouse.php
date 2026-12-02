<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Warehouse extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public const TYPES = ['bahan_baku' => 'Bahan Baku (Chilling)', 'proses' => 'Area Proses', 'cold_storage' => 'Cold Storage', 'kemasan' => 'Gudang Kemasan'];

    public function stockLots(): HasMany { return $this->hasMany(StockLot::class); }
}
