<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StorageQuota extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'quota_type',
        'group_id',
        'user_id',
        'quota_bytes',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'quota_bytes' => 'integer',
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the group that owns the quota.
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /**
     * Get the user that owns the quota.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get quota in megabytes.
     */
    public function getQuotaMbAttribute(): float
    {
        return round($this->quota_bytes / 1024 / 1024, 2);
    }

    /**
     * Scope a query to only include active quotas.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include global quotas.
     */
    public function scopeGlobal($query)
    {
        return $query->where('quota_type', 'global');
    }

    /**
     * Scope a query to only include group quotas.
     */
    public function scopeForGroup($query, int $groupId)
    {
        return $query->where('quota_type', 'group')
            ->where('group_id', $groupId);
    }

    /**
     * Scope a query to only include user quotas.
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('quota_type', 'user')
            ->where('user_id', $userId);
    }
}
