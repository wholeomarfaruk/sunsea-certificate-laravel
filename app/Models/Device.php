<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * One browser / app install, identified by a permanent cookie
 * (App\Http\Middleware\DeviceTracker). Linked to the user who signs in on it.
 */
class Device extends Model
{
    protected $fillable = [
        'user_id', 'fingerprint', 'user_agent', 'user_agent_hash', 'sec_ch_ua',
        'device_type', 'platform', 'device_brand', 'device_model',
        'operating_system', 'os_version', 'browser', 'browser_version',
        'screen_resolution', 'screen_density', 'language', 'timezone',
        'ip_address', 'last_login_at', 'last_active_at', 'is_trusted',
    ];

    protected function casts(): array
    {
        return [
            'last_login_at' => 'datetime',
            'last_active_at' => 'datetime',
            'is_trusted' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ipAddresses(): HasMany
    {
        return $this->hasMany(DeviceIpAddress::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(DeviceVisit::class);
    }

    public function blocks(): MorphMany
    {
        return $this->morphMany(Block::class, 'blockable');
    }

    public function activeBlocks(): MorphMany
    {
        return $this->blocks()->applicable();
    }

    public function hasActiveBlock(?string $scope = null): bool
    {
        return $this->activeBlocks()->when($scope, fn ($q) => $q->forScope($scope))->exists();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('last_active_at', '>=', now()->subMinutes((int) config('devices.active_minutes', 5)));
    }

    public function isActive(): bool
    {
        return $this->last_active_at !== null
            && $this->last_active_at->greaterThanOrEqualTo(now()->subMinutes((int) config('devices.active_minutes', 5)));
    }

    /** "Chrome on Windows" / "Samsung Galaxy S21" — for lists. */
    public function label(): string
    {
        $hardware = trim(($this->device_brand ?? '') . ' ' . ($this->device_model ?? ''));
        $software = trim(($this->browser ?? 'Unknown browser') . ' on ' . ($this->operating_system ?? 'unknown OS'));

        return $hardware !== '' ? "{$hardware} · {$software}" : $software;
    }

    public function icon(): string
    {
        return match ($this->device_type) {
            'smartphone', 'phablet', 'feature phone' => 'bx-mobile-alt',
            'tablet' => 'bx-tab',
            'tv', 'smart display' => 'bx-tv',
            'console' => 'bx-joystick',
            'car browser' => 'bx-car',
            default => 'bx-desktop',
        };
    }
}
