# HANDOFF — Konsolidasi Profitability ke Cashflow

> **Status:** SELESAI dikerjakan 2026-10-06 (lihat `PROGRESS.md` untuk hasil dan penyimpangan dari plan). Dokumen ini disimpan sebagai catatan plan.
> **Branch:** `pio-fix-cashflow` (sudah dibuat dari `pio-fix-timeschedule`).
> **Aturan utama dari user (WAJIB):** **TIDAK BOLEH ADA PERUBAHAN PADA PERHITUNGAN.** Semua angka output (cashflow per bulan, Gross Margin, PPh, Provisi, Bunga, Net Income, Kelayakan, PDF) harus identik sebelum vs sesudah.
> Baca juga `AGENTS.md`, `PROGRESS.md`, dan skill `.agents/skills/basicskill/SKILL.md` (wajib update `PROGRESS.md` + `README.md` setelah perubahan).

---

## 1. Tujuan

Di halaman edit proyek sekarang ada 7 tab:
`1 Information | 2 Project Cashflow | 3 Cost & Expenses | 4 Revenue | 5 Guarantee | 6 Tax | 7 Loan`

Target: **hanya 2 tab** → `1. Information & Assumptions` dan `2. Project Cashflow`.
Tab 3–7 dihapus (di `edit.blade.php` **dan** `show.blade.php`). Semua input profitability dilakukan di tab Cashflow. Database dirapikan.

### Kenapa aman
Semua accessor profitability di `app/Models/Project.php` (baris ~100–274) sudah mengambil angka dari `project_cashflows`. Tabel `project_revenues`, `project_beban`, `project_pajak`, `project_pinjaman` hanyalah **mirror** yang di-sync ulang di `app/Services/CashflowCalculator.php` baris 275–366. `project_jaminan` hanya dipakai untuk tampilan PDF.

---

## 2. Keputusan User (final)

| Topik | Keputusan |
|-------|-----------|
| Menu Loan | Tidak jadi tab sendiri → **panel di paling atas tab Cashflow** |
| Loan rate | Default **1.65%**. Input `value` kosong, **placeholder = rate aktif proyek**. Submit kosong → **reset ke 1.65%** (perilaku sekarang dipertahankan) |
| Guarantees | Simpan 4 % jaminan tetap sebagai kolom di `assumptions`; input di panel atas Cashflow; PDF tetap menampilkan `Revenue × %` |
| Override nominal jaminan | Dihapus (selalu `Revenue × %`) — OK |
| Beban / item custom | Beban diisi langsung di tabel cashflow (6 baris yang sudah ada). Item custom di tabel lama **dibuang** |
| Baris pinjaman di tabel cashflow | Tetap tampil **read-only** |
| Data lama | **Migrasi in-place** (pertahankan data, backup DB dulu) |
| Peringatan UI | Tambahkan teks: "Isi % TOP terlebih dahulu agar beban dihitung" |
| Biaya Mitra sync-balik | Dipertahankan; tambahkan teks bantuan bahwa nilai ini akan disinkronkan dari Σ Biaya Mitra cashflow |
| AGENTS.md | Ubah "Cost Structure × 2%" → "Biaya Mitra × loan_rate (default 1.65%)" |

---

## 3. Layout Tab Cashflow Baru

```
┌─ PANEL PARAMETER (paling atas) ──────────────────────────────┐
│ Pinjaman                                                     │
│   Loan Rate (%)       [ placeholder = rate aktif ]  Aktif: X% │
│   Periode Pinjaman    [ assumption.periode_pinjaman ] bulan   │
│   Ringkasan: Besar Pinjaman | Biaya Provisi | Bunga Pinjaman  │
│ Base Value (dasar % TOP)                                     │
│   Total Revenue          → information.total_revenue          │
│   Biaya Mitra Pelaksana  → information.biaya_mitra_pelaksana  │
│ Jaminan (% × Total Revenue)                                  │
│   Uang Muka | Penawaran | Pelaksanaan | Pemeliharaan (%)      │
└──────────────────────────────────────────────────────────────┘
┌─ TABEL CASHFLOW BULANAN — TIDAK BERUBAH ─────────────────────┐
│ input: % TOP Pelanggan/Mitra, Jasa, Mgmt Fee, Biaya Mitra,    │
│        Fee/Admin Jaminan, CAR, Iuran, Pengawasan, BOP         │
│ read-only: PPh, PPN Kel/Mas, Kredit PPN, Penarikan, Pokok,    │
│            Provisi, Bunga, Cash Margin, Kumulatif             │
└──────────────────────────────────────────────────────────────┘
```

Tabel cashflow existing ada di `resources/views/projects/edit.blade.php` mulai ~baris 341. Tab nav di baris 56–65. Tab Cost/Revenue/Jaminan/Pajak/Pinjaman di baris 150–338 (hapus; pindahkan input `loan_rate` & `periode_pinjaman` ke panel atas).

---

## 4. Rumus — JANGAN DIUBAH

| Item | Rumus kode saat ini |
|------|---------------------|
| Besar Pinjaman (di loop cashflow) | `baseCostMitra × loan_rate%` |
| Besar Pinjaman (ringkasan/PDF, dulu disimpan di `project_pinjaman`) | `round(Σ cashflows.biaya_mitra × loan_rate%)` |
| Biaya Provisi | `Besar Pinjaman × provisi_rate%` (GlobalSetting, default 1) |
| Bunga per bulan | `(suku_bunga_pertahun ÷ 12)/100 × 1 × outstanding` (GlobalSetting 10.89) |
| PPh 23 | `pph_rate% × cash_in` (GlobalSetting 2.65) |
| PPN Keluaran | `11/12 × ppn_rate% × cash_in` (GlobalSetting 12) |
| PPN Masukan | `11/12 × ppn_rate% × biaya_mitra` |
| Kredit PPN | `PPN Keluaran − PPN Masukan` |
| Jaminan | `total_revenue × %` |
| Cash Margin | `GM − PPh + Penarikan − Pokok − Provisi − Bunga` |

Loop di `CashflowCalculator::calculate()` baris 125–273 **jangan diubah logikanya**, termasuk hardcode `203967799.33749452` (baris 52–53) dan prioritas "nominal manual > % TOP".

---

## 5. Perbaikan Risiko (sudah disetujui)

### Risiko 1 — Fallback base revenue dari tabel `revenues`
Masalah: `CashflowCalculator` baris 63–90 memakai `$feeFromRevModule` / `$jasaFromRevModule` / `$revModuleSum` dari tabel `project_revenues` sebagai fallback jika cashflow belum punya nominal.

**Perbaikan:**
1. **Sebelum migrasi**, jalankan recalculation semua proyek dengan **kode lama** (`ProjectCalculator::calculate`). Karena hasil hitung disimpan balik ke kolom `jasa_konstruksi`/`management_fee`/`biaya_mitra`, proyek yang punya % TOP akan punya nominal tersimpan → setelah refactor, `manualFeeSum`/`manualJasaSum` > 0 sehingga fallback ke tabel revenues tidak pernah dipakai lagi.
2. Di migrasi: jika `project_informations.total_revenue` kosong dan proyek punya baris `project_revenues`, isi `total_revenue = SUM(project_revenues.amount)` → accessor `total_revenue` fallback tetap sama.
3. Di kode baru, hapus 3 variabel tersebut dari rantai prioritas (sisanya: manual cashflow → `info.total_revenue` → 0).
4. Script audit melaporkan proyek yang punya % TOP > 0 tapi nominal 0 (kasus yang masih bisa beda). Jika ada → lapor user sebelum lanjut.

### Risiko 2 — Beban saat `hasCustomDist = false`
Masalah: baris 95–111 mengambil total beban dari tabel `project_beban`, lalu baris 174–179 mendistribusikannya (Fee/Admin/CAR/Iuran di bulan 0; Pengawasan & BOP ÷ durasi). Tabel itu adalah mirror dari `Σ` kolom beban di cashflow.

**Perbaikan (ekuivalen, tanpa ubah rumus):** ganti sumber total beban dari tabel `beban` ke **Σ kolom yang sama di `$existing` cashflow** (yang memang sumber mirror-nya):
```php
$feeJaminan      = (float) $existing->sum('fee_jaminan');
$adminJaminan    = (float) $existing->sum('admin_jaminan');
$carAssurance    = (float) $existing->sum('car');
$iuranJasa       = (float) $existing->sum('iuran_jasa');
$biayaPengawasan = (float) $existing->sum('biaya_pengawasan');
$bopProject      = (float) $existing->sum('bop_project');
```
Distribusi bulan 0 / dibagi rata **tetap**. Plus tambahkan peringatan UI "Isi % TOP terlebih dahulu agar beban dihitung".
⚠️ Verifikasi via snapshot diff; jika ada proyek yang beban di tabel ≠ Σ cashflow (mis. item custom), laporkan.

### Risiko 3 & 4
Disetujui apa adanya (lihat tabel keputusan).

---

## 6. Perubahan Database (1 migration, in-place)

File baru: `database/migrations/2026_10_05_000001_consolidate_profitability_modules.php`

**Urutan `up()`:**
1. Tambah kolom:
   - `project_informations.biaya_mitra_pelaksana` decimal(20,2) nullable
   - `assumptions.loan_rate` decimal(8,4) nullable (null = 1.65)
   - `assumptions.jaminan_uang_muka_pct`, `jaminan_penawaran_pct`, `jaminan_pelaksanaan_pct`, `jaminan_pemeliharaan_pct` decimal(8,4) nullable
2. Salin data:
   - `cost_structures.biaya_mitra_pelaksana` → `project_informations.biaya_mitra_pelaksana`
   - `project_informations.loan_rate` → `assumptions.loan_rate` (buat row assumptions jika belum ada)
   - `project_jaminan.percentage` → 4 kolom, cocokkan nama (case-insensitive): *uang muka / advance*, *penawaran / bid*, *pelaksanaan / performance*, *pemeliharaan / maintenance*
   - `total_revenue` kosong → isi dari `SUM(project_revenues.amount)` (Risiko 1)
3. Drop kolom: `project_informations.loan_rate`; `assumptions.suku_bunga_pertahun`, `suku_bunga_perbulan`, `suku_bunga_perbulan_is_manual`, `pemodalan`, `provisi`, `ppn`, `pph_23` (tidak dipakai; sudah pakai GlobalSetting — cek ulang dengan grep sebelum drop)
4. Drop tabel: `project_revenues`, `project_beban`, `project_pajak`, `project_pinjaman`, `project_jaminan`, `cost_structures`

`down()`: buat ulang struktur lama (data mirror bisa diregenerasi).

---

## 7. Daftar File

**Backend**
- `app/Services/CashflowCalculator.php` — hapus blok sync baris 275–366 **kecuali** sync biaya mitra (baris 281–287) → arahkan ke `information.biaya_mitra_pelaksana`; ganti sumber base (Risiko 1 & 2); `costMitraDb` dari `information.biaya_mitra_pelaksana`; `loanRate` dari `assumption.loan_rate ?? 1.65`; hapus `use` model lama
- `app/Services/ProjectCalculator.php` — hapus `calculateGuarantees/Loans/Taxes`; tinggal `load` + delegasi ke CashflowCalculator
- `app/Models/Project.php` — hapus relasi `beban/jaminan/revenues/pajak/pinjaman/costStructure`; hapus fallback ke tabel tsb di accessor; tambah accessor:
  - `loan_rate_aktif` = `assumption.loan_rate ?? 1.65`
  - `besar_pinjaman` = `round(cashflows.sum('biaya_mitra') × loan_rate_aktif/100)`
  - `jaminan_items` = array 4 jaminan `[nama, pct, total_revenue × pct/100]`
- `app/Models/Assumption.php`, `app/Models/ProjectInformation.php` — update `$fillable`/casts
- `app/Http/Controllers/ProjectController.php` — `store` (hapus create costStructure), `show/edit/export*` eager-load, `update` (hapus blok beban/jaminan/revenues/pajak/pinjaman baris 149–236, hapus `revenue_mode`; loan_rate kosong → null = 1.65), `resetCashflow` (hapus delete mirror)
- `app/Http/Controllers/DashboardController.php` — eager-load baris 12
- **Hapus:** `app/Models/ProjectRevenue.php`, `ProjectBeban.php`, `ProjectPajak.php`, `ProjectPinjaman.php`, `ProjectJaminan.php`, `CostStructure.php`, `app/Console/Commands/DebugBeban.php`

**Views**
- `resources/views/projects/edit.blade.php` — tab 7 → 2, panel parameter, peringatan UI
- `resources/views/projects/show.blade.php` — tab baris ~233–237 & isi tab 281–400; tampilkan panel parameter read-only
- `resources/views/projects/pdf/profitability.blade.php` — baris ~239–342: ganti `$project->beban/pajak/pinjaman/jaminan` dengan `cashflows->sum(...)`, `$project->besar_pinjaman`, `$project->jaminan_items`; `$carPercent`/`$bopPercent` pakai `cashflows->sum('car'|'bop_project')`
- `resources/views/about/index.blade.php` — teks panduan tab

**Seeder & Docs**
- `database/seeders/ProjectSeeder.php`, `PekerjaanPlafonPengecatanPompaClsMandalikaSeeder.php`, `RenovasiWitelNusaTenggaraSeeder.php` — hapus insert ke tabel lama, pakai kolom baru
- `README.md`, `PROGRESS.md`, `AGENTS.md`

---

## 8. Langkah Eksekusi (urut)

1. `mysqldump` backup DB `project_progress_automation`.
2. Buat `storage/app/snapshot_profitability.php` (atau artisan command sementara) → dump JSON per proyek: semua kolom `project_cashflows` + accessor `total_revenue, total_cost, gross_margin, total_pph, provisi, bunga_pinjaman, net_income, net_income_percentage, kredit_ppn, net_cash_flow, revenue_incl_ppn, kelayakan`, besar pinjaman (dari tabel `project_pinjaman`), nilai jaminan (dari `project_jaminan`).
3. Recalculate semua proyek dengan kode lama (Risiko 1), lalu snapshot → `before.json`. Jalankan audit Risiko 1 & 2.
4. Tulis migration + refactor kode.
5. `php artisan migrate`, recalc semua proyek, snapshot → `after.json`.
6. Diff `before.json` vs `after.json` → **harus 0**. Kalau ada selisih: STOP, lapor user.
7. Cek manual di browser (`http://localhost:8000`, login `admin@example.com` / `password`): edit page, show page, export PDF Profitability & Cashflow.
8. Update `PROGRESS.md`, `README.md`, `AGENTS.md`.

---

## 9. Konteks Teknis

- Laravel 12 + Breeze (Blade + Tailwind + Alpine.js), MySQL. Windows + PowerShell.
- Dev server sudah jalan: `php artisan serve` & `npm run dev`.
- GlobalSetting keys: `ppn_rate`(12), `pph_rate`(2.65), `suku_bunga_pertahun`(10.89), `provisi_rate`(1), `feasibility_threshold`(10.89), `periode_pinjaman`.
- UI berbahasa Inggris (label), komunikasi dengan user Bahasa Indonesia.
