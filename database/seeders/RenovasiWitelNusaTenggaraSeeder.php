<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\ProjectWeek;
use App\Models\WeeklyReport;
use App\Models\WorkItem;
use App\Services\ProjectCalculator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RenovasiWitelNusaTenggaraSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $projectName = 'Renovasi gedung witel nusa tenggara periode TW 3 Tahun 2026';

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
                    'kategori_project' => 'Renovasi Gedung',
                    'nama_project' => $projectName,
                    'lokasi_project' => 'Pulau Gili Trawangan, Nusa Tenggara Barat',
                    'estimasi_mulai' => '2026-09-22',
                    'estimasi_selesai' => '2026-10-16',
                    'pengawasan_konstruksi' => 'Sendiri',
                    'tipe_bangunan' => 'Gedung Kantor Witel',
                    'top_pembayaran_mitra' => 'Termin 100%',
                    'top_pembayaran_pelanggan' => 'Progress Selesai',
                    'total_revenue' => 56272400,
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
                    'biaya_mitra_pelaksana' => 56272400,
                ]
            );

            if ($project->revenues()->count() === 0) {
                $project->revenues()->create([
                    'name' => 'Pendapatan Renovasi Gedung Witel',
                    'amount' => 56272400,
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

            // 5. Setup Project Weeks & Weekly Reports (22 Sep 2026 - 16 Oct 2026)
            $weeksData = [
                [
                    'week_number' => 1,
                    'start_date' => '2026-09-22',
                    'end_date' => '2026-09-28',
                    'notes' => 'Minggu 1: Mobilisasi & Persiapan',
                ],
                [
                    'week_number' => 2,
                    'start_date' => '2026-09-29',
                    'end_date' => '2026-10-05',
                    'notes' => 'Minggu 2: Pekerjaan Atap & Plafon',
                ],
                [
                    'week_number' => 3,
                    'start_date' => '2026-10-06',
                    'end_date' => '2026-10-12',
                    'notes' => 'Minggu 3: Kusen Pintu & Pengecatan',
                ],
                [
                    'week_number' => 4,
                    'start_date' => '2026-10-13',
                    'end_date' => '2026-10-16',
                    'notes' => 'Minggu 4: Finishing Pintu Gerbang & Pembersihan',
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

            // I. PEKERJAAN PERSIAPAN DAN PEMBONGKARAN
            $persiapan = WorkItem::create([
                'project_id' => $project->id,
                'parent_id' => null,
                'type' => 'main',
                'name' => 'PEKERJAAN PERSIAPAN DAN PEMBONGKARAN',
                'total_price' => 4079400,
            ]);
            $this->createItem($project->id, $persiapan->id, 'Mobilisasi Tukang dan Material ke Pulau Gili Trawangan', 3.00, 'rit', 1250000, 3750000);
            $this->createItem($project->id, $persiapan->id, 'Pembongkaran Atap', 54.00, 'm2', 6100, 329400);

            // II. PEKERJAAN ATAP GEDUNG GILI TRAWANGAN
            $atap = WorkItem::create([
                'project_id' => $project->id,
                'parent_id' => null,
                'type' => 'main',
                'name' => 'PEKERJAAN ATAP GEDUNG GILI TRAWANGAN',
                'total_price' => 13490280,
            ]);
            $this->createItem($project->id, $atap->id, 'Pengaman Terpal untuk atap dan perangkat', 54.00, 'm2', 28920, 1561680);
            $this->createItem($project->id, $atap->id, 'Pasang Atap Spandek', 54.00, 'm2', 220900, 11928600);

            // III. PEK. KUSEN PINTU ALLUMUNIUM
            $kusen = WorkItem::create([
                'project_id' => $project->id,
                'parent_id' => null,
                'type' => 'main',
                'name' => 'PEK. KUSEN PINTU ALLUMUNIUM',
                'total_price' => 16006920,
            ]);
            $this->createItem($project->id, $kusen->id, 'Pek. Bongkar Pintu dan Kusen kayu', 2.00, 'unit', 53100, 106200);
            $this->createItem($project->id, $kusen->id, 'Kusen Pintu Aluminium', 10.00, "m'", 185000, 1850000);
            $this->createItem($project->id, $kusen->id, 'Pintu Alluminium Natural', 8.40, 'm2', 1523300, 12795720);
            $this->createItem($project->id, $kusen->id, 'Pasang Kunci Tanam + handle Kamar Mandi', 2.00, 'unit', 352700, 705400);
            $this->createItem($project->id, $kusen->id, 'Pasang Engsel Pintu/ Buah', 4.00, 'unit', 137400, 549600);

            // IV. PEKERJAAN PLAPON
            $plapon = WorkItem::create([
                'project_id' => $project->id,
                'parent_id' => null,
                'type' => 'main',
                'name' => 'PEKERJAAN PLAPON',
                'total_price' => 6823400,
            ]);
            $this->createItem($project->id, $plapon->id, 'Pembongkaran Rangka & Plafond Eksisting', 18.00, 'm2', 19400, 349200);
            $this->createItem($project->id, $plapon->id, 'Pas. Plafond Gypsum Board 9 Mm, Rgk Hollow', 18.00, 'm2', 225400, 4057200);
            $this->createItem($project->id, $plapon->id, 'Pengecatan Plafond', 70.00, 'm2', 33100, 2317000);
            $this->createItem($project->id, $plapon->id, 'Bongkar Pasang Lampu Existing', 2.00, 'unit', 50000, 100000);

            // V. PEKERJAAN PENGECATAN GEDUNG GILI TRAWANGAN
            $pengecatan = WorkItem::create([
                'project_id' => $project->id,
                'parent_id' => null,
                'type' => 'main',
                'name' => 'PEKERJAAN PENGECATAN GEDUNG GILI TRAWANGAN',
                'total_price' => 11752800,
            ]);
            $this->createItem($project->id, $pengecatan->id, 'Pengecatan Dinding Luar', 108.00, 'm2', 41900, 4525200);
            $this->createItem($project->id, $pengecatan->id, 'Pengecatan Dinding Dalam', 150.00, 'm2', 33100, 4965000);
            $this->createItem($project->id, $pengecatan->id, 'Pengecatan Pagar Tembok', 54.00, 'm2', 41900, 2262600);

            // VI. PEKERJAAN PINTU GERBANG
            $gerbang = WorkItem::create([
                'project_id' => $project->id,
                'parent_id' => null,
                'type' => 'main',
                'name' => 'PEKERJAAN PINTU GERBANG',
                'total_price' => 4119600,
            ]);
            $this->createItem($project->id, $gerbang->id, 'Perbaikan dan Pengelasan Engsel Pintu gerbang', 84.00, 'titik', 34200, 2872800);
            $this->createItem($project->id, $gerbang->id, 'Pengecatan Pintu Gerbang', 4.50, 'm2', 79600, 358200);
            $this->createItem($project->id, $gerbang->id, 'Pek. Pembersihan & Pembuangan Puing', 2.00, 'rit', 444300, 888600);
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
