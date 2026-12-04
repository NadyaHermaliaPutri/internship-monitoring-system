<?php

namespace App\Http\Controllers;

use App\Enums\TaskReviewDecision;
use App\Http\Requests\Task\StoreTaskReviewRequest;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskService;
use Illuminate\Http\RedirectResponse;

class TaskReviewController extends Controller
{
    public function __construct(
        private readonly TaskService $taskService
    ) {}

    /**
     * Menyimpan hasil peninjauan (review) PIC terhadap pengumpulan terbaru tugas peserta.
     */
    public function store(StoreTaskReviewRequest $request, Task $task): RedirectResponse
    {
        /** @var User $pic */
        $pic = $request->user();

        $validated = $request->validated();

        $review = $this->taskService->reviewTask(
            task: $task,
            pic: $pic,
            data: $validated
        );

        if ($review->decision === TaskReviewDecision::Accepted) {
            $message = 'Tugas berhasil diterima (Accepted) dan dinyatakan selesai.';
        } elseif (! empty($validated['revision_deadline_at'])) {
            $newDeadline = $task->fresh()->deadline_at?->timezone(Task::TIMEZONE)->translatedFormat('d M Y, H:i');
            $message = "Permintaan revisi beserta catatan feedback berhasil dikirim dan deadline revisi diperpanjang hingga {$newDeadline} WIB.";
        } else {
            $message = 'Permintaan revisi beserta catatan feedback berhasil dikirim kepada peserta.';
        }

        return redirect()
            ->route($pic->role.'.tasks.show', $task)
            ->with('success_title', 'Review Berhasil Disimpan')
            ->with('status', $message);
    }
}
