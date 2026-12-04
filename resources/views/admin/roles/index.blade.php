@extends('layouts.app')

@section('title', 'Access Control Matrix - Admin')
@section('page-title', 'Access Control Matrix')
@section('page-subtitle', 'PT WAN Teknologi Internasional — Roles & Permissions Matrix')

@section('content')
<div x-data="accessMatrixManager()" class="space-y-6">

    <!-- Flash Alerts -->
    @if(session('success') || session('status'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center justify-between gap-3 shadow-xs">
            <div class="flex items-center gap-2.5">
                <div class="w-6 h-6 rounded-full bg-emerald-500 text-white flex items-center justify-center flex-shrink-0">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
                <span>{{ session('success') ?? session('status') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center justify-between gap-3 shadow-xs">
            <div class="flex items-center gap-2.5">
                <div class="w-6 h-6 rounded-full bg-rose-500 text-white flex items-center justify-center flex-shrink-0">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </div>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold space-y-1 shadow-xs">
            <div class="flex items-center gap-2 text-rose-700 font-bold">
                <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Terjadi kesalahan validasi:</span>
            </div>
            <ul class="list-disc list-inside pl-6 text-rose-600 font-medium">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Header Halaman -->
    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-xs p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h2 class="text-base sm:text-lg font-extrabold text-[#015987]">Access Control Matrix</h2>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-[#015987] border border-sky-200">
                    {{ $roles->count() }} Roles
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                Atur izin akses setiap peran secara visual dalam satu matriks. Centang kotak pada perpotongan fitur dan role, lalu simpan perubahan.
            </p>
        </div>
        <button
            type="button"
            @click="openCreateModal()"
            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#015987] hover:bg-[#014467] text-white text-xs font-bold shadow-xs transition cursor-pointer flex-shrink-0"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/>
            </svg>
            <span>Add New Role</span>
        </button>
    </div>

    <!-- Banner Info Minimalis: Super Admin Privileges Lock -->
    <div class="rounded-2xl border border-amber-200/80 bg-amber-50/70 px-4 sm:px-5 py-3.5 flex items-start sm:items-center gap-3 shadow-2xs">
        <div class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center flex-shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
        </div>
        <div class="text-xs text-amber-900 leading-relaxed">
            <span class="font-extrabold">Super Admin Privileges Lock:</span>
            Role utama sistem (<strong>Admin / HR</strong>) dikunci secara otomatis dengan akses penuh untuk mencegah <em>system lockout</em>, dan role inti sistem tidak dapat dihapus.
        </div>
    </div>

    <!-- Tabel Access Control Matrix -->
    <form method="POST" action="{{ route('admin.roles.matrix.update') }}" class="bg-white rounded-2xl border border-slate-200/70 shadow-xs overflow-hidden">
        @csrf
        @method('PUT')

        <div class="w-full overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/90 border-b border-slate-200/80">
                        <th class="py-4 px-5 sm:px-6 text-[11px] font-extrabold uppercase tracking-wider text-[#015987] min-w-[260px] md:sticky md:left-0 md:bg-slate-50 md:z-20 border-r border-slate-200/60">
                            Modul &amp; Hak Akses (Permissions)
                        </th>
                        @foreach($roles as $role)
                            @php
                                $isLockedAdmin = $role->is_system && $role->slug === 'admin';
                            @endphp
                            <th class="py-4 px-4 text-center min-w-[140px] align-top border-r border-slate-100 last:border-r-0">
                                <div class="flex flex-col items-center gap-1.5">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <span class="text-xs font-extrabold text-slate-800">{{ $role->name }}</span>
                                        @if($isLockedAdmin)
                                            <span title="Super Admin Privileges Lock" class="text-amber-600">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                                </svg>
                                            </span>
                                        @elseif(!$role->is_system)
                                            <button
                                                type="button"
                                                @click="openDeleteModal({
                                                    id: {{ $role->id }},
                                                    name: '{{ addslashes($role->name) }}',
                                                    users_count: {{ $role->users_count }}
                                                })"
                                                title="Hapus Role {{ $role->name }}"
                                                class="p-1 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                                            >
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        @endif
                                    </div>

                                    <div class="flex items-center gap-1.5 flex-wrap justify-center">
                                        @if($role->is_system)
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-[#015987] border border-sky-200/80">
                                                Sistem
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/80">
                                                Kustom
                                            </span>
                                        @endif
                                        <span class="text-[10px] font-medium text-slate-400">
                                            {{ $role->users_count }} akun
                                        </span>
                                    </div>
                                </div>
                            </th>
                        @endforeach
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100 text-xs">
                    @foreach($permissions as $moduleName => $modulePermissions)
                        <!-- Header Grup Modul -->
                        <tr class="bg-[#015987]/[0.04] border-y border-slate-200/70">
                            <td colspan="{{ $roles->count() + 1 }}" class="py-2.5 px-5 sm:px-6">
                                <div class="flex items-center gap-2">
                                    <span class="w-1.5 h-4 rounded-full bg-[#015987]"></span>
                                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#015987]">
                                        {{ $moduleName }}
                                    </span>
                                    <span class="text-[10px] font-semibold text-slate-400">
                                        ({{ $modulePermissions->count() }} izin)
                                    </span>
                                </div>
                            </td>
                        </tr>

                        <!-- Baris Permission -->
                        @foreach($modulePermissions as $permission)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-5 sm:px-6 md:sticky md:left-0 md:bg-white md:z-10 border-r border-slate-200/60">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-bold text-slate-800">{{ $permission->name }}</span>
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 font-mono text-[10px]">
                                            {{ $permission->slug }}
                                        </span>
                                    </div>
                                    @if($permission->description)
                                        <p class="text-[11px] text-slate-400 mt-0.5 leading-snug">
                                            {{ $permission->description }}
                                        </p>
                                    @endif
                                </td>

                                @foreach($roles as $role)
                                    @php
                                        $isLockedAdmin = $role->is_system && $role->slug === 'admin';
                                        $hasPerm = $isLockedAdmin || $role->permissions->contains('id', $permission->id);
                                    @endphp
                                    <td class="py-3.5 px-4 text-center border-r border-slate-100 last:border-r-0">
                                        <label class="inline-flex items-center justify-center w-8 h-8 rounded-lg {{ $isLockedAdmin ? 'cursor-not-allowed' : 'hover:bg-sky-50 cursor-pointer' }} transition">
                                            <input
                                                type="checkbox"
                                                @if(!$isLockedAdmin)
                                                    name="matrix[{{ $role->id }}][]"
                                                    value="{{ $permission->id }}"
                                                    @change="markDirty()"
                                                @else
                                                    disabled
                                                @endif
                                                {{ $hasPerm ? 'checked' : '' }}
                                                class="w-4 h-4 rounded border-slate-300 text-[#015987] focus:ring-[#015987]/30 {{ $isLockedAdmin ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer' }}"
                                            >
                                        </label>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Footer Aksi Simpan Matriks -->
        <div class="px-5 sm:px-6 py-4 bg-slate-50/80 border-t border-slate-200/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="text-xs">
                <span x-show="!isDirty" class="text-slate-500 font-medium">
                    Centang atau lepas centang pada matriks di atas untuk mengubah hak akses role.
                </span>
                <span x-show="isDirty" x-cloak class="text-amber-700 font-bold flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                    Ada perubahan hak akses yang belum disimpan.
                </span>
            </div>

            <button
                type="submit"
                :class="isDirty ? 'bg-[#015987] hover:bg-[#014467] ring-2 ring-[#015987]/20' : 'bg-[#015987] hover:bg-[#014467]'"
                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl text-white text-xs font-bold shadow-xs transition cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
                </svg>
                <span>Simpan Perubahan Matriks</span>
            </button>
        </div>
    </form>

    <!-- ============================================================== -->
    <!-- MODAL: + ADD NEW ROLE                                          -->
    <!-- ============================================================== -->
    <div
        x-show="activeModal === 'create'"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-6 bg-slate-900/50 backdrop-blur-xs"
        @keydown.escape.window="closeModal()"
    >
        <div
            @click.outside="closeModal()"
            class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden"
        >
            <div class="px-5 sm:px-6 py-4 bg-[#015987] text-white flex items-center justify-between">
                <div>
                    <h3 class="text-sm sm:text-base font-extrabold">Add New Role</h3>
                    <p class="text-[11px] text-sky-100 mt-0.5">Role baru akan langsung muncul sebagai kolom di Access Control Matrix.</p>
                </div>
                <button type="button" @click="closeModal()" class="text-sky-100 hover:text-white cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.roles.store') }}" class="p-5 sm:p-6 space-y-4">
                @csrf
                <input type="hidden" name="_modal" value="create">

                <div>
                    <label for="new_role_name" class="block text-xs font-bold text-slate-700 mb-1">Role Name</label>
                    <input
                        type="text"
                        id="new_role_name"
                        name="name"
                        value="{{ old('_modal') === 'create' ? old('name') : '' }}"
                        required
                        placeholder="Contoh: Staf HR Magang"
                        class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#015987]/20 focus:border-[#015987]"
                    >
                    <p class="text-[10px] text-slate-400 mt-1">Slug unik akan dibuat otomatis dari Role Name.</p>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-100">
                    <button type="button" @click="closeModal()" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#015987] hover:bg-[#014467] text-white text-xs font-bold shadow-xs transition cursor-pointer">
                        Tambah Role
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL: KONFIRMASI HAPUS ROLE KUSTOM                            -->
    <!-- ============================================================== -->
    <div
        x-show="activeModal === 'delete'"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-6 bg-slate-900/50 backdrop-blur-xs"
        @keydown.escape.window="closeModal()"
    >
        <div
            @click.outside="closeModal()"
            class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md p-6 space-y-4"
        >
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900">Hapus Role Kustom?</h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Role <strong class="text-slate-800" x-text="deleteRole.name"></strong> akan dihapus dari matriks.
                    </p>
                </div>
            </div>

            <template x-if="deleteRole.users_count > 0">
                <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold">
                    Role ini masih digunakan oleh <span x-text="deleteRole.users_count"></span> akun pengguna. Pindahkan akun tersebut ke role lain terlebih dahulu.
                </div>
            </template>

            <form method="POST" :action="deleteUrl" class="flex items-center justify-end gap-2.5 pt-2">
                @csrf
                @method('DELETE')
                <button type="button" @click="closeModal()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer">
                    Batal
                </button>
                <button
                    type="submit"
                    :disabled="deleteRole.users_count > 0"
                    :class="deleteRole.users_count > 0 ? 'opacity-50 cursor-not-allowed' : 'hover:bg-rose-700 cursor-pointer'"
                    class="px-4 py-2 rounded-xl bg-rose-600 text-white text-xs font-bold transition"
                >
                    Ya, Hapus Role
                </button>
            </form>
        </div>
    </div>

</div>

<script>
    function accessMatrixManager() {
        return {
            activeModal: '{{ old('_modal') === 'create' ? 'create' : '' }}',
            isDirty: false,
            deleteRole: {
                id: null,
                name: '',
                users_count: 0
            },
            deleteUrl: '',

            markDirty() {
                this.isDirty = true;
            },

            openCreateModal() {
                this.activeModal = 'create';
            },

            openDeleteModal(role) {
                this.deleteRole = {
                    id: role.id,
                    name: role.name,
                    users_count: role.users_count
                };
                this.deleteUrl = `/admin/roles/${role.id}`;
                this.activeModal = 'delete';
            },

            closeModal() {
                this.activeModal = '';
            }
        };
    }
</script>
@endsection
