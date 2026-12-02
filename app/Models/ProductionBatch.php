<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ProductionBatch extends Model
{
    protected $guarded = [];

    protected $casts = ['date' => 'date', 'completed_at' => 'datetime'];

    public const STATUSES = ['draft' => 'Draft', 'proses' => 'Sedang Proses', 'selesai' => 'Selesai', 'batal' => 'Batal'];

    public function targetProduct(): BelongsTo { return $this->belongsTo(Product::class, 'target_product_id'); }
    public function outputWarehouse(): BelongsTo { return $this->belongsTo(Warehouse::class, 'output_warehouse_id'); }
    public function inputs(): HasMany { return $this->hasMany(ProductionInput::class); }
    public function stages(): HasMany { return $this->hasMany(ProductionStageLog::class)->orderBy('sort_order'); }
    public function outputs(): HasMany { return $this->hasMany(ProductionOutput::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
