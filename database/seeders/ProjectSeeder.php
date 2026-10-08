<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Services\ProjectCalculator;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    public function run(): void
    {
        $project = Project::create([
            'name' => 'Proyek Gedung Kantor ABC',
            'status' => 'active',
        ]);

        $project->information()->create([
            'nama_pelanggan' => 'PT. ABC Indonesia',
            'kategori_project' => 'Gedung Kantor',
            'nama_project' => 'Pembangunan Gedung Kantor ABC',
            'lokasi_project' => 'Jakarta Selatan',
            'estimasi_mulai' => '2024-03-01',
            'estimasi_selesai' => '2025-03-01',
            'durasi_retensi' => 6,
            'pengawasan_konstruksi' => 'Sendiri',
            'tipe_bangunan' => 'Gedung Bertingkat',
            'top_pembayaran_mitra' => 'Termin 30 hari',
            'top_pembayaran_pelanggan' => 'Progress bulanan',
            'total_revenue' => 7000000000, // 7 M
            'biaya_mitra_pelaksana' => 5000000000, // 5 M
        ]);

        $project->assumption()->create([
            'suku_bunga_pertahun' => 12.00,
            'pemodalan' => 100,
            'periode_pinjaman' => 12,
            'jaminan_uang_muka_pct' => 10,
            'jaminan_penawaran_pct' => 2,
            'jaminan_pelaksanaan_pct' => 5,
            'jaminan_pemeliharaan_pct' => 5,
        ]);

        // Run calculator to populate cashflows, then fill other expenses on the cashflow rows
        $calculator = app(ProjectCalculator::class);
        $project->refresh();
        $calculator->calculate($project);

        $project->cashflows()->where('month_index', 0)->update([
            'fee_jaminan' => 50000000,
            'admin_jaminan' => 10000000,
            'car' => 25000000,
            'iuran_jasa' => 15000000,
        ]);
        $project->cashflows()->where('month_index', 1)->update([
            'biaya_pengawasan' => 100000000,
            'bop_project' => 75000000,
        ]);

        $calculator->calculate($project->fresh());
    }
}
