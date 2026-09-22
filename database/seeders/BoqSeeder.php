<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\WorkItem;

class BoqSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $projectId = 18;

        // Clear existing
        WorkItem::where('project_id', $projectId)->delete();

        // Cat 1
        $cat1 = WorkItem::create([
            'project_id' => $projectId,
            'type' => 'main',
            'name' => 'Pekerjaan Bongkar Façade dan Perbaikan Atap',
        ]);

        $items1 = [
            ['Sewa scafolding', 'set', 10, 57500],
            ['Pek. Bongkar ACP', 'm2', 60.7, 178900],
            ['Pembongkaran Genteng', 'm2', 44, 5200],
            ['Pembongkaran Bubungan Genteng', "m'", 2, 13500],
            ['Pembongkaran Talang', 'm2', 62, 13500],
            ['Pembongkaran Rangka Atap', 'm2', 44, 19000],
            ['Pemasangan Rangka atap', 'm2', 44, 387200],
            ['Pasang genteng existing', 'm2', 44, 39500],
            ['Pasang Bubungan genteng baru', "m'", 14, 215100],
            ['Pasang Talang', "m'", 62, 356700],
            ['Aquaproof Bubungan Genteng', 'm2', 5.6, 171200],
            ['Pek. Bongkar Sign GRAPARI', 'unit', 6.3, 236200],
            ['Pek. Pasang kembali Sign GRAPARI (termasuk Penambahan)', 'm2', 6.3, 483900],
        ];

        foreach ($items1 as $item) {
            WorkItem::create([
                'project_id' => $projectId,
                'parent_id' => $cat1->id,
                'type' => 'item',
                'name' => $item[0],
                'unit' => $item[1],
                'volume' => $item[2],
                'unit_price' => $item[3],
                'total_price' => $item[2] * $item[3],
            ]);
        }

        // Cat 2
        $cat2 = WorkItem::create([
            'project_id' => $projectId,
            'type' => 'main',
            'name' => 'PEKERJAAN LUAR GEDUNG',
        ]);

        $items2 = [
            ['Bongkar Atap Kanopi', 'm2', 22, 10400],
            ['Pasang kanopi rangka hollow besi', 'm2', 22, 603500],
            ['Pas. atap galvalume spandek', 'm2', 22, 229000],
            ['Pasang Plafon GRC', 'm2', 22, 289600],
            ['Pengecatan Plafon (Eksterior)', 'm2', 22, 46500],
            ['Penggantian instalasi kabel', 'titik', 6, 380100],
            ['Penggantian Lampu LED Teras', 'titik', 6, 229900],
            ['Penggantian Lampu LED Gedung', 'titik', 20, 202100],
            ['Penggantian Armature Lampu', 'titik', 20, 204000],
            ['Pembongkaran plafon teras lama', 'm2', 51, 23000],
            ['Pasang Plafon GRC Teras', 'm2', 51, 289600],
            ['Pengecatan Plafon Teras', 'm2', 51, 46500],
            ['Pemasangan Listplank GRC', "m'", 49, 91300],
            ['Pengecatan Lisplang baru', 'm2', 14.7, 91500],
            ['Pengecatan Dinding luar gedung', 'm2', 96.62, 46500],
            ['Pembersihan Lokasi dan buang puing', 'rit', 4, 500400],
        ];

        foreach ($items2 as $item) {
            WorkItem::create([
                'project_id' => $projectId,
                'parent_id' => $cat2->id,
                'type' => 'item',
                'name' => $item[0],
                'unit' => $item[1],
                'volume' => $item[2],
                'unit_price' => $item[3],
                'total_price' => $item[2] * $item[3],
            ]);
        }
    }
}
