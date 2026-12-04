<?php

namespace App\Http\Requests\Task;

use App\Models\Task;
use App\Services\TaskService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Throwable;

class StoreTaskRequest extends FormRequest
{
    private bool $normalizedFromSingleIntern = false;

    private ?string $normalizedAttachmentKey = null;

    public function authorize(): bool
    {
        return $this->user()?->can('create', Task::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('intern_user_ids') && $this->filled('intern_user_id')) {
            $this->normalizedFromSingleIntern = true;
            $this->merge([
                'intern_user_ids' => [$this->input('intern_user_id')],
            ]);
        }

        if (! $this->hasFile('attachments')) {
            if ($this->hasFile('attachment_file')) {
                $this->normalizedAttachmentKey = 'attachment_file';
                $this->files->set('attachments', [$this->file('attachment_file')]);
                $this->convertedFiles = null;
            } elseif ($this->hasFile('attachment')) {
                $this->normalizedAttachmentKey = 'attachment';
                $this->files->set('attachments', [$this->file('attachment')]);
                $this->convertedFiles = null;
            }
        }
    }

    /**
     * @return array<int, UploadedFile>
     */
    public function uploadedAttachments(): array
    {
        $files = $this->file('attachments', []);
        if ($files instanceof UploadedFile) {
            return [$files];
        }

        if (! is_array($files)) {
            return [];
        }

        return array_values(array_filter($files, static fn (mixed $f): bool => $f instanceof UploadedFile));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(TaskService $taskService): array
    {
        $maxSizeKb = (int) config('wantrace.uploads.task_attachment.max_size_kb', 2048);
        $allowedMimes = implode(',', config('wantrace.uploads.task_attachment.mimes', ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png', 'webp', 'zip', 'rar']));

        return [
            'intern_user_ids' => ['required', 'array', 'min:1'],
            'intern_user_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('users', 'id')->where(function ($query) {
                    $query->where('role', 'intern')->where('is_active', true);
                }),
            ],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:5000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:'.$allowedMimes, 'max:'.$maxSizeKb],
            'deadline_at' => [
                'required',
                'date',
                function (string $attribute, mixed $value, Closure $fail) use ($taskService) {
                    if (! is_string($value)) {
                        $fail('Format batas waktu (deadline) tidak valid.');

                        return;
                    }

                    try {
                        $deadline = Carbon::parse($value, Task::TIMEZONE);
                    } catch (Throwable) {
                        $fail('Format batas waktu (deadline) tidak valid.');

                        return;
                    }

                    if ($deadline->lte($taskService->now())) {
                        $fail('Batas waktu (deadline) wajib berada di masa depan (WIB).');
                    }
                },
            ],
            // Hardening anti-tampering: tolak eksplisit percobaan menyisipkan kolom status/audit/media lewat payload HTTP
            'attachment_media_id' => ['prohibited'],
            'status' => ['prohibited'],
            'accepted_at' => ['prohibited'],
            'accepted_by' => ['prohibited'],
            'pic_user_id' => ['prohibited'],
            'assigned_at' => ['prohibited'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            // Kompatibilitas mundur bagi caller/test yang mengirim intern_user_id tunggal
            if ($this->normalizedFromSingleIntern) {
                $firstError = $validator->errors()->first('intern_user_ids')
                    ?: $validator->errors()->first('intern_user_ids.0');
                if ($firstError !== '') {
                    $validator->errors()->add('intern_user_id', $firstError);
                }
            }

            // Kompatibilitas mundur bagi caller/test yang mengirim attachment_file / attachment tunggal
            if ($this->normalizedAttachmentKey !== null) {
                $firstFileError = $validator->errors()->first('attachments.0')
                    ?: $validator->errors()->first('attachments');
                if ($firstFileError !== '') {
                    $validator->errors()->add($this->normalizedAttachmentKey, $firstFileError);
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'intern_user_ids.required' => 'Minimal pilih 1 peserta magang penerima tugas.',
            'intern_user_ids.array' => 'Format pilihan peserta magang tidak valid.',
            'intern_user_ids.min' => 'Minimal pilih 1 peserta magang penerima tugas.',
            'intern_user_ids.*.required' => 'Peserta magang penerima tugas tidak valid.',
            'intern_user_ids.*.integer' => 'Pilihan peserta magang tidak valid.',
            'intern_user_ids.*.distinct' => 'Terdapat peserta magang yang dipilih lebih dari sekali.',
            'intern_user_ids.*.exists' => 'Peserta yang dipilih harus memiliki role peserta magang dan berstatus aktif.',
            'title.required' => 'Judul tugas wajib diisi.',
            'title.max' => 'Judul tugas maksimal 180 karakter.',
            'description.max' => 'Deskripsi tugas maksimal 5000 karakter.',
            'attachments.array' => 'Format daftar lampiran tugas tidak valid.',
            'attachments.max' => 'Jumlah lampiran tugas maksimal 5 file per tugas.',
            'attachments.*.file' => 'Lampiran tugas harus berupa berkas yang valid.',
            'attachments.*.mimes' => 'Format lampiran tugas harus berupa PDF, DOC/DOCX, XLS/XLSX, PPT/PPTX, gambar (JPG/PNG/WEBP), atau arsip (ZIP/RAR).',
            'attachments.*.max' => 'Ukuran setiap file lampiran tugas maksimal 2 MB.',
            'deadline_at.required' => 'Batas waktu pengumpulan (deadline) wajib diisi.',
            'deadline_at.date' => 'Format batas waktu pengumpulan tidak valid.',
        ];
    }
}
