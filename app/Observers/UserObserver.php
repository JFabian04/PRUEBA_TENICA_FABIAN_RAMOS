<?php

namespace App\Observers;

use App\Models\User;
use App\Models\StorageQuota;
use App\Services\Quota\StorageQuotaService;

class UserObserver
{
    /**
     * Crear cuota por defecto para el nuevo usuario
     */
    public function created(User $user): void
    {
        // Delegate creation to the StorageQuotaService (improves SRP/DIP)
        app(StorageQuotaService::class)->createDefaultForUser($user);
    }

    /**
     * Eliminar la cuota del usuario al eliminar el usuario
     */
    public function deleted(User $user): void
    {
        StorageQuota::where('quota_type', 'user')
            ->where('user_id', $user->id)
            ->delete();
    }
}
