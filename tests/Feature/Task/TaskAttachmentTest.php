<?php

namespace Tests\Feature\Task;

use App\Enums\TaskStatus;
use App\Models\Logbook;
use App\Models\MediaFile;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TaskAttachmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::create(2026, 11, 26, 9, 0, 0, 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_pic_can_create_task_with_or_without_attachment_stored_on_local_private_disk(): void
    {
        Storage::fake('local_private');
        Storage::fake('public');

        $pic = User::factory()->create(['role' => 'pic', 'is_active' => true]);
        $intern = User::factory()->create(['role' => 'intern', 'is_active' => true]);

        // 1. Membuat tugas DENGAN lampiran PDF
        $file = UploadedFile::fake()->create('Brief-Modul-3.pdf', 512, 'application/pdf');

        $responseWithFile = $this->actingAs($pic)->post(route('pic.tasks.store'), [
            'intern_user_id' => $intern->id,
            'title' => 'Implementasi Fitur Lampiran Tugas',
            'description' => 'Pelajari dokumen brief terlampir dan implementasikan sesuai spesifikasi.',
            'deadline_at' => '2026-11-29 17:00',
            'attachment_file' => $file,
        ]);

        $taskWithFile = Task::query()->where('title', 'Implementasi Fitur Lampiran Tugas')->firstOrFail();
        $responseWithFile->assertRedirect(route('pic.tasks.show', $taskWithFile));

        $this->assertNotNull($taskWithFile->attachment_media_id);

        $media = MediaFile::findOrFail($taskWithFile->attachment_media_id);
        $this->assertSame($pic->id, $media->owner_user_id);
        $this->assertSame('task_attachment', $media->category);
        $this->assertSame('local_private', $media->disk);
        $this->assertSame('Brief-Modul-3.pdf', $media->original_name);
        $this->assertStringStartsWith('tugas-lampiran/', $media->file_path);

        Storage::disk('local_private')->assertExists($media->file_path);
        Storage::disk('public')->assertMissing($media->file_path);
        $this->assertDatabaseHas('logbooks', ['task_id' => $taskWithFile->id]);

        // 2. Membuat tugas TANPA lampiran (opsional)
        $responseWithoutFile = $this->actingAs($pic)->post(route('pic.tasks.store'), [
            'intern_user_id' => $intern->id,
            'title' => 'Review Kode Harian',
            'description' => 'Lakukan review kode pada branch fitur dan catat temuan penting.',
            'deadline_at' => '2026-11-29 17:00',
        ]);

        $taskWithoutFile = Task::query()->where('title', 'Review Kode Harian')->firstOrFail();
        $responseWithoutFile->assertRedirect(route('pic.tasks.show', $taskWithoutFile));
        $this->assertNull($taskWithoutFile->attachment_media_id);
    }

    public function test_invalid_mime_type_or_oversized_attachment_is_rejected_with_422(): void
    {
        Storage::fake('local_private');

        $pic = User::factory()->create(['role' => 'pic', 'is_active' => true]);
        $intern = User::factory()->create(['role' => 'intern', 'is_active' => true]);

        // 1. Format berbahaya / tidak diizinkan (.php / .exe)
        $this->actingAs($pic)
            ->postJson(route('pic.tasks.store'), [
                'intern_user_id' => $intern->id,
                'title' => 'Tugas Dengan File Terlarang',
                'description' => 'Mencoba mengunggah file executable atau script php.',
                'deadline_at' => '2026-11-29 17:00',
                'attachment_file' => UploadedFile::fake()->create('exploit.php', 50, 'application/x-httpd-php'),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('attachment_file');

        // 2. Ukuran melebihi batas maksimal 2 MB (2048 KB), misal 2.5 MB (2560 KB)
        $this->actingAs($pic)
            ->postJson(route('pic.tasks.store'), [
                'intern_user_id' => $intern->id,
                'title' => 'Tugas Dengan File Terlalu Besar',
                'description' => 'Mencoba mengunggah lampiran melebihi batas ukuran 2 MB.',
                'deadline_at' => '2026-11-29 17:00',
                'attachment_file' => UploadedFile::fake()->create('oversized.pdf', 2560, 'application/pdf'),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('attachment_file');

        $this->assertDatabaseCount('tasks', 0);
        $this->assertDatabaseCount('media_files', 0);
    }

    public function test_recipient_intern_owner_pic_and_admin_can_download_task_attachment_with_original_filename(): void
    {
        Storage::fake('local_private');

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $pic = User::factory()->create(['role' => 'pic', 'is_active' => true]);
        $intern = User::factory()->create(['role' => 'intern', 'is_active' => true]);

        $this->actingAs($pic)->post(route('pic.tasks.store'), [
            'intern_user_id' => $intern->id,
            'title' => 'Tugas Desain Wireframe',
            'description' => 'Ikuti panduan wireframe yang terdapat pada file PDF lampiran.',
            'deadline_at' => '2026-11-29 17:00',
            'attachment_file' => UploadedFile::fake()->create('Panduan-Wireframe.pdf', 256, 'application/pdf'),
        ]);

        $task = Task::query()->firstOrFail();
        $media = MediaFile::findOrFail($task->attachment_media_id);
        $downloadUrl = route('media.private.show', ['mediaFile' => $media->id, 'download' => 1]);

        // Halaman detail tugas peserta menampilkan informasi lampiran & tombol unduh
        $this->actingAs($intern)
            ->get(route('intern.tasks.show', $task))
            ->assertOk()
            ->assertSee('Lampiran Tugas dari PIC')
            ->assertSee('Panduan-Wireframe.pdf')
            ->assertSee('Unduh Lampiran');

        // Peserta penerima tugas, PIC pembuat, dan Admin semuanya mendapat 200 OK + Content-Disposition attachment
        foreach ([$intern, $pic, $admin] as $authorizedUser) {
            $downloadResponse = $this->actingAs($authorizedUser)->get($downloadUrl);
            $downloadResponse->assertOk();
            $downloadResponse->assertHeader('Content-Disposition', 'attachment; filename="Panduan-Wireframe.pdf"');
        }
    }

    public function test_other_intern_and_other_pic_are_forbidden_from_downloading_task_attachment(): void
    {
        Storage::fake('local_private');

        $picOwner = User::factory()->create(['role' => 'pic', 'is_active' => true]);
        $otherPic = User::factory()->create(['role' => 'pic', 'is_active' => true]);
        $recipientIntern = User::factory()->create(['role' => 'intern', 'is_active' => true]);
        $otherIntern = User::factory()->create(['role' => 'intern', 'is_active' => true]);

        $this->actingAs($picOwner)->post(route('pic.tasks.store'), [
            'intern_user_id' => $recipientIntern->id,
            'title' => 'Tugas Rahasia Internal',
            'description' => 'Hanya boleh diakses oleh PIC pembuat, peserta penerima, dan Admin.',
            'deadline_at' => '2026-11-29 17:00',
            'attachment_file' => UploadedFile::fake()->create('Spesifikasi-Rahasia.pdf', 128, 'application/pdf'),
        ]);

        $task = Task::query()->firstOrFail();
        $media = MediaFile::findOrFail($task->attachment_media_id);
        $downloadUrl = route('media.private.show', ['mediaFile' => $media->id, 'download' => 1]);

        $this->actingAs($otherIntern)->get($downloadUrl)->assertForbidden();
        $this->actingAs($otherPic)->get($downloadUrl)->assertForbidden();
    }

    public function test_pic_can_update_task_attachment_before_accepted_without_duplicating_automatic_logbook(): void
    {
        Storage::fake('local_private');

        $pic = User::factory()->create(['role' => 'pic', 'is_active' => true]);
        $intern = User::factory()->create(['role' => 'intern', 'is_active' => true]);

        $this->actingAs($pic)->post(route('pic.tasks.store'), [
            'intern_user_id' => $intern->id,
            'title' => 'Tugas Dokumentasi API',
            'description' => 'Susun dokumentasi API berdasarkan template versi awal.',
            'deadline_at' => '2026-11-29 17:00',
            'attachment_file' => UploadedFile::fake()->create('Template-v1.pdf', 200, 'application/pdf'),
        ]);

        $task = Task::query()->firstOrFail();
        $firstMediaId = $task->attachment_media_id;
        $this->assertSame(1, Logbook::query()->where('task_id', $task->id)->count());

        // PIC mengedit tugas dan mengganti lampiran ke versi 2
        $updateResponse = $this->actingAs($pic)->put(route('pic.tasks.update', $task), [
            'title' => 'Tugas Dokumentasi API (Revisi Brief)',
            'description' => 'Susun dokumentasi API menggunakan template versi terbaru.',
            'deadline_at' => '2026-11-30 17:00',
            'attachment_file' => UploadedFile::fake()->create('Template-v2.docx', 300, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ]);

        $updateResponse->assertRedirect(route('pic.tasks.show', $task));

        $task->refresh();
        $this->assertNotNull($task->attachment_media_id);
        $this->assertNotSame($firstMediaId, $task->attachment_media_id);

        $secondMedia = MediaFile::findOrFail($task->attachment_media_id);
        $this->assertSame('Template-v2.docx', $secondMedia->original_name);
        $this->assertSame('task_attachment', $secondMedia->category);
        Storage::disk('local_private')->assertExists($secondMedia->file_path);

        // Logbook otomatis TIDAK boleh terduplikasi
        $this->assertSame(1, Logbook::query()->where('task_id', $task->id)->count());

        // Tugas yang sudah accepted tidak bisa diperbarui lampirannya (403 Forbidden)
        $task->update(['status' => TaskStatus::Accepted, 'accepted_at' => now(), 'accepted_by' => $pic->id]);

        $this->actingAs($pic)->put(route('pic.tasks.update', $task), [
            'title' => 'Coba Ubah Setelah Accepted',
            'description' => 'Percobaan mengganti lampiran setelah tugas diterima.',
            'deadline_at' => '2026-12-01 17:00',
            'attachment_file' => UploadedFile::fake()->create('Template-v3.pdf', 150, 'application/pdf'),
        ])->assertForbidden();
    }

    public function test_pic_can_upload_multiple_attachments_and_distribute_to_multiple_interns_without_duplicating_files(): void
    {
        Storage::fake('local_private');

        $pic = User::factory()->create(['role' => 'pic', 'is_active' => true]);
        $intern1 = User::factory()->create(['role' => 'intern', 'is_active' => true]);
        $intern2 = User::factory()->create(['role' => 'intern', 'is_active' => true]);
        $unselectedIntern = User::factory()->create(['role' => 'intern', 'is_active' => true]);

        $files = [
            UploadedFile::fake()->create('brief-utama.pdf', 300, 'application/pdf'),
            UploadedFile::fake()->image('mockup-desain.png', 640, 480),
            UploadedFile::fake()->create('template-laporan.docx', 200, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ];

        $this->actingAs($pic)->post(route('pic.tasks.store'), [
            'intern_user_ids' => [$intern1->id, $intern2->id],
            'title' => 'Proyek Multi Lampiran Batch',
            'deadline_at' => '2026-11-29T17:00',
            'attachments' => $files,
        ])->assertRedirect(route('pic.tasks.index'));

        // 2 baris tasks, namun HANYA 3 baris media_files & 3 file fisik di disk local_private (bukan 6)
        $this->assertDatabaseCount('tasks', 2);
        $this->assertDatabaseCount('media_files', 3);
        $this->assertCount(3, Storage::disk('local_private')->allFiles());

        $task1 = Task::where('intern_user_id', $intern1->id)->firstOrFail();
        $task2 = Task::where('intern_user_id', $intern2->id)->firstOrFail();

        $this->assertCount(3, $task1->allAttachments());
        $this->assertCount(3, $task2->allAttachments());

        // Halaman detail menampilkan seluruh 3 file lampiran
        $this->actingAs($intern1)->get(route('intern.tasks.show', $task1))
            ->assertOk()
            ->assertSee('brief-utama.pdf')
            ->assertSee('mockup-desain.png')
            ->assertSee('template-laporan.docx');

        // Kedua peserta penerima dapat mengunduh ketiga file (200 OK); peserta ke-3 ditolak (403)
        $allMedia = MediaFile::orderBy('id')->get();
        foreach ($allMedia as $media) {
            $url = route('media.private.show', ['mediaFile' => $media->id, 'download' => 1]);
            $this->actingAs($intern1)->get($url)->assertOk();
            $this->actingAs($intern2)->get($url)->assertOk();
            $this->actingAs($unselectedIntern)->get($url)->assertForbidden();
        }

        // PIC mengedit tugas Peserta 1: melepas brief-utama.pdf & menambah revisi-tambahan.pdf
        $briefMedia = MediaFile::where('original_name', 'brief-utama.pdf')->firstOrFail();
        $this->actingAs($pic)->put(route('pic.tasks.update', $task1), [
            'title' => 'Proyek Multi Lampiran Batch (Update)',
            'deadline_at' => '2026-11-30T17:00',
            'remove_attachment_ids' => [$briefMedia->id],
            'attachments' => [
                UploadedFile::fake()->create('revisi-tambahan.pdf', 180, 'application/pdf'),
            ],
        ])->assertRedirect(route('pic.tasks.show', $task1));

        // Peserta 1 kini punya 3 file baru & tidak bisa lagi mengunduh brief-utama.pdf (403)
        $task1Names = $task1->fresh()->allAttachments()->pluck('original_name')->all();
        $this->assertEqualsCanonicalizing(['mockup-desain.png', 'template-laporan.docx', 'revisi-tambahan.pdf'], $task1Names);
        $this->actingAs($intern1)->get(route('media.private.show', $briefMedia))->assertForbidden();

        // Peserta 2 TIDAK terdampak: masih memiliki 3 file asli & masih bisa mengunduh brief-utama.pdf (200 OK)
        $this->assertCount(3, $task2->fresh()->allAttachments());
        $this->actingAs($intern2)->get(route('media.private.show', $briefMedia))->assertOk();
        Storage::disk('local_private')->assertExists($briefMedia->file_path);

        // Logbook otomatis tidak terduplikasi
        $this->assertSame(1, Logbook::where('task_id', $task1->id)->count());
    }

    public function test_multi_attachment_validation_rejects_more_than_5_files_oversized_file_or_invalid_mime(): void
    {
        Storage::fake('local_private');

        $pic = User::factory()->create(['role' => 'pic', 'is_active' => true]);
        $intern = User::factory()->create(['role' => 'intern', 'is_active' => true]);

        // 1. Lebih dari 5 file (6 file) -> ditolak 422
        $sixFiles = [];
        for ($i = 1; $i <= 6; $i++) {
            $sixFiles[] = UploadedFile::fake()->create("file-{$i}.pdf", 100, 'application/pdf');
        }

        $this->actingAs($pic)->postJson(route('pic.tasks.store'), [
            'intern_user_ids' => [$intern->id],
            'title' => 'Tugas 6 Lampiran',
            'deadline_at' => '2026-11-29T17:00',
            'attachments' => $sixFiles,
        ])->assertStatus(422)->assertJsonValidationErrors('attachments');

        // 2. Salah satu file melebihi 2 MB (2560 KB) -> ditolak 422
        $this->actingAs($pic)->postJson(route('pic.tasks.store'), [
            'intern_user_ids' => [$intern->id],
            'title' => 'Tugas Ada File Oversized',
            'deadline_at' => '2026-11-29T17:00',
            'attachments' => [
                UploadedFile::fake()->create('ok.pdf', 100, 'application/pdf'),
                UploadedFile::fake()->create('terlalu-besar.pdf', 2560, 'application/pdf'),
            ],
        ])->assertStatus(422)->assertJsonValidationErrors('attachments.1');

        // 3. Salah satu file format terlarang (.php) -> ditolak 422
        $this->actingAs($pic)->postJson(route('pic.tasks.store'), [
            'intern_user_ids' => [$intern->id],
            'title' => 'Tugas Ada File Terlarang',
            'deadline_at' => '2026-11-29T17:00',
            'attachments' => [
                UploadedFile::fake()->create('ok.pdf', 100, 'application/pdf'),
                UploadedFile::fake()->create('shell.php', 50, 'application/x-httpd-php'),
            ],
        ])->assertStatus(422)->assertJsonValidationErrors('attachments.1');

        $this->assertDatabaseCount('tasks', 0);
        $this->assertDatabaseCount('media_files', 0);

        // 4. Saat edit: tugas sudah punya 3 lampiran, menambah 3 file lagi (total 6 > 5) -> ditolak 422
        $this->actingAs($pic)->post(route('pic.tasks.store'), [
            'intern_user_ids' => [$intern->id],
            'title' => 'Tugas 3 Lampiran Awal',
            'deadline_at' => '2026-11-29T17:00',
            'attachments' => [
                UploadedFile::fake()->create('a1.pdf', 100, 'application/pdf'),
                UploadedFile::fake()->create('a2.pdf', 100, 'application/pdf'),
                UploadedFile::fake()->create('a3.pdf', 100, 'application/pdf'),
            ],
        ])->assertRedirect();

        $task = Task::where('title', 'Tugas 3 Lampiran Awal')->firstOrFail();

        $this->actingAs($pic)->putJson(route('pic.tasks.update', $task), [
            'title' => 'Tugas 3 Lampiran Awal',
            'deadline_at' => '2026-11-30T17:00',
            'attachments' => [
                UploadedFile::fake()->create('b1.pdf', 100, 'application/pdf'),
                UploadedFile::fake()->create('b2.pdf', 100, 'application/pdf'),
                UploadedFile::fake()->create('b3.pdf', 100, 'application/pdf'),
            ],
        ])->assertStatus(422)->assertJsonValidationErrors('attachments');
    }
}
