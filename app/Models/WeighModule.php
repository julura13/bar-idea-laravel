<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WeighModule extends Model
{
    protected $fillable = [
        'controller_id',
        'bus_channel',
        'address',
        'name',
        'default_led_color',
        'calibration_weight',
        'tare_offset',
        'is_active',
    ];

    protected $casts = [
        'calibration_weight' => 'decimal:3',
        'tare_offset' => 'decimal:3',
        'is_active' => 'boolean',
    ];

    public function controller(): BelongsTo
    {
        return $this->belongsTo(Controller::class);
    }

    public function weightReadings(): HasMany
    {
        return $this->hasMany(WeightReading::class);
    }

    public function latestReading()
    {
        return $this->hasOne(WeightReading::class)->latest('read_at');
    }
}
