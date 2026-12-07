<?php

namespace App\Http\Controllers;

use App\Models\QuarantinedFile;
use App\Models\Scan;
use App\Models\Setting;
use App\Models\Threat;
use App\Models\Website;
use App\Services\Pdf\ScanReportPdf;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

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

    public function show(Request $request, Scan $scan)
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

        $website = $scan->website;
        $canQuarantine = $website && $website->scan_path
            && ($request->user()->isAdmin() || $website->user_id === $request->user()->id);
        $quarantinedPaths = QuarantinedFile::where('website_id', $scan->website_id)
            ->where('status', 'quarantined')
            ->pluck('original_path')
            ->all();

        return view('scans.show', compact('scan', 'threats', 'files', 'canQuarantine', 'quarantinedPaths'));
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

    public function exportPdf(Request $request, Scan $scan)
    {
        $this->authorizeScan($request, $scan);
        $scan->load('website');

        $threats = $scan->threats()->orderByRaw("
            CASE severity
                WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3
                WHEN 'low' THEN 4 ELSE 5 END
        ")->get();

        $files = $scan->files()
            ->where('status', '!=', 'clean')
            ->orderByDesc('risk_score')
            ->limit(150)
            ->get();

        $logo = public_path('images/logo.png');
        if ($custom = Setting::get('app_logo')) {
            $path = Storage::disk('public')->path($custom);
            $logo = is_file($path) ? $path : $logo;
        }
        $logo = is_file($logo) ? $logo : null;

        $filename = 'Laporan-Scan-'.$scan->code.'-'.now()->format('Ymd-His');

        // Fallback: pakai barryvdh/laravel-dompdf belum ter-install di server
        // (composer install belum dijalankan) — generate PDF asli dengan engine
        // bawaan aplikasi (SimplePdf, tanpa dependensi) sehingga export tetap
        // menghasilkan file .pdf yang diunduh, bukan mode cetak halaman.
        if (! class_exists(Pdf::class)) {
            $binary = (new ScanReportPdf($scan, $threats, $files, $logo))->build();

            return response($binary, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$filename.'.pdf"',
                'Content-Length' => strlen($binary),
            ]);
        }

        $pdf = Pdf::loadView('scans.pdf', compact('scan', 'threats', 'files', 'logo'));
        $pdf->setPaper('a4', 'portrait');
        $pdf->setOption('isPhpEnabled', true);

        return $pdf->download($filename.'.pdf');
    }

    public function destroy(Request $request, Scan $scan)
    {
        $this->authorizeScan($request, $scan);

        if (in_array($scan->status, ['pending', 'running'])) {
            return back()->with('error', 'Scan '.$scan->code.' sedang berjalan, tidak bisa dihapus.');
        }

        $code = $scan->code;
        $scan->delete(); // threats, files & event terkait ikut terhapus (cascade)

        return redirect()->route('scans.index')
            ->with('success', 'Riwayat scan '.$code.' beserta laporannya berhasil dihapus.');
    }

    protected function authorizeScan(Request $request, Scan $scan): void
    {
        $w = $scan->website;
        if (! $request->user()->isAdmin() && $w && $w->user_id !== null && $w->user_id !== $request->user()->id) {
            abort(403);
        }
    }
}
