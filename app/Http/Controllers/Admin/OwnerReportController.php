<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\OwnerReport;
use Illuminate\Http\Request;

/** The full owner report: every owner with their PGs, packages, credits, leads and tenants. */
class OwnerReportController extends Controller
{
    public function index(Request $request)
    {
        $filters = [
            'q' => (string) $request->query('q', ''),
            'segment' => array_key_exists($request->query('segment'), OwnerReport::SEGMENTS) ? $request->query('segment') : 'all',
            'sort' => array_key_exists($request->query('sort'), OwnerReport::SORTS) ? $request->query('sort') : 'newest',
            'include_test' => $request->boolean('include_test'),
        ];

        if ($request->query('export') === 'csv') {
            return $this->csv($filters);
        }

        $owners = OwnerReport::query($filters)->paginate(25)->withQueryString();
        $counts = OwnerReport::segmentCounts($filters['include_test']);

        return view('admin.owner-report', compact('owners', 'counts', 'filters'));
    }

    private function csv(array $filters)
    {
        $name = 'pizi-owner-report-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($filters) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so Excel reads names in Hindi correctly
            fputcsv($out, ['Owner ID', 'Name', 'Phone', 'Email', 'Joined', 'City', 'PGs', 'PGs live', 'PGs waiting verification',
                'Packages bought', 'Amount spent (INR)', 'Last package', 'Last paid on', 'Credits left', 'Leads opened',
                'Credits used', 'Tenants now', 'Bed plan beds', 'Last login', 'Account active']);
            OwnerReport::query($filters)->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $o) {
                    fputcsv($out, array_map([self::class, 'safeCell'], [
                        $o->id, $o->name, $o->phone, $o->email, substr((string) $o->created_at, 0, 10), $o->city,
                        $o->pg_total, $o->pg_live, $o->pg_pending, $o->buys, $o->spent, $o->last_package,
                        substr((string) $o->last_paid_at, 0, 10), $o->credits, $o->unlocks, $o->credits_used,
                        $o->tenants_now, $o->paid_beds, substr((string) $o->last_login_at, 0, 16), $o->is_active ? 'Yes' : 'No',
                    ]));
                }
            });
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** A cell starting with = + - @ would run as a formula in Excel; a quote in front stops that. */
    private static function safeCell($value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) && !is_numeric($value) ? "'" . $value : $value;
    }
}
