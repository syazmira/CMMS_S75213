<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use App\Models\WorkOrder;
use Illuminate\View\View;

class HistoryController extends Controller
{
    public function index(): View
    {
        return view('history.index', [
            'workOrders' => WorkOrder::query()
                ->where('state', 'closed')
                ->with(['maintenancePlan.asset', 'assignedTo', 'approvedBy'])
                ->latest('closed_at')
                ->paginate(20),
        ]);
    }

    public function audit(): View
    {
        abort_unless(request()->user()->isChiefEngineer(), 403);

        return view('history.audit', [
            'events' => AuditEvent::query()
                ->with('actor')
                ->latest('created_at')
                ->paginate(50),
        ]);
    }
}
