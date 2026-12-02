<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ProductionStageLog extends Model
{
    protected $guarded = [];

    public function batch(): BelongsTo { return $this->belongsTo(ProductionBatch::class, 'production_batch_id'); }
    public function stage(): BelongsTo { return $this->belongsTo(ProcessStage::class, 'process_stage_id'); }

    protected static function booted(): void
    {
        static::saving(function (self $log) {
            $log->yield_percent = ((float) $log->input_kg > 0 && $log->output_kg !== null)
                ? round((float) $log->output_kg / (float) $log->input_kg * 100, 2)
                : null;
        });
    }
}
