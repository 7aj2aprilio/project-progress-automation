<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Konsolidasi modul profitability ke Project Cashflow.
     * Data dipindahkan in-place, lalu tabel mirror lama dihapus.
     */
    public function up(): void
    {
        // 1. Kolom baru
        Schema::table('project_informations', function (Blueprint $table) {
            $table->decimal('biaya_mitra_pelaksana', 20, 2)->nullable()->comment('exclude PPN');
        });

        Schema::table('assumptions', function (Blueprint $table) {
            $table->decimal('loan_rate', 8, 4)->nullable()->comment('null = default 1.65');
            $table->decimal('jaminan_uang_muka_pct', 8, 4)->nullable();
            $table->decimal('jaminan_penawaran_pct', 8, 4)->nullable();
            $table->decimal('jaminan_pelaksanaan_pct', 8, 4)->nullable();
            $table->decimal('jaminan_pemeliharaan_pct', 8, 4)->nullable();
        });

        // 2. Salin data
        $now = now();

        foreach (DB::table('cost_structures')->get() as $cost) {
            DB::table('project_informations')
                ->where('project_id', $cost->project_id)
                ->update(['biaya_mitra_pelaksana' => $cost->biaya_mitra_pelaksana]);
        }

        foreach (DB::table('project_informations')->whereNotNull('loan_rate')->get() as $info) {
            $this->ensureAssumption($info->project_id, $now);
            DB::table('assumptions')
                ->where('project_id', $info->project_id)
                ->update(['loan_rate' => $info->loan_rate]);
        }

        $jaminanColumns = [
            'jaminan_uang_muka_pct' => ['uang muka', 'advance'],
            'jaminan_penawaran_pct' => ['penawaran', 'bid'],
            'jaminan_pelaksanaan_pct' => ['pelaksanaan', 'performance'],
            'jaminan_pemeliharaan_pct' => ['pemeliharaan', 'maintenance'],
        ];

        foreach (DB::table('project_jaminan')->whereNotNull('percentage')->get() as $jaminan) {
            $name = strtolower($jaminan->name);
            foreach ($jaminanColumns as $column => $keywords) {
                foreach ($keywords as $keyword) {
                    if (str_contains($name, $keyword)) {
                        $this->ensureAssumption($jaminan->project_id, $now);
                        DB::table('assumptions')
                            ->where('project_id', $jaminan->project_id)
                            ->update([$column => $jaminan->percentage]);
                        continue 3;
                    }
                }
            }
        }

        // Proyek yang revenue-nya masih diambil dari tabel project_revenues (cashflow belum
        // punya cash in): pindahkan totalnya ke project_informations.total_revenue.
        foreach (DB::table('project_informations')->get() as $info) {
            if ($info->total_revenue !== null && $info->total_revenue > 0) {
                continue;
            }

            $cashIn = (float) DB::table('project_cashflows')->where('project_id', $info->project_id)->sum('cash_in');
            $revenueSum = (float) DB::table('project_revenues')->where('project_id', $info->project_id)->sum('amount');

            if ($cashIn <= 0 && $revenueSum > 0) {
                DB::table('project_informations')
                    ->where('id', $info->id)
                    ->update(['total_revenue' => $revenueSum]);
            }
        }

        // 3. Kolom yang dipindahkan
        Schema::table('project_informations', function (Blueprint $table) {
            $table->dropColumn('loan_rate');
        });

        // 4. Tabel mirror lama
        Schema::dropIfExists('project_revenues');
        Schema::dropIfExists('project_beban');
        Schema::dropIfExists('project_pajak');
        Schema::dropIfExists('project_pinjaman');
        Schema::dropIfExists('project_jaminan');
        Schema::dropIfExists('cost_structures');
    }

    /**
     * Struktur lama dibuat ulang. Isi tabel mirror (revenues/beban/pajak/pinjaman) tidak
     * dikembalikan karena merupakan turunan dari project_cashflows.
     */
    public function down(): void
    {
        Schema::create('cost_structures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->decimal('biaya_mitra_pelaksana', 20, 2)->nullable()->comment('exclude PPN');
            $table->timestamps();
        });

        foreach (['project_revenues', 'project_beban'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->decimal('amount', 20, 2)->default(0);
                $table->boolean('is_manual')->default(false);
                $table->timestamps();
            });
        }

        foreach (['project_pajak', 'project_pinjaman'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->decimal('amount', 20, 2)->nullable();
                $table->boolean('is_manual')->default(false);
                $table->timestamps();
            });
        }

        Schema::create('project_jaminan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->decimal('percentage', 8, 4)->nullable();
            $table->decimal('amount', 20, 2)->nullable();
            $table->boolean('is_manual')->default(false);
            $table->timestamps();
        });

        Schema::table('project_informations', function (Blueprint $table) {
            $table->decimal('loan_rate', 8, 4)->nullable();
        });

        $now = now();
        $jaminanNames = [
            'jaminan_uang_muka_pct' => 'Jaminan Uang Muka',
            'jaminan_penawaran_pct' => 'Jaminan Penawaran',
            'jaminan_pelaksanaan_pct' => 'Jaminan Pelaksanaan',
            'jaminan_pemeliharaan_pct' => 'Jaminan Pemeliharaan',
        ];

        foreach (DB::table('project_informations')->get() as $info) {
            DB::table('cost_structures')->insert([
                'project_id' => $info->project_id,
                'biaya_mitra_pelaksana' => $info->biaya_mitra_pelaksana,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach (DB::table('assumptions')->get() as $assumption) {
            DB::table('project_informations')
                ->where('project_id', $assumption->project_id)
                ->update(['loan_rate' => $assumption->loan_rate]);

            foreach ($jaminanNames as $column => $name) {
                DB::table('project_jaminan')->insert([
                    'project_id' => $assumption->project_id,
                    'name' => $name,
                    'percentage' => $assumption->{$column},
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        Schema::table('assumptions', function (Blueprint $table) {
            $table->dropColumn([
                'loan_rate',
                'jaminan_uang_muka_pct',
                'jaminan_penawaran_pct',
                'jaminan_pelaksanaan_pct',
                'jaminan_pemeliharaan_pct',
            ]);
        });

        Schema::table('project_informations', function (Blueprint $table) {
            $table->dropColumn('biaya_mitra_pelaksana');
        });
    }

    private function ensureAssumption(int $projectId, $now): void
    {
        if (! DB::table('assumptions')->where('project_id', $projectId)->exists()) {
            DB::table('assumptions')->insert([
                'project_id' => $projectId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
};
