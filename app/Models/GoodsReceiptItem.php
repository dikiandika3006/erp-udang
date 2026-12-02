<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class GoodsReceiptItem extends Model
{
    protected $guarded = [];

    public function goodsReceipt(): BelongsTo { return $this->belongsTo(GoodsReceipt::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function size(): BelongsTo { return $this->belongsTo(ShrimpSize::class, 'shrimp_size_id'); }
    public function grade(): BelongsTo { return $this->belongsTo(Grade::class); }
    public function stockLot(): BelongsTo { return $this->belongsTo(StockLot::class); }

    protected static function booted(): void
    {
        static::saving(fn (self $i) => $i->subtotal = round((float) $i->qty_kg * (float) $i->price_per_kg, 2));
        $recalc = function (self $i) {
            if ($p = $i->goodsReceipt()->first()) {
                $p->updateQuietly(['total_amount' => $p->items()->sum('subtotal'), 'total_qty_kg' => $p->items()->sum('qty_kg')]);
            }
        };
        static::saved($recalc);
        static::deleted($recalc);
    }
}
