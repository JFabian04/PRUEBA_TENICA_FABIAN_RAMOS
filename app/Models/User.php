<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role_id',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the role that owns the user.
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * The groups that belong to the user.
     */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class)
            ->withTimestamps()
            ->withPivot('assigned_at');
    }

    /**
     * Get the files for the user.
     */
    public function files(): HasMany
    {
        return $this->hasMany(File::class);
    }

    /**
     * Get the storage quotas for the user.
     */
    public function storageQuotas(): HasMany
    {
        return $this->hasMany(StorageQuota::class);
    }

    /**
     * Check if user is admin.
     */
    public function isAdmin(): bool
    {
        return $this->role && $this->role->isAdmin();
    }

    /**
     * Check if user is regular user.
     */
    public function isUser(): bool
    {
        return $this->role && $this->role->isUser();
    }

    /**
     * Get total storage used by user in bytes.
     */
    public function getTotalStorageUsed(): int
    {
        return $this->files()->sum('size_bytes');
    }

    /**
     * Get user's storage quota in bytes (user > group > global priority).
     */
    public function getStorageQuota()
    {
        // Priority 1: User specific quota
        $userQuota = StorageQuota::forUser($this->id)
            ->active()
            ->first();
        
        if ($userQuota) {
            return $userQuota->quota_bytes;
        }

        // Priority 2: Group quota (first active group)
        foreach ($this->groups as $group) {
            $groupQuota = StorageQuota::forGroup($group->id)
                ->active()
                ->first();
            
            if ($groupQuota) {
                return $groupQuota->quota_bytes;
            }
        }

        // Priority 3: Global quota
        $globalQuota = StorageQuota::global()
            ->active()
            ->first();
        
        return $globalQuota ? $globalQuota->quota_bytes : null;
    }

    /**
     * Check if user has available storage for new file.
     */
    public function hasAvailableStorage(int $newFileSize): bool
    {
        $quota = $this->getStorageQuota();
        
        if (!$quota) {
            return true; // No quota set, allow upload
        }

        $currentUsage = $this->getTotalStorageUsed();
        
        return ($currentUsage + $newFileSize) <= $quota;
    }

    /**
     * Scope a query to only include active users.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
