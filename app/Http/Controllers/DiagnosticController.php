<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DiagnosticController extends Controller
{
    /**
     * Temporary read-only record counts for production verification.
     */
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless($request->user()?->isChiefEngineer(), 403);

        $tables = [
            'users',
            'vessels',
            'assets',
            'maintenance_plans',
            'meter_readings',
            'work_orders',
            'spare_items',
            'audit_events',
        ];

        $counts = [];

        foreach ($tables as $table) {
            $counts[$table] = DB::table($table)->count();
        }

        return response()
            ->json([
                'generated_at' => now()->toIso8601String(),
                'counts' => $counts,
            ])
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
