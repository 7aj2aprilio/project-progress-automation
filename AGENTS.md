# AGENTS.md

## Repo state
- Laravel app is built and running (see `README.md` and `PROGRESS.md`). `prd.md` holds the original product requirements.

## Intended stack (per prd.md)
- Laravel 12 (PHP 8.2+) + Blade + Alpine.js
- MySQL/MariaDB
- Auth: Laravel Breeze; RBAC with 3 roles: `admin` (user mgmt + full CRUD), `analis` (CRUD), `viewer` (read-only)
- Profitability data: `project_informations` + `assumptions` (1:1) and `project_cashflows` (monthly rows). All profitability input lives in the Project Cashflow tab; rates (PPN, PPh, suku bunga, provisi) come from `global_settings`.

## Business rules — do not guess (from PRD)
- **Besar Pinjaman** = Biaya Mitra × loan_rate (default 1.65%, per-project override in `assumptions.loan_rate`; empty = default).
- **Biaya Provisi** = Besar Pinjaman × 1%.
- **Bunga Pinjaman (per bulan)** = (Suku Bunga Pertahun ÷ 12) × 1 × Besar Pinjaman — the `× 1` is intentional (not periperiode × loan period).
- **Suku Bunga per Bulan** = Suku Bunga Pertahun ÷ 12, auto-computed but manually overridable.
- **Jaminan** (tiap jenis) = Revenue × % (percentage input manually).
- **PPh / PPN** = derived from Revenue/Cost × rate in ASUMSI.
- Manual vs calculated: in the cashflow table a manually entered monthly nominal takes priority over the % TOP result.
- Calculation output must not change without explicit user approval. Verify with `php snapshot_profitability.php before|after` and diff the two JSON files.

##Response