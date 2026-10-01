<?php

namespace App\Http\Controllers;

use App\Models\Scan;
use App\Models\SecurityEvent;
use App\Models\Threat;
use App\Models\Website;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Website::query();
        if (! $user->isAdmin()) {
            $query->where(fn ($q) => $q->where('user_id', $user->id)->orWhereNull('user_id'));
        }
        $websites = (clone $query)->with('latestScan')->orderBy('name')->get();

        $websiteIds = $websites->pluck('id');
        $recentScans = Scan::with('website')
            ->whereIn('website_id', $websiteIds)
            ->latest()->limit(8)->get();

        $riskCounts = [
            'safe' => $websites->where('risk_level', 'safe')->count()
                + $websites->filter(fn ($w) => $w->risk_level === null && $w->last_scan_at)->count(),
            'low' => $websites->where('risk_level', 'low')->count(),
            'medium' => $websites->where('risk_level', 'medium')->count(),
            'high' => $websites->where('risk_level', 'high')->count(),
            'critical' => $websites->where('risk_level', 'critical')->count(),
        ];

        $openThreats = Threat::whereIn('scan_id', Scan::whereIn('website_id', $websiteIds)->select('id'))
            ->whereIn('status', ['open', 'acknowledged'])->count();

        $lastScan = Scan::whereIn('website_id', $websiteIds)->latest('completed_at')->first();

        // Skor rata-rata 10 scan terakhir utk sparkline
        $scoreHistory = Scan::whereIn('website_id', $websiteIds)
            ->whereNotNull('score')->orderByDesc('id')->limit(10)
            ->get()->reverse()->values();

        $recentEvents = SecurityEvent::with('website')
            ->whereIn('website_id', $websiteIds)->latest()->limit(6)->get();

        $integrityIssues = \App\Models\FileIntegrity::whereIn('website_id', $websiteIds)
            ->whereIn('status', ['modified', 'new', 'removed'])->count();

        return view('dashboard.index', compact(
            'websites', 'recentScans', 'riskCounts', 'openThreats',
            'lastScan', 'scoreHistory', 'recentEvents', 'integrityIssues'
        ));
    }
}
