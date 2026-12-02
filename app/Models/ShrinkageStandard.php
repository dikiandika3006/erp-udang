<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ShrinkageStandard extends Model
{
    protected $guarded = [];

    public function species(): BelongsTo { return $this->belongsTo(ShrimpSpecies::class, 'shrimp_species_id'); }
    public function fromForm(): BelongsTo { return $this->belongsTo(ProductForm::class, 'from_form_id'); }
    public function toForm(): BelongsTo { return $this->belongsTo(ProductForm::class, 'to_form_id'); }
    public function size(): BelongsTo { return $this->belongsTo(ShrimpSize::class, 'shrimp_size_id'); }
}
