# Project Progress

## Current Status

Profitability input is consolidated into the **Project Cashflow** tab (edit/show pages have 2 tabs: Information & Assumptions, Project Cashflow). The old mirror tables are removed. Running at `http://localhost:8000`.

## Completed

- Laravel 12 project setup with Breeze (Blade + Tailwind)
- MySQL database configured (`project_progress_automation`)
- RBAC: 3 roles (admin, analis, viewer) with RoleMiddleware
- **[Refactor]** Database schema updated: converted static modules (`other_charges`, `guarantees`, `taxes`, `loans`, `revenue_streams`) to dynamic 1:N tables (`project_beban`, `project_jaminan`, `project_pajak`, `project_pinjaman`, `project_revenues`).
- **[Refactor]** Added `global_settings` table for centralizing assumptions (Suku Bunga, PPN, PPh, Provisi, Pemodalan, Periode, Threshold Kelayakan).
- **[Refactor]** Added `loan_rate` to `project_informations` to allow project-specific loan multiplier override (default 1.65%).
- ProjectCalculator service updated to handle dynamic loops and read from Global Settings.
- Controllers: Dashboard, Project, User, **SettingController**.
- Blade views: Dashboard with "Kelayakan" indicator, Project Edit (Alpine.js dynamic form rows), Project Show, **Global Settings** menu.
- Seeders updated with sample data matching the new schema.
- Manual override system with `is_manual` flags retained for dynamic rows. *(obsolete since 2026-10-06: dynamic rows removed)*
- **[Refactor 2026-10-06]** Profitability consolidated into Project Cashflow: parameter panel (Loan Rate, Loan Period, Base Value, 4 Guarantee %) + monthly cashflow table. Migration `2026_10_05_000001_consolidate_profitability_modules` moved data in-place and dropped `project_revenues`, `project_beban`, `project_pajak`, `project_pinjaman`, `project_jaminan`, `cost_structures`.

## Recent Changes

- 2026-08-31: Refactored database to support dynamic lists (Cost, Beban, Revenue, Pajak, Pinjaman).
- 2026-08-31: Added Global Settings panel for Admin.
- 2026-08-31: Added 'Layak'/'Tidak Layak' margin threshold classification.
- 2026-10-06: Consolidated profitability tabs into Project Cashflow (branch `pio-fix-cashflow`). New columns: `project_informations.biaya_mitra_pelaksana`, `assumptions.loan_rate`, `assumptions.jaminan_{uang_muka,penawaran,pelaksanaan,pemeliharaan}_pct`. Removed 6 models + `DebugBeban` command. `ProjectCalculator` now only delegates to `CashflowCalculator`.
- 2026-10-06: Fixed: Loan Rate and Total Revenue inputs were silently dropped on save (columns missing from `$fillable`). They are now saved; an empty Loan Rate means default 1.65%.
- 2026-10-06: Verification: `before.json` vs `after.json` = 0 differences across 9 projects (all cashflow rows + summary accessors); Cashflow PDF HTML identical; Profitability PDF differs only in guarantee labels (now always Indonesian: Jaminan Uang Muka/Penawaran/Pelaksanaan/Pemeliharaan). No-op form save simulated for every project: 0 differences.

## In Progress

- Nothing in progress. Profitability consolidation is implemented but not yet committed (branch `pio-fix-cashflow`).

## Issues

- Tax formula convention: PPN Keluaran uses Revenue, PPN Masukan uses Cost (as requested).
- Profitability PDF "ASUMSI-ASUMSI" still reads per-project `assumptions.suku_bunga_pertahun` when set (projects 10 & 12 show 12%), while the calculation uses Global Settings (11.89%). Kept as-is so the PDF stays identical; needs a decision.
- 2 tests failed before this refactor and still fail (unrelated): `ExampleTest` (expects 200 on `/`, gets redirect) and `TimeScheduleTest::test_dashboard_renders_time_schedule_tab` (label text).

## Next Steps

- Add unit tests for ProjectCalculator
- Add data export (Excel/PDF)
- Consider adding audit trail / change log
- Phase 2: Monthly cash flow projection (per PRD scope)
- **Phase 3 (Planned): Kurva S / Time Schedule Feature**
  - Buat tabel `work_item_schedules` (atau sejenisnya) untuk menyimpan sebaran bobot per minggu (Rencana/Target).
  - Buat antarmuka (UI) agar User bisa menginput persentase target mingguan per item pekerjaan (seperti sel warna biru di Excel).
  - Buat fungsionalitas perhitungan *Rencana Minggu ini*, *Rencana Kumulatif*, *Realisasi Minggu ini*, *Realisasi Kumulatif*, dan *Deviasi*.
  - Menampilkan grafik Kurva S (garis Rencana vs Realisasi) di Dashboard/PDF Laporan.

## Important Notes

- **Login credentials**: admin@example.com / analis@example.com / viewer@example.com — all use password: `password`
- **Settings**: Admin can access "Pengaturan Global" to adjust default tax rates, loan percentages, and feasibility thresholds.
- **Profitability input**: everything is entered in the Project Cashflow tab. Custom rows (extra beban/revenue/pajak/pinjaman/jaminan items) and the per-guarantee nominal override no longer exist.
- **Deviations from `HANDOFF_PROFITABILITY_REFACTOR.md`** (made to keep numbers identical):
  - Summary accessors keep a fallback for projects whose cashflow has no cash in (e.g. project 12): PPh, Besar Pinjaman, Provisi, Bunga, Kredit PPN are computed from Base Value with the same formulas the old `ProjectCalculator` used. Without this, project 12's PPh/Provisi/Bunga/Net Income would have dropped to 0.
  - The unused-looking `assumptions` columns (`suku_bunga_pertahun`, `suku_bunga_perbulan`, `pemodalan`, `provisi`, `ppn`, `pph_23`) were NOT dropped because the Profitability PDF still displays them.
  - `total_revenue` was only back-filled from `project_revenues` for projects without cashflow cash in (none needed it).
  - Loan Rate input shows the saved custom rate (not always empty), so a custom rate survives later saves.
- **DB backup before migration**: `storage/app/private/backup_before_profitability_refactor_2026-10-06.sql` (git-ignored). Snapshot tooling: `snapshot_profitability.php`, `before.json`, `after.json`, HTML renders in `storage/app/private/snapshot_{before,after}/`.
