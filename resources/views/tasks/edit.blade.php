@extends('layouts.app')

@section('title', 'Edit Tugas & Deadline')
@section('page-title', 'Edit Tugas & Perpanjangan Deadline')
@section('page-subtitle', 'Perubahan batas waktu (deadline) langsung menjadi acuan perhitungan indikator Overdue')

@section('content')
@php $rolePrefix = auth()->user()->role; @endphp
<div class="max-w-3xl mx-auto">
    <div class="bg-white rounded-2xl border border-slate-200/70 shadow-xs p-6 sm:p-8 space-y-6">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
            <div>
                <h2 class="text-base font-bold text-[#015987]">Perbarui Tugas / Deadline</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Peserta: <strong>{{ $task->intern?->name }}</strong> • Status saat ini: <strong>{{ $task->status->label() }}</strong>
                </p>
            </div>
            <a href="{{ route($rolePrefix . '.tasks.show', $task) }}" class="text-xs font-bold text-[#015987] hover:underline">
                &larr; Kembali ke Detail
            </a>
        </div>

        <form method="POST" action="{{ route($rolePrefix . '.tasks.update', $task) }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="title" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Judul Tugas <span class="text-rose-500">*</span>
                </label>
                <input
                    type="text"
                    id="title"
                    name="title"
                    value="{{ old('title', $task->title) }}"
                    maxlength="180"
                    required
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
                    Batas Waktu Pengumpulan Baru (Deadline WIB) <span class="text-rose-500">*</span>
                </label>
                <input
                    type="datetime-local"
                    id="deadline_at"
                    name="deadline_at"
                    min="{{ $minDeadlineWib }}"
                    value="{{ old('deadline_at', $task->deadline_at?->timezone('Asia/Jakarta')->format('Y-m-d\TH:i')) }}"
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
                    Mendukung perpanjangan di hari yang sama (hitungan menit/jam WIB) dan tidak akan menggandakan catatan logbook otomatis peserta.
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
                >{{ old('description', $task->description) }}</textarea>
                @error('description')
                    <p class="text-[11px] text-rose-600 font-semibold mt-1">{{ $message }}</p>
                @enderror
            </div>

            @php
                $currentAttachments = $task->allAttachments();
                $oldRemovedIds = collect(old('remove_attachment_ids', []))->map(fn ($id) => (string) $id)->all();
            @endphp
            <div class="space-y-3">
                <div>
                    <label for="attachments" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Tambah Lampiran Tugas / Brief <span class="text-slate-400 font-normal">(Opsional — Privat, maks. total 5 file)</span>
                    </label>
                    <div id="edit-attachments-dropzone" class="rounded-xl transition">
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
                        Maksimal total <strong>5 file</strong> (bisa tambah bertahap atau seret file ke sini) &bull; Format: PDF, DOC/DOCX, XLS/XLSX, PPT/PPTX, JPG/PNG/WEBP, ZIP/RAR &bull; Maks. <strong>2 MB per file</strong>.
                    </p>
                    <div id="edit-attachments-preview" class="hidden mt-2.5 space-y-1.5"></div>
                    <p id="edit-attachments-limit-warning" class="hidden text-[11px] text-amber-700 font-semibold mt-1"></p>
                    @error('attachments')
                        <p class="text-[11px] text-rose-600 font-semibold mt-1">{{ $message }}</p>
                    @enderror
                    @error('attachments.*')
                        <p class="text-[11px] text-rose-600 font-semibold mt-1">{{ $message }}</p>
                    @enderror
                    @error('remove_attachment_ids.*')
                        <p class="text-[11px] text-rose-600 font-semibold mt-1">{{ $message }}</p>
                    @enderror
                </div>

                @if ($currentAttachments->isNotEmpty())
                    <div class="space-y-2">
                        <p class="text-[11px] font-bold text-slate-600">
                            Lampiran Saat Ini ({{ $currentAttachments->count() }})
                        </p>
                        @foreach ($currentAttachments as $attachment)
                            <div class="flex flex-wrap items-center justify-between gap-2 p-3 rounded-xl bg-sky-50/70 border border-sky-200/70 text-[11px]">
                                <div class="text-slate-700 min-w-0 flex-1">
                                    <span class="font-bold text-[#015987] break-all">{{ $attachment->original_name }}</span>
                                    <span class="text-slate-500">({{ $attachment->formatted_size }})</span>
                                </div>
                                <div class="flex items-center gap-3 shrink-0">
                                    <a
                                        href="{{ route('media.private.show', ['mediaFile' => $attachment->id, 'download' => 1]) }}"
                                        class="font-bold text-[#015987] hover:underline"
                                    >
                                        Unduh
                                    </a>
                                    <label class="inline-flex items-center gap-1.5 text-rose-600 font-semibold cursor-pointer">
                                        <input
                                            type="checkbox"
                                            name="remove_attachment_ids[]"
                                            value="{{ $attachment->id }}"
                                            @checked(in_array((string) $attachment->id, $oldRemovedIds, true))
                                            class="remove-attachment-checkbox rounded border-rose-300 text-rose-600 focus:ring-rose-500/30 cursor-pointer"
                                        >
                                        <span>Lepas lampiran</span>
                                    </label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="pt-3 flex items-center justify-end gap-3">
                <a href="{{ route($rolePrefix . '.tasks.show', $task) }}" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#015987] hover:bg-[#014467] text-white text-xs font-bold">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        const fileInput = document.getElementById('attachments');
        const dropzone = document.getElementById('edit-attachments-dropzone');
        const previewBox = document.getElementById('edit-attachments-preview');
        const limitWarn = document.getElementById('edit-attachments-limit-warning');
        const removeCheckboxes = Array.from(document.querySelectorAll('.remove-attachment-checkbox'));
        const existingTotal = {{ $currentAttachments->count() }};
        const MAX_FILES = 5;
        if (!fileInput || !previewBox) return;

        let selectedFiles = [];

        const formatBytes = (bytes) => bytes >= 1048576
            ? (bytes / 1048576).toFixed(2) + ' MB'
            : (bytes / 1024).toFixed(1) + ' KB';

        const fileKey = (file) => `${file.name}::${file.size}::${file.lastModified}`;

        const getRemainingExisting = () => {
            const removed = removeCheckboxes.filter((cb) => cb.checked).length;
            return Math.max(0, existingTotal - removed);
        };

        const getMaxNewAllowed = () => Math.max(0, MAX_FILES - getRemainingExisting());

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

        const checkTotal = () => {
            const totalCombined = getRemainingExisting() + selectedFiles.length;
            if (totalCombined > MAX_FILES) {
                showWarning(`Total gabungan lampiran saat ini ${totalCombined} file (maksimal ${MAX_FILES} file). Hapus sebagian file baru atau centang "Lepas lampiran" pada file lama.`);
            } else {
                showWarning('');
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
                row.className = 'flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-emerald-50/60 border border-emerald-200/70 text-[11px]';

                const infoWrap = document.createElement('div');
                infoWrap.className = 'flex items-center gap-2 min-w-0 flex-1';

                const nameSpan = document.createElement('span');
                nameSpan.className = 'font-semibold text-slate-700 truncate';
                nameSpan.textContent = '+ ' + file.name;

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
                    checkTotal();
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
            const maxNewAllowed = getMaxNewAllowed();
            let overflowCount = 0;

            incoming.forEach((file) => {
                const key = fileKey(file);
                if (existingKeys.has(key)) {
                    return;
                }
                if (selectedFiles.length >= maxNewAllowed) {
                    overflowCount++;
                    return;
                }
                selectedFiles.push(file);
                existingKeys.add(key);
            });

            syncInputFiles();
            renderPreview();

            if (overflowCount > 0) {
                const remainingSlotText = maxNewAllowed === 0
                    ? 'Slot lampiran sudah penuh (5 file). Lepas lampiran lama terlebih dahulu untuk menambah file baru.'
                    : `Sisa slot lampiran maksimal ${maxNewAllowed} file baru (total maksimal ${MAX_FILES} file). ${overflowCount} file tambahan diabaikan tanpa menghapus file yang sudah dipilih.`;
                showWarning(remainingSlotText);
            } else {
                checkTotal();
            }
        };

        removeCheckboxes.forEach((cb) => cb.addEventListener('change', checkTotal));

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
    })();
</script>
@endsection
