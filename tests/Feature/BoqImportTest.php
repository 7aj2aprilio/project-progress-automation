<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\TimeSchedulePlan;
use App\Models\ProjectWeek;
use App\Models\User;
use App\Models\WorkItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class BoqImportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->project = Project::create(['name' => 'Proyek Uji Import BoQ']);
    }

    private function boqFile(): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Rekap di atas tabel utama tidak boleh ikut terbaca.
        $sheet->fromArray([
            ['NO.', null, 'LINGKUP PEKERJAAN', null, null, null, 'JUMLAH (Rp)'],
            ['I', null, 'PEKERJAAN PERSIAPAN', null, null, null, 5000000],
            [],
            [null, null, null, null, null, null, 'EE', null, 'SPH'],
            ['NO.', 'URAIAN PEKERJAAN', null, 'KODE GBR', 'VOLUME', 'SATUAN', 'HARGA SATUAN', 'TOTAL HARGA', 'HARGA SATUAN', 'TOTAL HARGA'],
            ['I', 'PEKERJAAN PERSIAPAN'],
            [1, 'Marking dan pengukuran ulang', null, null, 250, 'm2', null, 0, 20000, '=I7*E7'],
            [null, 'Sub Total Persiapan', null, null, null, null, null, 0, null, 5000000],
            [],
            ['II', 'PEKERJAAN INTERIOR'],
            ['II.A', 'Pekerjaan Ruang VIP'],
            [1, 'Backdrop TV', null, null, 1, 'Ls', null, 0, 14100000, 14100000],
            [null, '2500 X 400 X 2820 mm (COS)'],
            [null, '- 6 Power outlet'],
            [],
            [2, 'Screeding lantai', null, 'CP1', 20.124, 'm2', null, 0, 130000, 2616120],
            [],
            [null, 'Ket :'],
        ]);

        $path = tempnam(sys_get_temp_dir(), 'boq') . '.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return new UploadedFile($path, 'BoQ Uji.xlsx', null, null, true);
    }

    private function uploadAndGetToken(): string
    {
        $response = $this->actingAs($this->admin)
            ->post(route('boq-import.upload', $this->project), ['file' => $this->boqFile()]);

        $response->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertStringContainsString('/boq-import/', $location);

        return basename(parse_url($location, PHP_URL_PATH));
    }

    public function test_upload_shows_preview_and_confirm_saves_hierarchy(): void
    {
        $token = $this->uploadAndGetToken();

        $this->assertDatabaseCount('work_items', 0);

        $this->actingAs($this->admin)
            ->get(route('boq-import.preview', [$this->project, $token]))
            ->assertOk()
            ->assertSee('Marking dan pengukuran ulang')
            ->assertSee('SPH');

        // Set harga index 1 = SPH.
        $this->actingAs($this->admin)
            ->post(route('boq-import.confirm', [$this->project, $token]), ['table' => 0, 'price_set' => 1])
            ->assertRedirect(route('weekly-reports.project-dashboard', ['project' => $this->project, 'tab' => 'boq']));

        $mains = WorkItem::where('type', 'main')->orderBy('id')->get();
        $this->assertSame(['PEKERJAAN PERSIAPAN', 'PEKERJAAN INTERIOR'], $mains->pluck('name')->all());

        $sub = WorkItem::where('type', 'sub')->sole();
        $this->assertSame('Pekerjaan Ruang VIP', $sub->name);
        $this->assertSame($mains[1]->id, $sub->parent_id);

        $marking = WorkItem::where('name', 'Marking dan pengukuran ulang')->sole();
        $this->assertSame($mains[0]->id, $marking->parent_id);
        $this->assertEquals(250, $marking->volume);
        $this->assertEquals(20000, $marking->unit_price);
        $this->assertEquals(5000000, $marking->total_price);

        // Baris keterangan di bawah item tidak diimpor; nama item tetap bersih.
        $backdrop = WorkItem::where('name', 'Backdrop TV')->sole();
        $this->assertNull($backdrop->keterangan);
        $this->assertSame($sub->id, $backdrop->parent_id);

        // Total mengikuti Excel, bukan volume yang dibulatkan 2 desimal.
        $this->assertEquals(2616120, WorkItem::where('name', 'Screeding lantai')->sole()->total_price);

        $this->assertSame(3, WorkItem::where('type', 'item')->count());
        $this->assertEquals(21716120, $mains->sum('total_price'));
    }

    public function test_confirm_replaces_existing_boq_without_progress(): void
    {
        WorkItem::create(['project_id' => $this->project->id, 'type' => 'main', 'name' => 'BoQ Lama']);

        $token = $this->uploadAndGetToken();

        $this->actingAs($this->admin)
            ->post(route('boq-import.confirm', [$this->project, $token]), ['table' => 0, 'price_set' => 1])
            ->assertRedirect();

        $this->assertDatabaseMissing('work_items', ['name' => 'BoQ Lama']);
        $this->assertDatabaseHas('work_items', ['name' => 'PEKERJAAN PERSIAPAN']);
    }

    public function test_upload_is_rejected_when_boq_already_has_schedule(): void
    {
        $workItem = WorkItem::create(['project_id' => $this->project->id, 'type' => 'main', 'name' => 'BoQ Lama']);
        $week = ProjectWeek::create([
            'project_id' => $this->project->id,
            'week_number' => 1,
            'start_date' => '2026-07-23',
            'end_date' => '2026-07-29',
        ]);
        TimeSchedulePlan::create([
            'project_id' => $this->project->id,
            'work_item_id' => $workItem->id,
            'project_week_id' => $week->id,
            'plan_value' => 10,
        ]);

        $this->actingAs($this->admin)
            ->from(route('weekly-reports.project-dashboard', $this->project))
            ->post(route('boq-import.upload', $this->project), ['file' => $this->boqFile()])
            ->assertRedirect(route('weekly-reports.project-dashboard', $this->project))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('work_items', ['name' => 'BoQ Lama']);
        $this->assertDatabaseCount('work_items', 1);
    }

    public function test_file_without_boq_table_is_rejected(): void
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray([['Nama', 'Alamat'], ['A', 'B']]);
        $path = tempnam(sys_get_temp_dir(), 'boq') . '.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        $this->actingAs($this->admin)
            ->post(route('boq-import.upload', $this->project), ['file' => new UploadedFile($path, 'lain.xlsx', null, null, true)])
            ->assertSessionHas('error');
    }

    /**
     * Satu sheet berisi 2 pekerjaan, format RAB: judul di blok atas, harga = material + jasa.
     */
    private function rabFile(): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->setTitle('RAB')->fromArray([
            ['PEKERJAAN', 'PENGGANTIAN RANGKA ATAP'],
            ['LOKASI', 'STO JATIROTO'],
            [],
            ['PART NUMBER', 'DESKRIPSI', 'SAT', 'QTY', 'HS MATERIAL', 'HS JASA', 'SUM MATERIAL', 'SUM JASA', 'TOTAL HARGA'],
            [null, 'PEKERJAAN PERSIAPAN'],
            [null, 'Proteksi Terpal', 'm2', 25, 15300, 27100, 382500, 677500, 1060000],
            [null, 'PEKERJAAN ATAP'],
            [null, 'Pembongkaran Plafon', 'm2', 58.75, 0, 23000, 0, 1351250, 1351250],
            [null, 'Ruang Baterai'],
            [null, 'TOTAL NILAI', null, null, null, null, 382500, 2028750, 2411250],
            [],
            ['NAMA', 'PEMBONGKARAN PAPAN REKLAME'],
            ['LOKASI', 'TELKOM PANDAAN'],
            [],
            ['PART NUMBER', 'DESKRIPSI', 'SAT', 'QTY', 'HS MATERIAL', 'HS JASA', 'SUM MATERIAL', 'SUM JASA', 'TOTAL HARGA'],
            ['ITM001', 'Sewa Truk Skylift', 'hari', 2, 0, 8165000, 0, 16330000, 16330000],
            ['ITM002', 'Sewa Cat Walk', null, null, null, null, 0, 0, 0],
        ]);

        $path = tempnam(sys_get_temp_dir(), 'rab') . '.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return new UploadedFile($path, 'RAB Uji.xlsx', null, null, true);
    }

    public function test_upload_creates_one_project_with_boq_per_table(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('boq-import.upload-new'), ['file' => $this->rabFile()]);
        $response->assertRedirect();
        $token = basename($response->headers->get('Location'));

        $this->actingAs($this->admin)
            ->get(route('boq-import.preview-new', $token))
            ->assertOk()
            ->assertSee('PENGGANTIAN RANGKA ATAP')
            ->assertSee('PEMBONGKARAN PAPAN REKLAME');

        $this->actingAs($this->admin)
            ->post(route('boq-import.confirm-new', $token), ['tables' => [
                0 => ['name' => 'PENGGANTIAN RANGKA ATAP', 'price_set' => 0],
                1 => ['name' => 'Bongkar Reklame Pandaan', 'price_set' => 0],
            ]])
            ->assertRedirect(route('weekly-reports.projects'))
            ->assertSessionHas('success');

        $atap = Project::where('name', 'PENGGANTIAN RANGKA ATAP')->sole();
        $this->assertSame('STO JATIROTO', $atap->information->lokasi_project);
        $this->assertNotNull($atap->assumption);
        $this->assertSame(
            ['PEKERJAAN PERSIAPAN', 'PEKERJAAN ATAP'],
            $atap->workItems()->where('type', 'main')->orderBy('id')->pluck('name')->all()
        );

        // Harga satuan = HS MATERIAL + HS JASA.
        $terpal = $atap->workItems()->where('name', 'Proteksi Terpal')->sole();
        $this->assertEquals(42400, $terpal->unit_price);
        $this->assertEquals(1060000, $terpal->total_price);
        $this->assertSame(1, $atap->workItems()->where('name', 'Pembongkaran Plafon')->count());

        // Tabel tanpa judul bagian: judul pekerjaan jadi main. Item tanpa volume dilewati.
        $reklame = Project::where('name', 'Bongkar Reklame Pandaan')->sole();
        $this->assertSame('TELKOM PANDAAN', $reklame->information->lokasi_project);
        $this->assertSame(['PEMBONGKARAN PAPAN REKLAME'], $reklame->workItems()->where('type', 'main')->pluck('name')->all());
        $this->assertSame(1, $reklame->workItems()->where('type', 'item')->count());
        $this->assertEquals(16330000, $reklame->workItems()->where('type', 'main')->get()->sum('total_price'));
    }

    public function test_only_checked_tables_become_projects(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('boq-import.upload-new'), ['file' => $this->rabFile()]);
        $token = basename($response->headers->get('Location'));

        $this->actingAs($this->admin)
            ->post(route('boq-import.confirm-new', $token), ['tables' => [
                1 => ['name' => 'PEMBONGKARAN PAPAN REKLAME', 'price_set' => 0],
            ]])
            ->assertRedirect();

        $this->assertDatabaseHas('projects', ['name' => 'PEMBONGKARAN PAPAN REKLAME']);
        $this->assertDatabaseMissing('projects', ['name' => 'PENGGANTIAN RANGKA ATAP']);
    }

    public function test_existing_project_picks_table_from_multi_table_file(): void
    {
        $this->project->update(['name' => 'Pembongkaran Papan Reklame']);

        $response = $this->actingAs($this->admin)
            ->post(route('boq-import.upload', $this->project), ['file' => $this->rabFile()]);

        // Tabel dengan judul paling mirip nama proyek dipilih otomatis.
        $this->assertStringEndsWith('table=1', $response->headers->get('Location'));
    }

    public function test_viewer_cannot_upload(): void
    {
        $viewer = User::factory()->create(['role' => 'viewer']);

        $this->actingAs($viewer)
            ->post(route('boq-import.upload', $this->project), ['file' => $this->boqFile()])
            ->assertForbidden();
    }
}
