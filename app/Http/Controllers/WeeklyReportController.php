<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\WeeklyReport;
use App\Models\WeeklyProgress;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class WeeklyReportController extends Controller
{
    public function projects()
    {
        $projects = Project::with(['information'])->orderBy('created_at', 'desc')->get();
        return view('weekly_reports.index', compact('projects'));
    }

    public function projectDashboard(Project $project)
    {
        $tabs = [
            'boq' => '1. Rincian Pekerjaan (BoQ)',
            'weekly_reports' => '2. Laporan Mingguan',
            'jadwal' => '3. Time Schedule (Gantt Chart)',
            'time_schedule' => '4. Time Schedule & Kurva S',
        ];

        // Eager load work items for hierarchical display
        $workItems = $project->workItems()->whereNull('parent_id')->with('children.children')->get();

        // Eager load weeklyReports, progresses, weeks, and plans
        $project->load([
            'weeklyReports' => function($query) {
                $query->orderBy('week_number', 'asc');
            }, 
            'weeklyReports.progresses.workItem', 
            'ganttSchedules',
            'weeks',
            'timeSchedulePlans'
        ]);

        $weeks = $project->weeks;
        $plans = $project->timeSchedulePlans->keyBy(fn($p) => $p->work_item_id . '_' . $p->project_week_id);

        // Build realisasi map: [work_item_id][week_id] => calculated bobot %
        $realisasiMap = [];
        $weeklyReportsByWeek = $project->weeklyReports->keyBy('week_number');
        foreach ($weeks as $w) {
            $rep = $weeklyReportsByWeek->get($w->week_number);
            if ($rep) {
                foreach ($rep->progresses as $prog) {
                    if ($prog->workItem) {
                        $realisasiMap[$prog->work_item_id][$w->id] = ($prog->progress_percentage * $prog->workItem->base_bobot) / 100;
                    }
                }
            }
        }

        // Build hierarchy structure for Time Schedule summing
        $timeScheduleHierarchy = $workItems->map(function($m) {
            return [
                'id' => $m->id,
                'subs' => $m->children->where('type', 'sub')->map(fn($s) => [
                    'id' => $s->id,
                    'items' => $s->children->pluck('id')->values()->toArray(),
                ])->values()->toArray(),
                'directItems' => $m->children->where('type', '!=', 'sub')->pluck('id')->values()->toArray(),
            ];
        })->values()->toArray();
        $ganttData = $project->ganttSchedules->map(function($s) {
            return $s->work_item_id . '_' . $s->month_year . '_' . $s->week;
        })->toArray();

        // Calculate timeline (months and weeks)
        $projectMonths = [];
        $startDate = $project->information && $project->information->estimasi_mulai ? \Carbon\Carbon::parse($project->information->estimasi_mulai)->startOfDay() : null;
        $endDate = $project->information && $project->information->estimasi_selesai ? \Carbon\Carbon::parse($project->information->estimasi_selesai)->endOfDay() : null;
        
        if ($startDate && $endDate && $endDate->greaterThanOrEqualTo($startDate)) {
            // Get all months involved
            $period = \Carbon\CarbonPeriod::create($startDate->copy()->startOfMonth(), '1 month', $endDate->copy()->startOfMonth());
            
            foreach ($period as $month) {
                // Calculate weeks based on physical calendar placement (Sunday as start of week)
                $firstDay = $month->copy()->startOfMonth();
                $lastDay = $month->copy()->endOfMonth();
                
                // dayOfWeek returns 0 for Sunday, 1 for Monday... 6 for Saturday.
                $offset = $firstDay->dayOfWeek; 
                $totalDays = $lastDay->day + $offset;
                
                $calendarWeeks = (int) ceil($totalDays / 7);
                
                if ($calendarWeeks > 0) {
                    $projectMonths[] = [
                        'key' => $month->format('Y-m'),
                        'name' => $month->format('F Y'),
                        'weeks_count' => 4, // Default to 4 weeks
                        'max_weeks' => max($calendarWeeks, 5), // Allow up to real calendar weeks (min 5 for manual add)
                    ];
                }
            }
        }

        return view('weekly_reports.project_dashboard', compact(
            'project', 'tabs', 'workItems', 'projectMonths', 'ganttData', 'weeks', 'plans', 'realisasiMap', 'timeScheduleHierarchy'
        ));
    }

    public function create(Project $project)
    {
        return view('weekly_reports.create', compact('project'));
    }

    public function store(Request $request, Project $project)
    {
        $validated = $request->validate([
            'week_number' => 'required|integer|min:1',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        $report = $project->weeklyReports()->create($validated);

        return redirect()->route('weekly-reports.project-dashboard', ['project' => $project->id, 'tab' => 'weekly_reports'])->with('success', 'Laporan Mingguan berhasil dibuat.');
    }

    public function show(WeeklyReport $weeklyReport)
    {
        $project = $weeklyReport->project;
        
        // Eager load work items with children
        $workItems = $project->workItems()->whereNull('parent_id')->with('children.children')->get();
        
        $progresses = $weeklyReport->progresses()->pluck('progress_percentage', 'work_item_id')->toArray();
        $previousReport = $project->weeklyReports()->where('week_number', '<', $weeklyReport->week_number)->orderBy('week_number', 'desc')->first();
        $previousProgresses = $previousReport ? $previousReport->progresses()->pluck('progress_percentage', 'work_item_id')->toArray() : [];
        $visuals = $weeklyReport->visuals;
        
        return view('weekly_reports.show', compact('weeklyReport', 'project', 'workItems', 'progresses', 'previousReport', 'previousProgresses', 'visuals'));
    }

    public function update(Request $request, WeeklyReport $weeklyReport)
    {
        $request->validate([
            'progress' => 'nullable|array',
            'progress.*' => 'nullable|numeric|min:0|max:100',
        ]);

        $project = $weeklyReport->project;
        $previousReport = $project->weeklyReports()->where('week_number', '<', $weeklyReport->week_number)->orderBy('week_number', 'desc')->first();
        $previousProgresses = $previousReport ? $previousReport->progresses()->pluck('progress_percentage', 'work_item_id')->toArray() : [];

        if ($request->has('progress')) {
            foreach ($request->input('progress') as $workItemId => $progressPercentage) {
                $progressPercentage = $progressPercentage === null ? 0 : (float) $progressPercentage;
                $prev = $previousProgresses[$workItemId] ?? 0;
                
                if ($progressPercentage < $prev) {
                    return back()->withErrors(['progress.' . $workItemId => 'Progress tidak boleh lebih kecil dari minggu sebelumnya (' . $prev . '%).'])->withInput();
                }

                // Update or create progress for this week and work item
                $weeklyReport->progresses()->updateOrCreate(
                    ['work_item_id' => $workItemId],
                    ['progress_percentage' => $progressPercentage]
                );
            }
        }

        return redirect()->route('weekly-reports.show', ['weeklyReport' => $weeklyReport->id, 'tab' => 'progress'])
            ->with('success', 'Progress berhasil disimpan.');
    }

    public function storeVisuals(Request $request, WeeklyReport $weeklyReport)
    {
        // Handle Logo Kiri
        if ($request->hasFile('logo_left')) {
            $request->validate([
                'logo_left' => 'image|mimes:jpeg,png,jpg,gif|max:5120',
            ]);
            
            if ($weeklyReport->logo_left_path && file_exists(public_path($weeklyReport->logo_left_path))) {
                unlink(public_path($weeklyReport->logo_left_path));
            }
            
            $file = $request->file('logo_left');
            $filename = time() . '_logo_' . $weeklyReport->id . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/logos'), $filename);
            $weeklyReport->update(['logo_left_path' => 'uploads/logos/' . $filename]);
        } elseif ($request->filled('delete_logo') && $weeklyReport->logo_left_path) {
            if (file_exists(public_path($weeklyReport->logo_left_path))) {
                unlink(public_path($weeklyReport->logo_left_path));
            }
            $weeklyReport->update(['logo_left_path' => null]);
        }

        $cropper = app(\App\Services\VisualImageCropper::class);

        // Update existing visuals
        if ($request->has('existing_visual_ids')) {
            foreach ($request->input('existing_visual_ids') as $id) {
                $visual = \App\Models\WeeklyVisual::find($id);
                if ($visual && $visual->weekly_report_id == $weeklyReport->id) {
                    if ($request->has("delete_visuals.{$id}")) {
                        $cropper->deleteFiles($visual);
                        $visual->delete();
                        continue;
                    }

                    $updateData = [];
                    if ($request->has("existing_visual_titles.{$id}")) {
                        $updateData['title'] = $request->input("existing_visual_titles.{$id}");
                    }

                    if ($request->hasFile("existing_visual_images.{$id}")) {
                        $request->validate([
                            "existing_visual_images.{$id}" => 'image|mimes:jpeg,png,jpg,gif|max:5120',
                        ]);
                        $cropper->deleteFiles($visual);
                        $updateData += $cropper->store($request->file("existing_visual_images.{$id}"), $weeklyReport->id);
                    }

                    if (!empty($updateData)) {
                        $visual->update($updateData);
                    }
                }
            }
        }

        // New photos go to the end of the current order
        $nextPosition = (int) $weeklyReport->visuals()->max('position') + 1;

        // Add new visuals
        if ($request->hasFile('new_visual_images')) {
            $newImages = $request->file('new_visual_images');
            $newTitles = $request->input('new_visual_titles', []);
            
            foreach ($newImages as $index => $file) {
                $request->validate([
                    "new_visual_images.{$index}" => 'image|mimes:jpeg,png,jpg,gif|max:5120',
                ]);
                
                $weeklyReport->visuals()->create($cropper->store($file, $weeklyReport->id) + [
                    'title' => $newTitles[$index] ?? '',
                    'position' => $nextPosition++,
                ]);
            }
        }

        // Bulk upload: many photos at once, captions filled in later
        if ($request->hasFile('bulk_visual_images')) {
            $request->validate([
                'bulk_visual_images.*' => 'image|mimes:jpeg,png,jpg,gif|max:5120',
            ]);

            // Crop boxes set in the browser, same order as the files ('' = auto center crop)
            $crops = $request->input('bulk_visual_crops', []);

            foreach ($request->file('bulk_visual_images') as $i => $file) {
                $crop = json_decode($crops[$i] ?? '', true);

                $weeklyReport->visuals()->create($cropper->store($file, $weeklyReport->id, is_array($crop) ? $crop : null) + [
                    'title' => '',
                    'position' => $nextPosition++,
                ]);
            }
        }

        // Re-order positions to ensure they are sequential
        $currentVisuals = $weeklyReport->visuals()->orderBy('position')->orderBy('id')->get();
        foreach ($currentVisuals as $i => $visual) {
            $visual->update(['position' => $i + 1]);
        }

        return redirect()->route('weekly-reports.show', ['weeklyReport' => $weeklyReport->id, 'tab' => 'visual'])
            ->with('success', 'Laporan visual berhasil disimpan.');
    }

    // Autosave a photo caption from the Visual tab (AJAX)
    public function updateVisualTitle(Request $request, \App\Models\WeeklyVisual $weeklyVisual)
    {
        $data = $request->validate([
            'title' => 'nullable|string|max:255',
        ]);

        $weeklyVisual->update(['title' => $data['title'] ?? '']);

        return response()->json(['success' => true]);
    }

    // Instant delete from the Visual tab (AJAX), no need to re-submit the form
    public function destroyVisual(\App\Models\WeeklyVisual $weeklyVisual)
    {
        $weeklyReport = $weeklyVisual->report;

        app(\App\Services\VisualImageCropper::class)->deleteFiles($weeklyVisual);
        $weeklyVisual->delete();

        // Keep positions sequential
        foreach ($weeklyReport->visuals()->orderBy('position')->orderBy('id')->get() as $i => $visual) {
            $visual->update(['position' => $i + 1]);
        }

        return response()->json(['success' => true, 'message' => 'Foto berhasil dihapus.']);
    }

    // Save the crop / zoom / rotate set in the photo editor (AJAX)
    public function cropVisual(Request $request, \App\Models\WeeklyVisual $weeklyVisual)
    {
        $crop = $request->validate([
            'x' => 'required|numeric',
            'y' => 'required|numeric',
            'width' => 'required|numeric|min:1',
            'height' => 'required|numeric|min:1',
            'rotate' => 'nullable|numeric',
        ]);

        app(\App\Services\VisualImageCropper::class)->recrop($weeklyVisual, $crop);

        return response()->json([
            'success' => true,
            'image_url' => asset($weeklyVisual->image_path),
        ]);
    }

    // Save a new photo order after drag & drop (AJAX)
    public function reorderVisuals(Request $request, WeeklyReport $weeklyReport)
    {
        $ids = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer',
        ])['ids'];

        $visuals = $weeklyReport->visuals()->get()->keyBy('id');
        $position = 1;
        foreach ($ids as $id) {
            if ($visual = $visuals->pull($id)) {
                $visual->update(['position' => $position++]);
            }
        }
        // Anything not in the list (e.g. added in another tab) keeps its relative order at the end
        foreach ($visuals->sortBy('position') as $visual) {
            $visual->update(['position' => $position++]);
        }

        return response()->json(['success' => true]);
    }

    public function saveCoverLayout(Request $request, WeeklyReport $weeklyReport)
    {
        $request->validate([
            'cover_layout' => 'required|array',
        ]);

        $weeklyReport->update([
            'cover_layout' => $request->input('cover_layout'),
        ]);

        return response()->json(['success' => true, 'message' => 'Cover layout saved successfully.']);
    }

    public function downloadPdf(WeeklyReport $weeklyReport)
    {
        $project = $weeklyReport->project;
        $workItems = $project->workItems()->whereNull('parent_id')->with('children.children')->get();
        $previousReport = $project->weeklyReports()->where('week_number', '<', $weeklyReport->week_number)->orderBy('week_number', 'desc')->first();

        $progresses = $weeklyReport->progresses()->pluck('progress_percentage', 'work_item_id')->toArray();
        $previousProgresses = $previousReport ? $previousReport->progresses()->pluck('progress_percentage', 'work_item_id')->toArray() : [];
        $visuals = $weeklyReport->visuals->keyBy('position');

        // Calculate Rencana Minggu Ini & Rencana Kumulatif from Time Schedule Plan
        $rencanaMingguIni = 0;
        $rencanaKumulatif = 0;
        
        $weeks = $project->weeks()->orderBy('week_number')->get();
        $targetWeek = $weeks->where('week_number', $weeklyReport->week_number)->first();
        
        if ($targetWeek) {
            // Get all plans for this project up to the current week
            $relevantWeekIds = $weeks->where('week_number', '<=', $weeklyReport->week_number)->pluck('id');
            $plans = \App\Models\TimeSchedulePlan::whereIn('project_week_id', $relevantWeekIds)->get();
            
            // Calculate Rencana Minggu Ini
            $rencanaMingguIni = $plans->where('project_week_id', $targetWeek->id)->sum('plan_value');
            
            // Calculate Rencana Kumulatif
            $rencanaKumulatif = $plans->sum('plan_value');
        }

        // --- Generate S-Curve Chart (QuickChart) ---
        $chartBase64 = null;
        $allWeeks = collect();
        $allPlans = collect();
        $fullRealisasiMap = [];
        $fullSummary = ['rencana_komulatif' => [], 'realisasi_komulatif' => [], 'rencana' => [], 'realisasi' => [], 'deviasi' => []];

        try {
            $allWeeks = $project->weeks()->orderBy('week_number')->get();
            $allPlans = $project->timeSchedulePlans()->get()->keyBy(fn($p) => $p->work_item_id . '_' . $p->project_week_id);
            $allReports = $project->weeklyReports()->with(['progresses.workItem'])->get()->keyBy('week_number');
            
            foreach ($allWeeks as $w) {
                $r = $allReports->get($w->week_number);
                if ($r) {
                    foreach ($r->progresses as $prog) {
                        if ($prog->workItem) {
                            $fullRealisasiMap[$prog->work_item_id][$w->id] = ($prog->progress_percentage * $prog->workItem->base_bobot) / 100;
                        }
                    }
                }
            }

            $runRencana = 0; $runRealisasi = 0;

            foreach ($allWeeks as $w) {
                $weekPlanTotal = 0;
                $weekRealTotal = 0;
                $hasReport = $allReports->has($w->week_number);

                foreach ($project->workItems as $wi) {
                    if ($wi->type === 'item' || ($wi->type === 'main' && $wi->children->isEmpty())) {
                        $key = $wi->id . '_' . $w->id;
                        $weekPlanTotal += isset($allPlans[$key]) ? (float) $allPlans[$key]->plan_value : 0;
                        if ($hasReport) $weekRealTotal += $fullRealisasiMap[$wi->id][$w->id] ?? 0;
                    }
                }

                $runRencana += $weekPlanTotal;
                $fullSummary['rencana'][$w->id] = $weekPlanTotal;
                $fullSummary['rencana_komulatif'][$w->id] = $runRencana;
                
                if ($hasReport) {
                    $runRealisasi += $weekRealTotal;
                    $fullSummary['realisasi'][$w->id] = $weekRealTotal;
                    $fullSummary['realisasi_komulatif'][$w->id] = $runRealisasi;
                    $fullSummary['deviasi'][$w->id] = $runRealisasi - $runRencana;
                } else {
                    $fullSummary['realisasi'][$w->id] = null;
                    $fullSummary['realisasi_komulatif'][$w->id] = null;
                    $fullSummary['deviasi'][$w->id] = null;
                }
            }

            $labels = []; $planData = []; $realData = [];
            foreach ($allWeeks as $w) {
                $labels[] = 'W' . $w->week_number;
                $planData[] = round($fullSummary['rencana_komulatif'][$w->id] ?? 0, 2);
                $realData[] = isset($fullSummary['realisasi_komulatif'][$w->id]) ? round($fullSummary['realisasi_komulatif'][$w->id], 2) : null;
            }

            $chartConfig = [
                'type' => 'line',
                'data' => [
                    'labels' => $labels,
                    'datasets' => [
                        [
                            'label' => 'Plan (%)',
                            'data' => $planData,
                            'borderColor' => 'rgb(29, 78, 216)', // Blue
                            'backgroundColor' => 'rgba(29, 78, 216, 0.1)',
                            'borderWidth' => 2,
                            'fill' => true,
                            'tension' => 0.4
                        ],
                        [
                            'label' => 'Real (%)',
                            'data' => $realData,
                            'borderColor' => 'rgb(220, 38, 38)', // Red
                            'backgroundColor' => 'rgba(220, 38, 38, 0.1)',
                            'borderWidth' => 2,
                            'fill' => true,
                            'tension' => 0.4
                        ]
                    ]
                ],
                'options' => [
                    'plugins' => [
                        'datalabels' => [
                            'display' => true,
                            'align' => 'top',
                            'color' => '#334155',
                            'font' => ['weight' => 'bold', 'size' => 10],
                            'formatter' => "(value) => { return value !== null ? value + '%' : ''; }"
                        ]
                    ],
                    'title' => [
                        'display' => true,
                        'text' => 'Kurva S (Plan vs Actual)',
                        'fontSize' => 16,
                        'fontStyle' => 'bold'
                    ],
                    'legend' => [
                        'display' => true,
                        'position' => 'bottom'
                    ],
                    'layout' => [
                        'padding' => [
                            'left' => 10,
                            'right' => 10,
                            'top' => 30, // Extra top padding for labels
                            'bottom' => 10
                        ]
                    ],
                    'scales' => [
                        'yAxes' => [[
                            'ticks' => ['beginAtZero' => true, 'max' => 100],
                            'scaleLabel' => [
                                'display' => true,
                                'labelString' => 'Persentase (%)'
                            ]
                        ]],
                        'xAxes' => [[
                            'gridLines' => ['display' => true, 'color' => '#f1f5f9'],
                            'ticks' => ['display' => true]
                        ]]
                    ]
                ]
            ];
            
            $chartUrl = "https://quickchart.io/chart?w=800&h=400&c=" . urlencode(json_encode($chartConfig));
            $chartImage = @file_get_contents($chartUrl);
            if ($chartImage) {
                $chartBase64 = 'data:image/png;base64,' . base64_encode($chartImage);
            }
        } catch (\Exception $e) {}

        // Calculate actual percentages before rendering
        $pdf = Pdf::loadView('reports.weekly_pdf', compact('weeklyReport', 'project', 'workItems', 'previousReport', 'progresses', 'previousProgresses', 'visuals', 'rencanaMingguIni', 'rencanaKumulatif', 'chartBase64', 'allWeeks', 'allPlans', 'fullRealisasiMap', 'fullSummary'));
        $pdf->setPaper('A4', 'portrait');
        
        return $pdf->download('Laporan_Mingguan_Ke_' . $weeklyReport->week_number . '_' . $project->name . '.pdf');
    }

    public function downloadVisualPdf(WeeklyReport $weeklyReport)
    {
        $project = $weeklyReport->project;

        $pdf = Pdf::loadView('reports.visual_pdf', compact('weeklyReport', 'project'));
        $pdf->setPaper('A4', 'portrait');

        return $pdf->download('Visual_Report_Minggu_Ke_' . $weeklyReport->week_number . '_' . $project->name . '.pdf');
    }

    public function exportGanttPdf(Request $request, Project $project)
    {
        $workItems = $project->workItems()->whereNull('parent_id')->with('children.children')->get();
        
        $ganttData = $project->ganttSchedules->map(function($s) {
            return $s->work_item_id . '_' . $s->month_year . '_' . $s->week;
        })->toArray();

        // Parse visible weeks from query string (sent by UI)
        $weeksParam = $request->query('weeks', []);

        $projectMonths = [];
        $startDate = $project->information && $project->information->estimasi_mulai ? \Carbon\Carbon::parse($project->information->estimasi_mulai)->startOfDay() : null;
        $endDate = $project->information && $project->information->estimasi_selesai ? \Carbon\Carbon::parse($project->information->estimasi_selesai)->endOfDay() : null;
        
        if ($startDate && $endDate && $endDate->greaterThanOrEqualTo($startDate)) {
            $period = \Carbon\CarbonPeriod::create($startDate->copy()->startOfMonth(), '1 month', $endDate->copy()->startOfMonth());
            foreach ($period as $month) {
                $monthKey = $month->format('Y-m');

                // Determine visible weeks for this month
                if (array_key_exists($monthKey, $weeksParam)) {
                    if (empty($weeksParam[$monthKey])) {
                        $visibleWeeks = [];
                    } else {
                        $visibleWeeks = array_map('intval', explode(',', (string) $weeksParam[$monthKey]));
                    }
                } else {
                    // Default: W1-W4
                    $visibleWeeks = [1, 2, 3, 4];
                }

                if (count($visibleWeeks) > 0) {
                    $projectMonths[] = [
                        'key' => $monthKey,
                        'name' => $month->format('F Y'),
                        'visible_weeks' => $visibleWeeks,
                        'weeks_count' => count($visibleWeeks),
                    ];
                }
            }
        }

        $pdf = Pdf::loadView('projects.pdf.gantt', compact('project', 'workItems', 'projectMonths', 'ganttData'));
        $pdf->setPaper('A4', 'landscape');
        
        return $pdf->download('Time_Schedule_' . $project->name . '.pdf');
    }
}
