<?php

namespace App\Services;

use App\Models\ContentSchedule;
use App\Models\GoogleCalendarConnection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleCalendarApi
{
    private const TOKEN_ENDPOINT = 'https://oauth2.googleapis.com/token';

    private const API_ROOT = 'https://www.googleapis.com/calendar/v3';

    public function configured(): bool
    {
        return filled(config('services.google_calendar.client_id'))
            && filled(config('services.google_calendar.client_secret'))
            && filled(config('services.google_calendar.redirect_uri'));
    }

    public function authorizationUrl(string $state): string
    {
        $this->ensureConfigured();

        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('services.google_calendar.client_id'),
            'redirect_uri' => config('services.google_calendar.redirect_uri'),
            'response_type' => 'code',
            'scope' => 'https://www.googleapis.com/auth/calendar.events.owned',
            'access_type' => 'offline',
            'include_granted_scopes' => 'true',
            'prompt' => 'consent',
            'state' => $state,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function exchangeCode(string $code, ?GoogleCalendarConnection $existing = null): array
    {
        $this->ensureConfigured();

        $response = $this->send(fn () => Http::asForm()->connectTimeout(5)->timeout(15)->post(self::TOKEN_ENDPOINT, [
            'client_id' => config('services.google_calendar.client_id'),
            'client_secret' => config('services.google_calendar.client_secret'),
            'code' => $code,
            'grant_type' => 'authorization_code',
            'redirect_uri' => config('services.google_calendar.redirect_uri'),
        ]));

        if (! $response->successful()) {
            throw new RuntimeException('Google Calendar authorization failed. Try connecting again.');
        }

        $tokens = $response->json();
        $refreshToken = $tokens['refresh_token'] ?? $existing?->refresh_token;

        if (empty($tokens['access_token']) || empty($refreshToken) || empty($tokens['expires_in'])) {
            throw new RuntimeException('Google did not provide the access needed for ongoing Calendar sync. Reconnect and approve Calendar access.');
        }

        return [
            'access_token' => $tokens['access_token'],
            'refresh_token' => $refreshToken,
            'expires_at' => now()->addSeconds((int) $tokens['expires_in']),
        ];
    }

    public function syncSchedule(ContentSchedule $schedule, bool $creating = false): void
    {
        $connection = GoogleCalendarConnection::query()->where('workspace_id', $schedule->workspace_id)->first();
        if (! $connection) {
            throw new RuntimeException('Connect Google Calendar before syncing this schedule.');
        }

        $token = $this->freshAccessToken($connection);
        $eventId = $schedule->google_event_id ?: bin2hex(random_bytes(16));
        if (! $schedule->google_event_id) {
            $schedule->forceFill(['google_event_id' => $eventId])->save();
        }

        $endpoint = self::API_ROOT.'/calendars/'.rawurlencode($connection->calendar_id).'/events';
        $payload = $this->eventPayload($schedule, $eventId);
        $http = Http::withToken($token)->acceptJson()->connectTimeout(5)->timeout(20);

        if ($creating) {
            $response = $this->send(fn () => $http->post($endpoint, $payload));
            if ($response->status() === 409) {
                $response = $this->send(fn () => $http->put($endpoint.'/'.rawurlencode($eventId), $payload));
            }
        } else {
            $response = $this->send(fn () => $http->put($endpoint.'/'.rawurlencode($eventId), $payload));
            if ($response->status() === 404) {
                $response = $this->send(fn () => $http->post($endpoint, $payload));
            }
        }

        if (! $response->successful()) {
            throw new RuntimeException('Google Calendar could not save the schedule. Use retry after checking the connection.');
        }

        $schedule->forceFill([
            'google_event_id' => $response->json('id') ?: $eventId,
            'google_sync_status' => 'synced',
            'google_sync_error' => null,
            'google_synced_at' => now(),
        ])->save();
    }

    public function deleteSchedule(ContentSchedule $schedule): void
    {
        if (! $schedule->google_event_id) {
            return;
        }

        $connection = GoogleCalendarConnection::query()->where('workspace_id', $schedule->workspace_id)->first();
        if (! $connection) {
            throw new RuntimeException('Google Calendar is disconnected; reconnect it before deleting this schedule.');
        }

        $token = $this->freshAccessToken($connection);
        $url = self::API_ROOT.'/calendars/'.rawurlencode($connection->calendar_id).'/events/'.rawurlencode($schedule->google_event_id);
        $response = $this->send(fn () => Http::withToken($token)->connectTimeout(5)->timeout(20)->delete($url));

        if (! $response->successful() && ! in_array($response->status(), [404, 410], true)) {
            throw new RuntimeException('Google Calendar could not remove the connected event. The local schedule was kept.');
        }
    }

    private function eventPayload(ContentSchedule $schedule, string $eventId): array
    {
        $branchName = $schedule->branch?->name ?? 'Cabang';
        $editorName = $schedule->editor_name_snapshot;
        $parityLabel = $schedule->parity === 'even' ? 'Genap' : 'Ganjil';
        $start = $schedule->starts_on;
        $end = $start->copy()->addDay();
        $recurrence = app(ContentScheduleRecurrence::class)->rule($schedule->parity, $schedule->ends_on);

        return [
            'id' => $eventId,
            'summary' => "Konten {$parityLabel} · {$branchName} · {$editorName}",
            'description' => "Jadwal konten OtakPlenger.\nCabang: {$branchName}\nEditor: {$editorName}\nPeriode: {$start->toDateString()} s.d. {$schedule->ends_on->toDateString()}",
            'start' => ['date' => $start->toDateString(), 'timeZone' => 'Asia/Jakarta'],
            'end' => ['date' => $end->toDateString(), 'timeZone' => 'Asia/Jakarta'],
            'recurrence' => [$recurrence],
        ];
    }

    private function freshAccessToken(GoogleCalendarConnection $connection): string
    {
        if ($connection->expires_at->isAfter(now()->addSeconds(60))) {
            return $connection->access_token;
        }

        if (blank($connection->refresh_token)) {
            throw new RuntimeException('Google Calendar access expired. Reconnect the workspace calendar.');
        }
        $this->ensureConfigured();

        $response = $this->send(fn () => Http::asForm()->connectTimeout(5)->timeout(15)->post(self::TOKEN_ENDPOINT, [
            'client_id' => config('services.google_calendar.client_id'),
            'client_secret' => config('services.google_calendar.client_secret'),
            'refresh_token' => $connection->refresh_token,
            'grant_type' => 'refresh_token',
        ]));

        if (! $response->successful() || blank($response->json('access_token'))) {
            throw new RuntimeException('Google Calendar access expired. Reconnect the workspace calendar.');
        }

        $connection->forceFill([
            'access_token' => $response->json('access_token'),
            'expires_at' => now()->addSeconds((int) $response->json('expires_in', 3600)),
        ])->save();

        return $connection->access_token;
    }

    private function send(callable $request): Response
    {
        try {
            return $request();
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Google Calendar is temporarily unreachable. Try again later.', 0, $exception);
        }
    }

    private function ensureConfigured(): void
    {
        if (! $this->configured()) {
            throw new RuntimeException('Google Calendar OAuth is not configured on this server.');
        }
    }
}
