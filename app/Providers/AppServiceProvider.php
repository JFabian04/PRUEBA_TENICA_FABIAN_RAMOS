<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\User;
use App\Models\Group;
use App\Observers\UserObserver;
use App\Observers\GroupObserver;
use App\Repositories\StorageQuotaRepositoryInterface;
use App\Repositories\EloquentStorageQuotaRepository;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Bind repository interfaces to implementations (DIP)
        $this->app->bind(StorageQuotaRepositoryInterface::class, EloquentStorageQuotaRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Forzar locale a español para mensajes de validación
        try {
            app()->setLocale('es');
        } catch (\Throwable $e) {
            // ignore
        }

        // Registrar observers para auto-crear cuotas
        User::observe(UserObserver::class);
        Group::observe(GroupObserver::class);
    }
}
