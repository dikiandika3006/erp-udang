<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StockOpnameItem extends Model
{
    protected $guarded = [];

    public function stockOpname(): BelongsTo { return $this->belongsTo(StockOpname::class); }
    public function stockLot(): BelongsTo { return $this->belongsTo(StockLot::class); }

    protected static function booted(): void
    {
        static::saving(fn (self $i) => $i->difference_kg = (float) $i->actual_qty_kg - (float) $i->system_qty_kg);
    }
}
