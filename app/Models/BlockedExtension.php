<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BlockedExtension extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'extension',
        'reason',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Scope a query to only include active extensions.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get all active blocked extensions as array.
     */
    public static function getBlockedList(): array
    {
        return static::active()
            ->pluck('extension')
            ->toArray();
    }

    /**
     * Check if extension is blocked.
     */
    public static function isBlocked(string $extension): bool
    {
        return static::active()
            ->where('extension', strtolower($extension))
            ->exists();
    }
}
