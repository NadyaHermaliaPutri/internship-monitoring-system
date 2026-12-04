<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class AuditLogService
{
    /**
     * Daftar atribut sensitif yang tidak boleh dicatat ke audit log.
     *
     * @var array<int, string>
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'remember_token',
    ];

    /**
     * Mencatat jejak audit penting ke tabel audit_logs.
     */
    public function log(
        string $action,
        string $entityType,
        ?int $entityId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?User $actor = null,
        ?string $ipAddress = null
    ): AuditLog {
        $actorId = $actor ? $actor->id : (auth()->id() ?: null);
        $ip = $ipAddress ?: request()->ip();

        return AuditLog::create([
            'actor_user_id' => $actorId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => $this->sanitizeValues($oldValues),
            'new_values' => $this->sanitizeValues($newValues),
            'ip_address' => $ip,
            'created_at' => Carbon::now(config('wantrace.timezone', 'Asia/Jakarta')),
        ]);
    }

    /**
     * Helper statis praktis untuk mencatat audit log dari model/entitas.
     */
    public static function record(
        string $action,
        Model|string|null $entity = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?User $actor = null,
        ?string $ipAddress = null
    ): AuditLog {
        $entityType = 'System';
        $entityId = null;

        if ($entity instanceof Model) {
            $entityType = class_basename($entity);
            $entityId = $entity->getKey() !== null ? (int) $entity->getKey() : null;
        } elseif (is_string($entity) && $entity !== '') {
            $entityType = $entity;
        }

        return app(self::class)->log(
            action: $action,
            entityType: $entityType,
            entityId: $entityId,
            oldValues: $oldValues,
            newValues: $newValues,
            actor: $actor,
            ipAddress: $ipAddress
        );
    }

    /**
     * Menghapus field sensitif (seperti password) sebelum disimpan ke JSON.
     */
    private function sanitizeValues(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        $sanitized = [];

        foreach ($values as $key => $value) {
            if (in_array((string) $key, self::SENSITIVE_KEYS, true)) {
                continue;
            }

            $sanitized[$key] = is_array($value) ? $this->sanitizeValues($value) : $value;
        }

        return $sanitized;
    }
}
