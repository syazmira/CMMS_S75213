<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Services\DashboardMetrics;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardMetrics $metrics): View
    {
        return view('dashboard', [
            'summary' => $metrics->summary(),
            'recentEvents' => $request->user()->isChiefEngineer()
                ? AuditEvent::query()
                    ->with('actor')
                    ->latest('created_at')
                    ->limit(8)
                    ->get()
                : collect(),
        ]);
    }
}
