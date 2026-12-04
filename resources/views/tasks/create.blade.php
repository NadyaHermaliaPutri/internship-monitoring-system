@extends('layouts.app')

@section('title', 'Buat Tugas Baru')
@section('page-title', 'Buat Tugas Peserta Magang')
@section('page-subtitle', 'Tugas baru otomatis tercatat pada logbook harian peserta')

@section('content')
@php $rolePrefix = auth()->user()->role; @endphp
<div class="max-w-3xl mx-auto">
    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-xs p-6 sm:p-8 space-y-6">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
            <div>
                <h2 class="text-base font-bold text-[#015987]">Formulir Penugasan Baru</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Pilih peserta magang aktif dan tentukan batas waktu pengumpulan (WIB).
                </p>
            </div>
            <a href="{{ route($rolePrefix . '.tasks.index') }}" class="text-xs font-bold text-[#015987] hover:underline">
                &larr; Kembali ke Daftar Tugas
            </a>
        </div>

        @if ($internOptions->isEmpty())
            <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs">
                Saat ini belum ada peserta magang aktif yang tersedia untuk diberikan tugas.
            </div>
        @else
            <form method="POST" action="{{ route($rolePrefix . '.tasks.store') }}" enctype="multipart/form-data" class="space-y-5">
                @csrf

                @php
                    $oldInternIds = collect(old('intern_user_ids', old('intern_user_id') ? [old('intern_user_id')] : []))
                        ->map(fn ($id) => (string) $id)
                        ->all();
                    $hasInternError = $errors->has('intern_user_ids') || $errors->has('intern_user_ids.*');
                @endphp
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="block text-xs font-bold text-slate-700">
                            Peserta Magang Penerima <span class="text-rose-500">*</span>
                            <span class="font-normal text-slate-400">(bisa pilih lebih dari 1)</span>
                        </label>
                        <div class="flex flex-wrap items-center gap-2">
                            <span id="selected-intern-count" class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-sky-50 text-[#015987] border border-sky-200">
                                {{ count($oldInternIds) }} peserta dipilih
                            </span>
                            <button
                                type="button"
                                id="select-all-interns-btn"
                                class="px-2.5 py-1 rounded-lg border border-sky-200 bg-sky-50 text-[#015987] hover:bg-sky-100 text-[11px] font-semibold transition cursor-pointer"
                            >
                                Pilih Semua
                            </button>
                            <button
                                type="button"
                                id="clear-all-interns-btn"
                                class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-100 text-[11px] font-semibold transition cursor-pointer"
                            >
                                Bersihkan Pilihan
                            </button>
                        </div>
                    </div>

                    <div class="relative">
                        <input
                            type="text"
                            id="intern-search-input"
                            placeholder="Cari nama, email, atau institusi peserta..."
                            class="w-full pl-8 pr-3 py-2 text-xs rounded-xl border border-slate-200 bg-white text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-[#015987]"
                        >
                        <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>

                    <div
                        id="intern-checkbox-list"
                        class="max-h-56 overflow-y-auto divide-y divide-slate-100 rounded-xl border {{ $hasInternError ? 'border-rose-400 bg-rose-50/30' : 'border-slate-200 bg-slate-50/40' }}"
                    >
                        @foreach ($internOptions as $internOption)
                            @php
                                $searchHaystack = strtolower(trim($internOption->name.' '.$internOption->email.' '.($internOption->institution ?? '')));
                                $isChecked = in_array((string) $internOption->id, $oldInternIds, true);
                            @endphp
                            <label
                                data-intern-item
                                data-search="{{ $searchHaystack }}"
                                class="flex items-start gap-3 px-3.5 py-2.5 hover:bg-sky-50/60 transition cursor-pointer"
                            >
                                <input
                                    type="checkbox"
                                    name="intern_user_ids[]"
                                    value="{{ $internOption->id }}"
                                    @checked($isChecked)
                                    class="intern-checkbox mt-0.5 rounded border-slate-300 text-[#015987] focus:ring-[#015987]/30 cursor-pointer"
                                >
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-bold text-slate-800 truncate">{{ $internOption->name }}</p>
                                    <p class="text-[11px] text-slate-500 truncate">
                                        {{ $internOption->email }}
                                        @if (filled($internOption->institution))
                                            &bull; <span class="text-slate-600 font-medium">{{ $internOption->institution }}</span>
                                        @endif
                                    </p>
                                </div>
                            </label>
                        @endforeach
                        <p id="intern-search-empty" class="hidden px-4 py-6 text-center text-xs text-slate-400">
                            Tidak ada peserta yang cocok dengan pencarian.
                        </p>
                    </div>

                    @error('intern_user_ids')
                        <p class="text-[11px] text-rose-600 font-semibold mt-1">{{ $message }}</p>
                    @enderror
                    @error('intern_user_ids.*')
                        <p class="text-[11px] text-rose-600 font-semibold mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="title" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Judul Tugas <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="title"
                        name="title"
                        value="{{ old('title') }}"
                        maxlength="180"
                        required
                        placeholder="Ringkasan nama tugas"
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border @error('title') border-rose-400 bg-rose-50/40 @else border-slate-200 bg-slate-50/60 @enderror text-slate-800"
                    >
                    @error('title')
                        <p class="text-[11px] text-rose-600 font-semibold mt-1">{{ $message }}</p>
                    @enderror
                </div>

                @php
                    $nowWib = \Illuminate\Support\Carbon::now(\App\Models\Task::TIMEZONE);
                    $minDeadlineWib = $nowWib->format('Y-m-d\TH:i');
                    $preset3h = $nowWib->copy()->addHours(3)->format('Y-m-d\TH:i');
                    $preset6h = $nowWib->copy()->addHours(6)->format('Y-m-d\TH:i');
                    $presetTomorrow = $nowWib->copy()->addDay()->setTime(17, 0)->format('Y-m-d\TH:i');
                @endphp
                <div>
                    <label for="deadline_at" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Batas Waktu Pengumpulan (WIB) <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="datetime-local"
                        id="deadline_at"
                        name="deadline_at"
                        min="{{ $minDeadlineWib }}"
                        value="{{ old('deadline_at', $defaultDeadline) }}"
                        required
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border @error('deadline_at') border-rose-400 bg-rose-50/40 @else border-slate-200 bg-slate-50/60 @enderror text-slate-800"
                    >
                    <div class="mt-2 flex flex-wrap items-center gap-1.5">
                        <span class="text-[11px] text-slate-400">Pilih cepat:</span>
                        <button type="button" onclick="document.getElementById('deadline_at').value='{{ $preset3h }}'" class="px-2.5 py-1 rounded-lg border border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100 text-[11px] font-semibold transition cursor-pointer">
                            +3 Jam (Urgent)
                        </button>
                        <button type="button" onclick="document.getElementById('deadline_at').value='{{ $preset6h }}'" class="px-2.5 py-1 rounded-lg border border-sky-200 bg-sky-50 text-[#015987] hover:bg-sky-100 text-[11px] font-semibold transition cursor-pointer">
                            +6 Jam
                        </button>
                        <button type="button" onclick="document.getElementById('deadline_at').value='{{ $presetTomorrow }}'" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-100 text-[11px] font-semibold transition cursor-pointer">
                            Besok 17:00
                        </button>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1">
                        Mendukung tugas <em>urgent</em> di hari yang sama (hitungan menit/jam) selama lebih besar dari waktu sekarang (WIB).
                    </p>
                    @error('deadline_at')
                        <p class="text-[11px] text-rose-600 font-semibold mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="description" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Deskripsi &amp; Spesifikasi Tugas <span class="text-slate-400 font-normal">(Opsional)</span>
                    </label>
                    <textarea
                        id="description"
                        name="description"
                        rows="5"
                        placeholder="Uraikan spesifikasi pekerjaan dan hasil yang perlu dikumpulkan peserta (opsional)..."
                        class="w-full px-3.5 py-2.5 text-xs rounded-xl border @error('description') border-rose-400 bg-rose-50/40 @else border-slate-200 bg-slate-50/60 @enderror text-slate-800"
                    >{{ old('description') }}</textarea>
                    @error('description')
                        <p class="text-[11px] text-rose-600 font-semibold mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="attachments" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Lampiran Tugas / Brief <span class="text-slate-400 font-normal">(Opsional — bisa lebih dari 1 file)</span>
                    </label>
                    <div id="attachments-dropzone" class="rounded-xl transition">
                        <input
                            type="file"
                            id="attachments"
                            name="attachments[]"
                            multiple
                            accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.webp,.zip,.rar"
                            class="w-full px-3 py-2 text-xs rounded-xl border @if($errors->has('attachments') || $errors->has('attachments.*')) border-rose-400 bg-rose-50/40 @else border-slate-200 bg-slate-50/60 @endif text-slate-700 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#015987] file:text-white hover:file:bg-[#014467] file:cursor-pointer transition"
                        >
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1">
                        Maksimal <strong>5 file</strong> (bisa tambah bertahap atau seret file ke sini) &bull; Format: PDF, DOC/DOCX, XLS/XLSX, PPT/PPTX, JPG/PNG/WEBP, ZIP/RAR &bull; Maksimal <strong>2 MB per file</strong>.
                    </p>
                    <div id="attachments-preview" class="hidden mt-2.5 space-y-1.5"></div>
                    <p id="attachments-limit-warning" class="hidden text-[11px] text-amber-700 font-semibold mt-1"></p>
                    @error('attachments')
                        <p class="text-[11px] text-rose-600 font-semibold mt-1">{{ $message }}</p>
                    @enderror
                    @error('attachments.*')
                        <p class="text-[11px] text-rose-600 font-semibold mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-3 flex items-center justify-end gap-3">
                    <a href="{{ route($rolePrefix . '.tasks.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                        Batal
                    </a>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#015987] hover:bg-[#014467] text-white text-xs font-bold">
                        Simpan & Tugaskan
                    </button>
                </div>
            </form>
        @endif
    </div>
</div>

<script>
    (function () {
        const list = document.getElementById('intern-checkbox-list');
        if (!list) return;

        const searchInput = document.getElementById('intern-search-input');
        const emptyState = document.getElementById('intern-search-empty');
        const countBadge = document.getElementById('selected-intern-count');
        const selectAllBtn = document.getElementById('select-all-interns-btn');
        const clearAllBtn = document.getElementById('clear-all-interns-btn');
        const items = Array.from(list.querySelectorAll('[data-intern-item]'));
        const checkboxes = Array.from(list.querySelectorAll('.intern-checkbox'));

        const updateCount = () => {
            const checkedCount = checkboxes.filter((cb) => cb.checked).length;
            if (countBadge) {
                countBadge.textContent = checkedCount + ' peserta dipilih';
            }
        };

        checkboxes.forEach((cb) => cb.addEventListener('change', updateCount));

        selectAllBtn?.addEventListener('click', () => {
            items.forEach((item) => {
                if (!item.classList.contains('hidden')) {
                    const cb = item.querySelector('.intern-checkbox');
                    if (cb) cb.checked = true;
                }
            });
            updateCount();
        });

        clearAllBtn?.addEventListener('click', () => {
            checkboxes.forEach((cb) => {
                cb.checked = false;
            });
            updateCount();
        });

        searchInput?.addEventListener('input', () => {
            const keyword = searchInput.value.trim().toLowerCase();
            let visibleCount = 0;

            items.forEach((item) => {
                const haystack = item.dataset.search || '';
                const matched = keyword === '' || haystack.includes(keyword);
                item.classList.toggle('hidden', !matched);
                if (matched) visibleCount++;
            });

            emptyState?.classList.toggle('hidden', visibleCount > 0);
        });

        updateCount();

        // Akumulasi multi-lampiran menggunakan DataTransfer (tambah bertahap, anti-duplikat, hapus per file)
        const fileInput = document.getElementById('attachments');
        const dropzone = document.getElementById('attachments-dropzone');
        const previewBox = document.getElementById('attachments-preview');
        const limitWarn = document.getElementById('attachments-limit-warning');
        if (fileInput && previewBox) {
            const MAX_FILES = 5;
            let selectedFiles = [];

            const formatBytes = (bytes) => bytes >= 1048576
                ? (bytes / 1048576).toFixed(2) + ' MB'
                : (bytes / 1024).toFixed(1) + ' KB';

            const fileKey = (file) => `${file.name}::${file.size}::${file.lastModified}`;

            const showWarning = (message) => {
                if (!limitWarn) return;
                if (message) {
                    limitWarn.textContent = message;
                    limitWarn.classList.remove('hidden');
                } else {
                    limitWarn.textContent = '';
                    limitWarn.classList.add('hidden');
                }
            };

            const syncInputFiles = () => {
                if (typeof DataTransfer === 'undefined') return;
                const dt = new DataTransfer();
                selectedFiles.forEach((file) => dt.items.add(file));
                fileInput.files = dt.files;
                if (selectedFiles.length === 0) {
                    fileInput.value = '';
                }
            };

            const renderPreview = () => {
                previewBox.innerHTML = '';

                if (selectedFiles.length === 0) {
                    previewBox.classList.add('hidden');
                    return;
                }

                previewBox.classList.remove('hidden');
                selectedFiles.forEach((file, index) => {
                    const row = document.createElement('div');
                    row.className = 'flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-sky-50/60 border border-sky-200/70 text-[11px]';

                    const infoWrap = document.createElement('div');
                    infoWrap.className = 'flex items-center gap-2 min-w-0 flex-1';

                    const nameSpan = document.createElement('span');
                    nameSpan.className = 'font-semibold text-slate-700 truncate';
                    nameSpan.textContent = file.name;

                    const sizeSpan = document.createElement('span');
                    sizeSpan.className = 'text-slate-500 shrink-0';
                    sizeSpan.textContent = '(' + formatBytes(file.size) + ')';

                    infoWrap.appendChild(nameSpan);
                    infoWrap.appendChild(sizeSpan);

                    const removeBtn = document.createElement('button');
                    removeBtn.type = 'button';
                    removeBtn.setAttribute('aria-label', 'Hapus ' + file.name);
                    removeBtn.title = 'Hapus file';
                    removeBtn.className = 'inline-flex items-center justify-center w-5 h-5 rounded-md text-rose-600 hover:bg-rose-100 font-bold text-xs shrink-0 transition cursor-pointer';
                    removeBtn.textContent = '×';
                    removeBtn.addEventListener('click', () => {
                        selectedFiles.splice(index, 1);
                        syncInputFiles();
                        showWarning('');
                        renderPreview();
                    });

                    row.appendChild(infoWrap);
                    row.appendChild(removeBtn);
                    previewBox.appendChild(row);
                });
            };

            const addFiles = (incomingList) => {
                const incoming = Array.from(incomingList || []);
                if (incoming.length === 0) {
                    syncInputFiles();
                    return;
                }

                const existingKeys = new Set(selectedFiles.map(fileKey));
                let overflowCount = 0;

                incoming.forEach((file) => {
                    const key = fileKey(file);
                    if (existingKeys.has(key)) {
                        return;
                    }
                    if (selectedFiles.length >= MAX_FILES) {
                        overflowCount++;
                        return;
                    }
                    selectedFiles.push(file);
                    existingKeys.add(key);
                });

                syncInputFiles();
                renderPreview();

                if (overflowCount > 0) {
                    showWarning(`Maksimal ${MAX_FILES} file lampiran per tugas. ${overflowCount} file tambahan diabaikan tanpa menghapus file yang sudah dipilih.`);
                } else {
                    showWarning('');
                }
            };

            fileInput.addEventListener('change', () => {
                addFiles(fileInput.files);
            });

            if (dropzone) {
                ['dragenter', 'dragover'].forEach((evtName) => {
                    dropzone.addEventListener(evtName, (e) => {
                        e.preventDefault();
                        dropzone.classList.add('ring-2', 'ring-sky-400/60', 'bg-sky-50/40');
                    });
                });

                ['dragleave', 'drop'].forEach((evtName) => {
                    dropzone.addEventListener(evtName, (e) => {
                        e.preventDefault();
                        dropzone.classList.remove('ring-2', 'ring-sky-400/60', 'bg-sky-50/40');
                    });
                });

                dropzone.addEventListener('drop', (e) => {
                    if (e.dataTransfer?.files?.length) {
                        addFiles(e.dataTransfer.files);
                    }
                });
            }
        }
    })();
</script>
@endsection
