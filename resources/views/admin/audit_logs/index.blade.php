@extends('layouts.app')

@section('title', 'Audit Log Sistem')

@section('page-title', 'Audit Log Sistem')
@section('page-subtitle', 'PT WAN Teknologi Internasional — Rekaman Jejak Aktivitas Append-Only')

@section('custom-header-right')
    <!-- Widget Tanggal -->
    <div class="flex items-center gap-2 text-xs font-medium text-slate-600 bg-white px-3.5 py-2.5 rounded-xl border border-slate-200/80 shadow-xs">
        <svg class="w-3.5 h-3.5 text-[#015987]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
        </svg>
        <span>{{ \Carbon\Carbon::now('Asia/Jakarta')->locale('id')->translatedFormat('l, j F Y') }}</span>
    </div>

    <!-- Form Pencarian Cepat -->
    <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="relative hidden sm:block">
        <input
            type="text"
            name="search"
            value="{{ request('search') }}"
            placeholder="Cari aksi, entitas, atau aktor..."
            class="w-64 pl-9 pr-3.5 py-2.5 text-xs bg-white border border-slate-200/80 rounded-xl text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#015987]/20 focus:border-[#015987] shadow-xs transition"
        >
        <svg class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
        </svg>
    </form>
@endsection

@section('content')
<div x-data="auditLogModalApp()" x-cloak class="space-y-6">

    <!-- ================================================================= -->
    <!-- 1. KARTU RINGKASAN AUDIT LOG                                      -->
    <!-- ================================================================= -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        <!-- Total Rekaman Log -->
        <div class="bg-white rounded-2xl p-5 flex flex-col justify-between min-h-[132px] border border-slate-200/80 shadow-xs">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-700">Total Rekaman Log</span>
                <div class="w-8 h-8 rounded-full bg-sky-50 text-[#015987] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
            </div>
            <div>
                <div class="flex items-baseline gap-1.5 mt-2">
                    <span class="text-xl sm:text-2xl lg:text-3xl font-extrabold text-slate-900 truncate">{{ number_format($stats['total_logs']) }}</span>
                    <span class="text-xs text-slate-400 font-medium">Aktivitas</span>
                </div>
                <div class="flex items-center gap-1.5 mt-2 text-[11px] text-[#015987] font-medium">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#015987]"></span>
                    <span>Seluruh riwayat tercatat</span>
                </div>
            </div>
        </div>

        <!-- Aktivitas Hari Ini -->
        <div class="bg-white rounded-2xl p-5 flex flex-col justify-between min-h-[132px] border border-slate-200/80 shadow-xs">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-700">Aktivitas Hari Ini</span>
                <div class="w-8 h-8 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div>
                <div class="flex items-baseline gap-1.5 mt-2">
                    <span class="text-xl sm:text-2xl lg:text-3xl font-extrabold text-slate-900 truncate">{{ number_format($stats['today_logs']) }}</span>
                    <span class="text-xs text-slate-400 font-medium">Log</span>
                </div>
                <div class="flex items-center gap-1.5 mt-2 text-[11px] text-emerald-600 font-medium">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    <span>Zona waktu WIB</span>
                </div>
            </div>
        </div>

        <!-- Aktor Terlibat -->
        <div class="bg-white rounded-2xl p-5 flex flex-col justify-between min-h-[132px] border border-slate-200/80 shadow-xs">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-700">Aktor Terlibat</span>
                <div class="w-8 h-8 rounded-full bg-purple-50 text-purple-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
            </div>
            <div>
                <div class="flex items-baseline gap-1.5 mt-2">
                    <span class="text-xl sm:text-2xl lg:text-3xl font-extrabold text-slate-900 truncate">{{ number_format($stats['unique_actors']) }}</span>
                    <span class="text-xs text-slate-400 font-medium">Pengguna</span>
                </div>
                <div class="flex items-center gap-1.5 mt-2 text-[11px] text-purple-600 font-medium">
                    <span class="w-1.5 h-1.5 rounded-full bg-purple-500"></span>
                    <span>Pelaku aksi terautentikasi</span>
                </div>
            </div>
        </div>

        <!-- Kebijakan Integritas -->
        <div class="bg-white rounded-2xl p-5 flex flex-col justify-between min-h-[132px] border border-slate-200/80 shadow-xs">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-700">Integritas Data</span>
                <div class="w-8 h-8 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </div>
            </div>
            <div>
                <div class="flex items-baseline gap-1.5 mt-2">
                    <span class="text-lg sm:text-xl font-extrabold text-slate-900 truncate">Append-Only</span>
                </div>
                <div class="flex items-center gap-1.5 mt-2 text-[11px] text-amber-700 font-medium">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                    <span>Log tidak dapat diubah/dihapus</span>
                </div>
            </div>
        </div>
    </div>

    <!-- ================================================================= -->
    <!-- 2. PANEL TABEL AUDIT LOG & FILTER PENCARIAN                       -->
    <!-- ================================================================= -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <!-- Toolbar Filter & Pencarian -->
        <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-800">Riwayat Jejak Audit</h2>
                <p class="text-xs text-slate-500 mt-0.5">Menampilkan {{ $auditLogs->total() }} rekaman aktivitas sistem secara kronologis.</p>
            </div>

            <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="flex items-center gap-2 w-full sm:w-auto">
                <div class="relative flex-1 sm:w-72">
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari aksi, entitas, atau nama aktor..."
                        class="w-full pl-9 pr-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl text-slate-700 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#015987]/20 focus:border-[#015987] transition"
                    >
                    <svg class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <button
                    type="submit"
                    class="px-3.5 py-2 text-xs font-semibold text-white bg-[#015987] hover:bg-[#014467] rounded-xl transition shadow-xs cursor-pointer"
                >
                    Cari
                </button>
                @if(request('search'))
                    <a
                        href="{{ route('admin.audit-logs.index') }}"
                        class="px-3 py-2 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition"
                    >
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <!-- Tabel Data -->
        <div class="w-full overflow-x-auto">
            <table class="w-full min-w-[840px] text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3.5 px-5">Waktu (WIB)</th>
                        <th class="py-3.5 px-4">Aktor / Pelaku</th>
                        <th class="py-3.5 px-4">Aksi / Aktivitas</th>
                        <th class="py-3.5 px-4">Objek (Entity)</th>
                        <th class="py-3.5 px-5 text-right">Detail Perubahan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs text-slate-700">
                    @forelse($auditLogs as $log)
                        @php
                            $actorName = $log->actor?->name ?? 'Sistem / Otomatis';
                            $actorRole = $log->actor?->role;
                            $roleBadgeClass = match ($actorRole) {
                                'admin'  => 'bg-sky-50 text-[#015987] border-sky-200',
                                'pic'    => 'bg-purple-50 text-purple-700 border-purple-200',
                                'intern' => 'bg-teal-50 text-teal-700 border-teal-200',
                                default  => 'bg-slate-100 text-slate-600 border-slate-200',
                            };
                            $roleLabel = match ($actorRole) {
                                'admin'  => 'Admin HR',
                                'pic'    => 'PIC',
                                'intern' => 'Intern',
                                default  => 'Sistem',
                            };
                            $createdWib = $log->created_at
                                ? $log->created_at->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i:s')
                                : '-';
                            $payload = [
                                'id'         => $log->id,
                                'action'     => $log->action,
                                'entity'     => $log->entity_type . ($log->entity_id ? ' #' . $log->entity_id : ''),
                                'actor'      => $actorName . ($actorRole ? ' (' . $roleLabel . ')' : ''),
                                'created_at' => $createdWib . ' WIB',
                                'old_values' => $log->old_values,
                                'new_values' => $log->new_values,
                            ];
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3.5 px-5 whitespace-nowrap font-medium text-slate-700">
                                {{ $createdWib }} <span class="text-[10px] text-slate-400">WIB</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-slate-800">{{ $actorName }}</span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $roleBadgeClass }}">
                                        {{ $roleLabel }}
                                    </span>
                                </div>
                                @if($log->actor?->email)
                                    <div class="text-[11px] text-slate-400 mt-0.5">{{ $log->actor->email }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200/80 font-mono">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="font-semibold text-slate-800">{{ $log->entity_type }}</span>
                                @if($log->entity_id)
                                    <span class="text-slate-400 font-mono ml-1">#{{ $log->entity_id }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                <button
                                    type="button"
                                    @click='openDetail(@json($payload))'
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[11px] font-semibold text-[#015987] bg-sky-50 hover:bg-[#015987] hover:text-white border border-sky-200/80 rounded-lg transition cursor-pointer"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    Lihat Detail Perubahan
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 px-5 text-center">
                                <div class="flex flex-col items-center justify-center text-slate-400">
                                    <svg class="w-10 h-10 mb-2 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                    <p class="text-sm font-semibold text-slate-600">Belum ada rekaman audit log</p>
                                    <p class="text-xs text-slate-400 mt-1">Aktivitas pengelolaan akun dan profil akan tercatat secara otomatis di sini.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($auditLogs->total() > 0)
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/40 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <p class="text-xs text-slate-500">
                    Menampilkan <span class="font-semibold text-slate-700">{{ $auditLogs->firstItem() }}</span>–<span class="font-semibold text-slate-700">{{ $auditLogs->lastItem() }}</span> dari <span class="font-semibold text-slate-700">{{ $auditLogs->total() }}</span> rekaman
                </p>
                @if($auditLogs->hasPages())
                    <div>
                        {{ $auditLogs->links() }}
                    </div>
                @endif
            </div>
        @endif
    </div>

    <!-- ================================================================= -->
    <!-- 3. MODAL DETAIL PERUBAHAN (OLD_VALUES vs NEW_VALUES)              -->
    <!-- ================================================================= -->
    <div
        x-show="isModalOpen"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @keydown.escape.window="closeDetail()"
        class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/50 backdrop-blur-xs"
        style="display: none;"
    >
        <div
            @click.outside="closeDetail()"
            class="bg-white rounded-2xl shadow-2xl border border-slate-200/80 w-full max-w-3xl max-h-[90vh] overflow-y-auto"
        >
            <!-- Modal Header -->
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between sticky top-0 bg-white z-10">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Detail Perubahan Audit Log</h3>
                    <p class="text-xs text-slate-500 mt-0.5" x-text="selectedLog ? (selectedLog.action + ' • ' + selectedLog.entity) : ''"></p>
                </div>
                <button
                    type="button"
                    @click="closeDetail()"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition cursor-pointer"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="p-6 space-y-5" x-if="selectedLog">
                <!-- Metadata Log -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-slate-50 rounded-xl p-4 border border-slate-200/70 text-xs">
                    <div>
                        <span class="text-slate-400 block">Aktor / Pelaku</span>
                        <span class="font-semibold text-slate-800" x-text="selectedLog.actor"></span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Waktu Kejadian</span>
                        <span class="font-semibold text-slate-800" x-text="selectedLog.created_at"></span>
                    </div>
                </div>

                <!-- Perbandingan Data Lama vs Data Baru -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Nilai Lama (old_values) -->
                    <div class="border border-rose-200/80 rounded-xl overflow-hidden bg-rose-50/30">
                        <div class="px-4 py-2.5 bg-rose-50 border-b border-rose-200/80 flex items-center justify-between">
                            <span class="text-xs font-bold text-rose-700">Nilai Sebelumnya (old_values)</span>
                        </div>
                        <div class="p-4">
                            <template x-if="selectedLog.old_values && Object.keys(selectedLog.old_values).length > 0">
                                <pre class="text-[11px] font-mono text-slate-700 whitespace-pre-wrap break-words overflow-x-auto leading-relaxed" x-text="formatJson(selectedLog.old_values)"></pre>
                            </template>
                            <template x-if="!selectedLog.old_values || Object.keys(selectedLog.old_values).length === 0">
                                <p class="text-xs italic text-slate-400">Tidak ada data sebelumnya (rekaman baru / null).</p>
                            </template>
                        </div>
                    </div>

                    <!-- Nilai Baru (new_values) -->
                    <div class="border border-emerald-200/80 rounded-xl overflow-hidden bg-emerald-50/30">
                        <div class="px-4 py-2.5 bg-emerald-50 border-b border-emerald-200/80 flex items-center justify-between">
                            <span class="text-xs font-bold text-emerald-700">Nilai Baru (new_values)</span>
                        </div>
                        <div class="p-4">
                            <template x-if="selectedLog.new_values && Object.keys(selectedLog.new_values).length > 0">
                                <pre class="text-[11px] font-mono text-slate-700 whitespace-pre-wrap break-words overflow-x-auto leading-relaxed" x-text="formatJson(selectedLog.new_values)"></pre>
                            </template>
                            <template x-if="!selectedLog.new_values || Object.keys(selectedLog.new_values).length === 0">
                                <p class="text-xs italic text-slate-400">Tidak ada data baru (null).</p>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="px-6 py-3.5 border-t border-slate-100 bg-slate-50/60 flex justify-end">
                <button
                    type="button"
                    @click="closeDetail()"
                    class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-100 rounded-xl transition cursor-pointer"
                >
                    Tutup
                </button>
            </div>
        </div>
    </div>

</div>

@push('scripts')
<script>
    function auditLogModalApp() {
        return {
            isModalOpen: false,
            selectedLog: null,
            openDetail(payload) {
                this.selectedLog = payload;
                this.isModalOpen = true;
            },
            closeDetail() {
                this.isModalOpen = false;
                this.selectedLog = null;
            },
            formatJson(obj) {
                return JSON.stringify(obj, null, 2);
            }
        };
    }
</script>
@endpush
@endsection
