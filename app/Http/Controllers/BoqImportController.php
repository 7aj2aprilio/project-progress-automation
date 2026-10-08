<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\WeeklyProgress;
use App\Services\BoqExcelParser;
use App\Services\ProjectCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BoqImportController extends Controller
{
    public function __construct(
        protected BoqExcelParser $parser,
        protected ProjectCalculator $calculator
    ) {}

    // ── Import ke proyek yang sudah ada (1 tabel BoQ) ──────

    public function upload(Request $request, Project $project)
    {
        if ($reason = $this->lockReason($project)) {
            return redirect()->back()->with('error', $reason);
        }

        $token = $this->parseUpload($request, $project);
        if (! is_string($token)) {
            return $token;
        }

        $import = $this->load($token, $project);

        // Tabel yang judulnya paling mirip nama proyek jadi pilihan awal.
        $best = 0;
        $bestScore = -1;
        foreach ($import['tables'] as $index => $table) {
            similar_text(strtolower($table['title']), strtolower($project->name), $score);
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $index;
            }
        }

        return redirect()->route('boq-import.preview', [$project, $token, 'table' => $best]);
    }

    public function preview(Request $request, Project $project, string $token)
    {
        $import = $this->load($token, $project);
        if (! $import) {
            return $this->backToBoq($project)->with('error', 'Hasil upload tidak ditemukan. Upload ulang file Excel.');
        }

        $tableIndex = (int) $request->query('table', 0);
        if (! isset($import['tables'][$tableIndex])) {
            $tableIndex = 0;
        }

        return view('weekly_reports.boq_import_preview', [
            'project' => $project,
            'token' => $token,
            'import' => $import,
            'tableIndex' => $tableIndex,
            'table' => $import['tables'][$tableIndex],
            'existingCount' => $project->workItems()->count(),
        ]);
    }

    public function confirm(Request $request, Project $project, string $token)
    {
        $import = $this->load($token, $project);
        if (! $import) {
            return $this->backToBoq($project)->with('error', 'Hasil upload tidak ditemukan. Upload ulang file Excel.');
        }

        $tableIndex = (int) $request->validate([
            'table' => 'required|integer|min:0|max:' . (count($import['tables']) - 1),
        ])['table'];
        $table = $import['tables'][$tableIndex];

        $priceSet = (int) $request->validate([
            'price_set' => 'required|integer|min:0|max:' . (count($table['price_sets']) - 1),
        ])['price_set'];

        if ($reason = $this->lockReason($project)) {
            return $this->backToBoq($project)->with('error', $reason);
        }

        DB::transaction(function () use ($project, $table, $priceSet) {
            $project->workItems()->delete();
            $this->insertRows($project, $table['rows'], $priceSet);
        });

        Storage::disk('local')->delete($this->path($token));

        return $this->backToBoq($project)->with('success', "BoQ berhasil diimpor dari Excel ({$table['item_count']} item pekerjaan).");
    }

    public function cancel(Project $project, string $token)
    {
        if ($this->load($token, $project)) {
            Storage::disk('local')->delete($this->path($token));
        }

        return $this->backToBoq($project);
    }

    // ── Import jadi proyek baru (1 tabel BoQ = 1 proyek) ──────

    public function uploadNew(Request $request)
    {
        $token = $this->parseUpload($request, null);

        return is_string($token) ? redirect()->route('boq-import.preview-new', $token) : $token;
    }

    public function previewNew(string $token)
    {
        $import = $this->load($token, null);
        if (! $import) {
            return redirect()->route('weekly-reports.projects')->with('error', 'Hasil upload tidak ditemukan. Upload ulang file Excel.');
        }

        $titles = array_column($import['tables'], 'title');

        return view('weekly_reports.boq_import_projects', [
            'token' => $token,
            'import' => $import,
            'existingNames' => Project::whereIn('name', $titles)->pluck('name')->all(),
        ]);
    }

    public function confirmNew(Request $request, string $token)
    {
        $import = $this->load($token, null);
        if (! $import) {
            return redirect()->route('weekly-reports.projects')->with('error', 'Hasil upload tidak ditemukan. Upload ulang file Excel.');
        }

        $validated = $request->validate([
            'tables' => 'required|array|min:1',
            'tables.*.name' => 'required|string|max:255',
            'tables.*.price_set' => 'required|integer|min:0',
        ], [
            'tables.required' => 'Pilih minimal satu pekerjaan.',
            'tables.*.name.required' => 'Nama proyek wajib diisi.',
        ]);

        // Hanya pekerjaan yang dicentang yang terkirim; kuncinya index tabel.
        $selected = [];
        foreach ($validated['tables'] as $index => $input) {
            $table = $import['tables'][$index] ?? null;
            if (! $table || ! isset($table['price_sets'][(int) $input['price_set']])) {
                return redirect()->back()->with('error', 'Pilihan pekerjaan tidak valid. Upload ulang file Excel.');
            }
            $selected[] = [$table, trim($input['name']), (int) $input['price_set']];
        }

        $projects = DB::transaction(function () use ($selected) {
            $projects = [];
            foreach ($selected as [$table, $name, $priceSet]) {
                $project = Project::create(['name' => $name, 'status' => 'draft']);
                $project->information()->create([
                    'nama_project' => $name,
                    'lokasi_project' => $table['location'],
                ]);
                $project->assumption()->create(['project_id' => $project->id]);

                $this->insertRows($project, $table['rows'], $priceSet);
                $projects[] = $project;
            }

            return $projects;
        });

        // Sama seperti pembuatan proyek manual: siapkan baris cashflow awal.
        foreach ($projects as $project) {
            $this->calculator->calculate($project);
        }

        Storage::disk('local')->delete($this->path($token));

        if (count($projects) === 1) {
            return $this->backToBoq($projects[0])->with('success', 'Proyek dan BoQ berhasil dibuat dari Excel.');
        }

        return redirect()->route('weekly-reports.projects')
            ->with('success', count($projects) . ' proyek beserta BoQ berhasil dibuat dari Excel.');
    }

    public function cancelNew(string $token)
    {
        if ($this->load($token, null)) {
            Storage::disk('local')->delete($this->path($token));
        }

        return redirect()->route('weekly-reports.projects');
    }

    // ── Helpers ──────

    /**
     * Validasi + baca file, simpan hasil baca sementara.
     *
     * @return string|\Illuminate\Http\RedirectResponse token, atau redirect berisi pesan error
     */
    private function parseUpload(Request $request, ?Project $project)
    {
        $request->validate([
            'file' => 'required|file|extensions:xlsx,xls|max:10240',
        ], [
            'file.extensions' => 'File harus berformat .xlsx atau .xls.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        try {
            $result = $this->parser->parse($request->file('file')->getRealPath());
        } catch (\RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        $result['filename'] = $request->file('file')->getClientOriginalName();
        $result['project_id'] = $project?->id;

        $token = (string) Str::uuid();
        Storage::disk('local')->put($this->path($token), json_encode($result));

        return $token;
    }

    private function insertRows(Project $project, array $rows, int $priceSet): void
    {
        $mainId = null;
        $subId = null;

        foreach ($rows as $row) {
            if ($row['type'] === 'main') {
                $mainId = $project->workItems()->create(['type' => 'main', 'name' => $row['name']])->id;
                $subId = null;
            } elseif ($row['type'] === 'sub') {
                $subId = $project->workItems()->create(['type' => 'sub', 'parent_id' => $mainId, 'name' => $row['name']])->id;
            } else {
                $project->workItems()->create([
                    'type' => 'item',
                    'parent_id' => $subId ?? $mainId,
                    'name' => $row['name'],
                    'volume' => $row['volume'],
                    'unit' => $row['unit'],
                    'unit_price' => $row['prices'][$priceSet]['price'],
                    'total_price' => $row['prices'][$priceSet]['total'],
                ]);
            }
        }
    }

    /**
     * BoQ lama hanya boleh diganti jika belum dipakai progress / jadwal.
     */
    private function lockReason(Project $project): ?string
    {
        $workItemIds = $project->workItems()->pluck('id');
        if ($workItemIds->isEmpty()) {
            return null;
        }

        $used = WeeklyProgress::whereIn('work_item_id', $workItemIds)->exists()
            || $project->ganttSchedules()->exists()
            || $project->timeSchedulePlans()->exists();

        return $used
            ? 'Upload ditolak: BoQ proyek ini sudah dipakai di weekly progress, Gantt, atau time schedule.'
            : null;
    }

    /**
     * Hasil baca hanya berlaku untuk proyek (atau mode proyek baru) tempat file diupload.
     */
    private function load(string $token, ?Project $project): ?array
    {
        $json = Storage::disk('local')->get($this->path($token));
        $import = $json ? json_decode($json, true) : null;

        return $import && ($import['project_id'] ?? null) === $project?->id ? $import : null;
    }

    private function path(string $token): string
    {
        return "boq-imports/{$token}.json";
    }

    private function backToBoq(Project $project)
    {
        return redirect()->route('weekly-reports.project-dashboard', ['project' => $project, 'tab' => 'boq']);
    }
}
