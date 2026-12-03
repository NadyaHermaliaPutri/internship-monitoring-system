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

class UpdateTaskRequest extends FormRequest
{
    private ?string $normalizedAttachmentKey = null;

    public function authorize(): bool
    {
        /** @var Task|null $task */
        $task = $this->route('task');

        return $task && ($this->user()?->can('update', $task) ?? false);
    }

    protected function prepareForValidation(): void
    {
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

    public function isLegacySingleAttachment(): bool
    {
        return $this->normalizedAttachmentKey !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(TaskService $taskService): array
    {
        $maxSizeKb = (int) config('wantrace.uploads.task_attachment.max_size_kb', 2048);
        $allowedMimes = implode(',', config('wantrace.uploads.task_attachment.mimes', ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png', 'webp', 'zip', 'rar']));

        /** @var Task|null $task */
        $task = $this->route('task');
        $existingAttachmentIds = $task instanceof Task
            ? $task->allAttachments()->pluck('id')->all()
            : [];

        return [
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:5000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:'.$allowedMimes, 'max:'.$maxSizeKb],
            'remove_attachment_ids' => ['nullable', 'array'],
            'remove_attachment_ids.*' => ['integer', Rule::in($existingAttachmentIds)],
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
            // Hardening anti-tampering: PIC tidak boleh memanipulasi status, pemilik peserta, media, atau metadata accepted lewat endpoint update
            'attachment_media_id' => ['prohibited'],
            'status' => ['prohibited'],
            'accepted_at' => ['prohibited'],
            'accepted_by' => ['prohibited'],
            'pic_user_id' => ['prohibited'],
            'intern_user_id' => ['prohibited'],
            'assigned_at' => ['prohibited'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->normalizedAttachmentKey !== null) {
                $firstFileError = $validator->errors()->first('attachments.0')
                    ?: $validator->errors()->first('attachments');
                if ($firstFileError !== '') {
                    $validator->errors()->add($this->normalizedAttachmentKey, $firstFileError);
                }
            }

            /** @var Task|null $task */
            $task = $this->route('task');
            if ($task instanceof Task) {
                $existingIds = $task->allAttachments()->pluck('id')->all();
                $removeIds = array_map('intval', (array) $this->input('remove_attachment_ids', []));
                $remainingCount = count(array_diff($existingIds, $removeIds));
                $newCount = count($this->uploadedAttachments());

                if (($remainingCount + $newCount) > 5) {
                    $validator->errors()->add('attachments', 'Total lampiran pada satu tugas maksimal 5 file.');
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge((new StoreTaskRequest)->messages(), [
            'remove_attachment_ids.*.in' => 'Lampiran yang dipilih untuk dilepas tidak valid untuk tugas ini.',
        ]);
    }
}
