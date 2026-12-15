<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OwnerAnalyticsReport;
use Illuminate\Http\Request;

/** The owner app's PG Analytics: the same report as the website's Analytics page. */
class OwnerPgAnalyticsController extends Controller
{
    public function show(Request $request, OwnerAnalyticsReport $report)
    {
        $user = $request->user();
        $data = $report->make($user, (int) $request->get('pg', 0) ?: null, (int) $request->get('months', 6));

        // the PG picker: only id and name
        $data['properties'] = collect($data['properties'])->map(fn ($p) => ['id' => $p->id, 'name' => $p->name])->values()->all();

        return response()->json(['success' => true, 'data' => $data]);
    }

    /** The dashboard guide, the same content as the website. */
    public function guide()
    {
        return response()->json(['success' => true, 'data' => config('dashboard_guide.sections')]);
    }
}
