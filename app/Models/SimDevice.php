<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;

/**
 * A PC paired with a pilot's account through AirSpainSimConnect. It authenticates with its own
 * Sanctum token (never the pilot's password).
 *
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string|null $app_version
 * @property string|null $os
 * @property Carbon|null $last_seen_at
 * @property string|null $link
 * @property array|null $sim_status
 * @property Carbon|null $revoked_at
 */
class SimDevice extends Model
{
    use HasApiTokens;

    protected $fillable = ['user_id', 'name', 'app_version', 'os', 'last_seen_at', 'link', 'sim_status', 'revoked_at'];

    protected $casts = [
        'last_seen_at' => 'datetime',
        'revoked_at' => 'datetime',
        'sim_status' => 'array',
        'user_id' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function trackings(): HasMany
    {
        return $this->hasMany(FlightTracking::class, 'device_id');
    }

    public function isOnline(): bool
    {
        return $this->revoked_at === null && $this->last_seen_at !== null
            && $this->last_seen_at->greaterThan(now()->subSeconds((int) config('simconnect.online_window_s')));
    }

    public function isSimConnected(): bool
    {
        return (bool) ($this->sim_status['connected'] ?? false);
    }

    public function channelName(): string
    {
        return 'private-simconnect.device.'.$this->id;
    }
}
