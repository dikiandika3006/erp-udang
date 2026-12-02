<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PurchaseOrder extends Model
{
    protected $guarded = [];

    protected $casts = ['date' => 'date', 'expected_date' => 'date'];

    public const STATUSES = ['draft' => 'Draft', 'disetujui' => 'Disetujui', 'sebagian' => 'Diterima Sebagian', 'selesai' => 'Selesai', 'batal' => 'Batal'];

    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function items(): HasMany { return $this->hasMany(PurchaseOrderItem::class); }
    public function goodsReceipts(): HasMany { return $this->hasMany(GoodsReceipt::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
