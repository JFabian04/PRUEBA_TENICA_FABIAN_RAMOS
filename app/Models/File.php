<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class File extends Model
{
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'original_name',
        'stored_name',
        'mime_type',
        'extension',
        'size_bytes',
        'storage_path',
        'disk',
        'is_zip',
        'zip_contents',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'size_bytes' => 'integer',
        'is_zip' => 'boolean',
        'zip_contents' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Get the user that owns the file.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get file size in human readable format.
     */
    public function getHumanSizeAttribute(): string
    {
        $bytes = $this->size_bytes;
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes > 1024; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }

    /**
     * Get file size in megabytes.
     */
    public function getSizeMbAttribute(): float
    {
        return round($this->size_bytes / 1024 / 1024, 2);
    }

    /**
     * Get full storage path.
     */
    public function getFullPathAttribute(): string
    {
        return storage_path('app/' . $this->storage_path);
    }

    /**
     * Scope a query to only include files from a specific user.
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope a query to only include zip files.
     */
    public function scopeZipFiles($query)
    {
        return $query->where('is_zip', true);
    }
}
