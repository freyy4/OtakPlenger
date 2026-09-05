<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Content;
use App\Models\ContentBooster;
use Carbon\Carbon;
use App\Services\TikTokService;
use App\Models\Branch;
use App\Models\Editor;
use Illuminate\Http\Request;

class ContentController extends Controller
{
    /**
     * Fetch TikTok Stats via TikTok Official API (Single Item)
     */
    public function fetchTikTokStats(Request $request, Content $content, TikTokService $tikTokService)
    {
        $request->validate([
            'tiktok_link' => 'required|url',
        ]);

        $link = $request->tiktok_link;

        preg_match('/(\d{15,20})/', $link, $matches);
        $videoId = $matches[1] ?? null;

        if (!$videoId) {
            return response()->json(['success' => false, 'message' => 'Video ID tidak valid'], 422);
        }

        $stats = $tikTokService->getVideoMetrics($videoId);

        $content->update([
            'tiktok_link'     => $link,
            'tiktok_views'    => $stats['views'],
            'tiktok_likes'    => $stats['likes'],
            'tiktok_comments' => $stats['comments'],
            'tiktok_shares'   => $stats['shares'],
        ]);

        return response()->json([
            'success' => true,
            'stats'   => [
                'views'    => number_format($stats['views']),
                'likes'    => number_format($stats['likes']),
                'comments' => number_format($stats['comments']),
                'shares'   => number_format($stats['shares']),
            ]
        ]);
    }

    /**
     * Refresh All TikTok Stats (Hanya ada SATU method ini di controller)
     */
    public function refreshAllTikTokStats()
    {
        $contents = Content::where('is_uploaded', true)
            ->whereNotNull('tiktok_link')
            ->where('tiktok_link', '!=', '')
            ->get();

        $updatedData = [];

        foreach ($contents as $content) {
            try {
                $link = $content->tiktok_link;

                // Handle link pendek (vt.tiktok.com / vm.tiktok.com)
                if (str_contains($link, 'vt.tiktok.com') || str_contains($link, 'vm.tiktok.com')) {
                    $responseHeader = Http::timeout(5)->get($link);
                    $link = $responseHeader->effectiveUri() ?? $link;
                }

                // Hit API TikWM
                $response = Http::timeout(7)->get('https://www.tikwm.com/api/', [
                    'url' => $link
                ]);

                if ($response->successful() && isset($response->json()['data'])) {
                    $data = $response->json()['data'];

                    $content->update([
                        'tiktok_views'    => $data['play_count'] ?? $content->tiktok_views,
                        'tiktok_likes'    => $data['digg_count'] ?? $content->tiktok_likes,
                        'tiktok_comments' => $data['comment_count'] ?? $content->tiktok_comments,
                        'tiktok_shares'   => $data['share_count'] ?? $content->tiktok_shares,
                    ]);
                }
            } catch (\Exception $e) {
                Log::error("Gagal sync TikTok ID {$content->id}: " . $e->getMessage());
            }

            $updatedData[$content->id] = [
                'views'    => number_format($content->tiktok_views ?? 0),
                'likes'    => number_format($content->tiktok_likes ?? 0),
                'comments' => number_format($content->tiktok_comments ?? 0),
                'shares'   => number_format($content->tiktok_shares ?? 0),
            ];
        }

        return response()->json([
            'success' => true,
            'data'    => $updatedData
        ]);
    }

    public function index(Request $request)
    {
        $query = Content::with(['branch', 'editor']);
    
        // Filter Pencarian Judul
        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }
    
        // Filter Cabang
        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }
    
        // Filter Editor
        if ($request->filled('editor_id')) {
            $query->where('editor_id', $request->editor_id);
        }
    
        // Filter Status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
    
        // Filter Bulan (Berdasarkan tanggal dibuat / created_at atau uploaded_at)
        if ($request->filled('month')) {
            $monthYear = explode('-', $request->month); // Format: YYYY-MM
            if (count($monthYear) === 2) {
                $query->whereYear('created_at', $monthYear[0])
                      ->whereMonth('created_at', $monthYear[1]);
            }
        }
    
        // Filter Status Booster
        if ($request->filled('is_booster')) {
            $query->where('is_booster', $request->is_booster);
        }
    
        // Dynamic Per Page (10 hingga 1000)
        $perPage = $request->get('per_page', 10);
        $perPage = in_array((int)$perPage, [10, 25, 50, 100, 250, 500, 1000]) ? (int)$perPage : 10;
    
        $contents = $query->latest()->paginate($perPage);
    
        $branches = Branch::all();
        $editors = Editor::all();
    
        return view('contents.index', compact('contents', 'branches', 'editors'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'branch_id'       => 'required|exists:branches,id',
            'editor_id'       => 'nullable|exists:editors,id',
            'title'           => 'required|string|max:255',
            'tiktok_account'  => 'nullable|string|max:255',
            'tiktok_link'     => 'nullable|url',
            'status'          => 'required|in:RAW_RECEIVED,ON_PROCESS,IN_REVIEW,STOCK,UPLOADED',
            'notes'           => 'nullable|string',
            'is_booster'      => 'nullable|boolean',
            'boosters'        => 'nullable|array',
            'boosters.*.type' => 'required_with:boosters|in:VIEWS,LIKE',
            'boosters.*.cost' => 'nullable|numeric|min:0',
        ]);

        DB::beginTransaction();
        try {
            $content = Content::create([
                'branch_id'      => $validated['branch_id'],
                'editor_id'      => $validated['editor_id'] ?? null,
                'title'          => $validated['title'],
                'tiktok_account' => $validated['tiktok_account'] ?? null,
                'tiktok_link'    => $validated['tiktok_link'] ?? null,
                'status'         => $validated['status'],
                'notes'          => $validated['notes'] ?? null,
                'is_booster'     => $request->boolean('is_booster'),
            ]);

            if ($content->is_booster && !empty($request->boosters)) {
                foreach ($request->boosters as $booster) {
                    if (!empty($booster['type'])) {
                        $content->boosters()->create([
                            'type' => $booster['type'],
                            'cost' => $booster['cost'] ?? 0,
                        ]);
                    }
                }
            }

            DB::commit();
            return redirect()->back()->with('success', 'Konten berhasil ditambahkan!');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menambahkan konten: ' . $e->getMessage());
        }
    }

    public function update(Request $request, Content $content)
    {
        $inputData = $request->input("contents.{$content->id}", $request->all());

        $validated = validator($inputData, [
            'title'              => 'sometimes|required|string|max:255',
            'branch_id'          => 'sometimes|required|exists:branches,id',
            'editor_id'          => 'nullable|exists:editors,id',
            'tiktok_account'     => 'nullable|string|max:255',
            'tiktok_link'        => 'nullable|url|max:500',
            'status'             => 'sometimes|required|in:RAW_RECEIVED,ON_PROCESS,IN_REVIEW,STOCK,UPLOADED',
            'edit_started_at'    => 'nullable|date',
            'edit_finished_at'   => 'nullable|date',
            'review_uploaded_at' => 'nullable|date',
            'approved_at'        => 'nullable|date',
            'uploaded_at'        => 'nullable|date',
            'is_booster'         => 'nullable',
            'boosters'           => 'nullable|array',
            'boosters.*.type'    => 'nullable|in:VIEWS,LIKE',
            'boosters.*.cost'    => 'nullable|numeric|min:0',
        ])->validate();

        DB::beginTransaction();
        try {
            $isBooster = isset($inputData['is_booster']) && $inputData['is_booster'] == '1';
            $validated['is_booster'] = $isBooster;

            unset($validated['boosters']);
            $content->update($validated);

            if ($isBooster) {
                $content->boosters()->delete();
                $boosters = $inputData['boosters'] ?? [];

                foreach ($boosters as $booster) {
                    if (!empty($booster['type'])) {
                        $content->boosters()->create([
                            'type' => $booster['type'],
                            'cost' => $booster['cost'] ?? 0,
                        ]);
                    }
                }
            } else {
                $content->boosters()->delete();
            }

            DB::commit();

            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Data berhasil diperbarui']);
            }

            return redirect()->back()->with('success', 'Data berhasil diperbarui!');
        } catch (\Exception $e) {
            DB::rollBack();

            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Gagal memperbarui: ' . $e->getMessage()], 500);
            }

            return redirect()->back()->with('error', 'Gagal memperbarui: ' . $e->getMessage());
        }
    }

    public function toggleUploaded(Request $request, Content $content)
    {
        $isUploaded = $request->boolean('is_uploaded');

        $content->update([
            'is_uploaded' => $isUploaded,
            'uploaded_at' => $isUploaded ? Carbon::now() : null,
            'status'      => $isUploaded ? 'UPLOADED' : $content->status,
        ]);

        return response()->json([
            'success'     => true,
            'uploaded_at' => $content->uploaded_at ? $content->uploaded_at->format('d M Y, H:i') : null,
            'status'      => $content->status
        ]);
    }

    public function updateBooster(Request $request, Content $content)
    {
        $inputData = $request->input("contents.{$content->id}", $request->all());

        validator($inputData, [
            'is_booster'      => 'nullable',
            'boosters'        => 'nullable|array',
            'boosters.*.type' => 'nullable|in:VIEWS,LIKE',
            'boosters.*.cost' => 'nullable|numeric|min:0',
        ])->validate();

        DB::beginTransaction();
        try {
            $isBooster = isset($inputData['is_booster']) && (
                $inputData['is_booster'] === '1' || 
                $inputData['is_booster'] === 1 || 
                $inputData['is_booster'] === true || 
                $inputData['is_booster'] === 'on'
            );

            $content->update(['is_booster' => $isBooster]);

            if ($isBooster) {
                $content->boosters()->delete();
                $boosters = $inputData['boosters'] ?? [];

                foreach ($boosters as $booster) {
                    if (!empty($booster['type'])) {
                        $content->boosters()->create([
                            'type' => $booster['type'],
                            'cost' => $booster['cost'] ?? 0,
                        ]);
                    }
                }
            } else {
                $content->boosters()->delete();
            }

            DB::commit();

            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Data Booster berhasil diperbarui!']);
            }

            return redirect()->back()->with('success', 'Data Booster berhasil diperbarui!');
        } catch (\Exception $e) {
            DB::rollBack();

            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Gagal memperbarui Booster: ' . $e->getMessage()], 500);
            }

            return redirect()->back()->with('error', 'Gagal memperbarui Booster: ' . $e->getMessage());
        }
    }

    public function destroy(Content $content)
    {
        $content->delete();

        return response()->json([
            'success' => true,
            'message' => 'Konten berhasil dihapus'
        ]);
    }
}