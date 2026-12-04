<?php

namespace App\Providers;

use App\Models\InternProfile;
use App\Models\Permission;
use App\Models\User;
use App\Policies\InternProfilePolicy;
use App\Policies\UserPolicy;
use App\Services\HeaderNotificationService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * Mendaftarkan seluruh Laravel Policy sesuai aturan otorisasi
     * PT WAN Teknologi Internasional (Tugas Anggota 1 — Nomor 6).
     */
    public function boot(): void
    {
        // Policy: Akses ke data profil peserta magang (tabel intern_profiles)
        Gate::policy(InternProfile::class, InternProfilePolicy::class);

        // Policy: Akses ke data akun pengguna (tabel users)
        Gate::policy(User::class, UserPolicy::class);

        // Dynamic RBAC: Superadmin bypass untuk role sistem 'admin'
        Gate::before(function (User $user, string $ability): ?bool {
            if ($user->isAdmin() && ($user->assignedRole === null || ($user->assignedRole->is_system && $user->assignedRole->is_active))) {
                return true;
            }

            return null;
        });

        // Dynamic RBAC: Daftarkan Gate untuk setiap permission di database
        try {
            if (Schema::hasTable('permissions')) {
                foreach (Permission::all(['slug']) as $permission) {
                    Gate::define($permission->slug, function (User $user) use ($permission): bool {
                        return $user->hasPermission($permission->slug);
                    });
                }
            }
        } catch (\Throwable $e) {
            // Abaikan jika tabel belum tersedia saat proses migrasi awal atau bootstrap CLI
        }

        // View Composer: Notifikasi real-time tombol lonceng pada header layout
        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            $headerNotifications = $user instanceof User
                ? app(HeaderNotificationService::class)->forUser($user)
                : ['count' => 0, 'unread_db_count' => 0, 'items' => []];

            $view->with('headerNotifications', $headerNotifications);
        });
    }
}
