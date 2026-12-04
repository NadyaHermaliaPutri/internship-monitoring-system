<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoleController extends Controller
{
    /**
     * Menampilkan halaman Access Control Matrix (Roles & Permissions).
     */
    public function index(): View
    {
        $roles = Role::with('permissions')
            ->withCount('users')
            ->orderByDesc('is_system')
            ->orderBy('id')
            ->get();

        $permissions = Permission::query()
            ->orderBy('module')
            ->orderBy('id')
            ->get()
            ->groupBy('module');

        return view('admin.roles.index', compact('roles', 'permissions'));
    }

    /**
     * Menyimpan role baru dengan slug otomatis dari Role Name.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:roles,name'],
        ], [
            'name.required' => 'Role Name wajib diisi.',
            'name.max' => 'Role Name maksimal 100 karakter.',
            'name.unique' => 'Role Name sudah terdaftar.',
        ]);

        $baseSlug = Str::slug($validated['name'], '_');
        if ($baseSlug === '') {
            $baseSlug = 'custom_role';
        }
        $baseSlug = Str::limit($baseSlug, 45, '');

        $slug = $baseSlug;
        $counter = 1;
        while (Role::where('slug', $slug)->exists()) {
            $slug = Str::limit($baseSlug, 40, '') . '_' . $counter;
            $counter++;
        }

        $role = Role::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => null,
            'dashboard_route' => '/admin/dashboard',
            'is_system' => false,
            'is_active' => true,
        ]);

        AuditLogService::record('role.created', $role, null, [
            'name' => $role->name,
            'slug' => $role->slug,
            'dashboard_route' => $role->dashboard_route,
        ]);

        return redirect()
            ->route('admin.roles.index')
            ->with('success', "Role \"{$role->name}\" berhasil ditambahkan ke Access Control Matrix.");
    }

    /**
     * Menyimpan perubahan checklist Access Control Matrix untuk seluruh role.
     */
    public function updateMatrix(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'matrix' => ['nullable', 'array'],
            'matrix.*' => ['nullable', 'array'],
            'matrix.*.*' => ['integer', 'exists:permissions,id'],
        ]);

        $matrixInput = $validated['matrix'] ?? [];
        $allPermissionIds = Permission::pluck('id')->all();
        $roles = Role::with('permissions')->get();
        $updatedRoles = [];

        foreach ($roles as $role) {
            // Super Admin Privileges Lock: Role sistem 'admin' selalu memiliki akses penuh
            if ($role->is_system && $role->slug === 'admin') {
                $role->permissions()->sync($allPermissionIds);
                continue;
            }

            $oldPermissionIds = $role->permissions->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
            $newPermissionIds = collect($matrixInput[$role->id] ?? [])
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->sort()
                ->values()
                ->all();

            if ($oldPermissionIds !== $newPermissionIds) {
                $role->permissions()->sync($newPermissionIds);
                $role->unsetRelation('permissions');
                $updatedRoles[] = $role->name;

                AuditLogService::record('role.matrix_updated', $role, [
                    'permissions_count' => count($oldPermissionIds),
                ], [
                    'permissions_count' => count($newPermissionIds),
                ]);
            }
        }

        $message = empty($updatedRoles)
            ? 'Tidak ada perubahan hak akses pada Access Control Matrix.'
            : 'Matriks hak akses berhasil diperbarui (' . implode(', ', $updatedRoles) . ').';

        return redirect()
            ->route('admin.roles.index')
            ->with('status', $message);
    }

    /**
     * Memperbarui detail role individual (tetap dipertahankan untuk kompatibilitas).
     */
    public function update(Request $request, Role $role): RedirectResponse
    {
        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'dashboard_route' => ['required', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ];

        if (! $role->is_system) {
            $rules['slug'] = [
                'required',
                'string',
                'max:50',
                'regex:/^[a-z0-9_-]+$/',
                Rule::unique('roles', 'slug')->ignore($role->id),
            ];
        }

        $validated = $request->validate($rules);

        $isActive = $request->has('is_active') ? $request->boolean('is_active') : $role->is_active;
        if ($role->is_system && $role->slug === 'admin' && ! $isActive) {
            return back()->with('error', 'Role sistem Admin tidak dapat dinonaktifkan demi keamanan sistem.');
        }

        $role->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'dashboard_route' => $role->is_system ? $role->dashboard_route : $validated['dashboard_route'],
            'is_active' => $isActive,
        ]);

        if ($role->is_system && $role->slug === 'admin') {
            $role->permissions()->sync(Permission::pluck('id')->all());
        } elseif (array_key_exists('permissions', $validated)) {
            $role->permissions()->sync($validated['permissions'] ?? []);
        }

        return redirect()
            ->route('admin.roles.index')
            ->with('success', "Role \"{$role->name}\" berhasil diperbarui.");
    }

    /**
     * Menghapus role kustom jika bukan role sistem dan tidak sedang dipakai user.
     */
    public function destroy(Role $role): RedirectResponse
    {
        if ($role->is_system) {
            return back()->with('error', "Role sistem \"{$role->name}\" tidak dapat dihapus.");
        }

        $usersCount = $role->users()->count();
        if ($usersCount > 0) {
            return back()->with('error', "Role \"{$role->name}\" masih digunakan oleh {$usersCount} pengguna. Pindahkan pengguna ke role lain terlebih dahulu.");
        }

        $roleName = $role->name;
        $oldValues = [
            'name' => $role->name,
            'slug' => $role->slug,
        ];

        $role->delete();

        AuditLogService::record('role.deleted', null, $oldValues, null);

        return redirect()
            ->route('admin.roles.index')
            ->with('success', "Role \"{$roleName}\" berhasil dihapus.");
    }
}
