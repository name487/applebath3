<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * An address that set off the form protection: too many forms (rate limit), the hidden
 * honeypot field filled in, or a form sent too fast. After a few of these in a day it is
 * blocked from sending forms for a day; staff can also block it for good.
 */
#[Fillable(['ip', 'hits', 'recent_hits', 'last_reason', 'last_path', 'user_agent', 'events', 'blocked_until', 'blocked_forever', 'first_seen_at', 'last_seen_at'])]
class SuspiciousIp extends Model
{
    /** Hits within a day that block the address. */
    public const BLOCK_AFTER = 5;

    /** How long an automatic block lasts, in hours. */
    public const BLOCK_HOURS = 24;

    public const REASONS = [
        'rate_limit' => 'Too many forms',
        'honeypot' => 'Filled the hidden field',
        'too_fast' => 'Sent too fast',
        'bad_token' => 'Altered form',
        'blocked' => 'Tried while blocked',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hits' => 'integer',
            'recent_hits' => 'integer',
            'events' => 'array',
            'blocked_until' => 'datetime',
            'blocked_forever' => 'boolean',
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    /**
     * Note one event for the request's address, and block it when it has had too many.
     */
    public static function record(Request $request, string $reason): self
    {
        return DB::transaction(function () use ($request, $reason): self {
            $entry = static::lockForUpdate()->firstOrNew(['ip' => (string) $request->ip()]);
            $now = now();
            $fresh = $entry->last_seen_at && $entry->last_seen_at->gt($now->copy()->subDay());

            $entry->fill([
                'hits' => $entry->hits + 1,
                'recent_hits' => ($fresh ? $entry->recent_hits : 0) + 1,
                'last_reason' => $reason,
                'last_path' => Str::limit('/'.ltrim($request->path(), '/'), 200, ''),
                'user_agent' => Str::limit((string) $request->userAgent(), 300, ''),
                'events' => array_slice([['at' => $now->toIso8601String(), 'reason' => $reason, 'path' => '/'.ltrim($request->path(), '/'), 'method' => $request->method()], ...($entry->events ?? [])], 0, 20),
                'first_seen_at' => $entry->first_seen_at ?? $now,
                'last_seen_at' => $now,
            ]);

            if ($reason !== 'blocked' && $entry->recent_hits >= self::BLOCK_AFTER && ! $entry->isBlocked()) {
                $entry->blocked_until = $now->copy()->addHours(self::BLOCK_HOURS);
            }

            $entry->save();

            return $entry;
        });
    }

    /**
     * Whether the address may not send forms now.
     */
    public static function isBlockedIp(?string $ip): bool
    {
        return $ip !== null && (bool) static::where('ip', $ip)->first()?->isBlocked();
    }

    public function isBlocked(): bool
    {
        return $this->blocked_forever || ($this->blocked_until && $this->blocked_until->isFuture());
    }

    public function reasonLabel(?string $reason = null): string
    {
        $reason ??= $this->last_reason;

        return self::REASONS[$reason] ?? (string) $reason;
    }
}
