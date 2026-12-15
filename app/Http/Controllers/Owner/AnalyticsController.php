<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\OwnerAnalyticsReport;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function index(Request $request, OwnerAnalyticsReport $report)
    {
        $data = $report->make(auth()->user(), (int) $request->get('pg', 0) ?: null, (int) $request->get('months', 6));

        return view('owner.analytics', $data);
    }
}
