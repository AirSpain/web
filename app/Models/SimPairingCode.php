<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A one-time pairing code. Only its sha256 is stored.
 */
class SimPairingCode extends Model
{
    protected $fillable = ['user_id', 'code_hash', 'expires_at', 'used_at', 'used_by_device_id', 'created_ip'];

    protected $casts = [
        'expires_at' => 'datetime',
        'used_at' => 'datetime',
    ];
}
