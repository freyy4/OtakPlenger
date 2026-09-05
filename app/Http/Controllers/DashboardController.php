<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\ContentBooster;
use App\Models\LiveBooster;
use App\Models\Branch;
use App\Models\Editor;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        // 1. Ringkasan Status Konten
        $kontenTerupload = Content::where('is_uploaded', true)->count();
        $kontenBelumTerupload = Content::where('status', '!=', 'UPLOADED')->count();
        $totalKontenBooster = Content::where('is_booster', true)->count();

        // 2. Breakdown Antrean Produksi
        $breakdown = [
            'raw_received' => Content::where('status', 'RAW_RECEIVED')->count(),
            'on_process'   => Content::where('status', 'ON_PROCESS')->count(),
            'in_review'    => Content::where('status', 'IN_REVIEW')->count(),
            'stock'        => Content::where('status', 'STOCK')->count(),
        ];

        // 3. Ringkasan Financial & Insight Booster
        $boosterStats = [
            'biaya_content' => ContentBooster::sum('cost') ?? 0,
            'biaya_live'    => LiveBooster::sum('cost') ?? 0,
        ];

        // Combine ke array $stats
        $stats = [
            'konten_terupload'       => $kontenTerupload,
            'konten_belum_terupload' => $kontenBelumTerupload,
            'total_konten_booster'   => $totalKontenBooster,
            'breakdown'              => $breakdown,
            'booster_stats'          => $boosterStats,
        ];

        // 4. Data Pendukung Dashboard & Modal
        $recentContents = Content::with(['branch', 'editor'])
            ->latest()
            ->take(5)
            ->get();

        // AMBIL DATA BRANCHES & EDITORS
        $branches = Branch::orderBy('name')->get();
        $editors  = Editor::orderBy('name')->get();
        
        $branchesBooster = Branch::with([
            'contents' => function ($query) {
                $query->where('is_booster', true)->with('boosters'); // Pakai 'boosters' (plural)
            },
            'liveBoosters'
        ])
        ->withCount([
            'contents as booster_konten_count' => function ($query) {
                $query->where('is_booster', true);
            },
            'liveBoosters as booster_live_count'
        ])
        ->withSum('liveBoosters as total_cost_live', 'cost')
        ->get()
        ->map(function ($branch) {
            // Hitung total cost konten dari relasi boosters
            $branch->total_cost_konten = $branch->contents->sum(function ($content) {
                return $content->boosters->sum('cost'); // Sum kolom 'cost' di tabel content_boosters
            });
        
            $branch->total_cost_live = $branch->total_cost_live ?? 0;
            $branch->total_cost_branch = $branch->total_cost_konten + $branch->total_cost_live;
            $branch->total_booster_count = $branch->booster_konten_count + $branch->booster_live_count;
        
            return $branch;
        });
        
        $totalOverallCost = $branchesBooster->sum('total_cost_branch');
        $totalOverallBooster = $branchesBooster->sum('total_booster_count');
        
        // PASTIKAN $branches DAN $editors ADA DI COMPACT
        return view('dashboard', compact('stats', 'recentContents', 'branches', 'editors', 'branchesBooster', 'totalOverallCost', 'totalOverallBooster', 'stats', 'recentContents'));
    }
}