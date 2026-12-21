<?php

use App\Http\Controllers\AssetController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DiagnosticController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\MaintenancePlanController;
use App\Http\Controllers\MeterReadingController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SpareItemController;
use App\Http\Controllers\WorkOrderController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/help', HelpController::class)->name('help.index');

    Route::get('/diagnostics/record-counts', DiagnosticController::class)
        ->middleware('role:chief_engineer')
        ->name('diagnostics.record-counts');

    Route::get('/assets', [AssetController::class, 'index'])->name('assets.index');

    Route::middleware('role:chief_engineer')->group(function (): void {
        Route::get('/assets/create', [AssetController::class, 'create'])->name('assets.create');
        Route::post('/assets', [AssetController::class, 'store'])->name('assets.store');
        Route::get('/assets/{asset}/edit', [AssetController::class, 'edit'])->name('assets.edit');
        Route::patch('/assets/{asset}', [AssetController::class, 'update'])->name('assets.update');

        Route::get('/plans/create', [MaintenancePlanController::class, 'create'])->name('plans.create');
        Route::post('/plans', [MaintenancePlanController::class, 'store'])->name('plans.store');
        Route::get('/plans/{plan}/edit', [MaintenancePlanController::class, 'edit'])->name('plans.edit');
        Route::patch('/plans/{plan}', [MaintenancePlanController::class, 'update'])->name('plans.update');
    });

    Route::get('/assets/{asset}', [AssetController::class, 'show'])->name('assets.show');

    Route::get('/plans', [MaintenancePlanController::class, 'index'])->name('plans.index');
    Route::get('/plans/{plan}', [MaintenancePlanController::class, 'show'])->name('plans.show');

    Route::get('/meter-readings', [MeterReadingController::class, 'index'])->name('meter-readings.index');
    Route::post('/meter-readings', [MeterReadingController::class, 'store'])
        ->middleware('role:chief_engineer,technician')
        ->name('meter-readings.store');

    Route::get('/work-orders', [WorkOrderController::class, 'index'])->name('work-orders.index');
    Route::get('/work-orders/{workOrder}', [WorkOrderController::class, 'show'])->name('work-orders.show');
    Route::post('/work-orders', [WorkOrderController::class, 'store'])
        ->middleware('role:chief_engineer')
        ->name('work-orders.store');
    Route::post('/work-orders/{workOrder}/start', [WorkOrderController::class, 'start'])
        ->middleware('role:chief_engineer,technician')
        ->name('work-orders.start');
    Route::post('/work-orders/{workOrder}/submit', [WorkOrderController::class, 'submit'])
        ->middleware('role:chief_engineer,technician')
        ->name('work-orders.submit');
    Route::post('/work-orders/{workOrder}/return', [WorkOrderController::class, 'returnToProgress'])
        ->middleware('role:chief_engineer,supervisor')
        ->name('work-orders.return');
    Route::patch('/work-orders/{workOrder}/assign', [WorkOrderController::class, 'assign'])
        ->middleware('role:chief_engineer,supervisor')
        ->name('work-orders.assign');
    Route::post('/work-orders/{workOrder}/close', [WorkOrderController::class, 'close'])
        ->middleware('role:chief_engineer')
        ->name('work-orders.close');
    Route::post('/work-orders/{workOrder}/spares/{spareItem}', [WorkOrderController::class, 'issueSpare'])
        ->middleware('role:chief_engineer,technician,storekeeper')
        ->name('work-orders.spares.issue');

    Route::get('/spares', [SpareItemController::class, 'index'])->name('spares.index');
    Route::get('/spares/{spareItem}', [SpareItemController::class, 'show'])->name('spares.show');
    Route::post('/spares/{spareItem}/issue', [SpareItemController::class, 'issue'])
        ->middleware('role:chief_engineer,technician,storekeeper')
        ->name('spares.issue');

    Route::middleware('role:chief_engineer,storekeeper')->group(function (): void {
        Route::post('/spares/{spareItem}/receive', [SpareItemController::class, 'receive'])->name('spares.receive');
        Route::post('/spares/{spareItem}/correct', [SpareItemController::class, 'correct'])->name('spares.correct');
    });

    Route::get('/history', [HistoryController::class, 'index'])->name('history.index');
    Route::get('/audit', [HistoryController::class, 'audit'])->name('audit.index');

    Route::get('/reports/plans.csv', [ReportController::class, 'plans'])->name('reports.plans');
    Route::get('/reports/work-orders.csv', [ReportController::class, 'workOrders'])->name('reports.work-orders');
    Route::get('/reports/spares.csv', [ReportController::class, 'spares'])->name('reports.spares');
    Route::get('/reports/history.csv', [ReportController::class, 'history'])->name('reports.history');
    Route::get('/reports/audit.csv', [ReportController::class, 'audit'])
        ->middleware('role:chief_engineer')
        ->name('reports.audit');
});
