<?php

namespace App\Services\File;

use App\Models\User;
use App\Exceptions\QuotaExceededException;

class StorageQuotaService
{
    /**
     * Validate if user has available storage for the file.
     *
     * @throws QuotaExceededException
     */
    public function validateQuota(User $user, int $fileSize): void
    {
        $quota = $user->getStorageQuota();

        // Si no hay cuota configurada, permitir subida
        if (!$quota) {
            return;
        }

        $usedStorage = $user->getTotalStorageUsed();

        if (($usedStorage + $fileSize) > $quota) {
            throw new QuotaExceededException($quota, $usedStorage, $fileSize);
        }
    }

    /**
     * Get user's available storage in bytes.
     */
    public function getAvailableStorage(User $user): ?int
    {
        $quota = $user->getStorageQuota();

        if (!$quota) {
            return null; // Sin límite
        }

        $usedStorage = $user->getTotalStorageUsed();
        
        return max(0, $quota - $usedStorage);
    }

    /**
     * Get user's storage usage percentage.
     */
    public function getStorageUsagePercentage(User $user): ?float
    {
        $quota = $user->getStorageQuota();

        if (!$quota) {
            return null; // Sin límite
        }

        $usedStorage = $user->getTotalStorageUsed();
        
        return round(($usedStorage / $quota) * 100, 2);
    }

    /**
     * Get storage information for user.
     */
    public function getStorageInfo(User $user): array
    {
        $quota = $user->getStorageQuota();
        $used = $user->getTotalStorageUsed();

        return [
            'quota_bytes' => $quota,
            'quota_mb' => $quota ? round($quota / 1024 / 1024, 2) : null,
            'used_bytes' => $used,
            'used_mb' => round($used / 1024 / 1024, 2),
            'available_bytes' => $quota ? max(0, $quota - $used) : null,
            'available_mb' => $quota ? round(max(0, $quota - $used) / 1024 / 1024, 2) : null,
            'percentage' => $this->getStorageUsagePercentage($user),
            'has_limit' => $quota !== null,
        ];
    }
}
