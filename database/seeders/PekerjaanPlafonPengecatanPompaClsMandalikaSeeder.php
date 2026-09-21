<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\ProjectWeek;
use App\Models\WeeklyReport;
use App\Models\WorkItem;
use App\Services\ProjectCalculator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PekerjaanPlafonPengecatanPompaClsMandalikaSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $projectName = 'PERKERJAAN PLAFON, PENGECATAN GEDUNG DAN POMPA CLS MANDALIKA';

            // 1. Create or retrieve Project
            $project = Project::firstOrCreate(
                ['name' => $projectName],
                ['status' => 'active']
            );

            // 2. Project Information
            $project->information()->updateOrCreate(
                ['project_id' => $project->id],
                [
                    'nama_pelanggan' => 'PT Telkom Indonesia (Persero) Tbk',
                    'kategori_project' => 'Perawatan & Perbaikan',
                    'nama_project' => $projectName,
                    'lokasi_project' => 'CLS Mandalika',
                    'estimasi_mulai' => '2026-10-01',
                    'estimasi_selesai' => '2026-10-31',
                    'pengawasan_konstruksi' => 'Sendiri',
                    'tipe_bangunan' => 'Gedung CLS',
                    'top_pembayaran_mitra' => 'Termin 100%',
                    'top_pembayaran_pelanggan' => 'Progress Selesai',
                    'total_revenue' => 17537250,
                ]
            );

            // 3. Project Assumption & Financials
            $project->assumption()->updateOrCreate(
                ['project_id' => $project->id],
                [
                    'suku_bunga_pertahun' => 12.00,
                    'pemodalan' => 100,
                    'periode_pinjaman' => 1,
                ]
            );

            $project->costStructure()->updateOrCreate(
                ['project_id' => $project->id],
                [
                    'biaya_mitra_pelaksana' => 17537250,
                ]
            );

            if ($project->revenues()->count() === 0) {
                $project->revenues()->create([
                    'name' => 'Pendapatan Proyek CLS Mandalika',
                    'amount' => 17537250,
                ]);
            }

            if ($project->pajak()->count() === 0) {
                $project->pajak()->createMany([
                    ['name' => 'PPh Pasal 23'],
                    ['name' => 'PPN Keluaran'],
                    ['name' => 'PPN Masukan'],
                ]);
            }

            if ($project->pinjaman()->count() === 0) {
                $project->pinjaman()->createMany([
                    ['name' => 'Besar Pinjaman'],
                    ['name' => 'Biaya Provisi'],
                    ['name' => 'Bunga Pinjaman (per bulan)'],
                ]);
            }

            // 4. Calculate Financials
            $calculator = app(ProjectCalculator::class);
            $project->refresh();
            $calculator->calculate($project);

            // 5. Setup Project Weeks & Weekly Reports
            $weeksData = [
                [
                    'week_number' => 1,
                    'start_date' => '2026-10-01',
                    'end_date' => '2026-10-07',
                    'notes' => 'Minggu 1',
                ],
                [
                    'week_number' => 2,
                    'start_date' => '2026-10-08',
                    'end_date' => '2026-10-14',
                    'notes' => 'Minggu 2',
                ],
                [
                    'week_number' => 3,
                    'start_date' => '2026-10-15',
                    'end_date' => '2026-10-21',
                    'notes' => 'Minggu 3',
                ],
                [
                    'week_number' => 4,
                    'start_date' => '2026-10-22',
                    'end_date' => '2026-10-31',
                    'notes' => 'Minggu 4',
                ],
            ];

            foreach ($weeksData as $w) {
                ProjectWeek::updateOrCreate(
                    [
                        'project_id' => $project->id,
                        'week_number' => $w['week_number'],
                    ],
                    [
                        'start_date' => $w['start_date'],
                        'end_date' => $w['end_date'],
                        'notes' => $w['notes'],
                    ]
                );

                WeeklyReport::firstOrCreate(
                    [
                        'project_id' => $project->id,
                        'week_number' => $w['week_number'],
                    ],
                    [
                        'start_date' => $w['start_date'],
                        'end_date' => $w['end_date'],
                    ]
                );
            }

            // 6. Setup BOQ / Work Items
            WorkItem::where('project_id', $project->id)->delete();

            // I. PEKERJAAN PLAFON
            $plafon = WorkItem::create([
                'project_id' => $project->id,
                'parent_id' => null,
                'type' => 'main',
                'name' => 'PEKERJAAN PLAFON',
                'total_price' => 5399400,
            ]);
            $this->createItem($project->id, $plafon->id, 'Pembongkaran Plafond Eksisting', 18.00, 'm2', 19400, 349200);
            $this->createItem($project->id, $plafon->id, 'Pasang Plafon Gypsum Rgk Hollow', 18.00, 'm2', 225400, 4057200);
            $this->createItem($project->id, $plafon->id, 'Pengecatan Plafond', 30.00, 'm2', 33100, 993000);

            // II. PEKERJAAN PENGECATAN GEDUNG CLS MANDALIKA
            $catGedung = WorkItem::create([
                'project_id' => $project->id,
                'parent_id' => null,
                'type' => 'main',
                'name' => 'PEKERJAAN PENGECATAN GEDUNG CLS MANDALIKA',
                'total_price' => 8392800,
            ]);
            $this->createItem($project->id, $catGedung->id, 'Pengecatan Dinding Luar', 108.00, 'm2', 41900, 4525200);
            $this->createItem($project->id, $catGedung->id, 'Pengecatan Dinding Dalam', 90.00, 'm2', 33100, 2979000);
            $this->createItem($project->id, $catGedung->id, 'Pek. Pembersihan & Pembuangan Puing', 2.00, 'rit', 444300, 888600);

            // III. PEKERJAAN TRALI /PAGAR
            $trali = WorkItem::create([
                'project_id' => $project->id,
                'parent_id' => null,
                'type' => 'main',
                'name' => 'PEKERJAAN TRALI /PAGAR',
                'total_price' => 2197650,
            ]);
            $this->createItem($project->id, $trali->id, 'Pek. Scafolding / Stager', 6.00, 'set', 57500, 345000);
            $this->createItem($project->id, $trali->id, 'Pek. Pengelasan pagar', 12.00, 'titik', 34200, 410400);
            $this->createItem($project->id, $trali->id, 'Cat Dasar Anti Corrosive/Anti Karat Untuk Kontruksi Bes', 11.25, 'm2', 48600, 546750);
            $this->createItem($project->id, $trali->id, 'Cat Minyak Gloss Finish', 11.25, 'm2', 79600, 895500);

            // IV. PEKERJAAN POMPA
            $pompa = WorkItem::create([
                'project_id' => $project->id,
                'parent_id' => null,
                'type' => 'main',
                'name' => 'PEKERJAAN POMPA',
                'total_price' => 1547400,
            ]);
            $this->createItem($project->id, $pompa->id, 'Pas. Pompa air pendorong Shimizu', 1.00, 'unit', 1304500, 1304500);
            $this->createItem($project->id, $pompa->id, 'Pemasangan Tutup Bak Kontrol', 1.00, 'm2', 242900, 242900);
        });
    }

    private function createItem($projectId, $parentId, $name, $volume, $unit, $price, $totalPrice, $keterangan = null)
    {
        return WorkItem::create([
            'project_id' => $projectId,
            'parent_id' => $parentId,
            'type' => 'item',
            'name' => $name,
            'volume' => $volume,
            'unit' => $unit,
            'unit_price' => $price,
            'total_price' => $totalPrice,
            'keterangan' => $keterangan,
        ]);
    }
}
