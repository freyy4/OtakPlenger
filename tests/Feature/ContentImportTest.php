<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Post;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ContentImportTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $compiled = sys_get_temp_dir().'/otakkonten-import-views';
        if (! is_dir($compiled)) {
            mkdir($compiled, 0700, true);
        }
        config(['view.compiled' => $compiled]);
        $user = User::factory()->create();
        $workspace = Workspace::create(['name' => 'Import workspace']);
        $workspace->users()->attach($user, ['role' => 'admin']);
        $this->branch = Branch::create(['workspace_id' => $workspace->id, 'name' => 'Cabang', 'code' => 'IMP', 'status' => 'active']);
        $this->actingAs($user)->withSession(['workspace_id' => $workspace->id]);
    }

    private function upload(array $rows, bool $cbm = false): UploadedFile
    {
        $book = new Spreadsheet;
        if ($cbm) {
            $book->getActiveSheet()->setTitle('Stok');
            $book->getActiveSheet()->fromArray([['No', 'Judul Konten'], [1, 'Should not import']]);
            $book->createSheet()->setTitle('Konten Terupload');
            $book->setActiveSheetIndex(1);
        }
        $book->getActiveSheet()->fromArray($rows, null, 'A1', true);
        ob_start();
        (new Xlsx($book))->save('php://output');
        $bytes = ob_get_clean();
        $book->disconnectWorksheets();

        return UploadedFile::fake()->createWithContent('konten.xlsx', $bytes);
    }

    public function test_imports_content_metrics_and_reports_invalid_rows_and_duplicates(): void
    {
        $response = $this->post('/content-import', [
            'branch_id' => $this->branch->id,
            'file' => $this->upload([
                ['title', 'platform', 'published_url', 'views', 'likes', 'scheduled_at'],
                ['Konten A', 'Instagram', 'https://instagram.com/p/example', 123, 0, '2026-10-14 09:00'],
                ['Konten B', 'Invalid', null, 12],
                ['Duplikat', 'Instagram', 'https://instagram.com/p/example'],
            ]),
        ]);
        $response->assertRedirect(route('content-import.index'))->assertSessionHas('import_report.imported', 1)
            ->assertSessionHas('import_report.failed', 1)->assertSessionHas('import_report.skipped', 1);
        $post = Post::firstOrFail();
        $this->assertSame($this->branch->id, $post->branch_id);
        $this->assertSame('draft', $post->status);
        $this->assertSame('2026-10-14 02:00', $post->scheduled_at->format('Y-m-d H:i'));
        $this->assertDatabaseHas('metric_snapshots', ['post_id' => $post->id, 'source' => 'excel', 'views' => 123, 'likes' => 0]);
    }

    public function test_rejects_branch_from_another_workspace(): void
    {
        $workspace = Workspace::create(['name' => 'Other']);
        $branch = Branch::create(['workspace_id' => $workspace->id, 'name' => 'Other', 'code' => 'OTHER', 'status' => 'active']);
        $this->post('/content-import', ['branch_id' => $branch->id, 'file' => $this->upload([['title', 'platform'], ['A', 'TikTok']])])
            ->assertSessionHasErrors('branch_id');
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_bad_headers_are_rejected_without_inserting_rows(): void
    {
        $this->post('/content-import', ['branch_id' => $this->branch->id, 'file' => $this->upload([['random'], ['A']])])
            ->assertSessionHasErrors('file');
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_import_page_and_template_are_available(): void
    {
        $this->get('/content-import')->assertOk()->assertSee('Impor Excel Konten');
        $this->get('/content-import/template')->assertOk()->assertDownload('template-konten.xlsx');
    }

    public function test_guest_cannot_upload(): void
    {
        auth()->logout();
        $this->post('/content-import', [])->assertRedirect(route('login'));
    }

    public function test_excel_dates_and_zero_metrics_are_preserved(): void
    {
        $this->post('/content-import', [
            'branch_id' => $this->branch->id,
            'file' => $this->upload([
                ['Judul', 'Platform', 'scheduled_at', 'status', 'views', 'likes'],
                ['Tanggal Excel', 'YouTube', 46000.5, 'posted', 0, 0],
            ]),
        ])->assertSessionHas('import_report.imported', 1);
        $post = Post::firstOrFail();
        $expected = Date::excelToDateTimeObject(46000.5)->format('Y-m-d');
        $this->assertSame($expected.' 05:00', $post->scheduled_at->format('Y-m-d H:i'));
        $this->assertDatabaseHas('metric_snapshots', ['post_id' => $post->id, 'views' => 0, 'likes' => 0]);
    }

    public function test_invalid_metrics_and_missing_posted_schedule_are_reported(): void
    {
        $this->post('/content-import', [
            'branch_id' => $this->branch->id,
            'file' => $this->upload([
                ['title', 'platform', 'status', 'views'],
                ['Negative', 'Instagram', 'draft', -1],
                ['No schedule', 'Instagram', 'posted', 3],
            ]),
        ])->assertSessionHas('import_report.failed', 2)->assertSessionHas('import_report.imported', 0);
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_files_over_row_limit_are_rejected(): void
    {
        $rows = [['title', 'platform']];
        for ($row = 0; $row < 501; $row++) {
            $rows[] = ['Konten '.$row, 'Instagram'];
        }
        $this->post('/content-import', ['branch_id' => $this->branch->id, 'file' => $this->upload($rows)])
            ->assertSessionHasErrors('file');
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_cbm_sheet_is_detected_and_maps_account_dates_editors_and_metrics(): void
    {
        $rows = [
            [null, null, null, null, null, null, 'Sebelum Booster', null, 'Setelah Booster'],
            ['No', 'Judul Konten ', 'Tanggal Selesai Edit ', 'Akun Tiktok ', 'Tanggal Upload Tiktok ', 'Editor ', 'View ', 'Like ', 'View ', 'Like ', 'Nominal Booster'],
            [1, 'Konten CBM', 46000, 'Cabang', 46001, 'Topan', '6,32 rb', 11, '27,1 rb', 72, 100000],
            [2, 'Tidak boleh', 46000, 'Cabang Asing', 46001, 'Topan'],
        ];
        $this->post('/content-import', ['branch_id' => $this->branch->id, 'file' => $this->upload($rows, true)])
            ->assertSessionHas('import_report.imported', 1)->assertSessionHas('import_report.failed', 1);
        $post = Post::firstOrFail();
        $this->assertSame('Konten CBM', $post->title);
        $this->assertSame('TOPAN', $post->creator);
        $this->assertSame('posted', $post->status);
        $this->assertStringContainsString('Nominal booster: 100000', $post->caption);
        $this->assertDatabaseHas('metric_snapshots', ['post_id' => $post->id, 'source' => 'excel_before_booster', 'views' => 6320, 'likes' => 11]);
        $this->assertDatabaseHas('metric_snapshots', ['post_id' => $post->id, 'source' => 'excel', 'views' => 27100, 'likes' => 72]);
        $this->post('/content-import', ['branch_id' => $this->branch->id, 'file' => $this->upload($rows, true)])
            ->assertSessionHas('import_report.skipped', 1)->assertSessionHas('import_report.imported', 0);
        $this->assertDatabaseCount('posts', 1);
    }

    public function test_stok_sheet_selection_and_original_editor_are_preserved(): void
    {
        $this->post('/content-import', [
            'branch_id' => $this->branch->id, 'sheet' => 'Worksheet',
            'file' => $this->upload([
                ['Judul Konten', 'Tanggal Selesai Edit', 'On Schedule', 'Akun', 'Editor', 'Bahan Mentah'],
                ['Stok A', 46000, null, 'Cabang', 'Kamila + Topan', 'PUSAT'],
            ]),
        ])->assertSessionHas('import_report.imported', 1);
        $post = Post::firstOrFail();
        $this->assertSame('draft', $post->status);
        $this->assertNull($post->creator);
        $this->assertStringContainsString('Kamila + Topan', $post->caption);
        $this->assertStringContainsString('Bahan mentah: PUSAT', $post->caption);
    }

    public function test_all_branches_distributes_cbm_rows_to_their_accounts(): void
    {
        $other = Branch::create(['workspace_id' => $this->branch->workspace_id, 'name' => 'Cabang Dua', 'code' => 'DUA', 'status' => 'active']);
        $rows = [['Judul Konten', 'Akun Tiktok'], ['A', 'Cabang'], ['B', 'Cabang Dua']];
        $this->post('/content-import', ['branch_id' => 'all', 'file' => $this->upload($rows)])
            ->assertSessionHas('import_report.imported', 2);
        $this->assertDatabaseHas('posts', ['title' => 'A', 'branch_id' => $this->branch->id]);
        $this->assertDatabaseHas('posts', ['title' => 'B', 'branch_id' => $other->id]);
    }

    public function test_specific_branch_skips_other_cbm_accounts(): void
    {
        Branch::create(['workspace_id' => $this->branch->workspace_id, 'name' => 'Cabang Dua', 'code' => 'DUA', 'status' => 'active']);
        $this->post('/content-import', [
            'branch_id' => $this->branch->id,
            'file' => $this->upload([['Judul Konten', 'Akun Tiktok'], ['A', 'Cabang'], ['B', 'Cabang Dua']]),
        ])->assertSessionHas('import_report.imported', 1)->assertSessionHas('import_report.skipped', 1);
        $this->assertDatabaseCount('posts', 1);
    }

    public function test_standard_template_requires_specific_branch(): void
    {
        $this->post('/content-import', [
            'branch_id' => 'all', 'file' => $this->upload([['title', 'platform'], ['A', 'Instagram']]),
        ])->assertSessionHasErrors('branch_id');
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_new_cbm_branches_are_created_once_after_row_validation(): void
    {
        $this->post('/content-import', [
            'branch_id' => 'all', 'file' => $this->upload([
                ['Judul Konten', 'Akun Tiktok', 'Tanggal Selesai Edit'],
                ['A', 'Brebes Baru', 46000], ['B', 'Brebes Baru', 46001],
                ['Invalid', 'Invalid Branch', 'not-a-date'],
            ]),
        ])->assertSessionHas('import_report.imported', 2)->assertSessionHas('import_report.branches_created', 1)
            ->assertSessionHas('import_report.failed', 1);
        $branch = Branch::where('name', 'Brebes Baru')->firstOrFail();
        $this->assertSame($this->branch->workspace_id, $branch->workspace_id);
        $this->assertSame(2, $branch->posts()->count());
        $this->assertDatabaseMissing('branches', ['name' => 'Invalid Branch']);
    }

    public function test_inaccessible_existing_branch_is_not_duplicated(): void
    {
        $user = auth()->user();
        $user->workspaces()->updateExistingPivot($this->branch->workspace_id, ['role' => 'manager']);
        $this->post('/content-import', [
            'branch_id' => 'all', 'file' => $this->upload([['Judul Konten', 'Akun Tiktok'], ['A', 'Cabang']]),
        ])->assertSessionHas('import_report.failed', 1)->assertSessionHas('import_report.branches_created', 0);
        $this->assertDatabaseCount('branches', 1);
    }
}
