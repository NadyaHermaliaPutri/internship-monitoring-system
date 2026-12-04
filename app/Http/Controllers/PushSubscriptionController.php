<?php

namespace App\Http\Controllers;

use App\Http\Requests\PushSubscription\StorePushSubscriptionRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use NotificationChannels\WebPush\PushSubscription;

class PushSubscriptionController extends Controller
{
    /**
     * Menyimpan atau memperbarui push subscription milik user terautentikasi yang aktif.
     */
    public function store(StorePushSubscriptionRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->is_active) {
            abort(403, 'Akun Anda tidak aktif.');
        }

        $validated = $request->validated();

        $user->updatePushSubscription(
            endpoint: $validated['endpoint'],
            key: $validated['keys']['p256dh'],
            token: $validated['keys']['auth'],
            contentEncoding: $validated['content_encoding'] ?? null
        );

        return response()->json([
            'status' => 'ok',
            'message' => 'Push subscription berhasil disimpan.',
        ]);
    }

    /**
     * Menghapus push subscription milik user yang sedang login berdasarkan endpoint.
     */
    public function destroy(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            abort(403, 'Akun Anda tidak aktif.');
        }

        $validated = $request->validate([
            'endpoint' => ['required', 'url', 'max:' . PushSubscription::ENDPOINT_MAX_LENGTH],
        ]);

        $user->deletePushSubscription($validated['endpoint']);

        return response()->json([
            'status' => 'ok',
            'message' => 'Push subscription berhasil dihapus.',
        ]);
    }
}
