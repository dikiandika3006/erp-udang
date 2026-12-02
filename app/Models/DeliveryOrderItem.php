<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class DeliveryOrderItem extends Model
{
    protected $guarded = [];

    public function deliveryOrder(): BelongsTo { return $this->belongsTo(DeliveryOrder::class); }
    public function salesOrderItem(): BelongsTo { return $this->belongsTo(SalesOrderItem::class); }
    public function stockLot(): BelongsTo { return $this->belongsTo(StockLot::class); }
}
