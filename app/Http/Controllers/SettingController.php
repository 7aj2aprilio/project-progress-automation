<?php

namespace App\Http\Controllers;

use App\Models\GlobalSetting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        $settings = [
            'suku_bunga_pertahun' => GlobalSetting::getValue('suku_bunga_pertahun', 12),
            'suku_bunga_perbulan' => GlobalSetting::getValue('suku_bunga_perbulan', 1),
            'pemodalan_loan' => GlobalSetting::getValue('pemodalan_loan', 100),
            'provisi_rate' => GlobalSetting::getValue('provisi_rate', 1),
            'ppn_rate' => GlobalSetting::getValue('ppn_rate', 11),
            'pph_rate' => GlobalSetting::getValue('pph_rate', 2),
            'feasibility_threshold' => GlobalSetting::getValue('feasibility_threshold', 10.89),
            'signatory_1_name' => GlobalSetting::getValue('signatory_1_name', ''),
            'signatory_1_title' => GlobalSetting::getValue('signatory_1_title', 'Mgr Product & Solution'),
            'signatory_2_name' => GlobalSetting::getValue('signatory_2_name', ''),
            'signatory_2_title' => GlobalSetting::getValue('signatory_2_title', 'Mgr Planning & Delivery'),
            'signatory_3_name' => GlobalSetting::getValue('signatory_3_name', ''),
            'signatory_3_title' => GlobalSetting::getValue('signatory_3_title', 'Mgr Marketing Sales & Solution'),
        ];

        return view('settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'suku_bunga_pertahun' => 'required|numeric',
            'suku_bunga_perbulan' => 'required|numeric',
            'pemodalan_loan' => 'required|numeric',
            'provisi_rate' => 'required|numeric',
            'ppn_rate' => 'required|numeric',
            'pph_rate' => 'required|numeric',
            'feasibility_threshold' => 'required|numeric',
            'signatory_1_name' => 'nullable|string|max:255',
            'signatory_1_title' => 'nullable|string|max:255',
            'signatory_2_name' => 'nullable|string|max:255',
            'signatory_2_title' => 'nullable|string|max:255',
            'signatory_3_name' => 'nullable|string|max:255',
            'signatory_3_title' => 'nullable|string|max:255',
        ]);

        $names = [
            'suku_bunga_pertahun' => 'Suku Bunga per tahun (%)',
            'suku_bunga_perbulan' => 'Suku Bunga per bulan (%)',
            'pemodalan_loan' => 'Pemodalan: Loan (%)',
            'provisi_rate' => 'Provisi (%)',
            'ppn_rate' => 'PPN (%)',
            'pph_rate' => 'PPH pasal 23 (%)',
            'feasibility_threshold' => 'Threshold Kelayakan (%)',
            'signatory_1_name' => 'Penandatangan 1 - Nama',
            'signatory_1_title' => 'Penandatangan 1 - Jabatan',
            'signatory_2_name' => 'Penandatangan 2 - Nama',
            'signatory_2_title' => 'Penandatangan 2 - Jabatan',
            'signatory_3_name' => 'Penandatangan 3 - Nama',
            'signatory_3_title' => 'Penandatangan 3 - Jabatan',
        ];

        foreach ($data as $key => $value) {
            GlobalSetting::updateOrCreate(
                ['key' => $key],
                ['name' => $names[$key] ?? $key, 'value' => $value ?? '']
            );
        }

        return back()->with('success', 'Pengaturan global berhasil disimpan.');
    }
}

