<?php

namespace App\Http\Controllers;

use App\Services\HeaderNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(
        protected HeaderNotificationService $headerNotificationService
    ) {}

    /**
     * Endpoint JSON ringan untuk live polling notifikasi in-app.
     */
    public function feed(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless($user && $user->is_active, 403, 'Akun Anda tidak aktif.');

        $feed = $this->headerNotificationService->forUser($user, 8);

        return response()->json([
            'unread_count' => $feed['count'],
            'unread_db_count' => $feed['unread_db_count'],
            'items' => $feed['items'],
        ]);
    }

    /**
     * Menampilkan daftar notifikasi gabungan (Database Notifications + Notifikasi Real-Time Tugas & Logbook)
     * terurut dari waktu terbaru di paling atas.
     */
    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();

        abort_unless($user && $user->is_active, 403, 'Akun Anda tidak aktif.');

        $tz = config('wantrace.timezone', 'Asia/Jakarta');
        $combinedItems = [];
        $seenKeys = [];
        $unreadCount = 0;

        if (Schema::hasTable('notifications')) {
            $unreadCount = $user->unreadNotifications()->count();
            $dbNotifications = $user->notifications()->latest()->get();

            foreach ($dbNotifications as $notif) {
                $data = $notif->data ?? [];
                $url = $data['action_url'] ?? route('notifications.index');
                $title = $data['title'] ?? 'Notifikasi';
                $occurredAt = $notif->created_at?->timezone($tz);

                $seenKeys[$title.'|'.$url] = true;
                $combinedItems[] = [
                    'id' => $notif->id,
                    'is_database' => true,
                    'is_unread' => is_null($notif->read_at),
                    'type' => $data['type'] ?? 'info',
                    'title' => $title,
                    'message' => $data['message'] ?? '',
                    'url' => $url,
                    'action_url' => $data['action_url'] ?? null,
                    'meta' => $occurredAt ? $occurredAt->translatedFormat('d M Y, H:i').' WIB' : null,
                    'sort_timestamp' => $occurredAt?->timestamp ?? 0,
                ];
            }
        }

        $computedItems = $this->headerNotificationService->computedForUser($user);
        foreach ($computedItems as $item) {
            $key = ($item['title'] ?? '').'|'.($item['url'] ?? '');
            if (isset($seenKeys[$key])) {
                continue;
            }
            $seenKeys[$key] = true;

            $timeLabel = ! empty($item['sort_timestamp'])
                ? Carbon::createFromTimestamp((int) $item['sort_timestamp'], $tz)->translatedFormat('d M Y, H:i').' WIB'
                : null;
            $metaParts = array_filter([$item['meta'] ?? null, $timeLabel]);

            $combinedItems[] = [
                'id' => null,
                'is_database' => false,
                'is_unread' => true,
                'type' => $item['type'] ?? 'info',
                'title' => $item['title'] ?? 'Notifikasi',
                'message' => $item['message'] ?? '',
                'url' => $item['url'] ?? route('notifications.index'),
                'action_url' => $item['url'] ?? null,
                'meta' => implode(' • ', $metaParts) ?: null,
                'sort_timestamp' => (int) ($item['sort_timestamp'] ?? 0),
            ];
        }

        usort($combinedItems, static fn (array $a, array $b): int => ($b['sort_timestamp'] ?? 0) <=> ($a['sort_timestamp'] ?? 0));

        $perPage = 15;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $collection = collect($combinedItems);
        $notifications = new LengthAwarePaginator(
            $collection->forPage($currentPage, $perPage)->values(),
            $collection->count(),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        $totalAttentionCount = $collection->where('is_unread', true)->count();
        $computedCount = $collection->where('is_database', false)->count();

        if ($request->wantsJson()) {
            return response()->json([
                'unread_count' => $unreadCount,
                'attention_count' => $totalAttentionCount,
                'notifications' => $notifications,
            ]);
        }

        return view('notifications.index', compact('notifications', 'unreadCount', 'totalAttentionCount', 'computedCount'));
    }

    /**
     * Menandai satu notifikasi milik pengguna sebagai sudah dibaca.
     */
    public function markAsRead(Request $request, string $id): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        abort_unless($user && $user->is_active, 403, 'Akun Anda tidak aktif.');

        // Otorisasi ketat: hanya boleh mengakses notifikasi milik dirinya sendiri (404 jika milik user lain)
        $notification = $user->notifications()->findOrFail($id);

        if (is_null($notification->read_at)) {
            $notification->markAsRead();
        }

        $actionUrl = $notification->data['action_url'] ?? null;

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'ok',
                'read_at' => $notification->fresh()->read_at,
                'action_url' => $actionUrl,
            ]);
        }

        return $actionUrl
            ? redirect()->to($actionUrl)
            : redirect()->back();
    }

    /**
     * Menandai seluruh notifikasi belum dibaca milik pengguna sebagai sudah dibaca.
     */
    public function markAllAsRead(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        abort_unless($user && $user->is_active, 403, 'Akun Anda tidak aktif.');

        $user->unreadNotifications->markAsRead();

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'ok',
                'unread_count' => 0,
            ]);
        }

        return redirect()->back()->with('success', 'Seluruh notifikasi telah ditandai sebagai dibaca.');
    }
}
