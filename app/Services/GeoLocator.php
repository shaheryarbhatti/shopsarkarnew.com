<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Http;

/**
 * Resolves IP → location for activity logs, OFFLINE (never during a shopper's
 * request). Uses the free ip-api.com batch endpoint (no key, up to 100 IPs per
 * call). Triggered by the `activity:resolve-geo` command or the admin button.
 */
class GeoLocator
{
    public static function resolvePending(int $limit = 100): int
    {
        // Distinct IPs that still need a location.
        $allIps = ActivityLog::where('geo_resolved', false)
            ->whereNotNull('ip')
            ->distinct()
            ->pluck('ip');

        if ($allIps->isEmpty()) {
            return 0;
        }

        // Public, routable IPs we can actually geolocate.
        $public = $allIps->filter(fn ($ip) => filter_var(
            $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ))->values();

        // Private / localhost IPs (127.0.0.1, 192.168.x, etc.) can't be located —
        // flag them resolved so we never retry them.
        $private = $allIps->reject(fn ($ip) => $public->contains($ip))->values();
        if ($private->isNotEmpty()) {
            ActivityLog::whereIn('ip', $private->all())->update(['geo_resolved' => true]);
        }

        $batch = $public->take($limit)->values();
        if ($batch->isEmpty()) {
            return 0;
        }

        $resolved = 0;

        try {
            $query = $batch->map(fn ($ip) => [
                'query'  => $ip,
                'fields' => 'status,country,regionName,city,query',
            ])->all();

            $res = Http::timeout(12)->post('http://ip-api.com/batch', $query);
            if (! $res->ok()) {
                return 0;
            }

            foreach ($res->json() as $r) {
                $ip = $r['query'] ?? null;
                if (! $ip) {
                    continue;
                }

                if (($r['status'] ?? '') === 'success') {
                    ActivityLog::where('ip', $ip)->update([
                        'country'      => $r['country'] ?? null,
                        'region'       => $r['regionName'] ?? null,
                        'city'         => $r['city'] ?? null,
                        'geo_resolved' => true,
                    ]);
                    $resolved++;
                } else {
                    // Couldn't locate (reserved / failed) — mark resolved anyway.
                    ActivityLog::where('ip', $ip)->update(['geo_resolved' => true]);
                }
            }
        } catch (\Throwable $e) {
            // Network error — leave rows unresolved so the next run retries them.
        }

        return $resolved;
    }
}
