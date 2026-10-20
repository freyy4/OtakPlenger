<?php

namespace App\Http\Controllers;

use App\Jobs\SyncPostMetrics;
use App\Models\Branch;
use App\Models\Post;
use App\Models\SocialConnection;
use App\Services\SocialApi;
use App\Services\WorkspaceContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SocialController extends Controller
{
    private function manage(): void
    {
        abort_unless(in_array(app(WorkspaceContext::class)->role(), ['admin', 'manager']), 403);
    }

    public function index(Request $r)
    {
        return view('kontenpro.social', ['branches' => Branch::visibleTo($r->user())->get(), 'connections' => SocialConnection::where('workspace_id', app(WorkspaceContext::class)->id())->whereIn('branch_id', Branch::visibleTo($r->user())->select('branches.id'))->with('branch')->get()]);
    }

    public function connect(Request $r, string $platform, SocialApi $api)
    {
        $this->manage();
        abort_unless(in_array($platform, ['tiktok', 'instagram']), 404);
        $r->validate(['branch_id' => ['required', Rule::in(Branch::visibleTo($r->user())->pluck('id')->all())]]);
        if (! $api->configured($platform)) {
            return back()->withErrors(['social' => 'Kredensial platform belum dikonfigurasi di server.']);
        }
        if (strcasecmp($r->getHost(), (string) parse_url($api->redirectUri($platform), PHP_URL_HOST)) !== 0) {
            return back()->withErrors(['social' => 'Buka aplikasi melalui '.parse_url($api->redirectUri($platform), PHP_URL_HOST).' lalu login dan hubungkan akun kembali. Domain callback harus sama agar session login tetap terbaca.']);
        }
        $state = Str::random(64);
        $pending = collect(session('oauth_pending.'.$platform, []))
            ->filter(fn ($attempt) => ($attempt['expires'] ?? 0) >= time())
            ->take(-9)->all();
        $pending[$state] = ['state' => $state, 'user_id' => $r->user()->id, 'workspace_id' => app(WorkspaceContext::class)->id(), 'branch_id' => (int) $r->branch_id, 'expires' => time() + 600];
        session(['oauth_pending.'.$platform => $pending]);

        return redirect()->away($api->authorizeUrl($platform, $state));
    }

    public function callback(Request $r, string $platform, SocialApi $api)
    {
        $this->manage();
        abort_unless(in_array($platform, ['tiktok', 'instagram']), 404);
        $incoming = $r->query('state');
        $pending = session('oauth_pending.'.$platform, []);
        $state = is_string($incoming) ? ($pending[$incoming] ?? null) : null;
        // Keep in-flight authorizations started before this change working.
        $legacy = session('oauth.'.$platform);
        if (! $state && is_string($incoming) && is_array($legacy) && hash_equals($legacy['state'] ?? '', $incoming)) {
            $state = $legacy;
        }
        if (! $state || ! is_string($incoming) || ! hash_equals($state['state'], $incoming)
            || $state['expires'] < time() || $state['workspace_id'] !== app(WorkspaceContext::class)->id()
            || (isset($state['user_id']) && $state['user_id'] !== $r->user()->id)) {
            return redirect()->route('social.index')->withErrors(['social' => 'Sesi otorisasi tidak ditemukan, sudah dipakai, kedaluwarsa, atau workspace berubah. Klik Hubungkan lagi dari halaman ini dan selesaikan di browser yang sama.']);
        }
        unset($pending[$incoming]);
        session(['oauth_pending.'.$platform => $pending]);
        if (is_array($legacy) && hash_equals($legacy['state'] ?? '', $incoming)) {
            session()->forget('oauth.'.$platform);
        }
        abort_unless(Branch::visibleTo($r->user())->whereKey($state['branch_id'])->exists(), 403);
        if (! $r->filled('code') || $r->filled('error')) {
            return redirect()->route('social.index')->withErrors(['social' => 'Otorisasi dibatalkan atau ditolak.']);
        }
        try {
            $tokens = $api->exchange($platform, $r->string('code')->toString());
            SocialConnection::updateOrCreate(['branch_id' => $state['branch_id'], 'platform' => $platform], $tokens + ['workspace_id' => $state['workspace_id'], 'last_error' => null]);
        } catch (\Throwable $e) {
            return redirect()->route('social.index')->withErrors(['social' => 'Koneksi gagal. Periksa kredensial, redirect URI, serta persetujuan aplikasi.']);
        }

        return redirect()->route('social.index')->with('success', 'Akun berhasil dihubungkan.');
    }

    public function disconnect(Request $r, SocialConnection $connection, SocialApi $api)
    {
        $this->manage();
        abort_unless($connection->workspace_id === app(WorkspaceContext::class)->id() && Branch::visibleTo($r->user())->whereKey($connection->branch_id)->exists(), 403);
        try {
            $api->revoke($connection);
        } catch (\Throwable $e) {
            return back()->withErrors(['social' => 'Pencabutan izin platform gagal. Hubungkan ulang atau cabut izin dari pengaturan platform lalu coba kembali.']);
        }
        $connection->delete();

        return back()->with('success', 'Akun diputuskan dan token lokal dihapus.');
    }

    public function sync(Request $r, ?Post $post = null)
    {
        $this->manage();
        if ($post) {
            Gate::authorize('update', $post);
            SyncPostMetrics::dispatch($post->id);
        } else {
            Post::visibleTo($r->user())->whereNotNull('external_id')->whereIn('platform', ['TikTok', 'Instagram'])->select('id')->chunkById(100, function ($posts) {
                foreach ($posts as $p) {
                    SyncPostMetrics::dispatch($p->id);
                }
            });
        }

        return back()->with('success', 'Sinkronisasi dimasukkan ke antrean.');
    }
}
