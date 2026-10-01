<?php

namespace App\Http\Controllers;

use App\Models\Scan;
use App\Models\Website;
use Illuminate\Http\Request;

class ScanController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Scan::with('website')->latest();

        if (! $user->isAdmin()) {
            $ids = Website::where(fn ($q) => $q->where('user_id', $user->id)->orWhereNull('user_id'))->pluck('id');
            $query->whereIn('website_id', $ids);
        }

        $scans = $query->paginate(15)->withQueryString();

        return view('scans.index', compact('scans'));
    }

    public function show(Scan $scan)
    {
        $this->authorizeScan(request(), $scan);
        $scan->load('website');

        $threats = $scan->threats()->orderByRaw("
            CASE severity
                WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3
                WHEN 'low' THEN 4 ELSE 5 END
        ")->paginate(25, ['*'], 'threat_page');

        $files = $scan->files()
            ->when(request('filter_files'), fn ($q, $f) => $q->where('status', $f))
            ->orderByDesc('risk_score')
            ->paginate(20, ['*'], 'file_page');

        return view('scans.show', compact('scan', 'threats', 'files'));
    }

    public function updateThreat(Request $request, Scan $scan, Threat $threat)
    {
        $this->authorizeScan($request, $scan);
        $data = $request->validate([
            'status' => ['required', 'in:open,acknowledged,resolved,false_positive'],
        ]);

        $threat->update([
            'status' => $data['status'],
            'resolved_at' => in_array($data['status'], ['resolved', 'false_positive']) ? now() : null,
        ]);

        return back()->with('success', 'Status ancaman diperbarui.');
    }

    protected function authorizeScan(Request $request, Scan $scan): void
    {
        $w = $scan->website;
        if (! $request->user()->isAdmin() && $w && $w->user_id !== null && $w->user_id !== $request->user()->id) {
            abort(403);
        }
    }
}
