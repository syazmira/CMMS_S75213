<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Services\DashboardMetrics;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardMetrics $metrics): View
    {
        return view('dashboard', [
            'summary' => $metrics->summary(),
            'recentEvents' => AuditEvent::query()
                ->with('actor')
                ->latest('created_at')
                ->limit(8)
                ->get(),
        ]);
    }
}
