<?php

// Snapshot angka profitability semua proyek (dipakai untuk membandingkan sebelum vs sesudah refactor).
// Pemakaian: php snapshot_profitability.php [before|after]
// Script ini bekerja di kode lama maupun kode baru.

use App\Models\GlobalSetting;
use App\Models\Project;
use App\Services\ProjectCalculator;

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$label = ($argv[1] ?? 'before') === 'after' ? 'after' : 'before';
$htmlDir = __DIR__ . '/storage/app/private/snapshot_' . $label;
if (! is_dir($htmlDir)) {
    mkdir($htmlDir, 0777, true);
}

$calculator = app(ProjectCalculator::class);
$isOldCode = method_exists(Project::class, 'pinjaman');

$signatories = [
    ['name' => '', 'title' => 'Mgr Product & Solution'],
    ['name' => '', 'title' => 'Mgr Planning & Delivery'],
    ['name' => '', 'title' => 'Mgr Marketing Sales & Solution'],
];
$threshold = (float) GlobalSetting::getValue('feasibility_threshold', 10.89);

$results = [];

foreach (Project::orderBy('id')->get() as $project) {
    // Hitung ulang dulu supaya snapshot selalu hasil kalkulasi terbaru
    $calculator->calculate($project);
    $project = Project::find($project->id);
    $project->load(['information', 'assumption', 'cashflows']);

    $cashflows = $project->cashflows->map(function ($cf) {
        $row = $cf->toArray();
        unset($row['id'], $row['created_at'], $row['updated_at']);
        return $row;
    })->toArray();

    if ($isOldCode) {
        $project->load(['costStructure', 'beban', 'jaminan', 'revenues', 'pajak', 'pinjaman']);
        $row = $project->pinjaman->first(fn ($p) => str_contains(strtolower($p->name), 'besar'));
        $besarPinjaman = $row ? (float) $row->amount : 0;
        $jaminan = $project->jaminan->map(fn ($j) => [(float) $j->percentage, (float) $j->amount])->values()->toArray();
        $biayaMitraBase = (float) ($project->costStructure->biaya_mitra_pelaksana ?? 0);
    } else {
        $besarPinjaman = (float) $project->besar_pinjaman;
        $jaminan = collect($project->jaminan_items)->map(fn ($j) => [(float) $j['percentage'], (float) $j['amount']])->values()->toArray();
        $biayaMitraBase = (float) ($project->information->biaya_mitra_pelaksana ?? 0);
    }
    // Proyek tanpa baris jaminan di kode lama tampil sebagai 4 baris 0% di PDF
    if (count($jaminan) === 0) {
        $jaminan = array_fill(0, 4, [0.0, 0.0]);
    }

    $profitabilityHtml = view('projects.pdf.profitability', compact('project', 'signatories', 'threshold'))->render();
    $cashflowHtml = view('projects.pdf.cashflow', compact('project'))->render();
    file_put_contents("$htmlDir/profitability_{$project->id}.html", $profitabilityHtml);
    file_put_contents("$htmlDir/cashflow_{$project->id}.html", $cashflowHtml);

    $results[$project->id] = [
        'name' => $project->name,
        'total_revenue' => $project->total_revenue,
        'total_cost' => $project->total_cost,
        'gross_margin' => $project->gross_margin,
        'gross_margin_percentage' => $project->gross_margin_percentage,
        'total_pph' => $project->total_pph,
        'gross_margin_pph' => $project->gross_margin_pph,
        'gross_margin_pph_percentage' => $project->gross_margin_pph_percentage,
        'provisi' => $project->provisi,
        'bunga_pinjaman' => $project->bunga_pinjaman,
        'net_income' => $project->net_income,
        'net_income_percentage' => $project->net_income_percentage,
        'kredit_ppn' => $project->kredit_ppn,
        'net_cash_flow' => $project->net_cash_flow,
        'revenue_incl_ppn' => $project->revenue_incl_ppn,
        'has_cf_negatif' => $project->has_cf_negatif,
        'kelayakan' => $project->kelayakan,
        'kesimpulan' => $project->kesimpulan_kelayakan_detail,
        'besar_pinjaman' => $besarPinjaman,
        'biaya_mitra_base' => $biayaMitraBase,
        'jaminan' => $jaminan,
        'cashflows' => $cashflows,
    ];
}

$outputFile = __DIR__ . "/$label.json";
file_put_contents($outputFile, json_encode($results, JSON_PRETTY_PRINT));
echo "Snapshot ($label, " . ($isOldCode ? 'kode lama' : 'kode baru') . ") tersimpan: $outputFile + HTML di $htmlDir\n";
