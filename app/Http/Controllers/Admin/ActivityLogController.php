<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\GeoLocator;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivityLogController extends Controller
{
    /** Shared, filtered query used by both the list and the export. */
    private function filtered(Request $request)
    {
        return ActivityLog::with('user')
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
            ->latest('id');
    }

    public function index(Request $request)
    {
        $logs = $this->filtered($request)->paginate(25)->withQueryString();

        $stats = [
            'add_to_cart'   => ActivityLog::where('event', 'add_to_cart')->count(),
            'checkout_view' => ActivityLog::where('event', 'checkout_view')->count(),
            'place_order'   => ActivityLog::where('event', 'place_order')->count(),
            'pending_geo'   => ActivityLog::where('geo_resolved', false)->whereNotNull('ip')->distinct()->count('ip'),
        ];

        return view('admin.activity.index', compact('logs', 'stats'));
    }

    /** Export the (filtered) activity log as a CSV file. */
    public function export(Request $request): StreamedResponse
    {
        $filename = 'visitor-activity-' . now()->format('Y-m-d_His') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        return response()->stream(function () use ($request) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM so Excel shows accents / non-Latin names correctly.
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['Event', 'Visitor', 'Email', 'IP Address', 'City', 'Country', 'Details', 'Date', 'Time']);

            $this->filtered($request)->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $log) {
                    $m = $log->meta ?? [];

                    $details = match ($log->event) {
                        'add_to_cart'   => trim(($m['product'] ?? 'Product') . ' x ' . ($m['qty'] ?? 1)
                                            . (!empty($m['buy_now']) ? ' (Buy Now)' : '')),
                        'checkout_view' => ($m['items'] ?? 0) . ' item(s) - ' . money($m['subtotal'] ?? 0),
                        'place_order'   => '#' . ($m['order_number'] ?? '-') . ' - ' . money($m['total'] ?? 0),
                        default         => '',
                    };

                    fputcsv($out, [
                        $log->eventLabel(),
                        $log->user?->name ?: 'Guest',
                        $log->user?->email ?: '',
                        $log->ip ?: '',
                        $log->city ?: '',
                        $log->country ?: '',
                        $details,
                        $log->created_at?->format('Y-m-d'),
                        $log->created_at?->format('H:i:s'),
                    ]);
                }
            });

            fclose($out);
        }, 200, $headers);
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
