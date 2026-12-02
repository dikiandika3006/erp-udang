<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Supplier extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public const TYPES = ['tambak' => 'Tambak', 'pengepul' => 'Pengepul', 'nelayan' => 'Nelayan'];

    public function purchaseOrders(): HasMany { return $this->hasMany(PurchaseOrder::class); }
    public function goodsReceipts(): HasMany { return $this->hasMany(GoodsReceipt::class); }
}
