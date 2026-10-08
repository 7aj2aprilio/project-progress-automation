<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'status',
        'gantt_week_config',
    ];

    protected $casts = [
        'gantt_week_config' => 'array',
    ];

    // ── Static Modules (1:1) ──────

    public function information(): HasOne
    {
        return $this->hasOne(ProjectInformation::class);
    }

    public function assumption(): HasOne
    {
        return $this->hasOne(Assumption::class);
    }

    // ── Dynamic Modules (1:N) ──────

    public function workItems()
    {
        return $this->hasMany(WorkItem::class);
    }

    public function weeklyReports()
    {
        return $this->hasMany(WeeklyReport::class);
    }

    public function ganttSchedules(): HasMany
    {
        return $this->hasMany(GanttSchedule::class);
    }

    public function cashflows(): HasMany
    {
        return $this->hasMany(ProjectCashflow::class)->orderBy('month_index');
    }

    public function weeks(): HasMany
    {
        return $this->hasMany(ProjectWeek::class)->orderBy('week_number');
    }

    public function timeSchedulePlans(): HasMany
    {
        return $this->hasMany(TimeSchedulePlan::class);
    }

    // ── Computed Helpers (Derived from CASHFLOW PROJECT as Primary Source) ────

    /**
     * True jika cashflow sudah punya cash in. Jika belum, angka ringkasan dihitung
     * dari base value (Total Revenue & Biaya Mitra Pelaksana) dengan rumus yang sama.
     */
    protected function hasCashflowRevenue(): bool
    {
        return $this->cashflows()->count() > 0 && $this->cashflows()->sum('cash_in') > 0;
    }

    protected function baseBiayaMitra(): float
    {
        return (float) ($this->information->biaya_mitra_pelaksana ?? 0);
    }

    public function getTotalRevenueAttribute(): float
    {
        if ($this->cashflows()->count() > 0 && ($cfSum = (float) $this->cashflows()->sum('cash_in')) > 0) {
            return $cfSum;
        }

        $info = $this->information;
        if ($info && $info->total_revenue !== null && $info->total_revenue > 0) {
            return (float) $info->total_revenue;
        }

        return 0.0;
    }

    public function getTotalCostAttribute(): float
    {
        if ($this->cashflows()->count() > 0 && ($cfSum = (float) $this->cashflows()->sum('cash_out')) > 0) {
            return $cfSum;
        }

        return $this->baseBiayaMitra();
    }

    // Aliased to Gross Margin for backward compatibility
    public function getEstimasiLabaAttribute(): float
    {
        return $this->gross_margin;
    }

    // --- KELAYAKAN ATTRIBUTES (PULLED FROM CASHFLOW PROJECT) ---

    public function getGrossMarginAttribute(): float
    {
        if ($this->hasCashflowRevenue()) {
            return (float) $this->cashflows()->sum('gross_margin');
        }

        return $this->total_revenue - $this->total_cost;
    }

    public function getGrossMarginPercentageAttribute(): float
    {
        if ($this->total_revenue <= 0) return 0;
        return ($this->gross_margin / $this->total_revenue) * 100;
    }

    public function getTotalPphAttribute(): float
    {
        if ($this->hasCashflowRevenue()) {
            return (float) $this->cashflows()->sum('pph');
        }

        $pphRate = (float) GlobalSetting::getValue('pph_rate', 2.65);

        return (float) round($this->total_revenue * ($pphRate / 100));
    }

    public function getGrossMarginPphAttribute(): float
    {
        return $this->gross_margin - $this->total_pph;
    }

    public function getGrossMarginPphPercentageAttribute(): float
    {
        if ($this->total_revenue <= 0) return 0;
        return ($this->gross_margin_pph / $this->total_revenue) * 100;
    }

    // Loan rate per project, defaults to 1.65% if not set
    public function getLoanRateAktifAttribute(): float
    {
        return (float) ($this->assumption->loan_rate ?? 1.65);
    }

    // Besar Pinjaman = Biaya Mitra × loan rate
    public function getBesarPinjamanAttribute(): float
    {
        $costMitra = (float) $this->cashflows()->sum('biaya_mitra');
        if ($costMitra <= 0) {
            $costMitra = $this->baseBiayaMitra();
        }

        return (float) round($costMitra * ($this->loan_rate_aktif / 100));
    }

    public function getProvisiAttribute(): float
    {
        if ($this->hasCashflowRevenue()) {
            return (float) $this->cashflows()->sum('biaya_provisi');
        }

        $provisiRate = (float) GlobalSetting::getValue('provisi_rate', 1);

        return (float) round($this->besar_pinjaman * ($provisiRate / 100));
    }

    public function getBungaPinjamanAttribute(): float
    {
        if ($this->hasCashflowRevenue()) {
            return (float) $this->cashflows()->sum('beban_bunga');
        }

        $sukuBungaPertahun = (float) GlobalSetting::getValue('suku_bunga_pertahun', 10.89);
        $monthlyRate = ($sukuBungaPertahun / 12) / 100;

        return (float) round($monthlyRate * 1 * $this->besar_pinjaman);
    }

    public function getNetIncomeAttribute(): float
    {
        return $this->gross_margin_pph - $this->provisi - $this->bunga_pinjaman;
    }

    public function getNetIncomePercentageAttribute(): float
    {
        if ($this->total_revenue <= 0) return 0;
        return ($this->net_income / $this->total_revenue) * 100;
    }

    public function getPpnKeluaranAttribute(): float
    {
        if ($this->hasCashflowRevenue()) {
            return (float) $this->cashflows()->sum('ppn_keluaran');
        }

        $ppnRate = (float) GlobalSetting::getValue('ppn_rate', 12);

        return (float) round((11 / 12) * ($ppnRate / 100) * $this->total_revenue);
    }

    public function getKreditPpnAttribute(): float
    {
        if ($this->hasCashflowRevenue()) {
            return (float) $this->cashflows()->sum('kredit_ppn');
        }

        $ppnRate = (float) GlobalSetting::getValue('ppn_rate', 12);
        $ppnMasukan = round((11 / 12) * ($ppnRate / 100) * $this->baseBiayaMitra());

        return $this->ppn_keluaran - $ppnMasukan;
    }

    public function getNetCashFlowAttribute(): float
    {
        return $this->net_income - $this->kredit_ppn;
    }

    public function getRevenueInclPpnAttribute(): float
    {
        return $this->total_revenue + (float) $this->cashflows()->sum('ppn_keluaran');
    }

    /**
     * 4 jaminan tetap: nilai = Total Revenue × %.
     */
    public function getJaminanItemsAttribute(): array
    {
        $asumsi = $this->assumption;
        $totalRevenue = $this->total_revenue;

        $items = [
            'Jaminan Uang Muka' => $asumsi->jaminan_uang_muka_pct ?? null,
            'Jaminan Penawaran' => $asumsi->jaminan_penawaran_pct ?? null,
            'Jaminan Pelaksanaan' => $asumsi->jaminan_pelaksanaan_pct ?? null,
            'Jaminan Pemeliharaan' => $asumsi->jaminan_pemeliharaan_pct ?? null,
        ];

        return collect($items)->map(fn ($pct, $name) => [
            'name' => $name,
            'percentage' => (float) $pct,
            'amount' => $totalRevenue * ((float) $pct / 100),
        ])->values()->all();
    }

    public function getHasCfNegatifAttribute(): bool
    {
        return $this->cashflows()->where('cash_flow_kumulatif', '<', 0)->exists();
    }

    public function getKelayakanAttribute(): string
    {
        $threshold = (float) GlobalSetting::getValue('feasibility_threshold', 10.89);
        
        if ($this->total_revenue <= 0) {
            return 'N/A';
        }

        if ($this->has_cf_negatif) {
            return 'Tidak Layak';
        }

        return $this->net_income_percentage >= $threshold ? 'Layak' : 'Tidak Layak';
    }

    public function getKesimpulanKelayakanDetailAttribute(): string
    {
        $threshold = (float) GlobalSetting::getValue('feasibility_threshold', 10.89);

        if ($this->total_revenue <= 0) {
            return 'Belum ada data revenue';
        }

        if ($this->has_cf_negatif) {
            return 'Tidak Layak dengan Terdapat CF Negatif';
        }

        if ($this->net_income_percentage < $threshold) {
            return 'Tidak Layak dengan Net Income dibawah treshold (' . number_format($threshold, 2) . '%)';
        }

        return 'Layak dengan Net Income sebesar ' . number_format($this->net_income_percentage, 2) . '%';
    }

    public function getRevenueGsdPercentageAttribute(): float
    {
        return $this->net_income_percentage; // Deprecated conceptually, alias to net income %
    }
}
