<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class SalesOrderItem extends Model
{
    protected $guarded = [];

    public function salesOrder(): BelongsTo { return $this->belongsTo(SalesOrder::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }

    public function getLabelAttribute(): string
    {
        return sprintf('%s — %s kg (terkirim %s)', $this->product?->name, number_format((float) $this->qty_kg, 2, ',', '.'), number_format((float) $this->delivered_kg, 2, ',', '.'));
    }

    protected static function booted(): void
    {
        static::saving(fn (self $i) => $i->subtotal = round((float) $i->qty_kg * (float) $i->price_per_kg, 2));
        $recalc = function (self $i) {
            if ($p = $i->salesOrder()->first()) {
                $p->updateQuietly(['total_amount' => $p->items()->sum('subtotal')]);
            }
        };
        static::saved($recalc);
        static::deleted($recalc);
    }
}
