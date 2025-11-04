<?php

namespace App\Observers;

use App\Models\Group;
use App\Models\StorageQuota;
use App\Services\Quota\StorageQuotaService;

class GroupObserver
{
    /**
     * Crear cuota por defecto para el nuevo grupo
     */
    public function created(Group $group): void
    {
        // Delegate creation to the StorageQuotaService (improves SRP/DIP)
        app(StorageQuotaService::class)->createDefaultForGroup($group);
    }

    /**
     * Eliminar la cuota del grupo al eliminar el grupo
     */
    public function deleted(Group $group): void
    {
        StorageQuota::where('quota_type', 'group')
            ->where('group_id', $group->id)
            ->delete();
    }
}
