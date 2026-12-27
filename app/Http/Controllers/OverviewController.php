<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\ContentSchedule;
use App\Models\GoogleCalendarConnection;
use App\Models\MetricSnapshot;
use App\Models\Post;
use App\Models\User;
use App\Services\GoogleCalendarApi;
use App\Services\Metrics;
use App\Services\RecordQuery;
use App\Services\WorkspaceContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OverviewController extends Controller
{
    public function dashboard(Request $r, RecordQuery $queries)
    {
        $posts = $queries->get('posts', $r);
        $counts = (clone $posts)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $today = CarbonImmutable::now('Asia/Jakarta')->startOfDay()->utc();

        return view('kontenpro.dashboard', ['branches' => Branch::visibleTo($r->user())->get(), 'counts' => $counts, 'today' => (clone $posts)->whereBetween('scheduled_at', [$today, $today->addDay()->subSecond()])->orderBy('scheduled_at')->get(), 'upcoming' => (clone $posts)->where('scheduled_at', '>=', now())->orderBy('scheduled_at')->limit(8)->get(), 'ideas' => $queries->get('ideas', $r)->count(), 'boosters' => $queries->get('boosters', $r)->where('status', 'active')->count(), 'spend' => $queries->get('boosters', $r)->sum('actual_spend'), 'budget' => $queries->get('boosters', $r)->sum('budget'), 'lives' => $queries->get('lives', $r)->whereIn('status', ['upcoming', 'live_now'])->where(fn ($q) => $q->where('status', 'live_now')->orWhere('ends_at', '>=', now()))->orderBy('starts_at')->limit(5)->get(), 'performance' => (clone $posts)->with('latestSnapshot')->get()]);
    }

    public function calendar(Request $r, RecordQuery $queries)
    {
        $r->validate(['date' => 'nullable|date_format:Y-m-d', 'view' => 'nullable|in:month,week,day']);
        $date = CarbonImmutable::parse($r->input('date', now('Asia/Jakarta')->toDateString()), 'Asia/Jakarta');
        $mode = $r->input('view', 'month');
        $start = match ($mode) {
            'day' => $date->startOfDay(),'week' => $date->startOfWeek(),default => $date->startOfMonth()->startOfWeek()
        };
        $end = match ($mode) {
            'day' => $start->endOfDay(),'week' => $start->endOfWeek(),default => $date->endOfMonth()->endOfWeek()
        };
        $posts = $queries->get('posts', $r)->whereBetween('scheduled_at', [$start->utc(), $end->utc()])->get();
        $lives = $queries->get('lives', $r)->whereBetween('starts_at', [$start->utc(), $end->utc()])->get();
        $days = [];
        for ($day = $start; $day <= $end; $day = $day->addDay()) {
            $days[] = ['date' => $day, 'posts' => $posts->filter(fn ($p) => $p->scheduled_at->timezone('Asia/Jakarta')->toDateString() === $day->toDateString()), 'lives' => $lives->filter(fn ($p) => $p->starts_at->timezone('Asia/Jakarta')->toDateString() === $day->toDateString())];
        }

        $workspace = app(WorkspaceContext::class);
        $workspaceId = $workspace->id();
        $workspaceRole = $workspace->role();
        $isWorkspaceAdmin = $workspaceRole === 'admin';
        $branches = Branch::visibleTo($r->user())->get();
        $scheduleBranches = Branch::visibleTo($r->user())
            ->with(['users' => fn ($query) => $query->whereHas('workspaces', fn ($workspaces) => $workspaces->where('workspaces.id', $workspaceId)->where('workspace_user.role', 'staff'))->orderBy('name')])
            ->orderBy('name')
            ->get();
        $workspaceEditors = $isWorkspaceAdmin
            ? User::query()->whereHas('workspaces', fn ($query) => $query->where('workspaces.id', $workspaceId)->where('workspace_user.role', 'staff'))->orderBy('name')->get()
            : collect();
        $schedules = ContentSchedule::query()->visibleTo($r->user())
            ->with(['branch', 'editor'])
            ->orderBy('starts_on')
            ->limit(100)
            ->get();
        $calendarSchedules = ContentSchedule::query()->visibleTo($r->user())
            ->with(['branch', 'editor'])
            ->whereDate('starts_on', '<=', $end->toDateString())
            ->whereDate('ends_on', '>=', $start->toDateString())
            ->get();
        foreach ($days as &$day) {
            $currentDate = $day['date'];
            $dayNumberIsEven = $currentDate->day % 2 === 0;
            $day['schedules'] = $calendarSchedules->filter(fn ($schedule) =>
                $schedule->starts_on->toDateString() <= $currentDate->toDateString()
                && $schedule->ends_on->toDateString() >= $currentDate->toDateString()
                && ($schedule->parity === 'even') === $dayNumberIsEven
            )->values();
        }
        unset($day);
        $editingSchedule = null;
        if ($r->filled('edit_schedule')) {
            $editingSchedule = ContentSchedule::query()->visibleTo($r->user())
                ->with(['branch', 'editor'])
                ->findOrFail($r->integer('edit_schedule'));
            Gate::authorize('update', $editingSchedule);
        }
        $googleCalendarConnected = GoogleCalendarConnection::query()->where('workspace_id', $workspaceId)->exists();
        $googleCalendarConfigured = app(GoogleCalendarApi::class)->configured();
        $canManageSchedules = in_array($workspaceRole, ['admin', 'manager'], true);

        return view('kontenpro.calendar', compact('date', 'mode', 'days', 'branches', 'scheduleBranches', 'workspaceEditors', 'isWorkspaceAdmin', 'schedules', 'editingSchedule', 'googleCalendarConnected', 'googleCalendarConfigured', 'canManageSchedules'));
    }

    public function analytics(Request $r, RecordQuery $queries)
    {
        $posts = $queries->get('posts', $r)->with(['latestSnapshot', 'branch'])->get();
        $ranked = $posts->filter(fn ($p) => $p->latestSnapshot)->sortByDesc(fn ($p) => $p->latestSnapshot->views);
        // Snapshots describe cumulative lifetime metrics. Each trend point is one observation, never their sum.
        $snapshots = MetricSnapshot::whereIn('post_id', $posts->pluck('id'))->with('post')->orderByDesc('recorded_at')->limit(300)->get()->reverse();

        return view('kontenpro.analytics', compact('posts', 'ranked', 'snapshots') + ['branches' => Branch::visibleTo($r->user())->get(), 'boosters' => $queries->get('boosters', $r)->get(), 'lives' => $queries->get('lives', $r)->get()]);
    }

    public function snapshot(Request $r, Post $post)
    {
        Gate::authorize('update', $post);
        $rules = ['recorded_at' => 'required|date_format:Y-m-d\TH:i'];
        foreach (['views', 'likes', 'comments', 'shares', 'saves', 'clicks'] as $key) {
            $rules[$key] = 'nullable|integer|min:0|max:1000000000000';
        }
        $data = $r->validate($rules);
        $data['recorded_at'] = CarbonImmutable::parse($data['recorded_at'], 'Asia/Jakarta')->utc();
        abort_if($data['recorded_at']->isFuture(), 422, 'Waktu snapshot tidak boleh di masa depan.');
        $data['source'] = 'manual';
        $post->snapshots()->create($data);

        return back()->with('success', 'Snapshot manual tersimpan.');
    }
}
