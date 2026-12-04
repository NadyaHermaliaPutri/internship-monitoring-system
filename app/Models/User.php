<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use NotificationChannels\WebPush\HasPushSubscriptions;

#[Fillable(['name', 'email', 'password', 'role', 'role_id', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasPushSubscriptions, Notifiable;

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
     * Relasi ke role dinamis di tabel roles.
     * Menggunakan nama assignedRole() agar tidak bentrok dengan kolom string users.role.
     */
    public function assignedRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    /**
     * Memeriksa apakah pengguna memiliki hak akses (permission) tertentu.
     */
    public function hasPermission(string $permissionSlug): bool
    {
        $role = $this->assignedRole;

        if (! $role) {
            return $this->hasLegacyRolePermission($permissionSlug);
        }

        if (! $role->is_active) {
            return false;
        }

        if ($role->is_system && $role->slug === 'admin') {
            return true;
        }

        if ($role->relationLoaded('permissions')) {
            return $role->permissions->contains('slug', $permissionSlug);
        }

        return $role->permissions()->where('slug', $permissionSlug)->exists();
    }

    /**
     * Memeriksa apakah pengguna memiliki minimal satu dari daftar hak akses yang diberikan.
     *
     * @param  array<int, string>  $permissionSlugs
     */
    public function hasAnyPermission(array $permissionSlugs): bool
    {
        if (empty($permissionSlugs)) {
            return false;
        }

        $role = $this->assignedRole;

        if (! $role) {
            foreach ($permissionSlugs as $slug) {
                if ($this->hasLegacyRolePermission($slug)) {
                    return true;
                }
            }

            return false;
        }

        if (! $role->is_active) {
            return false;
        }

        if ($role->is_system && $role->slug === 'admin') {
            return true;
        }

        if ($role->relationLoaded('permissions')) {
            return $role->permissions->whereIn('slug', $permissionSlugs)->isNotEmpty();
        }

        return $role->permissions()->whereIn('slug', $permissionSlugs)->exists();
    }

    /**
     * Fallback hak akses default jika pengguna belum memiliki role_id (mis. factory pada pengujian).
     */
    protected function hasLegacyRolePermission(string $permissionSlug): bool
    {
        if ($this->role === 'admin') {
            return true;
        }

        $legacyMap = [
            'pic' => [
                'attendance.view',
                'logbooks.view',
                'logbooks.monitor',
                'tasks.view',
                'tasks.manage',
                'tasks.review',
            ],
            'intern' => [
                'attendance.view',
                'leave.apply',
                'logbooks.view',
                'logbooks.create',
                'tasks.view',
            ],
        ];

        return in_array($permissionSlug, $legacyMap[$this->role] ?? [], true);
    }

    /**
     * Tentukan URL redirect dashboard berdasarkan role.
     */
    public function getDashboardRoute(): string
    {
        if ($this->assignedRole?->dashboard_route) {
            return $this->assignedRole->dashboard_route;
        }

        return match ($this->role) {
            'admin' => '/admin/dashboard',
            'pic' => '/pic/dashboard',
            'intern' => '/intern/dashboard',
            default => '/',
        };
    }

    public function isAdmin(): bool
    {
        return ($this->assignedRole?->slug ?? $this->role) === 'admin';
    }

    public function isPic(): bool
    {
        return ($this->assignedRole?->slug ?? $this->role) === 'pic';
    }

    public function isIntern(): bool
    {
        return ($this->assignedRole?->slug ?? $this->role) === 'intern';
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi Eloquent Modul 2 (Presensi, Izin, Penugasan PIC, & File)
    |--------------------------------------------------------------------------
    */

    /**
     * Data presensi yang dimiliki peserta magang.
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'intern_user_id');
    }

    /**
     * Data pengajuan izin/sakit yang diajukan peserta magang.
     */
    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class, 'intern_user_id');
    }

    /**
     * File privat yang diunggah pengguna.
     */
    public function mediaFiles(): HasMany
    {
        return $this->hasMany(MediaFile::class, 'owner_user_id');
    }

    /**
     * Penugasan PIC untuk peserta magang (jika role = intern).
     */
    public function internPicAssignments(): HasMany
    {
        return $this->hasMany(PicAssignment::class, 'intern_user_id');
    }

    /**
     * Penugasan peserta yang dibimbing oleh PIC (jika role = pic).
     */
    public function picAssignments(): HasMany
    {
        return $this->hasMany(PicAssignment::class, 'pic_user_id');
    }

    /**
     * Memeriksa apakah PIC ini aktif membimbing peserta tertentu.
     */
    public function isCurrentlyAssignedTo(int $internUserId): bool
    {
        if (! $this->isPic()) {
            return false;
        }

        return $this->picAssignments()
            ->active()
            ->where('intern_user_id', $internUserId)
            ->exists();
    }
    public function internProfile(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(InternProfile::class);
    }

    public function picProfile(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(PicProfile::class);
    }
}
