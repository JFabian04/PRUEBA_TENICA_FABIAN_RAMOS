<?php

namespace App\Services\Quota;

use App\Models\User;
use App\Models\Group;
use App\Models\StorageQuota;

class StorageQuotaService
{
    /**
     * Create default quota for a user if not present.
     */
    public function createDefaultForUser(User $user): void
    {
        $exists = StorageQuota::where('quota_type', 'user')
            ->where('user_id', $user->id)
            ->exists();

        if ($exists) {
            return;
        }

        $mb = config('quotas.user_default_mb', 25);
        StorageQuota::create([
            'quota_type' => 'user',
            'user_id' => $user->id,
            'group_id' => $user->group_id ?? null,
            'quota_bytes' => (int) ($mb * 1048576),
            'is_active' => true,
        ]);
    }

    /**
     * Create default quota for a group if not present.
     */
    public function createDefaultForGroup(Group $group): void
    {
        $exists = StorageQuota::where('quota_type', 'group')
            ->where('group_id', $group->id)
            ->exists();

        if ($exists) {
            return;
        }

        $mb = config('quotas.group_default_mb', 50);
        StorageQuota::create([
            'quota_type' => 'group',
            'group_id' => $group->id,
            'user_id' => null,
            'quota_bytes' => (int) ($mb * 1048576),
            'is_active' => true,
        ]);
    }

    /**
     * Ensure there is at least one global quota.
     */
    public function ensureGlobalQuota(): void
    {
        $exists = StorageQuota::where('quota_type', 'global')->exists();
        if ($exists) return;

        $mb = config('quotas.global_default_mb', 100);
        StorageQuota::create([
            'quota_type' => 'global',
            'group_id' => null,
            'user_id' => null,
            'quota_bytes' => (int) ($mb * 1048576),
            'is_active' => true,
        ]);
    }

    /**
     * Create missing quotas for global, groups and users. Returns number created.
     */
    public function syncMissingQuotas(): int
    {
        $created = 0;

        // Ensure global
        $globalExists = StorageQuota::where('quota_type', 'global')->exists();
        if (! $globalExists) {
            $this->ensureGlobalQuota();
            $created++;
        }

        // Groups
        foreach (Group::all() as $group) {
            $exists = StorageQuota::where('quota_type', 'group')
                ->where('group_id', $group->id)
                ->exists();
            if (! $exists) {
                $this->createDefaultForGroup($group);
                $created++;
            }
        }

        // Users
        foreach (User::all() as $user) {
            $exists = StorageQuota::where('quota_type', 'user')
                ->where('user_id', $user->id)
                ->exists();
            if (! $exists) {
                $this->createDefaultForUser($user);
                $created++;
            }
        }

        return $created;
    }
}
