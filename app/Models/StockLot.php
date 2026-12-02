<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StockLot extends Model
{
    protected $guarded = [];

    protected $casts = ['lot_date' => 'date', 'expiry_date' => 'date'];

    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function size(): BelongsTo { return $this->belongsTo(ShrimpSize::class, 'shrimp_size_id'); }
    public function grade(): BelongsTo { return $this->belongsTo(Grade::class); }
    public function movements(): HasMany { return $this->hasMany(StockMovement::class); }
    public function source(): MorphTo { return $this->morphTo(); }

    public function getLabelAttribute(): string
    {
        return sprintf('%s | %s | %s | %s kg', $this->lot_number, $this->product?->name, $this->warehouse?->code, number_format((float) $this->qty_kg, 2, ',', '.'));
    }
}
