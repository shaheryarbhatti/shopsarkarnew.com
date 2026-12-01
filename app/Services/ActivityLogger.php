<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Records shopper activity (add-to-cart, checkout, place-order) with the
 * visitor's IP — WITHOUT slowing the request.
 *
 * The actual DB write is deferred to a `terminating` callback, which Laravel
 * runs AFTER the HTTP response has already been flushed to the browser. So the
 * shopper never waits for the log, and a logging failure can never break the
 * order flow (the insert is wrapped in try/catch). Location is NOT looked up
 * here — only the raw IP is stored; geolocation happens later, offline.
 */
class ActivityLogger
{
    public static function record(string $event, Request $request, array $meta = []): void
    {
        // Master kill-switch (defaults ON — no settings row required).
        if (! setting_bool('activity_log_enabled', true)) {
            return;
        }

        // Capture everything NOW (request/auth state) — the deferred closure
        // only touches the DB.
        $row = [
            'event'        => $event,
            'user_id'      => Auth::id(),
            'session_id'   => $request->hasSession() ? $request->session()->getId() : null,
            'ip'           => $request->ip(),
            'user_agent'   => mb_substr((string) $request->userAgent(), 0, 500),
            'url'          => mb_substr($request->fullUrl(), 0, 500),
            'country'      => null,
            'region'       => null,
            'city'         => null,
            'geo_resolved' => false,
            'meta'         => $meta ? json_encode($meta) : null,
            'created_at'   => now()->toDateTimeString(),
        ];

        // Fires after the response is sent → zero added delay for the shopper.
        app()->terminating(function () use ($row) {
            try {
                ActivityLog::insert($row);
            } catch (\Throwable $e) {
                // A tracking failure must never affect the customer — swallow it.
            }
        });
    }
}
