<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    /**
     * Menampilkan daftar jejak audit sistem (Append-Only / Read-Only).
     * Otorisasi: Hanya Admin (via middleware role:admin).
     */
    public function index(Request $request): View
    {
        $query = AuditLog::with('actor:id,name,email,role');

        // Pencarian berdasarkan aksi, tipe entitas, atau nama/email aktor
        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('action', 'like', "%{$search}%")
                    ->orWhere('entity_type', 'like', "%{$search}%")
                    ->orWhereHas('actor', function ($actorQuery) use ($search) {
                        $actorQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $today = Carbon::today(config('wantrace.timezone', 'Asia/Jakarta'));

        $stats = [
            'total_logs'    => AuditLog::count(),
            'today_logs'    => AuditLog::whereDate('created_at', $today)->count(),
            'unique_actors' => AuditLog::whereNotNull('actor_user_id')->distinct('actor_user_id')->count('actor_user_id'),
        ];

        $auditLogs = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.audit_logs.index', compact('auditLogs', 'stats'));
    }
}
