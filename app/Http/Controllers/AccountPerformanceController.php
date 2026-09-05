<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\AccountPerformance; // <--- Sesuaikan nama model kamu di sini
use App\Models\Content;
use Illuminate\Http\Request;

class AccountPerformanceController extends Controller
{
    public function index(Request $request)
    {
        // 1. Ambil semua data cabang untuk dropdown filter
        $branches = Branch::all();

        // 2. Tangkap ID cabang jika ada yang dipilih dari dropdown
        $branchId = $request->get('branch_id');

        // 3. Query dasar AccountPerformance
        $performanceQuery = AccountPerformance::with('branch')
            ->when($branchId, function ($query) use ($branchId) {
                return $query->where('branch_id', $branchId);
            });

        // 4. Hitung Ringkasan / Summary Metrics Card
        $totalFollowers = (clone $performanceQuery)->sum('followers');
        $totalViews     = (clone $performanceQuery)->sum('total_views');
        $totalLikes     = (clone $performanceQuery)->sum('total_likes');
        $avgEngagement  = (clone $performanceQuery)->avg('engagement_rate') ?? 0;

        // 5. Data untuk Tabel Riwayat Performa (Pagination)
        $performances = (clone $performanceQuery)
            ->latest('recorded_at')
            ->paginate(10)
            ->withQueryString(); // Agar filter branch_id tidak hilang saat klik halaman next/prev

        // 6. Leaderboard Konten Teratas berdasarkan Views
        $topContents = Content::with(['branch', 'editor'])
            ->when($branchId, function ($query) use ($branchId) {
                return $query->where('branch_id', $branchId);
            })
            ->orderByDesc('tiktok_views')
            ->take(5)
            ->get();

        // 7. Data Trend untuk Chart.js (Format Tanggal & Angka)
        $chartData = (clone $performanceQuery)
            ->orderBy('recorded_at', 'asc')
            ->take(15)
            ->get();

        $chartLabels = $chartData->map(function ($item) {
            return \Carbon\Carbon::parse($item->recorded_at)->format('d M');
        })->toArray();

        $chartViews = $chartData->pluck('total_views')->toArray();
        $chartLikes = $chartData->pluck('total_likes')->toArray();

        // 8. Kirim Data ke Blade
        return view('account-performance.index', compact(
            'branches',
            'performances',
            'totalFollowers',
            'totalViews',
            'totalLikes',
            'avgEngagement',
            'topContents',
            'chartLabels',
            'chartViews',
            'chartLikes'
        ));
    }
}