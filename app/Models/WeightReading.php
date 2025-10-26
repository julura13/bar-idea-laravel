<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WeightReading extends Model
{
    protected $fillable = [
        'weigh_module_id',
        'weight_value',
        'unit',
        'read_at',
    ];

    protected $casts = [
        'weight_value' => 'decimal:3',
        'read_at' => 'datetime',
    ];

    public function weighModule(): BelongsTo
    {
        return $this->belongsTo(WeighModule::class);
    }
}
