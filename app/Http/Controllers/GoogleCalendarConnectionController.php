<?php

namespace App\Http\Controllers;

use App\Models\GoogleCalendarConnection;
use App\Services\GoogleCalendarApi;
use App\Services\WorkspaceContext;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;

class GoogleCalendarConnectionController extends Controller
{
    public function connect(Request $request, GoogleCalendarApi $calendar)
    {
        $this->authorizeAdmin();

        if (! $calendar->configured()) {
            return back()->withErrors(['google_calendar' => 'Google Calendar OAuth belum dikonfigurasi di server.']);
        }

        $state = Str::random(64);
        $request->session()->put('google_calendar_oauth', [
            'state' => $state,
            'workspace_id' => app(WorkspaceContext::class)->id(),
            'user_id' => $request->user()->id,
            'expires_at' => now()->addMinutes(10)->timestamp,
        ]);

        return redirect()->away($calendar->authorizationUrl($state));
    }

    public function callback(Request $request, GoogleCalendarApi $calendar)
    {
        $this->authorizeAdmin();
        $pending = $request->session()->pull('google_calendar_oauth');
        $state = $request->query('state');
        $workspaceId = app(WorkspaceContext::class)->id();

        abort_unless(
            is_array($pending)
            && is_string($state)
            && isset($pending['state'], $pending['workspace_id'], $pending['user_id'], $pending['expires_at'])
            && hash_equals($pending['state'], $state)
            && (int) $pending['workspace_id'] === (int) $workspaceId
            && (int) $pending['user_id'] === (int) $request->user()->id
            && (int) $pending['expires_at'] >= now()->timestamp,
            403,
            'Google Calendar authorization state is invalid or expired.'
        );

        if ($request->filled('error')) {
            return redirect()->route('calendar')->withErrors(['google_calendar' => 'Koneksi Google Calendar dibatalkan.']);
        }

        if (! $request->filled('code')) {
            return redirect()->route('calendar')->withErrors(['google_calendar' => 'Google tidak mengirim kode otorisasi.']);
        }

        $existing = GoogleCalendarConnection::query()->where('workspace_id', $workspaceId)->first();

        try {
            $tokens = $calendar->exchangeCode($request->string('code')->toString(), $existing);
        } catch (RuntimeException $exception) {
            return redirect()->route('calendar')->withErrors(['google_calendar' => $exception->getMessage()]);
        }

        GoogleCalendarConnection::query()->updateOrCreate(
            ['workspace_id' => $workspaceId],
            [
                'connected_by_user_id' => $request->user()->id,
                'calendar_id' => $existing?->calendar_id ?? 'primary',
                ...$tokens,
            ]
        );

        return redirect()->route('calendar')->with('success', 'Google Calendar workspace berhasil dihubungkan.');
    }

    private function authorizeAdmin(): void
    {
        abort_unless(app(WorkspaceContext::class)->role() === 'admin', 403);
    }
}
