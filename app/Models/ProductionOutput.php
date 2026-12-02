<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ProductionOutput extends Model
{
    protected $guarded = [];

    protected $casts = ['is_byproduct' => 'boolean'];

    public function batch(): BelongsTo { return $this->belongsTo(ProductionBatch::class, 'production_batch_id'); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function size(): BelongsTo { return $this->belongsTo(ShrimpSize::class, 'shrimp_size_id'); }
    public function grade(): BelongsTo { return $this->belongsTo(Grade::class); }
    public function stockLot(): BelongsTo { return $this->belongsTo(StockLot::class); }
}
