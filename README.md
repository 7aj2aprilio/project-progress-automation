# Tracking Proyek Konstruksi

Aplikasi web untuk input, hitung, dan melacak data keuangan proyek konstruksi. Menggantikan spreadsheet Excel, data per proyek tersimpan terpusat di database.

## Tech Stack

- **Backend**: Laravel 12 (PHP 8.2+)
- **Frontend**: Blade + Alpine.js
- **Styling**: Tailwind CSS (via Laravel Breeze)
- **Database**: MySQL / MariaDB
- **Auth**: Laravel Breeze
- **RBAC**: Role-based access control (admin, analis, viewer)

## Requirements

- PHP 8.2+
- Composer
- Node.js 18+
- MySQL 8.0+ / MariaDB 10.6+

## Installation

```bash
# Clone repository
git clone <repo-url>
cd project-progress-automation

# Install PHP dependencies
composer install

# Install Node dependencies
npm install

# Copy environment file
cp .env.example .env
php artisan key:generate

# Configure database in .env
# DB_CONNECTION=mysql
# DB_DATABASE=project_progress_automation
# DB_USERNAME=root
# DB_PASSWORD=

# Create database
mysql -u root -e "CREATE DATABASE project_progress_automation CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Run migrations and seed
php artisan migrate --seed
```

## Running

```bash
# Start Laravel server
php artisan serve

# Start Vite dev server (separate terminal)
npm run dev
```

Open `http://localhost:8000` in your browser.

## Default Users

| Email | Password | Role |
|-------|----------|------|
| admin@example.com | password | Admin |
| analis@example.com | password | Analis |
| viewer@example.com | password | Viewer |

## Roles & Permissions

| Feature | Admin | Analis | Viewer |
|---------|:-----:|:------:|:------:|
| Kelola user & role | ✅ | ❌ | ❌ |
| Buat/edit/hapus proyek | ✅ | ✅ | ❌ |
| Input/edit modul | ✅ | ✅ | ❌ |
| Lihat / track data | ✅ | ✅ | ✅ |

## Profitability Data (per project)

Halaman edit proyek punya 2 tab:

1. **Information & Assumptions** — Data umum proyek dan periode (`project_informations`)
2. **Project Cashflow** — Semua input profitability:
   - **Panel parameter**: Loan Rate (kosong = default 1.65%), Periode Pinjaman, Base Value (Total Revenue & Biaya Mitra Pelaksana), dan 4 % Jaminan
   - **Tabel cashflow bulanan** (`project_cashflows`): % TOP Pelanggan/Mitra, Jasa Konstruksi, Management Fee, Biaya Mitra, dan Beban Lainnya (Fee/Admin Jaminan, CAR, Iuran Jasa, Pengawasan, BOP). Pajak, pinjaman, cash margin, dan kumulatif dihitung otomatis.

Tabel: `project_informations` (termasuk `total_revenue`, `biaya_mitra_pelaksana`), `assumptions` (termasuk `loan_rate`, `periode_pinjaman`, `jaminan_*_pct`), `project_cashflows`. Tarif PPN, PPh, suku bunga, provisi, dan threshold kelayakan ada di `global_settings` (menu Pengaturan Global).

Ringkasan kelayakan (Gross Margin, PPh, Provisi, Bunga, Net Income) dijumlahkan dari `project_cashflows`. Jika cashflow belum punya cash in, ringkasan dihitung dari Base Value dengan rumus yang sama.

## Auto-Calculation Formulas

| Item | Formula |
|------|---------|
| Suku Bunga/Bulan | Suku Bunga Pertahun ÷ 12 |
| Besar Pinjaman | Biaya Mitra × Loan Rate (default 1.65%) |
| Biaya Provisi | Besar Pinjaman × Provisi rate (default 1%) |
| Bunga Pinjaman/Bulan | (Pertahun ÷ 12 ÷ 100) × 1 × Besar Pinjaman |
| Jaminan (tiap jenis) | Total Revenue × % input |
| PPh Pasal 23 | Cash In × PPh rate |
| PPN Keluaran | 11/12 × PPN rate × Cash In |
| PPN Masukan | 11/12 × PPN rate × Biaya Mitra |
| Kredit PPN | PPN Keluaran − PPN Masukan |
| Cash Margin | Gross Margin − PPh + Penarikan − Pokok − Provisi − Bunga |

Nominal bulanan yang diisi manual di tabel cashflow diprioritaskan di atas hasil % TOP.

## Project Structure

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── DashboardController.php
│   │   ├── ProjectController.php
│   │   └── UserController.php
│   └── Middleware/
│       └── RoleMiddleware.php
├── Models/
│   ├── Project.php
│   ├── ProjectInformation.php
│   ├── Assumption.php
│   ├── ProjectCashflow.php
│   └── GlobalSetting.php
└── Services/
    ├── ProjectCalculator.php
    └── CashflowCalculator.php
```

## License

MIT
