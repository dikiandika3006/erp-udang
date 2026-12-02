<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PurchaseOrderItem extends Model
{
    protected $guarded = [];

    public function purchaseOrder(): BelongsTo { return $this->belongsTo(PurchaseOrder::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function size(): BelongsTo { return $this->belongsTo(ShrimpSize::class, 'shrimp_size_id'); }

    protected static function booted(): void
    {
        static::saving(fn (self $i) => $i->subtotal = round((float) $i->qty_kg * (float) $i->price_per_kg, 2));
        $recalc = function (self $i) {
            if ($p = $i->purchaseOrder()->first()) {
                $p->updateQuietly(['total_amount' => $p->items()->sum('subtotal')]);
            }
        };
        static::saved($recalc);
        static::deleted($recalc);
    }
}
