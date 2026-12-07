<?php

namespace App\Http\Controllers;

use App\Models\QuarantinedFile;
use App\Models\Threat;
use App\Models\Website;
use App\Services\QuarantineService;
use Illuminate\Http\Request;

class QuarantineController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $status = $request->query('status', 'quarantined');

        $query = QuarantinedFile::with(['website', 'threat', 'user'])->latest();

        if (! $user->isAdmin()) {
            $query->whereHas('website', fn ($q) => $q->where(fn ($qq) => $qq->where('user_id', $user->id)->orWhereNull('user_id')));
        }

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $items = $query->paginate(20)->withQueryString();

        $base = QuarantinedFile::whereHas('website', fn ($q) => $q->where(fn ($qq) => $qq->where('user_id', $user->id)->orWhereNull('user_id')));
        $stats = [
            'quarantined' => (clone $base)->where('status', 'quarantined')->count(),
            'restored' => (clone $base)->where('status', 'restored')->count(),
            'deleted' => (clone $base)->where('status', 'deleted')->count(),
        ];

        return view('quarantine.index', compact('items', 'stats', 'status'));
    }

    /**
     * Karantina file dari halaman detail scan (per threat).
     */
    public function quarantineThreat(Request $request, Threat $threat)
    {
        $threat->load('scan.website');
        $website = $threat->scan?->website;

        if (! $website) {
            return back()->with('error', 'Website terkait ancaman tidak ditemukan.');
        }

        $this->authorizeFileAction($request, $website);

        if (! $threat->file_path) {
            return back()->with('error', 'Ancaman ini tidak terhubung ke file di server (mis. temuan header/SSL) sehingga tidak bisa dikarantina.');
        }
        if (! $website->scan_path) {
            return back()->with('error', 'Scan path belum diatur untuk website ini.');
        }

        try {
            app(QuarantineService::class)->quarantine(
                $website,
                $threat->file_path,
                $threat,
                $request->user(),
                $request->input('note')
            );
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        // ancaman otomatis ditandai sudah ditinjau (file sudah ditindak)
        if ($threat->status === 'open') {
            $threat->update(['status' => 'acknowledged']);
        }

        return back()->with('success', 'File '.$threat->file_path.' dipindahkan ke area karantina.');
    }

    public function restore(Request $request, QuarantinedFile $item)
    {
        $this->authorizeFileAction($request, $item->website);

        try {
            app(QuarantineService::class)->restore($item, $request->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'File '.$item->original_path.' dipulihkan ke lokasi asal.');
    }

    public function destroy(Request $request, QuarantinedFile $item)
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya administrator yang dapat menghapus file secara permanen.');
        }

        try {
            app(QuarantineService::class)->deleteForever($item, $request->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'File '.$item->original_path.' dihapus permanen dari karantina.');
    }

    /**
     * File dimodifikasi di server = aksi sensitif:
     * admin, atau pemilik website (website "shared" tanpa pemilik → admin saja).
     */
    protected function authorizeFileAction(Request $request, ?Website $website): void
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return;
        }

        if ($website && $website->user_id !== null && $website->user_id === $user->id) {
            return;
        }

        abort(403, 'Anda tidak berhak melakukan aksi karantina pada website ini.');
    }
}
