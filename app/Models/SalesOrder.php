<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class SalesOrder extends Model
{
    protected $guarded = [];

    protected $casts = ['date' => 'date', 'delivery_date' => 'date'];

    public const STATUSES = ['draft' => 'Draft', 'dikonfirmasi' => 'Dikonfirmasi', 'sebagian' => 'Terkirim Sebagian', 'selesai' => 'Selesai', 'batal' => 'Batal'];

    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function items(): HasMany { return $this->hasMany(SalesOrderItem::class); }
    public function deliveryOrders(): HasMany { return $this->hasMany(DeliveryOrder::class); }
}
