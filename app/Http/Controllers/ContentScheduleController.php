<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\ContentSchedule;
use App\Models\GoogleCalendarConnection;
use App\Models\User;
use App\Services\ContentScheduleRecurrence;
use App\Services\GoogleCalendarApi;
use App\Services\WorkspaceContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ContentScheduleController extends Controller
{
    public function store(Request $request, GoogleCalendarApi $calendar, ContentScheduleRecurrence $recurrence)
    {
        Gate::authorize('create', ContentSchedule::class);

        return $this->persist($request, $calendar, $recurrence);
    }

    public function update(Request $request, ContentSchedule $schedule, GoogleCalendarApi $calendar, ContentScheduleRecurrence $recurrence)
    {
        Gate::authorize('update', $schedule);

        return $this->persist($request, $calendar, $recurrence, $schedule);
    }

    public function sync(ContentSchedule $schedule, GoogleCalendarApi $calendar)
    {
        Gate::authorize('update', $schedule);

        try {
            $calendar->syncSchedule($schedule);
        } catch (RuntimeException $exception) {
            $schedule->forceFill([
                'google_sync_status' => 'failed',
                'google_sync_error' => $exception->getMessage(),
            ])->save();

            return back()->withErrors(['google_calendar' => 'Sinkronisasi gagal. Periksa koneksi Google Calendar lalu coba lagi.']);
        }

        return redirect()->route('calendar')->with('success', 'Jadwal berhasil disinkronkan ulang.');
    }

    public function destroy(ContentSchedule $schedule, GoogleCalendarApi $calendar)
    {
        Gate::authorize('delete', $schedule);

        try {
            $calendar->deleteSchedule($schedule);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['google_calendar' => 'Event Google belum dapat dihapus; jadwal lokal tetap dipertahankan.']);
        }

        $schedule->delete();

        return redirect()->route('calendar')->with('success', 'Jadwal dan event Google Calendar berhasil dihapus.');
    }

    private function persist(Request $request, GoogleCalendarApi $calendar, ContentScheduleRecurrence $recurrence, ?ContentSchedule $schedule = null)
    {
        $data = $request->validate([
            'branch_id' => ['required', 'integer'],
            'editor_id' => ['required', 'integer'],
            'parity' => ['required', 'in:even,odd'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
        ]);
        $workspaceContext = app(WorkspaceContext::class);
        $workspaceId = $workspaceContext->id();
        $workspaceRole = $workspaceContext->role();
        $syncAvailable = $calendar->configured()
            && GoogleCalendarConnection::query()->where('workspace_id', $workspaceId)->exists();
        $branch = Branch::query()->visibleTo($request->user())
            ->where('workspace_id', $workspaceId)
            ->whereKey($data['branch_id'])
            ->first();

        if (! $branch) {
            throw ValidationException::withMessages(['branch_id' => 'Pilih cabang yang dapat Anda kelola.']);
        }
        $editorQuery = User::query()
            ->whereKey($data['editor_id'])
            ->whereHas('workspaces', fn ($query) => $query->where('workspaces.id', $workspaceId)->where('workspace_user.role', 'staff'));
        if ($workspaceRole !== 'admin') {
            $editorQuery->whereHas('branches', fn ($query) => $query->where('branches.id', $branch->id)->where('branches.workspace_id', $workspaceId));
        }
        $editor = $editorQuery->first();

        if (! $editor instanceof User) {
            throw ValidationException::withMessages(['editor_id' => 'Editor harus merupakan akun staff workspace; manager hanya dapat memilih editor yang terhubung ke cabang terpilih.']);
        }
        $startsOn = CarbonImmutable::createFromFormat('!Y-m-d', $data['starts_on'], 'Asia/Jakarta');
        if (! $recurrence->matchesParity($data['parity'], $startsOn)) {
            throw ValidationException::withMessages(['starts_on' => 'Tanggal mulai harus sesuai pilihan tanggal genap atau ganjil.']);
        }

        $attributes = [
            'workspace_id' => $workspaceId,
            'branch_id' => $branch->id,
            'editor_id' => $editor->id,
            'editor_name_snapshot' => $editor->name,
            'parity' => $data['parity'],
            'starts_on' => $startsOn->toDateString(),
            'ends_on' => $recurrence->endDate($startsOn)->toDateString(),
        ];
        $creating = $schedule === null;

        if ($creating) {
            $schedule = ContentSchedule::create($attributes);
        } else {
            $schedule->fill($attributes)->save();
        }
        $schedule->refresh()->load('branch');

        if (! $syncAvailable) {
            $schedule->forceFill([
                'google_sync_status' => 'pending',
                'google_sync_error' => null,
            ])->save();
            $googleStatus = $calendar->configured()
                ? 'Google Calendar belum terhubung ke workspace.'
                : 'OAuth Google Calendar belum dikonfigurasi.';

            return redirect()->route('calendar')->with('success', 'Jadwal konten tersimpan di OtakPlenger. '.$googleStatus.' Jadwal dapat disinkronkan nanti.');
        }

        try {
            $calendar->syncSchedule($schedule, $creating);
        } catch (RuntimeException $exception) {
            $schedule->forceFill([
                'google_sync_status' => 'failed',
                'google_sync_error' => $exception->getMessage(),
            ])->save();

            return redirect()->route('calendar')->with('success', 'Jadwal tersimpan di OtakPlenger, tetapi Google Calendar belum tersinkron. Coba sinkronkan ulang setelah koneksi pulih.');
        }

        return redirect()->route('calendar')->with('success', $creating ? 'Jadwal konten berhasil dibuat dan dikirim ke Google Calendar.' : 'Jadwal konten dan event Google Calendar berhasil diperbarui.');
    }
}
