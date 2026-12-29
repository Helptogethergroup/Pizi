<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Services\AdminDashboardStats;
use App\Services\LeadMatchingService;
use App\Services\OwnerReport;

class DashboardController extends Controller
{
    public function index()
    {
        // every number is live from the database; test accounts are left out
        $s = (new AdminDashboardStats())->all();

        $recentLeads = Lead::with('property', 'telecaller')->latest()->take(8)->get();
        $latestOwners = OwnerReport::query(['sort' => 'newest'])->limit(8)->get();
        $topOwners = OwnerReport::query(['sort' => 'spent', 'segment' => 'paid'])->limit(5)->get();

        // leads with no good owner match: places to bring in new PG owners
        $unmatchedLeads = app(LeadMatchingService::class)->unmatchedLeads(30);

        try {
            $wq = \App\Services\AdminWorkQueue::summary();
        } catch (\Throwable $e) {
            report($e);
            $wq = null;
        }

        return view('admin.dashboard', compact('s', 'recentLeads', 'latestOwners', 'topOwners', 'unmatchedLeads', 'wq'));
    }
}
