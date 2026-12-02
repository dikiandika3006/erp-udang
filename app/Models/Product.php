<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Product extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public const CATEGORIES = ['bahan_baku' => 'Bahan Baku', 'wip' => 'Setengah Jadi', 'barang_jadi' => 'Barang Jadi', 'by_product' => 'By-product'];
    public const FREEZING = ['fresh' => 'Fresh / Segar', 'block' => 'Block Frozen', 'iqf' => 'IQF', 'semi_iqf' => 'Semi IQF'];

    public function species(): BelongsTo { return $this->belongsTo(ShrimpSpecies::class, 'shrimp_species_id'); }
    public function form(): BelongsTo { return $this->belongsTo(ProductForm::class, 'product_form_id'); }
    public function size(): BelongsTo { return $this->belongsTo(ShrimpSize::class, 'shrimp_size_id'); }
    public function grade(): BelongsTo { return $this->belongsTo(Grade::class); }
    public function stockLots(): HasMany { return $this->hasMany(StockLot::class); }

    public function getFullNameAttribute(): string { return "{$this->code} — {$this->name}"; }

    protected static function booted(): void
    {
        static::saving(function (self $p) {
            if (blank($p->name)) {
                $p->name = trim(implode(' ', array_filter([
                    $p->species?->name,
                    $p->form?->code,
                    $p->size?->code,
                    $p->grade ? 'Grade ' . $p->grade->code : null,
                    $p->freezing_method ? strtoupper(str_replace('_', '-', $p->freezing_method)) : null,
                    (float) $p->glazing_percent > 0 ? 'Glz ' . (float) $p->glazing_percent . '%' : null,
                    $p->packaging,
                ])));
            }
        });
    }
}
