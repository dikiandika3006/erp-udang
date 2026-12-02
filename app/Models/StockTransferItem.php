<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StockTransferItem extends Model
{
    protected $guarded = [];

    public function stockTransfer(): BelongsTo { return $this->belongsTo(StockTransfer::class); }
    public function stockLot(): BelongsTo { return $this->belongsTo(StockLot::class); }
}
