<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Membuat 3 role inti sistem (admin, pic, intern), seluruh daftar permissions
     * berdasarkan modul yang ada, memetakan hak akses default per role, serta
     * menyinkronkan kolom users.role_id untuk akun yang sudah ada.
     */
    public function run(): void
    {
        // 1. Buat 3 Role Inti Sistem
        $adminRole = Role::updateOrCreate(
            ['slug' => 'admin'],
            [
                'name' => 'Admin / HR',
                'description' => 'Pengelola penuh sistem monitoring magang, akun pengguna, hak akses, dan laporan.',
                'dashboard_route' => '/admin/dashboard',
                'is_system' => true,
                'is_active' => true,
            ]
        );

        $picRole = Role::updateOrCreate(
            ['slug' => 'pic'],
            [
                'name' => 'Pembimbing (PIC)',
                'description' => 'Pembimbing lapangan yang mengelola penugasan serta meninjau logbook peserta bimbingan.',
                'dashboard_route' => '/pic/dashboard',
                'is_system' => true,
                'is_active' => true,
            ]
        );

        $internRole = Role::updateOrCreate(
            ['slug' => 'intern'],
            [
                'name' => 'Peserta Magang',
                'description' => 'Peserta magang yang melakukan presensi, pengajuan izin, pengisian logbook, dan pengumpulan tugas.',
                'dashboard_route' => '/intern/dashboard',
                'is_system' => true,
                'is_active' => true,
            ]
        );

        // 2. Daftar Permissions per Modul
        $permissionsData = [
            // Modul Akun & Hak Akses
            [
                'slug' => 'users.view',
                'name' => 'Lihat Daftar Pengguna',
                'module' => 'Akun & Hak Akses',
                'description' => 'Melihat daftar akun pengguna dan detail profil ringkas.',
            ],
            [
                'slug' => 'users.manage',
                'name' => 'Kelola Akun Pengguna',
                'module' => 'Akun & Hak Akses',
                'description' => 'Membuat, mengubah, dan mengaktifkan/menonaktifkan akun pengguna.',
            ],
            [
                'slug' => 'roles.manage',
                'name' => 'Kelola Role & Hak Akses',
                'module' => 'Akun & Hak Akses',
                'description' => 'Mengatur role dinamis dan pemetaan hak akses (RBAC).',
            ],
            [
                'slug' => 'intern_profiles.manage',
                'name' => 'Kelola Profil Peserta Magang',
                'module' => 'Akun & Hak Akses',
                'description' => 'Melihat dan memperbarui data profil akademik serta periode magang peserta.',
            ],
            [
                'slug' => 'audit_logs.view',
                'name' => 'Lihat Audit Log Sistem',
                'module' => 'Akun & Hak Akses',
                'description' => 'Memantau catatan aktivitas perubahan data penting pada sistem.',
            ],

            // Modul Presensi & Kalender
            [
                'slug' => 'attendance.view',
                'name' => 'Lihat Data Presensi',
                'module' => 'Presensi & Kalender',
                'description' => 'Melihat riwayat dan rekapitulasi presensi kehadiran.',
            ],
            [
                'slug' => 'attendance.manage',
                'name' => 'Kelola & Verifikasi Presensi',
                'module' => 'Presensi & Kalender',
                'description' => 'Meninjau, mengubah status, atau menolak presensi peserta magang.',
            ],
            [
                'slug' => 'calendar.manage',
                'name' => 'Kelola Kalender Kerja',
                'module' => 'Presensi & Kalender',
                'description' => 'Menambah dan menghapus pengecualian hari kerja / hari libur.',
            ],
            [
                'slug' => 'leave.apply',
                'name' => 'Ajukan Izin / Sakit',
                'module' => 'Presensi & Kalender',
                'description' => 'Mengajukan permohonan izin atau sakit beserta bukti pendukung.',
            ],
            [
                'slug' => 'leave.verify',
                'name' => 'Verifikasi Izin / Sakit',
                'module' => 'Presensi & Kalender',
                'description' => 'Menyetujui atau menolak permohonan izin/sakit peserta magang.',
            ],

            // Modul Logbook & Tugas
            [
                'slug' => 'logbooks.view',
                'name' => 'Lihat Logbook',
                'module' => 'Logbook & Tugas',
                'description' => 'Melihat daftar dan detail catatan logbook harian.',
            ],
            [
                'slug' => 'logbooks.create',
                'name' => 'Isi & Perbarui Logbook',
                'module' => 'Logbook & Tugas',
                'description' => 'Membuat dan memperbarui catatan logbook harian pribadi.',
            ],
            [
                'slug' => 'logbooks.monitor',
                'name' => 'Monitor & Review Logbook',
                'module' => 'Logbook & Tugas',
                'description' => 'Meninjau, menyetujui, atau meminta revisi logbook peserta.',
            ],
            [
                'slug' => 'tasks.view',
                'name' => 'Lihat & Kerjakan Tugas',
                'module' => 'Logbook & Tugas',
                'description' => 'Melihat daftar tugas, memulai pengerjaan, dan mengumpulkan hasil tugas.',
            ],
            [
                'slug' => 'tasks.manage',
                'name' => 'Kelola Penugasan',
                'module' => 'Logbook & Tugas',
                'description' => 'Membuat dan memperbarui tugas untuk peserta magang.',
            ],
            [
                'slug' => 'tasks.review',
                'name' => 'Review Hasil Tugas',
                'module' => 'Logbook & Tugas',
                'description' => 'Meninjau dan memberikan penilaian atau revisi pada pengumpulan tugas.',
            ],

            // Modul Monitoring
            [
                'slug' => 'ews.view',
                'name' => 'Akses Early Warning System (EWS)',
                'module' => 'Monitoring & Laporan',
                'description' => 'Memantau sinyal peringatan dini dan mengatur ambang batas EWS.',
            ],
            [
                'slug' => 'reports.view',
                'name' => 'Lihat & Ekspor Laporan',
                'module' => 'Monitoring & Laporan',
                'description' => 'Melihat rekapitulasi laporan dan mengekspor ke PDF/Excel.',
            ],
        ];

        $permissionIdsBySlug = [];
        foreach ($permissionsData as $item) {
            $permission = Permission::updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'name' => $item['name'],
                    'module' => $item['module'],
                    'description' => $item['description'],
                ]
            );
            $permissionIdsBySlug[$permission->slug] = $permission->id;
        }

        // 3. Pemetaan Permissions Default per Role
        $adminRole->permissions()->syncWithoutDetaching(array_values($permissionIdsBySlug));

        $picPermissionSlugs = [
            'attendance.view',
            'logbooks.view',
            'logbooks.monitor',
            'tasks.view',
            'tasks.manage',
            'tasks.review',
        ];
        $picRole->permissions()->syncWithoutDetaching(
            array_values(array_intersect_key($permissionIdsBySlug, array_flip($picPermissionSlugs)))
        );

        $internPermissionSlugs = [
            'attendance.view',
            'leave.apply',
            'logbooks.view',
            'logbooks.create',
            'tasks.view',
        ];
        $internRole->permissions()->syncWithoutDetaching(
            array_values(array_intersect_key($permissionIdsBySlug, array_flip($internPermissionSlugs)))
        );

        // 4. Sinkronisasi users.role_id untuk akun yang sudah ada
        $roleIdMap = [
            'admin' => $adminRole->id,
            'pic' => $picRole->id,
            'intern' => $internRole->id,
        ];

        foreach ($roleIdMap as $slug => $roleId) {
            User::whereNull('role_id')
                ->where('role', $slug)
                ->update(['role_id' => $roleId]);
        }
    }
}
