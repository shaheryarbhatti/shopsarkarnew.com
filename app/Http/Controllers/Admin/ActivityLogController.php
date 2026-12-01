<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\GeoLocator;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = ActivityLog::with('user')
            ->when($request->event, fn ($q, $e) => $q->where('event', $e))
            ->when($request->search, function ($q, $s) {
                $q->where(function ($w) use ($s) {
                    $w->where('ip', 'like', "%{$s}%")
                        ->orWhere('city', 'like', "%{$s}%")
                        ->orWhere('country', 'like', "%{$s}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$s}%")
                            ->orWhere('email', 'like', "%{$s}%"));
                });
            })
            ->latest('created_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $stats = [
            'add_to_cart'   => ActivityLog::where('event', 'add_to_cart')->count(),
            'checkout_view' => ActivityLog::where('event', 'checkout_view')->count(),
            'place_order'   => ActivityLog::where('event', 'place_order')->count(),
            'pending_geo'   => ActivityLog::where('geo_resolved', false)->whereNotNull('ip')->distinct()->count('ip'),
        ];

        return view('admin.activity.index', compact('logs', 'stats'));
    }

    /** Resolve pending IP → location in the background (admin button). */
    public function resolveGeo()
    {
        $count = GeoLocator::resolvePending(100);

        return back()->with('success', $count > 0
            ? "Resolved location for {$count} IP(s)."
            : 'No new locations to resolve.');
    }

    /** Clear activity history (optionally only older than N days). */
    public function clear(Request $request)
    {
        $days = (int) $request->input('days', 0);

        if ($days > 0) {
            $deleted = ActivityLog::where('created_at', '<', now()->subDays($days))->delete();
            return back()->with('success', "Deleted {$deleted} log entr(ies) older than {$days} days.");
        }

        ActivityLog::query()->delete();

        return back()->with('success', 'Activity log cleared.');
    }
}
