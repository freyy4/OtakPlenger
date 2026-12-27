<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\ContentSchedule;
use App\Models\GoogleCalendarConnection;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CalendarSchedulingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $editor;

    private Workspace $workspace;

    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config([
            'services.google_calendar.client_id' => 'calendar-test-client',
            'services.google_calendar.client_secret' => 'calendar-test-secret',
            'services.google_calendar.redirect_uri' => 'https://otakplenger.test/calendar/google/callback',
        ]);
        Http::preventStrayRequests();

        $this->admin = User::factory()->create(['name' => 'Calendar Admin']);
        $this->editor = User::factory()->create(['name' => 'Editor QA']);
        $this->workspace = Workspace::create(['name' => 'Calendar Workspace']);
        $this->workspace->users()->attach($this->admin, ['role' => 'admin']);
        $this->workspace->users()->attach($this->editor, ['role' => 'staff']);
        $this->branch = Branch::create([
            'workspace_id' => $this->workspace->id,
            'name' => 'Cabang A',
            'code' => 'CA',
            'status' => 'active',
        ]);
        $this->editor->branches()->attach($this->branch);
    }

    public function test_admin_can_create_an_even_day_month_schedule_for_an_assigned_editor_and_sync_google_calendar(): void
    {
        GoogleCalendarConnection::create([
            'workspace_id' => $this->workspace->id,
            'connected_by_user_id' => $this->admin->id,
            'calendar_id' => 'primary',
            'access_token' => 'synthetic-access-token',
            'refresh_token' => 'synthetic-refresh-token',
            'expires_at' => now()->addHour(),
        ]);
        Http::fake([
            'https://www.googleapis.com/calendar/v3/calendars/primary/events*' => Http::response([
                'id' => 'synthetic-event-1',
                'status' => 'confirmed',
            ], 200),
        ]);
        $response = $this->actingAs($this->admin)
            ->withSession(['workspace_id' => $this->workspace->id])
            ->post('/calendar/schedules', [
                'branch_id' => $this->branch->id,
                'editor_id' => $this->editor->id,
                'parity' => 'even',
                'starts_on' => '2027-01-02',
            ])
            ->assertRedirect(route('calendar'));

        $this->assertDatabaseHas('content_schedules', [
            'workspace_id' => $this->workspace->id,
            'branch_id' => $this->branch->id,
            'editor_id' => $this->editor->id,
            'parity' => 'even',
            'google_event_id' => 'synthetic-event-1',
            'google_sync_status' => 'synced',
        ]);
        $schedule = ContentSchedule::query()->firstOrFail();
        $this->assertSame('2027-01-02', $schedule->starts_on->toDateString());
        $this->assertSame('2027-02-02', $schedule->ends_on->toDateString());

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && str_contains($request->url(), '/calendars/primary/events')
            && $request['start']['date'] === '2027-01-02'
            && $request['end']['date'] === '2027-01-03'
            && $request['summary'] === 'Konten Genap · Cabang A · Editor QA'
            && in_array('RRULE:FREQ=MONTHLY;BYMONTHDAY=2,4,6,8,10,12,14,16,18,20,22,24,26,28,30;UNTIL=20270202', $request['recurrence'], true));
    }

    public function test_schedule_updates_and_deletes_the_matching_google_event(): void
    {
        GoogleCalendarConnection::create([
            'workspace_id' => $this->workspace->id,
            'connected_by_user_id' => $this->admin->id,
            'calendar_id' => 'primary',
            'access_token' => 'synthetic-access-token',
            'refresh_token' => 'synthetic-refresh-token',
            'expires_at' => now()->addHour(),
        ]);
        $schedule = ContentSchedule::create([
            'workspace_id' => $this->workspace->id,
            'branch_id' => $this->branch->id,
            'editor_id' => $this->editor->id,
            'editor_name_snapshot' => $this->editor->name,
            'parity' => 'even',
            'starts_on' => '2027-01-02',
            'ends_on' => '2027-02-02',
            'google_event_id' => 'synthetic-event-2',
            'google_sync_status' => 'synced',
        ]);
        Http::fake(function ($request) {
            if ($request->method() === 'PUT') {
                return Http::response(['id' => 'synthetic-event-2', 'status' => 'confirmed'], 200);
            }
            if ($request->method() === 'DELETE') {
                return Http::response(null, 204);
            }

            return Http::response([], 500);
        });

        $this->actingAs($this->admin)
            ->withSession(['workspace_id' => $this->workspace->id])
            ->put(route('calendar.schedules.update', $schedule), [
                'branch_id' => $this->branch->id,
                'editor_id' => $this->editor->id,
                'parity' => 'odd',
                'starts_on' => '2027-01-03',
            ])
            ->assertRedirect(route('calendar'));

        $schedule->refresh();
        $this->assertSame('odd', $schedule->parity);
        $this->assertSame('2027-02-03', $schedule->ends_on->toDateString());
        $this->assertSame('synced', $schedule->google_sync_status);
        Http::assertSent(fn ($request) => $request->method() === 'PUT'
            && str_ends_with($request->url(), '/events/synthetic-event-2')
            && in_array('RRULE:FREQ=MONTHLY;BYMONTHDAY=1,3,5,7,9,11,13,15,17,19,21,23,25,27,29,31;UNTIL=20270203', $request['recurrence'], true));

        $this->delete(route('calendar.schedules.destroy', $schedule))
            ->assertRedirect(route('calendar'));
        $this->assertSoftDeleted('content_schedules', ['id' => $schedule->id]);
        Http::assertSent(fn ($request) => $request->method() === 'DELETE'
            && str_ends_with($request->url(), '/events/synthetic-event-2'));
    }

    public function test_failed_google_delete_keeps_the_local_schedule(): void
    {
        GoogleCalendarConnection::create([
            'workspace_id' => $this->workspace->id,
            'connected_by_user_id' => $this->admin->id,
            'calendar_id' => 'primary',
            'access_token' => 'synthetic-access-token',
            'refresh_token' => 'synthetic-refresh-token',
            'expires_at' => now()->addHour(),
        ]);
        $schedule = ContentSchedule::create([
            'workspace_id' => $this->workspace->id,
            'branch_id' => $this->branch->id,
            'editor_id' => $this->editor->id,
            'editor_name_snapshot' => $this->editor->name,
            'parity' => 'odd',
            'starts_on' => '2027-01-03',
            'ends_on' => '2027-02-03',
            'google_event_id' => 'synthetic-event-delete-failure',
            'google_sync_status' => 'synced',
        ]);
        Http::fake(['*' => Http::response(['error' => 'synthetic failure'], 500)]);

        $this->actingAs($this->admin)
            ->withSession(['workspace_id' => $this->workspace->id])
            ->from(route('calendar'))
            ->delete(route('calendar.schedules.destroy', $schedule))
            ->assertRedirect(route('calendar'))
            ->assertSessionHasErrors('google_calendar');

        $this->assertDatabaseHas('content_schedules', ['id' => $schedule->id, 'deleted_at' => null]);
    }

    public function test_start_date_must_match_the_selected_parity(): void
    {
        $this->actingAs($this->admin)
            ->withSession(['workspace_id' => $this->workspace->id])
            ->from(route('calendar'))
            ->post(route('calendar.schedules.store'), [
                'branch_id' => $this->branch->id,
                'editor_id' => $this->editor->id,
                'parity' => 'even',
                'starts_on' => '2027-01-03',
            ])
            ->assertRedirect(route('calendar'))
            ->assertSessionHasErrors('starts_on');

        $this->assertDatabaseCount('content_schedules', 0);
        Http::assertNothingSent();
    }

    public function test_schedule_is_saved_locally_when_google_oauth_configuration_is_missing(): void
    {
        GoogleCalendarConnection::create([
            'workspace_id' => $this->workspace->id,
            'connected_by_user_id' => $this->admin->id,
            'calendar_id' => 'primary',
            'access_token' => 'synthetic-access-token',
            'refresh_token' => 'synthetic-refresh-token',
            'expires_at' => now()->addHour(),
        ]);
        config([
            'services.google_calendar.client_id' => null,
            'services.google_calendar.client_secret' => null,
            'services.google_calendar.redirect_uri' => null,
        ]);

        $this->actingAs($this->admin)
            ->withSession(['workspace_id' => $this->workspace->id])
            ->from(route('calendar'))
            ->post(route('calendar.schedules.store'), [
                'branch_id' => $this->branch->id,
                'editor_id' => $this->editor->id,
                'parity' => 'even',
                'starts_on' => '2027-01-02',
            ])
            ->assertRedirect(route('calendar'))
            ->assertSessionHas('success');

        $schedule = ContentSchedule::query()->firstOrFail();
        $this->assertSame('pending', $schedule->google_sync_status);
        $this->assertNull($schedule->google_event_id);
        $this->assertDatabaseCount('google_calendar_connections', 1);
        Http::assertNothingSent();
    }

    public function test_admin_can_assign_any_workspace_editor_to_a_selected_branch(): void
    {
        $otherEditor = User::factory()->create(['name' => 'Other Editor']);
        $this->workspace->users()->attach($otherEditor, ['role' => 'staff']);
        $otherBranch = Branch::create([
            'workspace_id' => $this->workspace->id,
            'name' => 'Cabang B',
            'code' => 'CB',
            'status' => 'active',
        ]);
        $otherEditor->branches()->attach($otherBranch);

        $this->actingAs($this->admin)
            ->withSession(['workspace_id' => $this->workspace->id])
            ->from(route('calendar'))
            ->post(route('calendar.schedules.store'), [
                'branch_id' => $this->branch->id,
                'editor_id' => $otherEditor->id,
                'parity' => 'even',
                'starts_on' => '2027-01-02',
            ])
            ->assertRedirect(route('calendar'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('content_schedules', [
            'workspace_id' => $this->workspace->id,
            'branch_id' => $this->branch->id,
            'editor_id' => $otherEditor->id,
            'google_sync_status' => 'pending',
        ]);
        Http::assertNothingSent();
    }

    public function test_staff_cannot_create_recurring_schedules(): void
    {
        $this->actingAs($this->editor)
            ->withSession(['workspace_id' => $this->workspace->id])
            ->post(route('calendar.schedules.store'), [
                'branch_id' => $this->branch->id,
                'editor_id' => $this->editor->id,
                'parity' => 'even',
                'starts_on' => '2027-01-02',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('content_schedules', 0);
    }

    public function test_admin_oauth_callback_stores_encrypted_google_tokens_after_valid_state(): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'synthetic-access-token',
                'refresh_token' => 'synthetic-refresh-token',
                'expires_in' => 3600,
                'token_type' => 'Bearer',
            ], 200),
        ]);

        $this->actingAs($this->admin)->withSession(['workspace_id' => $this->workspace->id]);
        $connect = $this->post(route('calendar.google.connect'))->assertRedirect();
        $authorizationUrl = $connect->headers->get('Location');
        parse_str((string) parse_url($authorizationUrl, PHP_URL_QUERY), $authorizationQuery);
        $this->assertSame('https://www.googleapis.com/auth/calendar.events.owned', $authorizationQuery['scope']);
        $this->assertSame('offline', $authorizationQuery['access_type']);

        $this->get(route('calendar.google.callback', [
            'code' => 'synthetic-oauth-code',
            'state' => $authorizationQuery['state'],
        ]))->assertRedirect(route('calendar'));

        $connection = GoogleCalendarConnection::query()->where('workspace_id', $this->workspace->id)->firstOrFail();
        $this->assertSame('synthetic-access-token', $connection->access_token);
        $this->assertSame('synthetic-refresh-token', $connection->refresh_token);
        $this->assertSame('primary', $connection->calendar_id);
        $rawConnection = DB::table('google_calendar_connections')->where('workspace_id', $this->workspace->id)->first();
        $this->assertNotSame('synthetic-access-token', $rawConnection->access_token);
        $this->assertNotSame('synthetic-refresh-token', $rawConnection->refresh_token);
        Http::assertSent(fn ($request) => $request->url() === 'https://oauth2.googleapis.com/token'
            && $request['code'] === 'synthetic-oauth-code'
            && $request['grant_type'] === 'authorization_code');
    }

    public function test_google_oauth_callback_rejects_an_invalid_state_without_saving_tokens(): void
    {
        Http::fake();
        $this->actingAs($this->admin)->withSession(['workspace_id' => $this->workspace->id]);
        $this->post(route('calendar.google.connect'))->assertRedirect();

        $this->get(route('calendar.google.callback', [
            'code' => 'synthetic-oauth-code',
            'state' => 'wrong-state',
        ]))->assertForbidden();

        $this->assertDatabaseCount('google_calendar_connections', 0);
        Http::assertNothingSent();
    }

    public function test_calendar_grid_shows_each_matching_parity_day_only(): void
    {
        ContentSchedule::create([
            'workspace_id' => $this->workspace->id,
            'branch_id' => $this->branch->id,
            'editor_id' => $this->editor->id,
            'editor_name_snapshot' => $this->editor->name,
            'parity' => 'even',
            'starts_on' => '2027-01-02',
            'ends_on' => '2027-02-02',
            'google_event_id' => 'synthetic-grid-event',
            'google_sync_status' => 'synced',
        ]);

        $evenDay = $this->actingAs($this->admin)
            ->withSession(['workspace_id' => $this->workspace->id])
            ->get('/calendar?view=day&date=2027-01-02')
            ->assertOk()
            ->assertSee('calendar-item content-schedule', false)
            ->assertSee('Cabang A · Editor QA');
        $this->assertStringContainsString('SEHARIAN · GENAP', $evenDay->getContent());

        $this->get('/calendar?view=day&date=2027-01-03')
            ->assertOk()
            ->assertDontSee('calendar-item content-schedule', false);
    }

    public function test_failed_create_can_be_retried_without_creating_a_duplicate_event(): void
    {
        GoogleCalendarConnection::create([
            'workspace_id' => $this->workspace->id,
            'connected_by_user_id' => $this->admin->id,
            'calendar_id' => 'primary',
            'access_token' => 'synthetic-access-token',
            'refresh_token' => 'synthetic-refresh-token',
            'expires_at' => now()->addHour(),
        ]);
        $postAttempts = 0;
        Http::fake(function ($request) use (&$postAttempts) {
            if ($request->method() === 'POST') {
                $postAttempts++;

                return $postAttempts === 1
                    ? Http::response([], 500)
                    : Http::response(['id' => $request['id'], 'status' => 'confirmed'], 200);
            }
            if ($request->method() === 'PUT') {
                return Http::response([], 404);
            }

            return Http::response([], 500);
        });

        $this->actingAs($this->admin)
            ->withSession(['workspace_id' => $this->workspace->id])
            ->post(route('calendar.schedules.store'), [
                'branch_id' => $this->branch->id,
                'editor_id' => $this->editor->id,
                'parity' => 'even',
                'starts_on' => '2027-01-02',
            ])
            ->assertRedirect(route('calendar'));

        $schedule = ContentSchedule::query()->firstOrFail();
        $eventId = $schedule->google_event_id;
        $this->assertSame('failed', $schedule->google_sync_status);
        $this->assertNotEmpty($eventId);

        $this->post(route('calendar.schedules.sync', $schedule))
            ->assertRedirect(route('calendar'));

        $schedule->refresh();
        $this->assertSame('synced', $schedule->google_sync_status);
        $this->assertSame($eventId, $schedule->google_event_id);
        $this->assertSame(2, $postAttempts);
    }

    public function test_network_failure_keeps_schedule_and_marks_google_sync_as_failed(): void
    {
        GoogleCalendarConnection::create([
            'workspace_id' => $this->workspace->id,
            'connected_by_user_id' => $this->admin->id,
            'calendar_id' => 'primary',
            'access_token' => 'synthetic-access-token',
            'refresh_token' => 'synthetic-refresh-token',
            'expires_at' => now()->addHour(),
        ]);
        Http::fake(fn () => throw new ConnectionException('synthetic connection failure'));

        $this->actingAs($this->admin)
            ->withSession(['workspace_id' => $this->workspace->id])
            ->post(route('calendar.schedules.store'), [
                'branch_id' => $this->branch->id,
                'editor_id' => $this->editor->id,
                'parity' => 'even',
                'starts_on' => '2027-01-02',
            ])
            ->assertRedirect(route('calendar'));

        $schedule = ContentSchedule::query()->firstOrFail();
        $this->assertSame('failed', $schedule->google_sync_status);
        $this->assertNotEmpty($schedule->google_event_id);
    }

    public function test_expired_google_access_token_is_refreshed_before_event_sync(): void
    {
        $connection = GoogleCalendarConnection::create([
            'workspace_id' => $this->workspace->id,
            'connected_by_user_id' => $this->admin->id,
            'calendar_id' => 'primary',
            'access_token' => 'expired-access-token',
            'refresh_token' => 'synthetic-refresh-token',
            'expires_at' => now()->subMinute(),
        ]);
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'refreshed-access-token',
                'expires_in' => 3600,
            ], 200),
            'https://www.googleapis.com/calendar/v3/calendars/primary/events*' => Http::response([
                'id' => 'synthetic-refreshed-event',
                'status' => 'confirmed',
            ], 200),
        ]);

        $this->actingAs($this->admin)
            ->withSession(['workspace_id' => $this->workspace->id])
            ->post(route('calendar.schedules.store'), [
                'branch_id' => $this->branch->id,
                'editor_id' => $this->editor->id,
                'parity' => 'even',
                'starts_on' => '2027-01-02',
            ])
            ->assertRedirect(route('calendar'));

        $connection->refresh();
        $this->assertSame('refreshed-access-token', $connection->access_token);
        $this->assertSame('synthetic-refresh-token', $connection->refresh_token);
        Http::assertSent(fn ($request) => $request->url() === 'https://oauth2.googleapis.com/token'
            && $request['grant_type'] === 'refresh_token'
            && $request['refresh_token'] === 'synthetic-refresh-token');
    }

    public function test_admin_can_store_schedule_in_otakplenger_without_google_oauth_credentials(): void
    {
        config([
            'services.google_calendar.client_id' => null,
            'services.google_calendar.client_secret' => null,
            'services.google_calendar.redirect_uri' => null,
        ]);

        $this->actingAs($this->admin)
            ->withSession(['workspace_id' => $this->workspace->id])
            ->from(route('calendar'))
            ->post(route('calendar.schedules.store'), [
                'branch_id' => $this->branch->id,
                'editor_id' => $this->editor->id,
                'parity' => 'even',
                'starts_on' => '2027-01-02',
            ])
            ->assertRedirect(route('calendar'))
            ->assertSessionHas('success');

        $schedule = ContentSchedule::query()->firstOrFail();
        $this->assertSame('pending', $schedule->google_sync_status);
        $this->assertNull($schedule->google_event_id);
        $this->assertSame('2027-02-02', $schedule->ends_on->toDateString());
        $this->assertDatabaseCount('google_calendar_connections', 0);
        Http::assertNothingSent();
    }

    public function test_admin_can_store_schedule_locally_before_workspace_google_calendar_is_connected(): void
    {
        $this->actingAs($this->admin)
            ->withSession(['workspace_id' => $this->workspace->id])
            ->from(route('calendar'))
            ->post(route('calendar.schedules.store'), [
                'branch_id' => $this->branch->id,
                'editor_id' => $this->editor->id,
                'parity' => 'odd',
                'starts_on' => '2027-01-03',
            ])
            ->assertRedirect(route('calendar'))
            ->assertSessionHas('success');

        $schedule = ContentSchedule::query()->firstOrFail();
        $this->assertSame('pending', $schedule->google_sync_status);
        $this->assertNull($schedule->google_event_id);
        $this->assertSame('2027-02-03', $schedule->ends_on->toDateString());
        Http::assertNothingSent();
    }

    public function test_manager_cannot_assign_workspace_editor_outside_the_selected_branch(): void
    {
        $manager = User::factory()->create(['name' => 'Calendar Manager']);
        $otherEditor = User::factory()->create(['name' => 'Editor Cabang Lain']);
        $this->workspace->users()->attach($manager, ['role' => 'manager']);
        $this->workspace->users()->attach($otherEditor, ['role' => 'staff']);
        $manager->branches()->attach($this->branch);
        $otherBranch = Branch::create([
            'workspace_id' => $this->workspace->id,
            'name' => 'Cabang B',
            'code' => 'CB',
            'status' => 'active',
        ]);
        $otherEditor->branches()->attach($otherBranch);

        $this->actingAs($manager)
            ->withSession(['workspace_id' => $this->workspace->id])
            ->from(route('calendar'))
            ->post(route('calendar.schedules.store'), [
                'branch_id' => $this->branch->id,
                'editor_id' => $otherEditor->id,
                'parity' => 'even',
                'starts_on' => '2027-01-02',
            ])
            ->assertRedirect(route('calendar'))
            ->assertSessionHasErrors('editor_id');

        $this->assertDatabaseCount('content_schedules', 0);
        Http::assertNothingSent();
    }

    public function test_admin_editor_select_lists_all_workspace_staff_once(): void
    {
        $otherEditor = User::factory()->create(['name' => 'Editor Cabang Lain']);
        $this->workspace->users()->attach($otherEditor, ['role' => 'staff']);
        $otherBranch = Branch::create([
            'workspace_id' => $this->workspace->id,
            'name' => 'Cabang B',
            'code' => 'CB',
            'status' => 'active',
        ]);
        $otherEditor->branches()->attach($otherBranch);

        $response = $this->actingAs($this->admin)
            ->withSession(['workspace_id' => $this->workspace->id])
            ->get('/calendar')
            ->assertOk();
        $document = new \DOMDocument();
        @$document->loadHTML($response->getContent());
        $xpath = new \DOMXPath($document);
        $select = $xpath->query('//select[@id="schedule-editor"]')->item(0);
        $this->assertInstanceOf(\DOMElement::class, $select);
        $this->assertSame('workspace', $select->getAttribute('data-editor-scope'));
        $options = $xpath->query('./option[@data-workspace-editor="true"]', $select);
        $values = [];
        foreach ($options as $option) {
            $values[] = (int) $option->getAttribute('value');
        }
        sort($values);
        $expected = [$this->editor->id, $otherEditor->id];
        sort($expected);
        $this->assertSame($expected, $values);
    }

    public function test_workspace_switcher_distinguishes_same_named_workspaces_by_branch_count(): void
    {
        $emptyWorkspace = Workspace::create(['name' => $this->workspace->name]);
        $emptyWorkspace->users()->attach($this->admin, ['role' => 'admin']);

        $this->actingAs($this->admin)
            ->withSession(['workspace_id' => $emptyWorkspace->id])
            ->get('/calendar')
            ->assertOk()
            ->assertSee('Calendar Workspace · 1 cabang')
            ->assertSee('Calendar Workspace · 0 cabang');
    }

    public function test_admin_sees_schedule_inputs_even_when_google_oauth_is_not_configured(): void
    {
        config([
            'services.google_calendar.client_id' => null,
            'services.google_calendar.client_secret' => null,
            'services.google_calendar.redirect_uri' => null,
        ]);

        $this->actingAs($this->admin)
            ->withSession(['workspace_id' => $this->workspace->id])
            ->get('/calendar')
            ->assertOk()
            ->assertSee('Tanggal genap/ganjil')
            ->assertSee('name="parity"', false)
            ->assertSee('name="editor_id"', false)
            ->assertSee('name="starts_on"', false)
            ->assertSee('name="branch_id"', false)
            ->assertSee('Buat jadwal')
            ->assertSee('Google Calendar belum terhubung');
    }

    public function test_connected_calendar_page_exposes_required_schedule_inputs(): void
    {
        GoogleCalendarConnection::create([
            'workspace_id' => $this->workspace->id,
            'connected_by_user_id' => $this->admin->id,
            'calendar_id' => 'primary',
            'access_token' => 'synthetic-access-token',
            'refresh_token' => 'synthetic-refresh-token',
            'expires_at' => now()->addHour(),
        ]);

        $this->actingAs($this->admin)
            ->withSession(['workspace_id' => $this->workspace->id])
            ->get('/calendar')
            ->assertOk()
            ->assertSee('Penjadwalan Konten')
            ->assertSee('Google Calendar terhubung')
            ->assertSee('Tanggal genap/ganjil')
            ->assertSee('Editor')
            ->assertSee('Tanggal')
            ->assertSee('Cabang');
    }

    public function test_admin_is_allowed_to_create_content_schedules(): void
    {
        $this->actingAs($this->admin)->withSession(['workspace_id' => $this->workspace->id]);
        $this->assertTrue(Gate::allows('create', ContentSchedule::class));
    }
}
