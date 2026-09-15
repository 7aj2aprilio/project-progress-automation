<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Cashflow Project - {{ $project->name }}</title>
    <style>
        @page {
            margin: 12px 10px;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 7px;
            color: #000;
            margin: 0;
            padding: 0;
            line-height: 1.2;
        }

        /* Header */
        .header-title {
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .header-sub {
            font-size: 7.5px;
            color: #333;
            margin-bottom: 6px;
        }

        /* Main table */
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
            background-color: #d9d9d9;
        }

        /* Row label column */
        .cf-table td.row-label {
            white-space: nowrap;
            text-align: left;
            font-size: 6.5px;
            padding-left: 4px;
        }
        .cf-table td.row-label.indent {
            padding-left: 12px;
        }

        /* Section header rows */
        .cf-table tr.section-header td {
            background-color: #f2dcdb;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 6.5px;
        }
        .cf-table tr.section-sub td {
            background-color: #e8e8e8;
            font-weight: bold;
            font-size: 6.5px;
        }

        /* Highlighted rows */
        .cf-table tr.row-cashin td {
            background-color: #e2e8f0;
            font-weight: bold;
        }
        .cf-table tr.row-cashout td {
            background-color: #e2e8f0;
            font-weight: bold;
        }
        .cf-table tr.row-gross td {
            background-color: #fef08a;
            font-weight: bold;
        }
        .cf-table tr.row-gross-pph td {
            background-color: #fef08a;
            font-weight: bold;
        }
        .cf-table tr.row-cash-margin td {
            background-color: #fef08a;
            font-weight: bold;
        }
        .cf-table tr.row-cf-kumulatif td {
            background-color: #fef08a;
            font-weight: bold;
        }

        /* Yellow input cells */
        .cf-table td.input-cell {
            background-color: #fff2cc;
        }

        /* Number formatting */
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .font-bold {
            font-weight: bold;
        }

        /* Negative values */
        .negative {
            color: #cc0000;
        }
        .negative-bracket {
            color: #cc0000;
        }

        /* Loan schedule section */
        .loan-section {
            margin-top: 8px;
        }
        .loan-table {
            border-collapse: collapse;
            font-size: 6.5px;
            float: right;
        }
        .loan-table th,
        .loan-table td {
            border: 1px solid #000;
            padding: 1.5px 3px;
        }
        .loan-table th {
            background-color: #d9d9d9;
            font-weight: bold;
            text-align: center;
        }

        .page-break {
            page-break-after: always;
        }

        .clearfix::after {
            content: "";
            display: table;
            clear: both;
        }
    </style>
</head>
<body>

@php
    $info = $project->information;
    $cashflows = $project->cashflows;
    $totalMonths = $cashflows->count();

    // Format helper: show number without Rp prefix, with thousand separator
    // Negative values shown in parentheses
    $fmt = function($v) {
        $v = $v ?? 0;
        if (abs($v) < 0.5) return '-';
        if ($v < 0) return '(' . number_format(abs($v), 0, ',', '.') . ')';
        return number_format($v, 0, ',', '.');
    };

    // Percentage format
    $fmtPct = function($v) {
        if (abs($v) < 0.001) return '';
        return number_format($v, 1, '.', '') . '%';
    };

    // Compute totals
    $totalCashIn = $cashflows->sum('cash_in');
    $totalCashOut = $cashflows->sum('cash_out');
    $totalJasaKonstruksi = $cashflows->sum('jasa_konstruksi');
    $totalManagementFee = $cashflows->sum('management_fee');
    $totalBiayaMitra = $cashflows->sum('biaya_mitra');
    $totalFeeJaminan = $cashflows->sum('fee_jaminan');
    $totalAdminJaminan = $cashflows->sum('admin_jaminan');
    $totalCar = $cashflows->sum('car');
    $totalIuranJasa = $cashflows->sum('iuran_jasa');
    $totalBiayaPengawasan = $cashflows->sum('biaya_pengawasan');
    $totalBopProject = $cashflows->sum('bop_project');
    $totalGrossMargin = $cashflows->sum('gross_margin');
    $totalPph = $cashflows->sum('pph');
    $totalPpnKeluaran = $cashflows->sum('ppn_keluaran');
    $totalPpnMasukan = $cashflows->sum('ppn_masukan');
    $totalKreditPpn = $cashflows->sum('kredit_ppn');
    $totalGrossMarginPph = $totalGrossMargin - $totalPph;
    $totalPenarikan = $cashflows->sum('penarikan_pinjaman');
    $totalPembayaran = $cashflows->sum('pembayaran_pokok');
    $totalProvisi = $cashflows->sum('biaya_provisi');
    $totalBebanBunga = $cashflows->sum('beban_bunga');
    $totalCashMargin = $cashflows->sum('cash_margin');

    // Percentage computations
    $maxProgress = $cashflows->max('pct_progress');
    $totalTopPelanggan = $cashflows->sum('pct_top_pelanggan');
    $totalTopMitra = $cashflows->sum('pct_top_mitra');
@endphp

<div class="header-title">CASHFLOW PROJECT</div>
<div class="header-sub">{{ $project->name }} — {{ $info->nama_pelanggan ?? '' }}</div>

@if($totalMonths > 0)
<table class="cf-table">
    <thead>
        <tr>
            <th class="col-label" style="width: 140px; min-width: 140px;">Jangka Waktu</th>
            <th style="width: 70px; min-width: 70px;">Total</th>
            @foreach($cashflows as $cf)
                <th>
                    {{ $cf->month_index }}<br>
                    <span style="font-weight: normal; font-size: 5.5px;">
                        {{ $cf->month_date ? \Carbon\Carbon::parse($cf->month_date)->format('d/m/y') : '' }}
                    </span>
                </th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        {{-- TOP (progress) header --}}
        <tr class="section-header">
            <td class="row-label" colspan="{{ $totalMonths + 2 }}">TOP (progress)</td>
        </tr>

        {{-- % Progress Pekerjaan --}}
        <tr>
            <td class="row-label">% PROGRESS PEKERJAAN</td>
            <td class="text-right font-bold">{{ $fmtPct($maxProgress) }}</td>
            @foreach($cashflows as $cf)
                <td class="text-center">{{ $fmtPct($cf->pct_progress) }}</td>
            @endforeach
        </tr>

        {{-- % TOP Pelanggan --}}
        <tr>
            <td class="row-label">% TERM OF PAYMENT PELANGGAN</td>
            <td class="text-right font-bold input-cell">{{ $fmtPct($totalTopPelanggan) }}</td>
            @foreach($cashflows as $cf)
                <td class="text-center input-cell">{{ $fmtPct($cf->pct_top_pelanggan) }}</td>
            @endforeach
        </tr>

        {{-- % TOP Mitra --}}
        <tr>
            <td class="row-label">% TERM OF PAYMENT KEPADA MITRA</td>
            <td class="text-right font-bold input-cell">{{ $fmtPct($totalTopMitra) }}</td>
            @foreach($cashflows as $cf)
                <td class="text-center input-cell">{{ $fmtPct($cf->pct_top_mitra) }}</td>
            @endforeach
        </tr>

        {{-- REVENUE STREAM / CASH IN --}}
        <tr class="row-cashin">
            <td class="row-label font-bold">REVENUE STREAM / CASH IN</td>
            <td class="text-right font-bold">{{ $fmt($totalCashIn) }}</td>
            @foreach($cashflows as $cf)
                <td class="text-right font-bold">{{ $fmt($cf->cash_in) }}</td>
            @endforeach
        </tr>
        <tr>
            <td class="row-label indent">Jasa pelaksanaan konstruksi</td>
            <td class="text-right">{{ $fmt($totalJasaKonstruksi) }}</td>
            @foreach($cashflows as $cf)
                <td class="text-right">{{ $fmt($cf->jasa_konstruksi) }}</td>
            @endforeach
        </tr>
        <tr>
            <td class="row-label indent">Management Fee GSD</td>
            <td class="text-right">{{ $fmt($totalManagementFee) }}</td>
            @foreach($cashflows as $cf)
                <td class="text-right">{{ $fmt($cf->management_fee) }}</td>
            @endforeach
        </tr>

        {{-- COST STRUCTURE / CASH OUT --}}
        <tr class="row-cashout">
            <td class="row-label font-bold">COST STRUCTURE / CASH OUT</td>
            <td class="text-right font-bold">{{ $fmt($totalCashOut) }}</td>
            @foreach($cashflows as $cf)
                <td class="text-right font-bold">{{ $fmt($cf->cash_out) }}</td>
            @endforeach
        </tr>
        <tr>
            <td class="row-label indent">Biaya Mitra Pelaksana (Exclude PPN)</td>
            <td class="text-right">{{ $fmt($totalBiayaMitra) }}</td>
            @foreach($cashflows as $cf)
                <td class="text-right">{{ $fmt($cf->biaya_mitra) }}</td>
            @endforeach
        </tr>

        {{-- BEBAN LAINNYA --}}
        <tr class="section-sub">
            <td class="row-label" colspan="{{ $totalMonths + 2 }}">BEBAN LAINNYA</td>
        </tr>
        <tr>
            <td class="row-label indent">Fee Fasilitas Jaminan</td>
            <td class="text-right">{{ $fmt($totalFeeJaminan) }}</td>
            @foreach($cashflows as $cf)
                <td class="text-right">{{ $fmt($cf->fee_jaminan) }}</td>
            @endforeach
        </tr>
        <tr>
            <td class="row-label indent">Admin Fasilitas Jaminan (asuransi)</td>
            <td class="text-right">{{ $fmt($totalAdminJaminan) }}</td>
            @foreach($cashflows as $cf)
                <td class="text-right">{{ $fmt($cf->admin_jaminan) }}</td>
            @endforeach
        </tr>
        <tr>
            <td class="row-label indent">Construction Assurance Risk ( CAR)</td>
            <td class="text-right">{{ $fmt($totalCar) }}</td>
            @foreach($cashflows as $cf)
                <td class="text-right">{{ $fmt($cf->car) }}</td>
            @endforeach
        </tr>
        <tr>
            <td class="row-label indent">Iuran Jasa Konstruksi</td>
            <td class="text-right">{{ $fmt($totalIuranJasa) }}</td>
            @foreach($cashflows as $cf)
                <td class="text-right">{{ $fmt($cf->iuran_jasa) }}</td>
            @endforeach
        </tr>
        <tr>
            <td class="row-label indent">Biaya Pengawasan</td>
            <td class="text-right">{{ $fmt($totalBiayaPengawasan) }}</td>
            @foreach($cashflows as $cf)
                <td class="text-right">{{ $fmt($cf->biaya_pengawasan) }}</td>
            @endforeach
        </tr>
        <tr>
            <td class="row-label indent">BOP Project</td>
            <td class="text-right">{{ $fmt($totalBopProject) }}</td>
            @foreach($cashflows as $cf)
                <td class="text-right">{{ $fmt($cf->bop_project) }}</td>
            @endforeach
        </tr>

        {{-- GROSS MARGIN / EBIT --}}
        <tr class="row-gross">
            <td class="row-label font-bold">GROSS MARGIN / EBIT</td>
            <td class="text-right font-bold">{{ $fmt($totalGrossMargin) }}</td>
            @foreach($cashflows as $cf)
                <td class="text-right font-bold">{{ $fmt($cf->gross_margin) }}</td>
            @endforeach
        </tr>

        {{-- PPH --}}
        <tr>
            <td class="row-label indent">Pengurangan pph 23</td>
            <td class="text-right">{{ $fmt($totalPph) }}</td>
            @foreach($cashflows as $cf)
                <td class="text-right">{{ $fmt($cf->pph) }}</td>
            @endforeach
        </tr>

        {{-- PPN --}}
        <tr class="section-sub">
            <td class="row-label" colspan="{{ $totalMonths + 2 }}">PPn yang harus dibayarkan</td>
        </tr>
        <tr>
            <td class="row-label indent">PPn Keluaran</td>
            <td class="text-right">{{ $fmt($totalPpnKeluaran) }}</td>
            @foreach($cashflows as $cf)
                <td class="text-right">{{ $fmt($cf->ppn_keluaran) }}</td>
            @endforeach
        </tr>
        <tr>
            <td class="row-label indent">PPn Masukan</td>
            <td class="text-right">{{ $fmt($totalPpnMasukan) }}</td>
            @foreach($cashflows as $cf)
                <td class="text-right">{{ $fmt($cf->ppn_masukan) }}</td>
            @endforeach
        </tr>
        <tr>
            <td class="row-label indent font-bold">Kredit PPn</td>
            <td class="text-right font-bold">{{ $fmt($totalKreditPpn) }}</td>
            @foreach($cashflows as $cf)
                <td class="text-right font-bold">{{ $fmt($cf->kredit_ppn) }}</td>
            @endforeach
        </tr>

        {{-- GROSS MARGIN + PPH --}}
        <tr class="row-gross-pph">
            <td class="row-label font-bold">GROSS MARGIN + PPH</td>
            <td class="text-right font-bold">{{ $fmt($totalGrossMarginPph) }}</td>
            @foreach($cashflows as $cf)
                <td class="text-right font-bold">{{ $fmt($cf->gross_margin - $cf->pph) }}</td>
            @endforeach
        </tr>

        {{-- Empty row separator --}}
        <tr>
            <td colspan="{{ $totalMonths + 2 }}" style="border-left: none; border-right: none; padding: 1px; height: 3px;"></td>
        </tr>

        {{-- PINJAMAN SECTION --}}
        <tr>
            <td class="row-label indent">Penarikan pinjaman</td>
            <td class="text-right">{{ $fmt($totalPenarikan) }}</td>
            @foreach($cashflows as $cf)
                <td class="text-right">{{ $fmt($cf->penarikan_pinjaman) }}</td>
            @endforeach
        </tr>
        <tr>
            <td class="row-label indent">Pembayaran Pokok</td>
            <td class="text-right">{{ $fmt($totalPembayaran) }}</td>
            @foreach($cashflows as $cf)
                <td class="text-right">{{ $fmt($cf->pembayaran_pokok) }}</td>
            @endforeach
        </tr>
        <tr>
            <td class="row-label indent">Biaya Provisi</td>
            <td class="text-right">{{ $fmt($totalProvisi) }}</td>
            @foreach($cashflows as $cf)
                <td class="text-right">{{ $fmt($cf->biaya_provisi) }}</td>
            @endforeach
        </tr>
        <tr>
            <td class="row-label indent">Beban Bunga</td>
            <td class="text-right">{{ $fmt($totalBebanBunga) }}</td>
            @foreach($cashflows as $cf)
                <td class="text-right">{{ $fmt($cf->beban_bunga) }}</td>
            @endforeach
        </tr>

        {{-- CASH MARGIN --}}
        <tr class="row-cash-margin">
            <td class="row-label font-bold">CASH MARGIN</td>
            <td class="text-right font-bold">{{ $fmt($totalCashMargin) }}</td>
            @foreach($cashflows as $cf)
                <td class="text-right font-bold">{{ $fmt($cf->cash_margin) }}</td>
            @endforeach
        </tr>

        {{-- CASHFLOW KUMULATIF --}}
        <tr class="row-cf-kumulatif">
            <td class="row-label font-bold">CASHFLOW</td>
            <td class="text-right font-bold">{{ $fmt($cashflows->last()->cash_flow_kumulatif ?? 0) }}</td>
            @foreach($cashflows as $cf)
                <td class="text-right font-bold {{ $cf->cash_flow_kumulatif < 0 ? 'negative' : '' }}">
                    {{ $fmt($cf->cash_flow_kumulatif) }}
                </td>
            @endforeach
        </tr>
    </tbody>
</table>

{{-- Loan Schedule Summary (CS Pokok/Bunga per period) --}}
@php
    $hasLoanData = $cashflows->sum('pembayaran_pokok') > 0 || $cashflows->sum('beban_bunga') > 0;
@endphp
@if($hasLoanData)
<div class="loan-section clearfix" style="margin-top: 10px;">
    <table class="loan-table" style="width: 100%;">
        <thead>
            <tr>
                <th style="width: 100px;"></th>
                @foreach($cashflows as $cf)
                    @if($cf->pembayaran_pokok > 0 || $cf->beban_bunga > 0)
                        <th>CS {{ $cf->month_index }}</th>
                    @endif
                @endforeach
                <th>TOTAL</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="font-bold">Pokok</td>
                @foreach($cashflows as $cf)
                    @if($cf->pembayaran_pokok > 0 || $cf->beban_bunga > 0)
                        <td class="text-right">{{ $fmt($cf->pembayaran_pokok) }}</td>
                    @endif
                @endforeach
                <td class="text-right font-bold">{{ $fmt($totalPembayaran) }}</td>
            </tr>
            <tr>
                <td class="font-bold">Bunga</td>
                @foreach($cashflows as $cf)
                    @if($cf->pembayaran_pokok > 0 || $cf->beban_bunga > 0)
                        <td class="text-right">{{ $fmt($cf->beban_bunga) }}</td>
                    @endif
                @endforeach
                <td class="text-right font-bold">{{ $fmt($totalBebanBunga) }}</td>
            </tr>
        </tbody>
    </table>
</div>
@endif

@else
    <p style="text-align: center; color: #666; padding: 20px;">Data cashflow belum tersedia.</p>
@endif

</body>
</html>
