<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Customer extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public const TYPES = ['ekspor' => 'Ekspor', 'lokal' => 'Lokal'];

    public function salesOrders(): HasMany { return $this->hasMany(SalesOrder::class); }
}
