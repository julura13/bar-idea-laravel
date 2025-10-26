<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Controller extends Model
{
    protected $fillable = [
        'client_id',
        'mac_address',
        'name',
        'status',
        'last_seen_at',
        'ip_address',
    ];

    protected $casts = [
        'last_seen_at' => 'datetime',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function weighModules(): HasMany
    {
        return $this->hasMany(WeighModule::class);
    }

    public function commands(): HasMany
    {
        return $this->hasMany(Command::class);
    }
}
