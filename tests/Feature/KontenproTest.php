<?php

namespace Tests\Feature;

use App\Jobs\SyncPostMetrics;
use App\Models\Booster;
use App\Models\Branch;
use App\Models\Idea;
use App\Models\LiveSession;
use App\Models\Post;
use App\Models\SocialConnection;
use App\Models\User;
use App\Models\Workspace;
use App\Services\CaptionService;
use App\Services\Metrics;
use App\Services\SocialApi;
use App\Services\WorkbookExporter;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class KontenproTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Workspace $workspace;

    protected Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['services.tiktok.provider' => 'official']);
        Http::preventStrayRequests();
        $this->admin = User::factory()->create();
        $this->workspace = Workspace::create(['name' => 'Workspace A']);
        $this->workspace->users()->attach($this->admin, ['role' => 'admin']);
        $this->branch = Branch::create(['workspace_id' => $this->workspace->id, 'name' => 'Cabang A', 'code' => 'A', 'status' => 'active']);
        $this->actingAs($this->admin)->withSession(['workspace_id' => $this->workspace->id]);
    }

    private function postData(array $extra = []): array
    {
        return array_merge(['title' => 'Konten uji', 'branch_id' => $this->branch->id, 'platform' => 'TikTok', 'pillar' => 'Edukasi/Tips', 'format' => 'Reels/Shorts', 'status' => 'draft'], $extra);
    }

    public function test_tiktok_automatic_refresh_uses_actual_upload_window(): void
    {
        $this->travelTo(now()->startOfSecond());
        config(['services.tiktok.provider' => 'apify', 'services.apify.token' => 'secret']);
        $post = $this->content(['external_id' => '123', 'published_url' => 'https://www.tiktok.com/@creator/video/123', 'scheduled_at' => now()->subDays(5)]);
        Http::fake(['api.apify.com/*' => Http::response([['id' => '123', 'playCount' => 100, 'createTime' => now()->subHours(23)->timestamp]])]);
        (new SyncPostMetrics($post->id, automatic: true))->handle(app(SocialApi::class));
        $this->assertTrue($post->fresh()->tiktok_uploaded_at->equalTo(now()->subHours(23)));
        $this->assertFalse(Post::dueForTikTokRefresh()->whereKey($post->id)->exists());
        (new SyncPostMetrics($post->id, automatic: true))->handle(app(SocialApi::class));
        Http::assertSentCount(1);
        $this->travel(1)->hours();
        (new SyncPostMetrics($post->id, automatic: true))->handle(app(SocialApi::class));
        Http::assertSentCount(1);
    }

    public function test_tiktok_refresh_scheduler_only_dispatches_due_videos(): void
    {
        Queue::fake();
        config(['services.tiktok.provider' => 'apify', 'services.apify.token' => 'secret']);
        $base = ['external_id' => '123', 'published_url' => 'https://www.tiktok.com/@creator/video/123'];
        $due = $this->content($base + ['tiktok_uploaded_at' => now()->subHours(2), 'synced_at' => now()->subMinutes(61)]);
        $unknown = $this->content($base);
        $this->content($base + ['tiktok_uploaded_at' => now()->subDays(2)]);
        $this->content($base + ['tiktok_uploaded_at' => now()->subHour(), 'synced_at' => now()->subMinutes(20)]);
        $this->content($base + ['auto_refresh_attempted_at' => now()->subHours(2)]);
        $this->content($base + ['tiktok_uploaded_at' => now()->subHours(2), 'auto_refresh_attempted_at' => now()->subMinutes(10)]);
        $this->artisan('kontenpro:refresh-tiktok')->assertSuccessful();
        Queue::assertPushed(SyncPostMetrics::class, 2);
        Queue::assertPushed(SyncPostMetrics::class, fn ($job) => $job->automatic && $job->postId === $due->id);
        Queue::assertPushed(SyncPostMetrics::class, fn ($job) => $job->automatic && $job->postId === $unknown->id);
    }

    public function test_apify_scrapes_saved_link_without_tiktok_connection(): void
    {
        config(['services.tiktok.provider' => 'apify', 'services.apify.token' => 'apify-secret']);
        Http::fake(['api.apify.com/*' => Http::response([['id' => '123', 'playCount' => 1000, 'diggCount' => 50, 'commentCount' => 20, 'shareCount' => 10, 'collectCount' => 0]])]);
        $this->post('/manage/posts', $this->postData(['published_url' => 'https://www.tiktok.com/@creator/video/123']))->assertSessionHasNoErrors();
        $post = Post::firstOrFail();
        $snapshot = $post->latestSnapshot;
        $this->assertSame('apify:tiktok', $snapshot->source);
        $this->assertSame(50, $snapshot->likes);
        $this->assertSame(20, $snapshot->comments);
        $this->assertSame(10, $snapshot->shares);
        $this->assertSame(0, $snapshot->saves);
        $this->assertNull($snapshot->clicks);
        $this->assertSame(80, Metrics::engagement($snapshot));
        $this->assertSame(8.0, Metrics::content($snapshot)['engagement_rate']);
        (new SyncPostMetrics($post->id))->handle(app(SocialApi::class));
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer apify-secret') && $request['postURLs'] === [$post->published_url] && $request['scrapeRelatedVideos'] === false && ! str_contains($request->url(), 'apify-secret'));
        $this->get('/social')->assertOk()->assertSee('TikTok · Apify')->assertDontSee('Hubungkan TikTok');
        $this->get('/manage/posts/'.$post->id.'/edit')->assertOk()->assertSee('apify:tiktok');
        $this->put('/manage/posts/'.$post->id, $this->postData(['title' => 'Judul baru', 'published_url' => $post->published_url]))->assertSessionHasNoErrors();
        Http::assertSentCount(1);
        $this->travel(61)->seconds();
        $this->post('/sync/'.$post->id)->assertSessionHasNoErrors();
        Http::assertSentCount(2);
    }

    public function test_apify_missing_token_does_not_request_or_require_oauth(): void
    {
        config(['services.tiktok.provider' => 'apify', 'services.apify.token' => null]);
        $this->post('/manage/posts', $this->postData(['published_url' => 'https://www.tiktok.com/@creator/video/123']))->assertSessionHasNoErrors();
        $this->assertStringContainsString('APIFY_API_TOKEN', Post::firstOrFail()->sync_error);
        Http::assertNothingSent();
    }

    public function test_apify_failures_preserve_previous_snapshot_and_hide_response_secrets(): void
    {
        config(['services.tiktok.provider' => 'apify', 'services.apify.token' => 'secret']);
        $post = $this->content(['external_id' => '123', 'published_url' => 'https://www.tiktok.com/@creator/video/123']);
        $post->snapshots()->create(['source' => 'manual', 'recorded_at' => now(), 'views' => 50]);
        foreach ([[['error' => 'secret'], 401], [[], 200], [[['id' => '999', 'playCount' => 100]], 200], [[['id' => '123', 'playCount' => -1]], 200]] as [$body, $status]) {
            Http::swap(new Factory);
            Http::preventStrayRequests();
            Http::fake(['api.apify.com/*' => Http::response($body, $status)]);
            (new SyncPostMetrics($post->id))->handle(app(SocialApi::class));
            $this->assertNotNull($post->fresh()->sync_error);
            $this->assertStringNotContainsString('secret', $post->fresh()->sync_error);
            $this->assertSame(1, $post->snapshots()->count());
            Http::assertSentCount(1);
        }
    }

    public function test_apify_missing_metrics_stay_null(): void
    {
        config(['services.tiktok.provider' => 'apify', 'services.apify.token' => 'secret']);
        Http::fake(['api.apify.com/*' => Http::response([['id' => '123', 'playCount' => 0, 'diggCount' => 0]])]);
        $post = $this->content(['external_id' => '123', 'published_url' => 'https://www.tiktok.com/@creator/video/123']);
        (new SyncPostMetrics($post->id))->handle(app(SocialApi::class));
        $this->assertSame(0, $post->fresh()->latestSnapshot->views);
        $this->assertNull($post->fresh()->latestSnapshot->saves);
        $this->assertNull(Metrics::engagement($post->fresh()->latestSnapshot));
    }

    private function content(array $extra = []): Post
    {
        return Post::create($this->postData($extra) + ['workspace_id' => $this->workspace->id]);
    }

    public function test_post_production_dates_are_saved_and_rendered(): void
    {
        $dates = ['video_edit_started_on' => '2026-09-05', 'video_edit_finished_on' => '2026-09-06', 'review_uploaded_on' => '2026-09-07'];
        $this->get('/manage/posts/create')->assertOk()->assertSee('Tanggal mulai edit video')->assertSee('Tanggal selesai edit video')->assertSee('Tanggal upload ke review')->assertDontSee('Unggah aset privat')->assertDontSee('ID eksternal');
        $this->post('/manage/posts', $this->postData($dates))->assertSessionHasNoErrors()->assertRedirect();
        $post = Post::firstOrFail();
        $this->assertDatabaseHas('posts', ['id' => $post->id] + $dates);
        $this->get('/manage/posts/'.$post->id.'/edit')->assertOk()->assertSee('2026-09-05')->assertSee('2026-09-06')->assertSee('2026-09-07');
        $this->put('/manage/posts/'.$post->id, $this->postData(['video_edit_started_on' => 'invalid']))->assertSessionHasErrors('video_edit_started_on');
        $this->put('/manage/posts/'.$post->id, $this->postData(['video_edit_started_on' => '2026-09-08', 'video_edit_finished_on' => null, 'review_uploaded_on' => null]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('posts', ['id' => $post->id, 'video_edit_started_on' => '2026-09-08', 'video_edit_finished_on' => null, 'review_uploaded_on' => null]);
    }

    public function test_all_pages_render_without_dummy_data(): void
    {
        foreach (['/dashboard', '/calendar', '/calendar?view=week', '/calendar?view=day', '/analytics', '/caption', '/social', '/export', '/members', '/workspace/create'] as $url) {
            $this->get($url)->assertOk();
        }
        foreach (['branches', 'posts', 'ideas', 'boosters', 'lives'] as $module) {
            $this->get('/manage/'.$module)->assertOk();
            $this->get('/manage/'.$module.'/create')->assertOk();
        }
    }

    public function test_guest_registration_login_logout_and_password_reset(): void
    {
        auth()->logout();
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/register')->assertOk();
        $this->post('/register', ['name' => 'Pemilik', 'email' => 'owner@example.test', 'workspace' => 'Bisnis Baru', 'password' => 'secure-pass-123', 'password_confirmation' => 'secure-pass-123'])->assertRedirect('/dashboard');
        $owner = User::where('email', 'owner@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($owner);
        $this->assertSame('admin', $owner->workspaces()->first()->pivot->role);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->post('/login', ['email' => $owner->email, 'password' => 'secure-pass-123'])->assertRedirect('/dashboard');
        $this->post('/logout');
        Notification::fake();
        $this->post('/forgot-password', ['email' => $owner->email])->assertSessionHas('success');
        Notification::assertSentTo($owner, ResetPassword::class);
        $token = Password::createToken($owner);
        $this->post('/reset-password', ['token' => $token, 'email' => $owner->email, 'password' => 'updated-pass-123', 'password_confirmation' => 'updated-pass-123'])->assertRedirect('/login');
        $this->post('/login', ['email' => $owner->email, 'password' => 'updated-pass-123'])->assertRedirect('/dashboard');
    }

    public function test_workspace_and_branch_isolation_in_all_write_paths(): void
    {
        $other = Workspace::create(['name' => 'Other']);
        $branch = Branch::create(['workspace_id' => $other->id, 'name' => 'Secret branch', 'code' => 'S', 'status' => 'active']);
        $post = Post::create($this->postData(['title' => 'SECRET POST', 'branch_id' => $branch->id]) + ['workspace_id' => $other->id]);
        $this->get('/manage/posts')->assertDontSee('SECRET POST');
        $this->get('/dashboard')->assertDontSee('SECRET POST');
        $this->get('/manage/posts/'.$post->id.'/edit')->assertNotFound();
        $this->put('/manage/posts/'.$post->id, $this->postData())->assertNotFound();
        $this->delete('/manage/posts/'.$post->id)->assertNotFound();
        $this->post('/posts/'.$post->id.'/duplicate')->assertForbidden();
        $this->post('/manage/posts', $this->postData(['branch_id' => $branch->id]))->assertSessionHasErrors('branch_id');
        $this->post('/workspace/switch', ['workspace_id' => $other->id])->assertNotFound();
        $this->post('/export', ['sheets' => ['posts'], 'branch_id' => $branch->id])->assertSessionHasErrors('branch_id');
    }

    public function test_staff_policies_and_assigned_branches(): void
    {
        $staff = User::factory()->create();
        $this->workspace->users()->attach($staff, ['role' => 'staff']);
        $staff->branches()->attach($this->branch);
        $hidden = Branch::create(['workspace_id' => $this->workspace->id, 'name' => 'Hidden', 'code' => 'H', 'status' => 'active']);
        $post = $this->content();
        $this->actingAs($staff);
        $this->get('/manage/branches')->assertSee('Cabang A')->assertDontSee('Hidden');
        $this->get('/manage/branches/create')->assertForbidden();
        $this->post('/manage/branches', ['name' => 'Bad', 'code' => 'B', 'status' => 'active'])->assertForbidden();
        $this->get('/manage/boosters/create')->assertForbidden();
        $this->get('/members')->assertForbidden();
        $this->post('/manage/posts', $this->postData())->assertRedirect();
        $this->delete('/manage/posts/'.$post->id)->assertForbidden();
        $this->post('/manage/posts', $this->postData(['branch_id' => $hidden->id]))->assertSessionHasErrors('branch_id');
        $this->post('/sync')->assertForbidden();
    }

    public function test_post_crud_timezone_duplicate_and_branch_archive_preserve_history(): void
    {
        $this->post('/manage/posts', $this->postData(['status' => 'scheduled', 'scheduled_at' => '2026-09-05T09:00']))->assertRedirect('/manage/posts');
        $post = Post::firstOrFail();
        $this->assertSame('2026-09-05 02:00', $post->scheduled_at->format('Y-m-d H:i'));
        $this->put('/manage/posts/'.$post->id, $this->postData(['title' => 'Updated']))->assertRedirect();
        $this->assertSame('Updated', $post->fresh()->title);
        $post->update(['external_id' => '123', 'published_url' => 'https://example.test/post']);
        $this->post('/posts/'.$post->id.'/duplicate')->assertRedirect();
        $copy = Post::latest('id')->first();
        $this->assertSame('draft', $copy->status);
        $this->assertNull($copy->external_id);
        $this->assertNull($copy->published_url);
        $this->delete('/manage/branches/'.$this->branch->id)->assertRedirect();
        $this->assertSoftDeleted($this->branch);
        $this->assertSame('Cabang A', $post->fresh()->branch->name);
        $this->get('/manage/posts')->assertSee('Updated');
    }

    public function test_ideas_vote_stage_and_idempotent_conversion_preserve_content(): void
    {
        $this->post('/manage/ideas', ['title' => 'Ide asli', 'branch_id' => $this->branch->id, 'platform' => 'Instagram', 'pillar' => 'Edukasi/Tips', 'hook' => 'Hook asli', 'concept' => 'Konsep asli', 'cta' => 'CTA asli', 'status' => 'brainstorm'])->assertRedirect();
        $idea = Idea::firstOrFail();
        $this->post('/ideas/'.$idea->id.'/vote')->assertRedirect();
        $this->post('/ideas/'.$idea->id.'/vote')->assertRedirect();
        $this->assertSame(1, $idea->votes()->count());
        $this->post('/ideas/'.$idea->id.'/stage', ['status' => 'ready'])->assertRedirect();
        $this->assertSame('ready', $idea->fresh()->status);
        $this->post('/ideas/'.$idea->id.'/convert')->assertRedirect();
        $this->post('/ideas/'.$idea->id.'/convert')->assertRedirect();
        $this->assertSame(1, Post::count());
        $this->assertSame("Hook asli\n\nKonsep asli\n\nCTA asli", Post::first()->caption);
        $this->assertSame('Konsep asli', $idea->fresh()->concept);
        $this->get('/manage/ideas?view=kanban')->assertOk()->assertSee('Ide asli');
    }

    public function test_booster_and_live_crud_and_date_validation(): void
    {
        $data = ['title' => 'Kampanye', 'branch_id' => $this->branch->id, 'platform' => 'TikTok', 'starts_at' => '2026-09-05T10:00', 'ends_at' => '2026-09-05T11:00', 'budget' => '100000.25', 'objective' => 'Views', 'status' => 'active'];
        $this->post('/manage/boosters', $data)->assertRedirect();
        $booster = Booster::firstOrFail();
        $this->assertSame('100000.25', $booster->budget);
        $this->get('/manage/boosters/'.$booster->id.'/edit')->assertOk();
        $this->post('/manage/boosters', array_merge($data, ['ends_at' => '2026-09-05T09:00']))->assertSessionHasErrors('ends_at');
        $live = ['title' => 'Live', 'branch_id' => $this->branch->id, 'platform' => 'TikTok', 'starts_at' => '2026-09-05T10:00', 'ends_at' => '2026-09-05T11:00', 'host' => 'Host', 'status' => 'upcoming', 'target_gmv' => '500000'];
        $this->post('/manage/lives', $live)->assertRedirect();
        $this->get('/manage/lives/'.LiveSession::first()->id.'/edit')->assertOk();
        $this->get('/calendar?date=2026-09-05&view=day')->assertSee('Live', false);
    }

    public function test_private_upload_requires_authorization_and_rejects_executable_files(): void
    {
        Storage::fake('local');
        $this->post('/manage/posts', $this->postData(['asset' => UploadedFile::fake()->create('brief.pdf', 10, 'application/pdf')]))->assertRedirect();
        $post = Post::firstOrFail();
        Storage::disk('local')->assertExists($post->asset_path);
        $this->get('/posts/'.$post->id.'/asset')->assertOk();
        $this->post('/manage/posts', $this->postData(['asset' => UploadedFile::fake()->create('evil.php', 1, 'application/x-php')]))->assertSessionHasErrors('asset');
        $outsider = User::factory()->create();
        $other = Workspace::create(['name' => 'Outside']);
        $other->users()->attach($outsider, ['role' => 'admin']);
        $this->actingAs($outsider)->withSession(['workspace_id' => $other->id])->get('/posts/'.$post->id.'/asset')->assertForbidden();
    }

    public function test_metrics_use_actual_spend_null_and_zero_correctly(): void
    {
        $m = Metrics::booster(['views' => 1000, 'likes' => 50, 'comments' => 20, 'shares' => 20, 'saves' => 10, 'clicks' => 20, 'actual_spend' => '20000.00', 'budget' => '999999', 'revenue' => '100000', 'baseline_engagement' => 50]);
        $this->assertSame(100, $m['engagement']);
        $this->assertSame(10.0, $m['engagement_rate']);
        $this->assertSame(1000.0, $m['cpc']);
        $this->assertSame(20.0, $m['cpv']);
        $this->assertSame(200.0, $m['cost_per_engagement']);
        $this->assertSame(100.0, $m['engagement_growth']);
        $this->assertSame(5.0, $m['roas']);
        $this->assertSame(0, Metrics::engagement(['likes' => 0, 'comments' => 0, 'shares' => 0, 'saves' => 0]));
        $this->assertNull(Metrics::ratio(1, 0));
        $this->assertNull(Metrics::engagement(['likes' => 1]));
        $this->assertNull(Metrics::booster(['actual_spend' => 0, 'revenue' => 1])['roas']);
    }

    public function test_analytics_uses_latest_snapshot_not_sum_and_date_filter_uses_wib(): void
    {
        $post = $this->content(['scheduled_at' => '2026-09-04 18:00:00']);
        $post->snapshots()->create(['source' => 'manual', 'recorded_at' => '2026-09-05 00:00:00', 'views' => 100, 'likes' => 10, 'comments' => 0, 'shares' => 0, 'saves' => 0]);
        $post->snapshots()->create(['source' => 'manual', 'recorded_at' => '2026-09-06 00:00:00', 'views' => 200, 'likes' => 20, 'comments' => 0, 'shares' => 0, 'saves' => 0]);
        $this->assertSame(200, $post->latestSnapshot->views);
        $response = $this->get('/analytics?from=2026-09-05&to=2026-09-05')->assertOk();
        $this->assertCount(1, $response->viewData('posts'));
        $this->assertCount(0, $this->get('/analytics?from=2026-09-04&to=2026-09-04')->viewData('posts'));
    }

    public function test_xlsx_all_sheets_and_formula_injection_protection(): void
    {
        $post = $this->content(['title' => '=HYPERLINK("evil")']);
        $post->snapshots()->create(['source' => 'manual', 'recorded_at' => now(), 'views' => 200]);
        $request = Request::create('/export', 'POST', ['sheets' => ['summary', 'branches', 'posts', 'ideas', 'boosters', 'lives', 'performance']]);
        $request->setUserResolver(fn () => $this->admin);
        $book = app(WorkbookExporter::class)->build($request);
        $this->assertCount(7, $book->getAllSheets());
        $sheet = $book->getSheetByName('Jadwal Posting');
        $this->assertSame('s', $sheet->getCell('A2')->getDataType());
        $this->assertSame('=HYPERLINK("evil")', $sheet->getCell('A2')->getValue());
        $file = tempnam(sys_get_temp_dir(), 'kp-xlsx');
        (new Xlsx($book))->save($file);
        $loaded = IOFactory::load($file);
        $this->assertSame(7, $loaded->getSheetCount());
        unlink($file);
        $this->post('/export', ['sheets' => ['posts']])->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_gemini_configuration_failure_and_valid_result(): void
    {
        config(['services.gemini.key' => null]);
        try {
            app(CaptionService::class)->generate(['title' => 'Test']);
            $this->fail('Expected missing configuration');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('belum dikonfigurasi', $e->getMessage());
        }
        config(['services.gemini.key' => 'secret', 'services.gemini.model' => 'configured-model']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => json_encode(['caption' => 'Caption', 'hook' => 'Hook', 'cta' => 'CTA', 'hashtags' => ['#bisnis']])]]]]]])]);
        $this->assertSame('Caption', app(CaptionService::class)->generate(['title' => 'Test'])['caption']);
        Http::swap(new Factory);
        Http::fake(['*' => Http::response([], 429)]);
        $this->expectException(\RuntimeException::class);
        app(CaptionService::class)->generate(['title' => 'Test']);
    }

    public function test_oauth_state_rejects_forgery_and_replay(): void
    {
        $this->get('/social/tiktok/callback?code=x&state=forged')->assertRedirect('/social')->assertSessionHasErrors('social');
        $state = ['state' => 'valid', 'workspace_id' => $this->workspace->id, 'branch_id' => $this->branch->id, 'expires' => time() + 600];
        $this->withSession(['oauth.tiktok' => $state])->get('/social/tiktok/callback?error=access_denied&state=valid')->assertRedirect('/social');
        $this->get('/social/tiktok/callback?error=access_denied&state=valid')->assertRedirect('/social')->assertSessionHasErrors('social');
        Http::assertNothingSent();
    }

    public function test_sync_failure_preserves_snapshots_and_does_not_expose_token(): void
    {
        $post = $this->content(['external_id' => 'video123']);
        $post->snapshots()->create(['source' => 'manual', 'recorded_at' => now(), 'views' => 55]);
        $c = SocialConnection::create(['workspace_id' => $this->workspace->id, 'branch_id' => $this->branch->id, 'platform' => 'tiktok', 'external_user_id' => 'user123', 'access_token' => 'super-secret-token', 'expires_at' => now()->addDays(5)]);
        $this->assertNotSame('super-secret-token', DB::table('social_connections')->value('access_token'));
        $this->assertArrayNotHasKey('access_token', $c->toArray());
        Http::fake(['*' => Http::response(['error' => 'super-secret-token'], 500)]);
        try {
            (new SyncPostMetrics($post->id))->handle(app(SocialApi::class));
            $this->fail('Expected sync failure');
        } catch (\RuntimeException $e) {
            $this->assertStringNotContainsString('super-secret-token', $e->getMessage());
        }
        $this->assertSame(1, $post->snapshots()->count());
        $this->assertSame(55, $post->fresh()->latestSnapshot->views);
        $this->assertNotNull($post->fresh()->sync_error);
    }

    public function test_successful_tiktok_sync_leaves_unsupported_metrics_null(): void
    {
        $post = $this->content(['external_id' => 'video123']);
        SocialConnection::create(['workspace_id' => $this->workspace->id, 'branch_id' => $this->branch->id, 'platform' => 'tiktok', 'external_user_id' => 'user123', 'access_token' => 'secret', 'expires_at' => now()->addDays(5)]);
        Http::fake(['*' => Http::response(['error' => ['code' => 'ok'], 'data' => ['videos' => [['id' => 'video123', 'view_count' => 100, 'like_count' => 10, 'comment_count' => 2, 'share_count' => 3]]]])]);
        (new SyncPostMetrics($post->id))->handle(app(SocialApi::class));
        $snapshot = $post->fresh()->latestSnapshot;
        $this->assertSame(100, $snapshot->views);
        $this->assertNull($snapshot->saves);
        $this->assertNull($snapshot->clicks);
        $this->assertSame('api:tiktok', $snapshot->source);
        $this->assertSame(15, Metrics::engagement($snapshot));
        $this->assertSame(15.0, Metrics::content($snapshot)['engagement_rate']);
    }

    public function test_saving_tiktok_link_fetches_and_displays_metrics(): void
    {
        SocialConnection::create(['workspace_id' => $this->workspace->id, 'branch_id' => $this->branch->id, 'platform' => 'tiktok', 'external_user_id' => 'owner', 'access_token' => 'secret', 'expires_at' => now()->addDays(5)]);
        Http::fake(['open.tiktokapis.com/*' => Http::response(['error' => ['code' => 'ok'], 'data' => ['videos' => [['id' => '7123456789012345678', 'view_count' => 1000, 'like_count' => 100, 'comment_count' => 20, 'share_count' => 30]]]])]);
        $this->post('/manage/posts', $this->postData(['published_url' => 'https://www.tiktok.com/@creator/video/7123456789012345678?is_from_webapp=1']))->assertSessionHasNoErrors();
        $post = Post::firstOrFail();
        $this->assertSame('7123456789012345678', $post->external_id);
        $this->assertSame(100, $post->latestSnapshot->likes);
        $this->assertSame(20, $post->latestSnapshot->comments);
        $this->assertSame(30, $post->latestSnapshot->shares);
        Http::assertSent(fn ($request) => $request['filters']['video_ids'] === ['7123456789012345678'] && $request->hasHeader('Authorization', 'Bearer secret'));
        $this->get('/manage/posts/'.$post->id.'/edit')->assertOk()->assertSee('Performa konten')->assertSee('api:tiktok')->assertSee('150')->assertSee('15,00');
    }

    public function test_tiktok_short_link_is_resolved_before_queueing(): void
    {
        Queue::fake();
        Http::fake(['https://vt.tiktok.com/example/' => Http::response('', 302, ['Location' => 'https://www.tiktok.com/@creator/video/7123456789012345678'])]);
        $this->post('/manage/posts', $this->postData(['published_url' => 'https://vt.tiktok.com/example/']))->assertSessionHasNoErrors();
        $post = Post::firstOrFail();
        $this->assertSame('7123456789012345678', $post->external_id);
        Queue::assertPushed(SyncPostMetrics::class, fn ($job) => $job->postId === $post->id);
    }

    public function test_tiktok_links_reject_untrusted_hosts_and_redirects(): void
    {
        Queue::fake();
        foreach (['https://tiktok.com.evil.test/@creator/video/123', 'https://www.tiktok.com/@creator', 'https://127.0.0.1/@creator/video/123'] as $url) {
            $this->post('/manage/posts', $this->postData(['published_url' => $url]))->assertSessionHasErrors('published_url');
        }
        Http::assertNothingSent();
        Http::fake(['https://vm.tiktok.com/example/' => Http::response('', 302, ['Location' => 'http://127.0.0.1/private'])]);
        $this->post('/manage/posts', $this->postData(['published_url' => 'https://vm.tiktok.com/example/']))->assertSessionHasErrors('published_url');
        Http::assertSentCount(1);
        $this->assertSame(0, Post::count());
        Queue::assertNothingPushed();
    }

    public function test_tiktok_link_without_connection_still_saves_with_useful_error(): void
    {
        $this->post('/manage/posts', $this->postData(['published_url' => 'https://www.tiktok.com/@creator/video/123']))->assertSessionHasNoErrors();
        $post = Post::firstOrFail();
        $this->assertSame('Belum ada akun terhubung.', $post->sync_error);
        $this->assertSame(0, $post->snapshots()->count());
        Http::assertNothingSent();
    }

    public function test_tiktok_api_failure_does_not_lose_saved_post(): void
    {
        SocialConnection::create(['workspace_id' => $this->workspace->id, 'branch_id' => $this->branch->id, 'platform' => 'tiktok', 'external_user_id' => 'owner', 'access_token' => 'secret', 'expires_at' => now()->addDays(5)]);
        Http::fake(['open.tiktokapis.com/*' => Http::response([], 503)]);
        $this->post('/manage/posts', $this->postData(['published_url' => 'https://www.tiktok.com/@creator/video/123']))->assertSessionHasNoErrors();
        $post = Post::firstOrFail();
        $this->assertNotNull($post->sync_error);
        $this->assertSame(0, $post->snapshots()->count());
    }

    public function test_updating_tiktok_link_updates_video_id_and_queues_sync(): void
    {
        Queue::fake();
        $post = $this->content(['external_id' => '123', 'published_url' => 'https://www.tiktok.com/@creator/video/123']);
        $this->put('/manage/posts/'.$post->id, $this->postData(['published_url' => 'https://www.tiktok.com/@creator/video/456']))->assertSessionHasNoErrors();
        $this->assertSame('456', $post->fresh()->external_id);
        Queue::assertPushed(SyncPostMetrics::class, fn ($job) => $job->postId === $post->id);
        $this->put('/manage/posts/'.$post->id, $this->postData(['published_url' => null]))->assertSessionHasNoErrors();
        $this->assertNull($post->fresh()->external_id);
        Queue::assertPushed(SyncPostMetrics::class, 1);
    }

    public function test_staff_can_save_tiktok_link_without_triggering_sync(): void
    {
        Queue::fake();
        $staff = User::factory()->create();
        $this->workspace->users()->attach($staff, ['role' => 'staff']);
        $staff->branches()->attach($this->branch);
        $this->actingAs($staff)->post('/manage/posts', $this->postData(['published_url' => 'https://www.tiktok.com/@creator/video/123']))->assertSessionHasNoErrors();
        $this->assertSame('123', Post::firstOrFail()->external_id);
        Queue::assertNothingPushed();
    }

    public function test_tiktok_callback_alias_checks_oauth_state(): void
    {
        $this->get('/tiktok/callback?code=x&state=forged')->assertRedirect('/social')->assertSessionHasErrors('social');
        Http::assertNothingSent();
    }

    public function test_tiktok_uses_configured_redirect_uri_for_login_and_token_exchange(): void
    {
        $uri = url('/tiktok/callback');
        config(['services.tiktok.client_id' => 'client', 'services.tiktok.client_secret' => 'secret', 'services.tiktok.redirect_uri' => $uri.'   ']);
        $response = $this->post('/social/tiktok/connect', ['branch_id' => $this->branch->id]);
        $response->assertRedirect();
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertSame($uri, $query['redirect_uri']);
        Http::fake(['open.tiktokapis.com/v2/oauth/token/' => Http::response(['open_id' => 'owner', 'access_token' => 'token', 'expires_in' => 86400])]);
        $this->get('/tiktok/callback?'.http_build_query(['code' => 'code', 'state' => $query['state']]))->assertRedirect('/social')->assertSessionHasNoErrors();
        Http::assertSent(fn ($request) => $request['redirect_uri'] === $uri && $request['code'] === 'code');
        $this->assertDatabaseHas('social_connections', ['external_user_id' => 'owner', 'branch_id' => $this->branch->id]);
    }

    public function test_tiktok_redirect_uri_falls_back_to_callback_route(): void
    {
        config(['services.tiktok.redirect_uri' => null]);
        $this->assertSame(route('social.callback', 'tiktok'), app(SocialApi::class)->redirectUri('tiktok'));
    }

    public function test_oauth_repeated_connect_and_invalid_callback_preserve_pending_attempts(): void
    {
        config(['services.tiktok.client_id' => 'client', 'services.tiktok.client_secret' => 'secret', 'services.tiktok.redirect_uri' => url('/tiktok/callback')]);
        $states = [];
        for ($i = 0; $i < 2; $i++) {
            $response = $this->post('/social/tiktok/connect', ['branch_id' => $this->branch->id]);
            parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
            $states[] = $query['state'];
        }
        $this->assertNotSame($states[0], $states[1]);
        $this->get('/tiktok/callback?state=forged')->assertRedirect('/social')->assertSessionHasErrors('social');
        foreach ($states as $state) {
            $this->get('/tiktok/callback?'.http_build_query(['state' => $state, 'error' => 'access_denied']))
                ->assertRedirect('/social')->assertSessionHasErrors(['social' => 'Otorisasi dibatalkan atau ditolak.']);
        }
        $this->get('/tiktok/callback?state='.$states[0])->assertRedirect('/social')->assertSessionHasErrors('social');
        $this->assertSame([], session('oauth_pending.tiktok'));
        Http::assertNothingSent();
    }

    public function test_oauth_expired_wrong_user_and_wrong_workspace_states_never_exchange_tokens(): void
    {
        foreach ([['expires' => time() - 1], ['user_id' => $this->admin->id + 1], ['workspace_id' => $this->workspace->id + 1]] as $override) {
            $attempt = array_merge(['state' => 'valid', 'user_id' => $this->admin->id, 'workspace_id' => $this->workspace->id, 'branch_id' => $this->branch->id, 'expires' => time() + 600], $override);
            $this->withSession(['oauth_pending.tiktok' => ['valid' => $attempt]])->get('/tiktok/callback?state=valid&code=x')
                ->assertRedirect('/social')->assertSessionHasErrors('social');
        }
        $this->get('/tiktok/callback?state[]=invalid&code=x')->assertRedirect('/social')->assertSessionHasErrors('social');
        Http::assertNothingSent();
    }

    public function test_oauth_connect_rejects_a_different_callback_host(): void
    {
        config(['services.tiktok.client_id' => 'client', 'services.tiktok.client_secret' => 'secret', 'services.tiktok.redirect_uri' => 'https://different.example/tiktok/callback']);
        $this->from('/social')->post('/social/tiktok/connect', ['branch_id' => $this->branch->id])
            ->assertRedirect('/social')->assertSessionHasErrors('social');
        $this->assertNull(session('oauth_pending.tiktok'));
        Http::assertNothingSent();
    }

    public function test_instagram_exchange_metrics_and_disconnect(): void
    {
        config(['services.instagram.client_id' => 'client', 'services.instagram.client_secret' => 'secret', 'services.instagram.version' => 'v99.0']);
        Http::fake([
            'api.instagram.com/oauth/access_token' => Http::response(['access_token' => 'short-token', 'user_id' => 'ig-owner']),
            'graph.instagram.com/access_token*' => Http::response(['access_token' => 'long-token', 'expires_in' => 5184000]),
            'graph.instagram.com/v99.0/media-1/insights*' => Http::response(['data' => [['name' => 'views', 'values' => [['value' => 200]]], ['name' => 'shares', 'values' => [['value' => 4]]], ['name' => 'saved', 'values' => [['value' => 2]]]]]),
            'graph.instagram.com/v99.0/media-1*' => Http::response(['id' => 'media-1', 'owner' => ['id' => 'ig-owner'], 'like_count' => 10, 'comments_count' => 3]),
            'graph.instagram.com/v99.0/ig-owner/permissions' => Http::response(['success' => true]),
        ]);
        $state = ['state' => 'valid', 'workspace_id' => $this->workspace->id, 'branch_id' => $this->branch->id, 'expires' => time() + 600];
        $this->withSession(['oauth.instagram' => $state])->get('/social/instagram/callback?code=accepted&state=valid')->assertRedirect('/social');
        $connection = SocialConnection::firstOrFail();
        $this->assertSame('long-token', $connection->access_token);
        $post = $this->content(['platform' => 'Instagram', 'external_id' => 'media-1']);
        (new SyncPostMetrics($post->id))->handle(app(SocialApi::class));
        $snapshot = $post->fresh()->latestSnapshot;
        $this->assertSame(200, $snapshot->views);
        $this->assertSame(2, $snapshot->saves);
        $this->assertNull($snapshot->clicks);
        $this->delete('/social/'.$connection->id)->assertRedirect();
        $this->assertDatabaseMissing('social_connections', ['id' => $connection->id]);
    }

    public function test_tiktok_expiring_token_refreshes_and_rotates_refresh_token(): void
    {
        $connection = SocialConnection::create(['workspace_id' => $this->workspace->id, 'branch_id' => $this->branch->id, 'platform' => 'tiktok', 'external_user_id' => 'owner', 'access_token' => 'old', 'refresh_token' => 'refresh-old', 'expires_at' => now()->subMinute()]);
        Http::fake(['open.tiktokapis.com/v2/oauth/token/' => Http::response(['access_token' => 'new', 'refresh_token' => 'refresh-new', 'expires_in' => 86400])]);
        app(SocialApi::class)->refresh($connection);
        $this->assertSame('new', $connection->fresh()->access_token);
        $this->assertSame('refresh-new', $connection->fresh()->refresh_token);
        $this->assertTrue($connection->fresh()->expires_at->isFuture());
        Http::assertSent(fn ($r) => $r['grant_type'] === 'refresh_token' && $r['refresh_token'] === 'refresh-old');
    }

    public function test_manager_cannot_attach_other_branch_post_and_auto_gets_new_branch_access(): void
    {
        $manager = User::factory()->create();
        $this->workspace->users()->attach($manager, ['role' => 'manager']);
        $manager->branches()->attach($this->branch);
        $hidden = Branch::create(['workspace_id' => $this->workspace->id, 'name' => 'Other branch', 'code' => 'OTHER', 'status' => 'active']);
        $foreignPost = $this->content(['branch_id' => $hidden->id]);
        $this->actingAs($manager);
        $this->post('/manage/boosters', ['title' => 'Invalid', 'branch_id' => $this->branch->id, 'post_id' => $foreignPost->id, 'platform' => 'TikTok', 'starts_at' => '2026-09-05T10:00', 'ends_at' => '2026-09-05T11:00', 'budget' => '1000', 'objective' => 'Views', 'status' => 'active'])->assertSessionHasErrors('post_id');
        $this->post('/manage/branches', ['name' => 'New branch', 'code' => 'NEW', 'status' => 'active'])->assertRedirect();
        $this->get('/manage/branches')->assertSee('New branch')->assertDontSee('Other branch');
        $this->post('/social/tiktok/connect', ['branch_id' => $hidden->id])->assertSessionHasErrors('branch_id');
    }

    public function test_bulk_sync_enqueues_only_accessible_posts_and_export_omits_other_workspace(): void
    {
        Queue::fake();
        $post = $this->content(['external_id' => 'local-id']);
        $other = Workspace::create(['name' => 'Foreign']);
        $branch = Branch::create(['workspace_id' => $other->id, 'name' => 'Foreign branch', 'code' => 'F', 'status' => 'active']);
        Post::create($this->postData(['title' => 'SECRET FOREIGN', 'external_id' => 'foreign-id', 'branch_id' => $branch->id]) + ['workspace_id' => $other->id]);
        $this->post('/sync')->assertRedirect();
        Queue::assertPushed(SyncPostMetrics::class, 1);
        Queue::assertPushed(SyncPostMetrics::class, fn ($job) => $job->postId === $post->id);
        $r = Request::create('/export', 'POST', ['sheets' => ['posts']]);
        $r->setUserResolver(fn () => $this->admin);
        $book = app(WorkbookExporter::class)->build($r);
        $rows = $book->getActiveSheet()->toArray();
        $this->assertCount(2, $rows);
        $this->assertSame('Konten uji', $rows[1][0]);
    }

    public function test_staff_keeps_history_access_after_branch_is_archived(): void
    {
        $post = $this->content();
        $staff = User::factory()->create();
        $this->workspace->users()->attach($staff, ['role' => 'staff']);
        $staff->branches()->attach($this->branch);
        $this->branch->delete();
        $this->actingAs($staff);
        $this->get('/manage/posts')->assertSee('Konten uji');
        $this->get('/manage/posts/'.$post->id.'/edit')->assertOk();
        $this->put('/manage/posts/'.$post->id, $this->postData(['title' => 'Riwayat diperbarui']))->assertRedirect('/manage/posts');
        $this->assertSame('Riwayat diperbarui', $post->fresh()->title);
    }

    public function test_calendar_defaults_to_jakarta_date_and_supports_end_only_filter(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-09-05 20:00:00', 'UTC'));
        $response = $this->get('/calendar?view=day')->assertOk();
        $this->assertSame('2026-09-06', $response->viewData('date')->toDateString());
        $this->get('/dashboard?to=2026-09-06')->assertOk();
    }
}
