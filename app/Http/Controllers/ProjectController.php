<?php

namespace App\Http\Controllers;

use App\Models\GlobalSetting;
use App\Models\Project;
use App\Services\ProjectCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class ProjectController extends Controller
{
    public function __construct(
        protected ProjectCalculator $calculator
    ) {}

    public function create()
    {
        return view('projects.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $project = Project::create([
            'name' => $request->name,
            'status' => 'draft',
        ]);

        // Create empty fixed child records
        $project->information()->create(['project_id' => $project->id]);
        $project->assumption()->create(['project_id' => $project->id]);
        $project->costStructure()->create(['project_id' => $project->id]);

        // Auto-generate initial cashflow schedule rows
        $this->calculator->calculate($project);

        return redirect()->route('projects.edit', $project)
            ->with('success', 'Proyek berhasil dibuat! Silakan isi detailnya.');
    }

    public function show(Project $project)
    {
        $project->load([
            'information', 'assumption', 'costStructure',
            'beban', 'jaminan', 'revenues', 'pajak', 'pinjaman', 'cashflows'
        ]);

        if ($project->cashflows->count() === 0) {
            $this->calculator->calculate($project);
            $project->load('cashflows');
        }

        return view('projects.show', compact('project'));
    }

    public function exportCashflow(Project $project)
    {
        $project->load([
            'information', 'assumption', 'costStructure',
            'beban', 'jaminan', 'revenues', 'pajak', 'pinjaman', 'cashflows'
        ]);

        if ($project->cashflows->count() === 0) {
            $this->calculator->calculate($project);
            $project->load('cashflows');
        }

        $pdf = Pdf::loadView('projects.pdf.cashflow', compact('project'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('Cashflow-' . str_replace(' ', '-', $project->name) . '.pdf');
    }

    public function exportProfitability(Request $request, Project $project)
    {
        $project->load([
            'information', 'assumption', 'costStructure',
            'beban', 'jaminan', 'revenues', 'pajak', 'pinjaman', 'cashflows'
        ]);

        if ($project->cashflows->count() === 0) {
            $this->calculator->calculate($project);
            $project->load('cashflows');
        }

        $signatories = [
            [
                'name' => $request->query('sig1_name', GlobalSetting::getValue('signatory_1_name', '')),
                'title' => $request->query('sig1_title', GlobalSetting::getValue('signatory_1_title', 'Mgr Product & Solution')),
            ],
            [
                'name' => $request->query('sig2_name', GlobalSetting::getValue('signatory_2_name', '')),
                'title' => $request->query('sig2_title', GlobalSetting::getValue('signatory_2_title', 'Mgr Planning & Delivery')),
            ],
            [
                'name' => $request->query('sig3_name', GlobalSetting::getValue('signatory_3_name', '')),
                'title' => $request->query('sig3_title', GlobalSetting::getValue('signatory_3_title', 'Mgr Marketing Sales & Solution')),
            ],
        ];

        $threshold = (float) GlobalSetting::getValue('feasibility_threshold', 10.89);

        $pdf = Pdf::loadView('projects.pdf.profitability', compact('project', 'signatories', 'threshold'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('Profitability-' . str_replace(' ', '-', $project->name) . '.pdf');
    }

    public function edit(Project $project)
    {
        $project->load([
            'information', 'assumption', 'costStructure',
            'beban', 'jaminan', 'revenues', 'pajak', 'pinjaman', 'cashflows'
        ]);

        if ($project->cashflows->count() === 0) {
            $this->calculator->calculate($project);
            $project->load('cashflows');
        }

        return view('projects.edit', compact('project'));
    }

    public function update(Request $request, Project $project)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'status' => 'required|in:draft,active,completed',
        ]);

        DB::transaction(function () use ($request, $project) {
            $project->update($request->only('name', 'status'));

            // ── Fixed Modules ────────────
            $infoData = $request->input('information', []);
            if ($request->input('revenue_mode') === 'rincian') {
                $infoData['total_revenue'] = null;
            }
            $project->information()->updateOrCreate(['project_id' => $project->id], $infoData);
            
            $project->assumption()->updateOrCreate(['project_id' => $project->id], $request->input('assumption', []));
            $project->costStructure()->updateOrCreate(['project_id' => $project->id], $request->input('cost_structure', []));

            // Helper to check standard auto item names
            $isStandard = function($name) {
                $n = strtolower(trim($name));
                $standards = [
                    'pph', 'pph pasal 23', 'ppn keluaran', 'ppn masukan', 'kredit ppn',
                    'besar pinjaman', 'biaya provisi', 'bunga pinjaman',
                    'jasa pelaksanaan konstruksi', 'management fee gsd',
                    'fee fasilitas jaminan', 'admin fasilitas jaminan', 'car', 'assurance',
                    'iuran jasa', 'biaya pengawasan', 'bop project'
                ];
                foreach ($standards as $s) {
                    if (str_contains($n, $s)) return true;
                }
                return false;
            };

            // ── Dynamic Modules ────────────
            
            // Beban
            $project->beban()->delete();
            $bebanData = $request->input('beban', []);
            foreach ($bebanData as $b) {
                if (!empty($b['name'])) {
                    $project->beban()->create([
                        'name' => $b['name'],
                        'amount' => $b['amount'] ?: 0,
                        'is_manual' => !$isStandard($b['name']),
                    ]);
                }
            }

            // Jaminan
            $project->jaminan()->delete();
            $jaminanData = $request->input('jaminan', []);
            foreach ($jaminanData as $j) {
                if (!empty($j['name'])) {
                    $isManual = !empty($j['amount']);
                    $project->jaminan()->create([
                        'name' => $j['name'],
                        'percentage' => $j['percentage'] ?: null,
                        'amount' => $j['amount'] ?: null,
                        'is_manual' => $isManual,
                    ]);
                }
            }

            // Revenues
            if ($request->has('revenues') || $request->input('revenue_mode') === 'total') {
                $project->revenues()->delete();
                if ($request->input('revenue_mode') !== 'total') {
                    $revenueData = $request->input('revenues', []);
                    foreach ($revenueData as $r) {
                        if (!empty($r['name'])) {
                            $project->revenues()->create([
                                'name' => $r['name'],
                                'amount' => $r['amount'] ?: 0,
                                'is_manual' => 1,
                            ]);
                        }
                    }
                }
            }

            // Pajak
            $project->pajak()->delete();
            $pajakData = $request->input('pajak', []);
            foreach ($pajakData as $p) {
                if (!empty($p['name'])) {
                    $project->pajak()->create([
                        'name' => $p['name'],
                        'amount' => $p['amount'] ?: null,
                        'is_manual' => !$isStandard($p['name']),
                    ]);
                }
            }

            // Pinjaman
            $project->pinjaman()->delete();
            $pinjamanData = $request->input('pinjaman', []);
            foreach ($pinjamanData as $p) {
                if (!empty($p['name'])) {
                    $project->pinjaman()->create([
                        'name' => $p['name'],
                        'amount' => $p['amount'] ?: null,
                        'is_manual' => !$isStandard($p['name']),
                    ]);
                }
            }

            // Cashflows input
            $cashflowInputs = $request->input('cashflows', []);
            foreach ($cashflowInputs as $mIndex => $cfData) {
                $project->cashflows()->where('month_index', $mIndex)->update([
                    'pct_top_pelanggan' => (isset($cfData['pct_top_pelanggan']) && $cfData['pct_top_pelanggan'] !== '') ? (float) $cfData['pct_top_pelanggan'] : 0,
                    'pct_top_mitra' => (isset($cfData['pct_top_mitra']) && $cfData['pct_top_mitra'] !== '') ? (float) $cfData['pct_top_mitra'] : 0,
                    'jasa_konstruksi' => (isset($cfData['jasa_konstruksi']) && $cfData['jasa_konstruksi'] !== '') ? (float) $cfData['jasa_konstruksi'] : 0,
                    'management_fee' => (isset($cfData['management_fee']) && $cfData['management_fee'] !== '') ? (float) $cfData['management_fee'] : 0,
                    'biaya_mitra' => (isset($cfData['biaya_mitra']) && $cfData['biaya_mitra'] !== '') ? (float) $cfData['biaya_mitra'] : 0,
                    'fee_jaminan' => (isset($cfData['fee_jaminan']) && $cfData['fee_jaminan'] !== '') ? (float) $cfData['fee_jaminan'] : 0,
                    'admin_jaminan' => (isset($cfData['admin_jaminan']) && $cfData['admin_jaminan'] !== '') ? (float) $cfData['admin_jaminan'] : 0,
                    'car' => (isset($cfData['car']) && $cfData['car'] !== '') ? (float) $cfData['car'] : 0,
                    'iuran_jasa' => (isset($cfData['iuran_jasa']) && $cfData['iuran_jasa'] !== '') ? (float) $cfData['iuran_jasa'] : 0,
                    'biaya_pengawasan' => (isset($cfData['biaya_pengawasan']) && $cfData['biaya_pengawasan'] !== '') ? (float) $cfData['biaya_pengawasan'] : 0,
                    'bop_project' => (isset($cfData['bop_project']) && $cfData['bop_project'] !== '') ? (float) $cfData['bop_project'] : 0,
                ]);
            }

            // Recalculate dynamic values
            $project->refresh();
            $this->calculator->calculate($project);
        });

        $targetTab = $request->input('target_tab');

        if ($targetTab) {
            return redirect()->route('projects.edit', ['project' => $project, 'tab' => $targetTab])
                ->with('success', 'Informasi proyek berhasil disimpan! Kolom Cashflow telah diperbarui.');
        }

        return redirect()->route('projects.show', $project)
            ->with('success', 'Data proyek berhasil diperbarui!');
    }

    public function destroy(Project $project)
    {
        $project->delete();

        return redirect()->route('dashboard')
            ->with('success', 'Proyek berhasil dihapus!');
    }

    public function toggleGantt(Request $request, Project $project)
    {
        $request->validate([
            'work_item_id' => 'required|exists:work_items,id',
            'month_year' => 'required|string',
            'week' => 'required|integer|min:1|max:6',
        ]);

        $schedule = \App\Models\GanttSchedule::where('project_id', $project->id)
            ->where('work_item_id', $request->work_item_id)
            ->where('month_year', $request->month_year)
            ->where('week', $request->week)
            ->first();

        if ($schedule) {
            $schedule->delete();
            return response()->json(['status' => 'removed']);
        } else {
            \App\Models\GanttSchedule::create([
                'project_id' => $project->id,
                'work_item_id' => $request->work_item_id,
                'month_year' => $request->month_year,
                'week' => $request->week,
            ]);
            return response()->json(['status' => 'added']);
        }
    }

    /**
     * Reset/clear all cashflow data for a project and re-generate from scratch.
     */
    public function resetCashflow(Project $project)
    {
        DB::transaction(function () use ($project) {
            // Delete all cashflow rows
            $project->cashflows()->delete();

            // Delete auto-synced child module records (only non-manual entries)
            $project->revenues()->where('is_manual', 0)->delete();
            $project->beban()->where('is_manual', 0)->delete();
            $project->pajak()->where('is_manual', 0)->delete();
            $project->pinjaman()->where('is_manual', 0)->delete();
        });

        // Re-generate fresh cashflow from base data
        $this->calculator->calculate($project->fresh());

        return redirect()->route('projects.edit', $project)
            ->with('success', 'Data cashflow berhasil dibersihkan dan dihitung ulang dari awal.')
            ->with('target_tab', 'cashflow');
    }

    /**
     * Save gantt week visibility config (which weeks are shown per month).
     */
    public function saveGanttWeekConfig(Request $request, Project $project)
    {
        $request->validate([
            'week_config' => 'required|array',
        ]);

        $project->update([
            'gantt_week_config' => $request->input('week_config'),
        ]);

        return response()->json(['status' => 'saved']);
    }
}
