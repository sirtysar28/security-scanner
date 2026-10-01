<?php

namespace App\Http\Controllers;

use App\Jobs\RunScanJob;
use App\Models\FileIntegrity;
use App\Models\Scan;
use App\Models\Website;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Process;

class WebsiteController extends Controller
{
    public function index(Request $request)
    {
        $query = Website::query()->with('latestScan');
        if (! $request->user()->isAdmin()) {
            $query->where(fn ($q) => $q->where('user_id', $request->user()->id)->orWhereNull('user_id'));
        }
        $websites = $query->orderBy('name')->paginate(12)->withQueryString();

        return view('websites.index', compact('websites'));
    }

    public function create()
    {
        return view('websites.form', ['website' => new Website]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        // Validasi scan path bisa diakses
        if ($data['scan_path'] && ! $this->pathReadable($data['scan_path'])) {
            return back()->withErrors(['scan_path' => 'Path tidak ditemukan atau tidak dapat dibaca server.'])
                ->withInput();
        }

        $website = Website::create($data + ['user_id' => $request->user()->id]);

        return redirect()->route('websites.show', $website)
            ->with('success', 'Website berhasil ditambahkan. Jalankan scan pertama untuk membuat baseline.');
    }

    public function show(Website $website)
    {
        $this->authorizeWebsite(request(), $website);
        $website->load('latestScan');
        $scans = $website->scans()->latest()->limit(10)->get();
        $integrity = FileIntegrity::where('website_id', $website->id)
            ->whereIn('status', ['modified', 'new', 'removed'])
            ->orderByDesc('updated_at')->limit(50)->get();

        return view('websites.show', compact('website', 'scans', 'integrity'));
    }

    public function edit(Website $website)
    {
        $this->authorizeWebsite(request(), $website);

        return view('websites.form', compact('website'));
    }

    public function update(Request $request, Website $website)
    {
        $this->authorizeWebsite(request(), $website);
        $data = $this->validated($request, $website);

        if ($data['scan_path'] && ! $this->pathReadable($data['scan_path'])) {
            return back()->withErrors(['scan_path' => 'Path tidak ditemukan atau tidak dapat dibaca server.'])
                ->withInput();
        }

        $website->update($data);

        return redirect()->route('websites.show', $website)->with('success', 'Website berhasil diperbarui.');
    }

    public function destroy(Website $website)
    {
        $this->authorizeWebsite(request(), $website);
        $website->delete();

        return redirect()->route('websites.index')->with('success', 'Website dihapus beserta seluruh riwayat scan.');
    }

    public function scanNow(Request $request, Website $website, string $type = 'full')
    {
        $this->authorizeWebsite($request, $website);

        if ($type === 'file' && ! $website->scan_path) {
            return back()->withErrors(['scan_path' => 'Scan path belum diatur untuk website ini.']);
        }
        if ($type === 'url' && ! $website->url) {
            return back()->withErrors(['url' => 'URL publik belum diatur untuk website ini.']);
        }

        // Cegah scan ganda yang berjalan bersamaan
        $running = $website->scans()->where('status', 'running')->exists();
        if ($running) {
            return back()->with('warning', 'Masih ada scan yang sedang berjalan untuk website ini.');
        }

        $trigger = $request->input('trigger', 'manual');
        $scanType = $type === 'full' && ! $website->scan_path ? 'url' : $type;

        if (config('queue.default') === 'sync') {
            // Tanpa queue worker: jalankan langsung
            $scan = app(\App\Services\Scanner\ScanOrchestrator::class)->run($website, $scanType, $trigger);

            return redirect()->route('scans.show', $scan)
                ->with('success', 'Scan selesai: '.$scan->files_scanned.' file, '.$scan->threats_found.' ancaman.');
        }

        RunScanJob::dispatch($website, $scanType, $trigger);

        return redirect()->route('scans.index')
            ->with('success', 'Scan dijadwalkan dan sedang diproses oleh queue worker.');
    }

    public function resetBaseline(Website $website)
    {
        $this->authorizeWebsite(request(), $website);
        FileIntegrity::where('website_id', $website->id)->delete();

        return back()->with('success', 'Baseline integritas file direset. Scan berikutnya akan membuat baseline baru.');
    }

    protected function validated(Request $request): array
    {
        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'domain' => ['required', 'string', 'max:150'],
            'url' => ['nullable', 'url', 'max:255'],
            'scan_path' => ['nullable', 'string', 'max:500'],
            'frequency' => ['required', 'in:'.implode(',', array_keys(Website::FREQUENCIES))],
            'status' => ['nullable', 'in:active,paused'],
        ]);

        return [
            'name' => $request->input('name'),
            'domain' => $request->input('domain'),
            'url' => $request->input('url') ?: null,
            'scan_path' => $request->input('scan_path') ?: null,
            'frequency' => $request->input('frequency'),
            'enable_file_scan' => $request->boolean('enable_file_scan'),
            'enable_clamav' => $request->boolean('enable_clamav'),
            'enable_yara' => $request->boolean('enable_yara'),
            'enable_integrity' => $request->boolean('enable_integrity'),
            'enable_url_scan' => $request->boolean('enable_url_scan'),
            'status' => $request->input('status', 'active'),
        ];
    }

    protected function pathReadable(string $path): bool
    {
        // Izinkan path absolut & relatif
        $real = realpath($path);

        return $real !== false && is_dir($real) && is_readable($real);
    }

    protected function authorizeWebsite(Request $request, Website $website): void
    {
        if (! $request->user()->isAdmin() && $website->user_id !== null && $website->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke website ini.');
        }
    }
}
