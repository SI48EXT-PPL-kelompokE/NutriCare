<?php

namespace App\Providers;

use App\Contracts\Paket4\NakesLookup;
use App\Adapters\Paket4\EloquentNakesLookup;
use App\Models\Balita;
use App\Models\JadwalPosyandu;
use App\Models\Presensi;
use App\Models\Reservasi;
use App\Models\Role;
use App\Models\SuratRujukan;
use App\Models\User;
use App\Policies\BalitaPolicy;
use App\Policies\JadwalPosyanduPolicy;
use App\Services\ZScoreService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(NakesLookup::class, EloquentNakesLookup::class);
        
        // ZScoreService sebagai singleton untuk caching optimal
        $this->app->singleton(ZScoreService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('manage-settings', fn (User $user): bool => $user->active_status
            && $user->role?->name_role === Role::ADMIN);

        Gate::define('access-module', fn (User $user, string $module, string $action): bool => $user->active_status
            && ($user->role?->permissions->firstWhere('module_name', $module)?->{'can_'.$action} ?? false));

        Gate::define('access-vitamin', fn (User $user, string $action): bool => $user->active_status
            && $user->role?->name_role !== Role::RESIDENT
            && $user->can('access-module', ['vitamin', $action]));

        Gate::define('view-clinical-records', fn (User $user): bool => $user->role?->name_role !== Role::RESIDENT);

        Gate::define('view-balita-identity', function (User $user): bool {
            return $user->active_status && $user->role?->permissions()
                ->where('module_name', 'balita')
                ->where('can_view', true)
                ->exists();
        });

        // KF-16: menu "KMS Anak Saya" hanya untuk Warga/Orang Tua.
        Gate::define('access-kms-anak-saya', fn (User $user): bool => $user->active_status
            && $user->role?->name_role === Role::RESIDENT);

        // PBI 16: portal konseling gizi dapat dibuka role berizin lihat (nakes) atau ajukan (warga).
        Gate::define('access-konseling-portal', fn (User $user): bool => $user->can('access-module', ['konseling', 'view'])
            || $user->can('access-module', ['konseling', 'create']));

        // PBI 17: portal pengaduan dapat dibuka role yang punya izin lihat (petugas) atau kirim (warga).
        Gate::define('access-pengaduan-portal', fn (User $user): bool => $user->can('access-module', ['pengaduan', 'view'])
            || $user->can('access-module', ['pengaduan', 'create']));

        // PBI 17 (KF-50): penghapusan pengaduan oleh admin atau pemegang izin pengaduan.delete.
        Gate::define('delete-pengaduan', fn (User $user): bool => $user->active_status
            && ($user->can('access-module', ['pengaduan', 'delete'])
                || $user->role?->name_role === Role::ADMIN));

        Gate::policy(JadwalPosyandu::class, JadwalPosyanduPolicy::class);
        Gate::policy(Balita::class, BalitaPolicy::class);
    }
}
