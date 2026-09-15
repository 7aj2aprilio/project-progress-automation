<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Profitability - {{ $project->name }}</title>
    <style>
        @page {
            margin: 14px 12px;
            size: A4 landscape;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 7.5px;
            color: #000;
            margin: 0;
            padding: 0;
            line-height: 1.25;
        }

        /* ═══ PAGE 1: PROFITABILITY ═══ */
        .main-title {
            text-align: center;
            font-size: 11px;
            font-weight: bold;
            margin-bottom: 4px;
            text-transform: uppercase;
        }

        /* Master layout table (2 columns) */
        .layout-table {
            width: 98%;
            table-layout: fixed;
            border-collapse: collapse;
            border: none;
            margin: 0 auto;
        }
        .layout-table > tbody > tr > td {
            vertical-align: top;
            border: none;
            padding: 0;
        }
        .col-left-cell {
            width: 46%;
            padding-right: 0;
        }
        .col-spacer {
            width: 6%;
        }
        .col-right-cell {
            width: 46%;
            padding-left: 0;
        }

        /* Data tables */
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        .data-table th,
        .data-table td {
            border: 0.5px solid #333;
            padding: 2px 4px;
            font-size: 7.5px;
            vertical-align: top;
        }

        .section-hdr td {
            font-weight: bold;
            background-color: #ddd;
            text-transform: uppercase;
            font-size: 7px;
            padding: 2.5px 4px;
        }
        .indent { padding-left: 10px !important; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }

        /* Kesimpulan */
        .kesp-title {
            text-align: center;
            font-size: 9px;
            font-weight: bold;
            padding: 3px;
            border: 0.5px solid #333;
            border-bottom: none;
            text-transform: uppercase;
            background-color: #eee;
        }
        .kesp-sub {
            text-align: center;
            font-size: 8px;
            padding: 2px;
            border: 0.5px solid #333;
            border-top: none;
            border-bottom: none;
        }
        .kesp-customer {
            text-align: center;
            font-size: 8px;
            font-weight: bold;
            padding: 2px;
            border: 0.5px solid #333;
            border-top: none;
        }
        .kesp-table {
            width: 100%;
            border-collapse: collapse;
        }
        .kesp-table td {
            border: 0.5px solid #333;
            padding: 2px 4px;
            font-size: 7.5px;
        }
        .bg-highlight { background-color: #e0e0e0; }
        .bg-green { background-color: #c6efce; }

        /* Signature */
        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
        }
        .sig-table td {
            border: none;
            text-align: center;
            vertical-align: bottom;
            padding: 0 10px;
            width: 33.33%;
            font-size: 8.5px;
        }
        .sig-space { height: 40px; }
        .sig-name {
            font-weight: bold;
            text-decoration: underline;
            padding-bottom: 1px;
        }
        .sig-title { font-size: 7.5px; }

        .footer-note {
            margin-top: 6px;
            font-size: 6.5px;
            font-style: italic;
            color: #444;
        }

        .page-break {
            page-break-after: always;
        }

        /* ═══ PAGE 2: CASHFLOW ═══ */
        .cf-header {
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .cf-sub {
            font-size: 7.5px;
            color: #333;
            margin-bottom: 4px;
        }
        .cf-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 6.5px;
        }
        .cf-table th,
        .cf-table td {
            border: 1px solid #000;
            padding: 1.5px 3px;
            vertical-align: middle;
            line-height: 1.2;
        }
        .cf-table thead th {
            background-color: #d9d9d9;
            font-weight: bold;
            text-align: center;
            font-size: 7px;
            padding: 3px 2px;
        }
        .cf-table thead th.col-label {
            text-align: left;
        }
        .cf-table td.row-label {
            white-space: nowrap;
            text-align: left;
            font-size: 6.5px;
            padding-left: 4px;
        }
        .cf-table td.row-label.cf-indent {
            padding-left: 12px;
        }
        .cf-table tr.cf-section-header td {
            background-color: #f2dcdb;
            font-weight: bold;
            text-transform: uppercase;
        }
        .cf-table tr.cf-section-sub td {
            background-color: #e8e8e8;
            font-weight: bold;
        }
        .cf-table tr.cf-row-cashin td { background-color: #e2e8f0; font-weight: bold; }
        .cf-table tr.cf-row-cashout td { background-color: #e2e8f0; font-weight: bold; }
        .cf-table tr.cf-row-gross td { background-color: #fef08a; font-weight: bold; }
        .cf-table tr.cf-row-gross-pph td { background-color: #fef08a; font-weight: bold; }
        .cf-table tr.cf-row-cash-margin td { background-color: #fef08a; font-weight: bold; }
        .cf-table tr.cf-row-cf-kumulatif td { background-color: #fef08a; font-weight: bold; }
        .cf-table td.cf-input-cell { background-color: #fff2cc; }
        .cf-negative { color: #cc0000; }
    </style>
</head>
<body>

@php
    $info = $project->information;
    $asumsi = $project->assumption;
    $cost = $project->costStructure;

    $fmt = function($v) { return number_format($v ?? 0, 0, ',', '.'); };
    $fmtPct = function($v, $dec = 2) { return number_format($v ?? 0, $dec, ',', '.'); };

    // Duration
    $durasiProject = 0;
    if ($info && $info->estimasi_mulai && $info->estimasi_selesai) {
        $start = \Carbon\Carbon::parse($info->estimasi_mulai);
        $end = \Carbon\Carbon::parse($info->estimasi_selesai);
        $durasiProject = $start->diffInMonths($end) ?: 1;
    } elseif ($project->cashflows->count() > 0) {
        $durasiProject = $project->cashflows->count();
    }

    $sukuBungaPerTahun = $asumsi->suku_bunga_pertahun ?? \App\Models\GlobalSetting::getValue('suku_bunga_pertahun', 11.89);
    $sukuBungaPerBulan = $asumsi->suku_bunga_perbulan ?? ($sukuBungaPerTahun / 12);
    $pemodalan = $asumsi->pemodalan ?? \App\Models\GlobalSetting::getValue('pemodalan_loan', 100);
    $provisiRate = $asumsi->provisi ?? \App\Models\GlobalSetting::getValue('provisi_rate', 1);
    $ppnRate = $asumsi->ppn ?? \App\Models\GlobalSetting::getValue('ppn_rate', 12);
    $pphRate = $asumsi->pph_23 ?? \App\Models\GlobalSetting::getValue('pph_rate', 2.65);
    $periodePinjaman = $asumsi->periode_pinjaman ?? \App\Models\GlobalSetting::getValue('periode_pinjaman', 1);

    // Revenue
    $totalCashIn = $project->cashflows->count() > 0 ? $project->cashflows->sum('cash_in') : $project->total_revenue;
    $jasaKonstruksi = $project->cashflows->sum('jasa_konstruksi');
    $managementFee = $project->cashflows->sum('management_fee');
    $managementFeePercent = $totalCashIn > 0 ? ($managementFee / $totalCashIn * 100) : 0;

    // Cost
    $biayaMitra = $cost->biaya_mitra_pelaksana ?? 0;
    $totalCost = $project->total_cost;

    // Beban
    $bebanItems = $project->beban;
    $bebanCar = $bebanItems->first(function($b) { return str_contains(strtolower($b->name), 'car') || str_contains(strtolower($b->name), 'assurance'); });
    $bebanBop = $bebanItems->first(function($b) { return str_contains(strtolower($b->name), 'bop'); });
    $carPercent = $totalCashIn > 0 ? (($bebanCar->amount ?? 0) / $totalCashIn * 100) : 0;
    $bopPercent = $totalCashIn > 0 ? (($bebanBop->amount ?? 0) / $totalCashIn * 100) : 0;

    // Jaminan
    $jaminanItems = $project->jaminan;

    // Pajak
    $pphAmount = $project->total_pph;
    $ppnObj = $project->pajak->first(function($p) { return str_contains(strtolower($p->name), 'ppn') || str_contains(strtolower($p->name), 'keluaran'); });
    $ppnAmountVal = $ppnObj->amount ?? $project->cashflows->sum('ppn_keluaran');

    // Pinjaman
    $besarPinjaman = $project->pinjaman->first(function($p) { return str_contains(strtolower($p->name), 'besar'); });
    $biayaProvisi = $project->pinjaman->first(function($p) { return str_contains(strtolower($p->name), 'provisi'); });
    $bungaPinjaman = $project->pinjaman->first(function($p) { return str_contains(strtolower($p->name), 'bunga'); });
@endphp

{{-- ═══════════════════════════════════════════ --}}
{{-- PAGE 1: PROFITABILITY                       --}}
{{-- ═══════════════════════════════════════════ --}}

<div class="main-title">TABEL PROFITABILITY PROJECT</div>

<table class="layout-table">
<tr>
{{-- LEFT COLUMN --}}
<td class="col-left-cell">
    <table class="data-table">
        <tr class="section-hdr"><td colspan="3">INFORMASI PROJECT</td></tr>
        <tr><td style="width:38%;">Nama Pelanggan</td><td colspan="2" class="text-right font-bold">{{ $info->nama_pelanggan ?? '-' }}</td></tr>
        <tr><td>Kategori Project</td><td colspan="2" class="text-right">{{ $info->kategori_project ?? '-' }}</td></tr>
        <tr><td>Nama Project</td><td colspan="2" class="text-right font-bold">{{ $info->nama_project ?? $project->name }}</td></tr>
        <tr><td>Lokasi Project</td><td colspan="2" class="text-right">{{ $info->lokasi_project ?? '-' }}</td></tr>
        <tr><td>Estimasi mulai pekerjaan (MM/YY)</td><td colspan="2" class="text-right">{{ $info->estimasi_mulai ? \Carbon\Carbon::parse($info->estimasi_mulai)->format('d-M-y') : '-' }}</td></tr>
        <tr><td>Durasi Project (bulan)</td><td colspan="2" class="text-right">{{ $durasiProject }}</td></tr>
        <tr><td>Durasi Retensi (bulan)</td><td colspan="2" class="text-right">{{ $info->durasi_retensi ?? 0 }}</td></tr>
        <tr><td>Pengawasan Konstruksi Sendiri / Menggunakan MK ?</td><td colspan="2" class="text-right">{{ $info->pengawasan_konstruksi ?? '-' }}</td></tr>
        <tr><td>Tipe Bangunan</td><td colspan="2" class="text-right">{{ $info->tipe_bangunan ?? '-' }}</td></tr>
        <tr><td>TOP Pembayaran Kepada Mitra</td><td colspan="2" class="text-right">{{ $info->top_pembayaran_mitra ?? '-' }}</td></tr>
        <tr><td>TOP Pembayaran Pelanggan</td><td colspan="2" class="text-right">{{ $info->top_pembayaran_pelanggan ?? '-' }}</td></tr>

        <tr class="section-hdr"><td colspan="3">ASUMSI-ASUMSI</td></tr>
        <tr><td>Suku Bunga per tahun</td><td colspan="2" class="text-right">{{ $fmtPct($sukuBungaPerTahun) }}%</td></tr>
        <tr><td>Suku Bunga per bulan</td><td colspan="2" class="text-right">{{ $fmtPct($sukuBungaPerBulan) }}%</td></tr>
        <tr><td>Pemodalan: Loan</td><td colspan="2" class="text-right">{{ $fmtPct($pemodalan, 0) }}%</td></tr>
        <tr><td>Provisi</td><td colspan="2" class="text-right">{{ $fmtPct($provisiRate, 0) }}%</td></tr>
        <tr><td>PPN</td><td colspan="2" class="text-right">{{ $fmtPct($ppnRate, 0) }}%</td></tr>
        <tr><td>PPh pasal 23</td><td colspan="2" class="text-right">{{ $fmtPct($pphRate) }}%</td></tr>
        <tr><td>Periode Pinjaman (Bulan)</td><td colspan="2" class="text-right">{{ $periodePinjaman }}</td></tr>

        <tr class="section-hdr">
            <td colspan="2">COST STRUCTURE / CASH OUT</td>
            <td class="text-right font-bold">{{ $fmt($totalCost) }}</td>
        </tr>
        <tr><td class="indent" colspan="2">Biaya Mitra Pelaksana (Exclude PPN)</td><td class="text-right">{{ $fmt($biayaMitra) }}</td></tr>

        <tr class="section-hdr"><td colspan="3">BEBAN LAINNYA</td></tr>
        <tr><td class="indent" colspan="2">Fee Fasilitas Jaminan (asuransi)</td><td class="text-right"></td></tr>
        <tr><td class="indent" colspan="2">Admin Fasilitas Jaminan (asuransi)</td><td class="text-right"></td></tr>
        <tr><td class="indent">Construction Assurance Risk ( CAR)</td><td class="text-right">{{ $fmtPct($carPercent) }}%</td><td class="text-right"></td></tr>
        <tr><td class="indent" colspan="2">Iuran Jasa Konstruksi</td><td class="text-right"></td></tr>
        <tr><td class="indent">Biaya Pengawasan</td><td class="text-right">0,00%</td><td class="text-right"></td></tr>
        <tr><td class="indent">BOP Project</td><td class="text-right">{{ $fmtPct($bopPercent) }}%</td><td class="text-right"></td></tr>

        <tr class="section-hdr"><td colspan="3">JAMINAN - JAMINAN</td></tr>
        @forelse($jaminanItems as $j)
            <tr><td class="indent">{{ $j->name }}</td><td class="text-right">{{ $j->percentage ? $fmtPct($j->percentage, 1) . '%' : '0,0%' }}</td><td class="text-right"></td></tr>
        @empty
            @foreach(['Jaminan Uang muka', 'Jaminan Penawaran', 'Jaminan Pelaksanaan', 'Jaminan Pemeliharaan'] as $jName)
                <tr><td class="indent">{{ $jName }}</td><td class="text-right">0,0%</td><td class="text-right"></td></tr>
            @endforeach
        @endforelse

        <tr class="section-hdr">
            <td colspan="2">REVENUE STREAM / CASH IN</td>
            <td class="text-right font-bold">{{ $fmt($totalCashIn) }}</td>
        </tr>
        <tr><td class="indent" colspan="2">Jasa Pelaksanaan konstruksi</td><td class="text-right">{{ $fmt($jasaKonstruksi ?: ($totalCashIn - $managementFee)) }}</td></tr>
        <tr><td class="indent">Management Fee GSD</td><td class="text-right">{{ $fmtPct($managementFeePercent) }}%</td><td class="text-right">{{ $fmt($managementFee) }}</td></tr>

        <tr class="section-hdr"><td colspan="3">PERPAJAKAN</td></tr>
        <tr><td class="indent" colspan="2">PPh</td><td class="text-right">{{ $fmt($pphAmount) }}</td></tr>
        <tr><td class="indent" colspan="2">PPn</td><td class="text-right">{{ $fmt($ppnAmountVal) }}</td></tr>

        <tr class="section-hdr"><td colspan="3">PINJAMAN</td></tr>
        <tr><td class="indent" colspan="2">Besar Pinjaman</td><td class="text-right">{{ $fmt($besarPinjaman->amount ?? 0) }}</td></tr>
        <tr><td class="indent" colspan="2">Biaya Provisi</td><td class="text-right">{{ $fmt($biayaProvisi->amount ?? $project->provisi) }}</td></tr>
        <tr><td class="indent" colspan="2">Bunga Pinjaman</td><td class="text-right">{{ $fmt($bungaPinjaman->amount ?? $project->bunga_pinjaman) }}</td></tr>
    </table>
</td>

{{-- ════ SPACER COLUMN ════ --}}
<td class="col-spacer"></td>

{{-- ════ RIGHT COLUMN ════ --}}
<td class="col-right-cell">
    <div class="kesp-title">KESIMPULAN ANALISIS KELAYAKAN PROJECT</div>
    <div class="kesp-sub">{{ $info->nama_project ?? $project->name }}</div>
    <div class="kesp-customer">{{ $info->nama_pelanggan ?? '-' }}</div>

    <table class="kesp-table">
        <tr>
            <td class="font-bold" style="width:40%;">REVENUE</td>
            <td style="width:16%;"></td>
            <td class="text-right font-bold" style="width:44%;">{{ $fmt($project->total_revenue) }}</td>
        </tr>
        <tr>
            <td class="font-bold">TOTAL BEBAN/CASH OUT</td>
            <td></td>
            <td class="text-right font-bold">{{ $fmt($project->total_cost) }}</td>
        </tr>
        <tr class="bg-highlight">
            <td class="font-bold">GROSS MARGIN</td>
            <td class="text-right font-bold">{{ $fmtPct($project->gross_margin_percentage) }}%</td>
            <td class="text-right font-bold">{{ $fmt($project->gross_margin) }}</td>
        </tr>
        <tr>
            <td>Total Pajak PPH</td>
            <td></td>
            <td class="text-right">{{ $fmt($project->total_pph) }}</td>
        </tr>
        <tr class="bg-highlight">
            <td class="font-bold">GROSS MARGIN + PPH</td>
            <td class="text-right font-bold">{{ $fmtPct($project->gross_margin_pph_percentage) }}%</td>
            <td class="text-right font-bold">{{ $fmt($project->gross_margin_pph) }}</td>
        </tr>
        <tr><td>Provisi</td><td></td><td class="text-right">{{ $fmt($project->provisi) }}</td></tr>
        <tr><td>Bunga Pinjaman</td><td></td><td class="text-right">{{ $fmt($project->bunga_pinjaman) }}</td></tr>
        <tr class="bg-highlight">
            <td class="font-bold">NET INCOME</td>
            <td class="text-right font-bold">{{ $fmtPct($project->net_income_percentage) }}%</td>
            <td class="text-right font-bold">{{ $fmt($project->net_income) }}</td>
        </tr>
        <tr><td>Kredit PPN</td><td></td><td class="text-right">{{ $fmt($project->kredit_ppn) }}</td></tr>
        <tr class="bg-green">
            <td class="font-bold">NET CASH FLOW</td>
            <td class="text-center font-bold" style="font-size:6.5px;">{{ $project->net_cash_flow > 0 ? 'Cashflow Positif' : 'Cashflow Negatif' }}</td>
            <td class="text-right font-bold">{{ $fmt($project->net_cash_flow) }}</td>
        </tr>
        <tr>
            <td>CF selama kontrak</td>
            <td class="text-center">{{ $project->has_cf_negatif ? 1 : 0 }}</td>
            <td class="text-center font-bold">{{ $project->has_cf_negatif ? 'Terdapat CF Negatif' : 'All CF Positif' }}</td>
        </tr>
        <tr style="border-top:1.5px solid #000; border-bottom:1.5px solid #000;">
            <td class="font-bold text-center" style="background:#d9e1f2;">KESIMPULAN</td>
            <td colspan="2" class="text-center font-bold" style="background:#d9e1f2; font-size:7px;">{{ $project->kesimpulan_kelayakan_detail }}</td>
        </tr>
        <tr><td colspan="3" style="border-left:none;border-right:none;padding:0;height:4px;"></td></tr>
        <tr style="border-top:1.5px solid #000;">
            <td class="font-bold">REVENUE INCL PPN</td>
            <td class="text-center font-bold">11/12*{{ \App\Models\GlobalSetting::getValue('ppn_rate', 12) }}%</td>
            <td class="text-right font-bold">{{ $fmt($project->revenue_incl_ppn) }}</td>
        </tr>
        <tr><td class="font-bold" colspan="3" style="background:#eee;">Notes lain-lain:</td></tr>
        <tr><td colspan="2" class="indent">Biaya Mitra Pelaksana (Exclude PPN)</td><td class="text-right">{{ $fmt($project->cashflows->sum('biaya_mitra') ?: $biayaMitra) }}</td></tr>
        <tr><td colspan="2" class="indent">BOP Project</td><td class="text-right">{{ $fmt($project->cashflows->sum('bop_project') ?: ($bebanBop->amount ?? 0)) }}</td></tr>
        <tr><td colspan="2" class="indent">Management Fee GSD</td><td class="text-right">{{ $fmt($managementFee) }}</td></tr>
    </table>

    <div class="footer-note">
        *Minimal Net Income pekerjaan ini sesuai WACC dan suku bunga acuan sebesar {{ $fmtPct($threshold) }}%
    </div>

    {{-- Signatures --}}
    <table class="sig-table" style="margin-top: 80px;">
        <tr><td class="sig-space"></td><td class="sig-space"></td><td class="sig-space"></td></tr>
        <tr>
            @foreach($signatories as $sig)
                <td>
                    @if(!empty($sig['name']))
                        <div class="sig-name">{{ $sig['name'] }}</div>
                    @else
                        <div style="height:14px; border-bottom:1px solid #000; width:60%; margin:0 auto;"></div>
                    @endif
                    <div class="sig-title">{{ $sig['title'] }}</div>
                </td>
            @endforeach
        </tr>
    </table>
</td>
</tr>
</table>


{{-- ═══════════════════════════════════════════ --}}
{{-- PAGE 2: CASHFLOW                            --}}
{{-- ═══════════════════════════════════════════ --}}
<div class="page-break"></div>

@php
    $cashflows = $project->cashflows;
    $totalMonths = $cashflows->count();

    $cfFmt = function($v) {
        $v = $v ?? 0;
        if (abs($v) < 0.5) return '-';
        if ($v < 0) return '(' . number_format(abs($v), 0, ',', '.') . ')';
        return number_format($v, 0, ',', '.');
    };
    $cfPct = function($v) {
        if (abs($v) < 0.001) return '';
        return number_format($v, 1, '.', '') . '%';
    };

    $cfTotalCashIn = $cashflows->sum('cash_in');
    $cfTotalCashOut = $cashflows->sum('cash_out');
    $cfTotalGrossMargin = $cashflows->sum('gross_margin');
    $cfTotalPph = $cashflows->sum('pph');
    $cfTotalGrossMarginPph = $cfTotalGrossMargin - $cfTotalPph;
    $cfTotalCashMargin = $cashflows->sum('cash_margin');
@endphp

<div class="cf-header">CASHFLOW PROJECT</div>
<div class="cf-sub">{{ $project->name }} — {{ $info->nama_pelanggan ?? '' }}</div>

@if($totalMonths > 0)
<table class="cf-table">
    <thead>
        <tr>
            <th class="col-label" style="width:140px; min-width:140px;">Jangka Waktu</th>
            <th style="width:70px; min-width:70px;">Total</th>
            @foreach($cashflows as $cf)
                <th>{{ $cf->month_index }}<br><span style="font-weight:normal; font-size:5.5px;">{{ $cf->month_date ? \Carbon\Carbon::parse($cf->month_date)->format('d/m/y') : '' }}</span></th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        <tr class="cf-section-header"><td class="row-label" colspan="{{ $totalMonths + 2 }}">TOP (progress)</td></tr>
        <tr>
            <td class="row-label">% PROGRESS PEKERJAAN</td>
            <td class="text-right font-bold">{{ $cfPct($cashflows->max('pct_progress')) }}</td>
            @foreach($cashflows as $cf)<td class="text-center">{{ $cfPct($cf->pct_progress) }}</td>@endforeach
        </tr>
        <tr>
            <td class="row-label">% TERM OF PAYMENT PELANGGAN</td>
            <td class="text-right font-bold cf-input-cell">{{ $cfPct($cashflows->sum('pct_top_pelanggan')) }}</td>
            @foreach($cashflows as $cf)<td class="text-center cf-input-cell">{{ $cfPct($cf->pct_top_pelanggan) }}</td>@endforeach
        </tr>
        <tr>
            <td class="row-label">% TERM OF PAYMENT KEPADA MITRA</td>
            <td class="text-right font-bold cf-input-cell">{{ $cfPct($cashflows->sum('pct_top_mitra')) }}</td>
            @foreach($cashflows as $cf)<td class="text-center cf-input-cell">{{ $cfPct($cf->pct_top_mitra) }}</td>@endforeach
        </tr>

        <tr class="cf-row-cashin">
            <td class="row-label font-bold">REVENUE STREAM / CASH IN</td>
            <td class="text-right font-bold">{{ $cfFmt($cfTotalCashIn) }}</td>
            @foreach($cashflows as $cf)<td class="text-right font-bold">{{ $cfFmt($cf->cash_in) }}</td>@endforeach
        </tr>
        <tr>
            <td class="row-label cf-indent">Jasa pelaksanaan konstruksi</td>
            <td class="text-right">{{ $cfFmt($cashflows->sum('jasa_konstruksi')) }}</td>
            @foreach($cashflows as $cf)<td class="text-right">{{ $cfFmt($cf->jasa_konstruksi) }}</td>@endforeach
        </tr>
        <tr>
            <td class="row-label cf-indent">Management Fee GSD</td>
            <td class="text-right">{{ $cfFmt($cashflows->sum('management_fee')) }}</td>
            @foreach($cashflows as $cf)<td class="text-right">{{ $cfFmt($cf->management_fee) }}</td>@endforeach
        </tr>

        <tr class="cf-row-cashout">
            <td class="row-label font-bold">COST STRUCTURE / CASH OUT</td>
            <td class="text-right font-bold">{{ $cfFmt($cfTotalCashOut) }}</td>
            @foreach($cashflows as $cf)<td class="text-right font-bold">{{ $cfFmt($cf->cash_out) }}</td>@endforeach
        </tr>
        <tr>
            <td class="row-label cf-indent">Biaya Mitra Pelaksana (Exclude PPN)</td>
            <td class="text-right">{{ $cfFmt($cashflows->sum('biaya_mitra')) }}</td>
            @foreach($cashflows as $cf)<td class="text-right">{{ $cfFmt($cf->biaya_mitra) }}</td>@endforeach
        </tr>

        <tr class="cf-section-sub"><td class="row-label" colspan="{{ $totalMonths + 2 }}">BEBAN LAINNYA</td></tr>
        @foreach([
            ['Fee Fasilitas Jaminan', 'fee_jaminan'],
            ['Admin Fasilitas Jaminan (asuransi)', 'admin_jaminan'],
            ['Construction Assurance Risk ( CAR)', 'car'],
            ['Iuran Jasa Konstruksi', 'iuran_jasa'],
            ['Biaya Pengawasan', 'biaya_pengawasan'],
            ['BOP Project', 'bop_project'],
        ] as [$label, $field])
            <tr>
                <td class="row-label cf-indent">{{ $label }}</td>
                <td class="text-right">{{ $cfFmt($cashflows->sum($field)) }}</td>
                @foreach($cashflows as $cf)<td class="text-right">{{ $cfFmt($cf->$field) }}</td>@endforeach
            </tr>
        @endforeach

        <tr class="cf-row-gross">
            <td class="row-label font-bold">GROSS MARGIN / EBIT</td>
            <td class="text-right font-bold">{{ $cfFmt($cfTotalGrossMargin) }}</td>
            @foreach($cashflows as $cf)<td class="text-right font-bold">{{ $cfFmt($cf->gross_margin) }}</td>@endforeach
        </tr>
        <tr>
            <td class="row-label cf-indent">Pengurangan pph 23</td>
            <td class="text-right">{{ $cfFmt($cfTotalPph) }}</td>
            @foreach($cashflows as $cf)<td class="text-right">{{ $cfFmt($cf->pph) }}</td>@endforeach
        </tr>

        <tr class="cf-section-sub"><td class="row-label" colspan="{{ $totalMonths + 2 }}">PPn yang harus dibayarkan</td></tr>
        <tr>
            <td class="row-label cf-indent">PPn Keluaran</td>
            <td class="text-right">{{ $cfFmt($cashflows->sum('ppn_keluaran')) }}</td>
            @foreach($cashflows as $cf)<td class="text-right">{{ $cfFmt($cf->ppn_keluaran) }}</td>@endforeach
        </tr>
        <tr>
            <td class="row-label cf-indent">PPn Masukan</td>
            <td class="text-right">{{ $cfFmt($cashflows->sum('ppn_masukan')) }}</td>
            @foreach($cashflows as $cf)<td class="text-right">{{ $cfFmt($cf->ppn_masukan) }}</td>@endforeach
        </tr>
        <tr>
            <td class="row-label cf-indent font-bold">Kredit PPn</td>
            <td class="text-right font-bold">{{ $cfFmt($cashflows->sum('kredit_ppn')) }}</td>
            @foreach($cashflows as $cf)<td class="text-right font-bold">{{ $cfFmt($cf->kredit_ppn) }}</td>@endforeach
        </tr>

        <tr class="cf-row-gross-pph">
            <td class="row-label font-bold">GROSS MARGIN + PPH</td>
            <td class="text-right font-bold">{{ $cfFmt($cfTotalGrossMarginPph) }}</td>
            @foreach($cashflows as $cf)<td class="text-right font-bold">{{ $cfFmt($cf->gross_margin - $cf->pph) }}</td>@endforeach
        </tr>

        <tr><td colspan="{{ $totalMonths + 2 }}" style="border-left:none;border-right:none;padding:1px;height:3px;"></td></tr>

        @foreach([
            ['Penarikan pinjaman', 'penarikan_pinjaman'],
            ['Pembayaran Pokok', 'pembayaran_pokok'],
            ['Biaya Provisi', 'biaya_provisi'],
            ['Beban Bunga', 'beban_bunga'],
        ] as [$label, $field])
            <tr>
                <td class="row-label cf-indent">{{ $label }}</td>
                <td class="text-right">{{ $cfFmt($cashflows->sum($field)) }}</td>
                @foreach($cashflows as $cf)<td class="text-right">{{ $cfFmt($cf->$field) }}</td>@endforeach
            </tr>
        @endforeach

        <tr class="cf-row-cash-margin">
            <td class="row-label font-bold">CASH MARGIN</td>
            <td class="text-right font-bold">{{ $cfFmt($cfTotalCashMargin) }}</td>
            @foreach($cashflows as $cf)<td class="text-right font-bold">{{ $cfFmt($cf->cash_margin) }}</td>@endforeach
        </tr>
        <tr class="cf-row-cf-kumulatif">
            <td class="row-label font-bold">CASHFLOW</td>
            <td class="text-right font-bold">{{ $cfFmt($cashflows->last()->cash_flow_kumulatif ?? 0) }}</td>
            @foreach($cashflows as $cf)
                <td class="text-right font-bold {{ $cf->cash_flow_kumulatif < 0 ? 'cf-negative' : '' }}">{{ $cfFmt($cf->cash_flow_kumulatif) }}</td>
            @endforeach
        </tr>
    </tbody>
</table>

{{-- Loan Schedule --}}
@php $hasLoan = $cashflows->sum('pembayaran_pokok') > 0 || $cashflows->sum('beban_bunga') > 0; @endphp
@if($hasLoan)
<table style="width:auto; border-collapse:collapse; font-size:6.5px; margin-top:8px;">
    <thead>
        <tr>
            <th style="border:1px solid #000; background:#d9d9d9; padding:2px 4px; width:80px;"></th>
            @foreach($cashflows as $cf)
                @if($cf->pembayaran_pokok > 0 || $cf->beban_bunga > 0)
                    <th style="border:1px solid #000; background:#d9d9d9; padding:2px 4px;">CS {{ $cf->month_index }}</th>
                @endif
            @endforeach
            <th style="border:1px solid #000; background:#d9d9d9; padding:2px 4px;">TOTAL</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td style="border:1px solid #000; padding:2px 4px; font-weight:bold;">Pokok</td>
            @foreach($cashflows as $cf)
                @if($cf->pembayaran_pokok > 0 || $cf->beban_bunga > 0)
                    <td class="text-right" style="border:1px solid #000; padding:2px 4px;">{{ $cfFmt($cf->pembayaran_pokok) }}</td>
                @endif
            @endforeach
            <td class="text-right font-bold" style="border:1px solid #000; padding:2px 4px;">{{ $cfFmt($cashflows->sum('pembayaran_pokok')) }}</td>
        </tr>
        <tr>
            <td style="border:1px solid #000; padding:2px 4px; font-weight:bold;">Bunga</td>
            @foreach($cashflows as $cf)
                @if($cf->pembayaran_pokok > 0 || $cf->beban_bunga > 0)
                    <td class="text-right" style="border:1px solid #000; padding:2px 4px;">{{ $cfFmt($cf->beban_bunga) }}</td>
                @endif
            @endforeach
            <td class="text-right font-bold" style="border:1px solid #000; padding:2px 4px;">{{ $cfFmt($cashflows->sum('beban_bunga')) }}</td>
        </tr>
    </tbody>
</table>
@endif

@else
    <p style="text-align:center; color:#666; padding:20px;">Data cashflow belum tersedia.</p>
@endif

</body>
</html>
