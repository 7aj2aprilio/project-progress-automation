<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    // Profile (from Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Projects — create/edit/delete (admin + analis)
    Route::middleware('role:admin,analis')->group(function () {
        Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
        Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
        Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])->name('projects.edit');
        Route::put('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
        Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');

        // Weekly Reports Management (Create/Update/Delete)
        Route::get('/projects/{project}/weekly-reports/create', [App\Http\Controllers\WeeklyReportController::class, 'create'])->name('weekly-reports.create');
        Route::post('/projects/{project}/weekly-reports', [App\Http\Controllers\WeeklyReportController::class, 'store'])->name('weekly-reports.store');
        Route::get('/weekly-reports/{weeklyReport}/edit', [App\Http\Controllers\WeeklyReportController::class, 'edit'])->name('weekly-reports.edit');
        Route::put('/weekly-reports/{weeklyReport}', [App\Http\Controllers\WeeklyReportController::class, 'update'])->name('weekly-reports.update');
        Route::post('/weekly-reports/{weeklyReport}/visuals', [App\Http\Controllers\WeeklyReportController::class, 'storeVisuals'])->name('weekly-reports.visuals.store');
        Route::patch('/weekly-visuals/{weeklyVisual}/title', [App\Http\Controllers\WeeklyReportController::class, 'updateVisualTitle'])->name('weekly-visuals.update-title');
        Route::delete('/weekly-visuals/{weeklyVisual}', [App\Http\Controllers\WeeklyReportController::class, 'destroyVisual'])->name('weekly-visuals.destroy');
        Route::post('/weekly-visuals/{weeklyVisual}/crop', [App\Http\Controllers\WeeklyReportController::class, 'cropVisual'])->name('weekly-visuals.crop');
        Route::post('/weekly-reports/{weeklyReport}/visuals/reorder', [App\Http\Controllers\WeeklyReportController::class, 'reorderVisuals'])->name('weekly-reports.visuals.reorder');
        Route::post('/weekly-reports/{weeklyReport}/cover-layout', [App\Http\Controllers\WeeklyReportController::class, 'saveCoverLayout'])->name('weekly-reports.cover-layout.save');
        Route::delete('/weekly-reports/{weeklyReport}', [App\Http\Controllers\WeeklyReportController::class, 'destroy'])->name('weekly-reports.destroy');

        // BoQ (Work Items) Management
        Route::post('/projects/{project}/work-items', [App\Http\Controllers\WorkItemController::class, 'store'])->name('work-items.store');
        Route::put('/work-items/{workItem}', [App\Http\Controllers\WorkItemController::class, 'update'])->name('work-items.update');
        Route::delete('/work-items/{workItem}', [App\Http\Controllers\WorkItemController::class, 'destroy'])->name('work-items.destroy');

        // BoQ Import from Excel (upload -> preview -> confirm)
        Route::post('/projects/{project}/boq-import', [App\Http\Controllers\BoqImportController::class, 'upload'])->name('boq-import.upload');
        Route::get('/projects/{project}/boq-import/{token}', [App\Http\Controllers\BoqImportController::class, 'preview'])->whereUuid('token')->name('boq-import.preview');
        Route::post('/projects/{project}/boq-import/{token}', [App\Http\Controllers\BoqImportController::class, 'confirm'])->whereUuid('token')->name('boq-import.confirm');
        Route::delete('/projects/{project}/boq-import/{token}', [App\Http\Controllers\BoqImportController::class, 'cancel'])->whereUuid('token')->name('boq-import.cancel');

        // BoQ Import as new projects (1 BoQ table in the Excel = 1 project)
        Route::post('/boq-import', [App\Http\Controllers\BoqImportController::class, 'uploadNew'])->name('boq-import.upload-new');
        Route::get('/boq-import/{token}', [App\Http\Controllers\BoqImportController::class, 'previewNew'])->whereUuid('token')->name('boq-import.preview-new');
        Route::post('/boq-import/{token}', [App\Http\Controllers\BoqImportController::class, 'confirmNew'])->whereUuid('token')->name('boq-import.confirm-new');
        Route::delete('/boq-import/{token}', [App\Http\Controllers\BoqImportController::class, 'cancelNew'])->whereUuid('token')->name('boq-import.cancel-new');

        // Time Schedule & Kurva S Management
        Route::post('/projects/{project}/weeks', [App\Http\Controllers\TimeScheduleController::class, 'saveWeeks'])->name('projects.weeks.save');
        Route::post('/projects/{project}/time-schedule/plans', [App\Http\Controllers\TimeScheduleController::class, 'savePlans'])->name('projects.time-schedule.plans.save');

        // Cashflow Reset
        Route::delete('/projects/{project}/reset-cashflow', [ProjectController::class, 'resetCashflow'])->name('projects.reset-cashflow');
    });

    // Projects — view (all roles)
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::get('/projects/{project}/export-cashflow', [ProjectController::class, 'exportCashflow'])->name('projects.export-cashflow');
    Route::get('/projects/{project}/export-profitability', [ProjectController::class, 'exportProfitability'])->name('projects.export-profitability');
    
    // Weekly Reports - list and dashboard (all roles)
    Route::get('/weekly-reports', [App\Http\Controllers\WeeklyReportController::class, 'projects'])->name('weekly-reports.projects');
    Route::get('/weekly-reports/projects/{project}', [App\Http\Controllers\WeeklyReportController::class, 'projectDashboard'])->name('weekly-reports.project-dashboard');
    
    // Weekly Reports - view and download PDF (all roles)
    Route::get('/weekly-reports/{weeklyReport}', [App\Http\Controllers\WeeklyReportController::class, 'show'])->name('weekly-reports.show');
    Route::get('/weekly-reports/{weeklyReport}/download-pdf', [App\Http\Controllers\WeeklyReportController::class, 'downloadPdf'])->name('weekly-reports.download-pdf');
    Route::get('/weekly-reports/{weeklyReport}/download-visual-pdf', [App\Http\Controllers\WeeklyReportController::class, 'downloadVisualPdf'])->name('weekly-reports.download-visual-pdf');
        
    // Gantt Schedule Toggle & Export
    Route::post('/projects/{project}/toggle-gantt', [App\Http\Controllers\ProjectController::class, 'toggleGantt'])->name('projects.toggle-gantt');
    Route::post('/projects/{project}/save-gantt-week-config', [App\Http\Controllers\ProjectController::class, 'saveGanttWeekConfig'])->name('projects.save-gantt-week-config');
    Route::get('/projects/{project}/gantt/pdf', [App\Http\Controllers\WeeklyReportController::class, 'exportGanttPdf'])->name('projects.gantt.pdf');

    // Time Schedule & Kurva S Export PDF
    Route::get('/projects/{project}/time-schedule/pdf', [App\Http\Controllers\TimeScheduleController::class, 'exportPdf'])->name('projects.time-schedule.pdf');

    // About & Panduan Penggunaan (All roles)
    Route::get('/about', [App\Http\Controllers\AboutController::class, 'index'])->name('about');

    // User management (admin only)
    Route::middleware('role:admin')->group(function () {
        Route::resource('users', App\Http\Controllers\UserController::class)->except(['show']);
        
        Route::get('/settings', [App\Http\Controllers\SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [App\Http\Controllers\SettingController::class, 'update'])->name('settings.update');
    });
});

require __DIR__.'/auth.php';
