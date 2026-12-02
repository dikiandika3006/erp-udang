<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ShrimpSpecies extends Model
{
    protected $guarded = [];

    protected $table = 'shrimp_species';

    public function products(): HasMany { return $this->hasMany(Product::class); }
}
