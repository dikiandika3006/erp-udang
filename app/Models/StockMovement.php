<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StockMovement extends Model
{
    protected $guarded = [];

    protected $casts = ['date' => 'date'];

    public const TYPES = [
        'penerimaan' => 'Penerimaan',
        'produksi_keluar' => 'Pemakaian Produksi',
        'produksi_masuk' => 'Hasil Produksi',
        'mutasi_keluar' => 'Mutasi Keluar',
        'mutasi_masuk' => 'Mutasi Masuk',
        'opname' => 'Penyesuaian Opname',
        'pengiriman' => 'Pengiriman',
    ];

    public function lot(): BelongsTo { return $this->belongsTo(StockLot::class, 'stock_lot_id'); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function reference(): MorphTo { return $this->morphTo(); }
}
