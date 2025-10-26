<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Command extends Model
{
    protected $fillable = [
        'controller_id',
        'bus_channel',
        'address',
        'command_type',
        'command_payload',
        'status',
        'response',
        'sent_at',
        'completed_at',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function controller(): BelongsTo
    {
        return $this->belongsTo(Controller::class);
    }
}
