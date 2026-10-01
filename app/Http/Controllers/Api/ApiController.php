<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\RunScanJob;
use App\Models\Scan;
use App\Models\Website;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Process;

class ApiController extends Controller
{
    /**
     * GET /api/v1/health — status engine (ClamAV/YARA terdeteksi atau tidak).
     */
    public function health()
    {
        $bin = fn ($b) => trim((string) Process::run("command -v {$b} 2>/dev/null")->output()) !== '';

        return response()->json([
            'status' => 'ok',
            'engines' => [
                'clamav' => ['available' => $bin('clamscan') || $bin('clamdscan')],
                'yara' => ['available' => $bin('yara')],
                'custom_rules' => ['available' => true],
            ],
        ]);
    }

    /**
     * GET /api/v1/websites
     */
    public function websites(Request $request)
    {
        return response()->json(
            Website::where('user_id', $request->user()->id)
                ->orWhereNull('user_id')->get()
        );
    }

    /**
     * POST /api/v1/websites/{website}/scan — trigger scan via API.
     */
    public function scan(Request $request, Website $website)
    {
        if ($website->user_id !== null && $website->user_id !== $request->user()->id) {
            abort(403);
        }

        $type = $request->input('type', 'full');
        if (! in_array($type, ['full', 'file', 'url'])) {
            return response()->json(['message' => 'type harus full|file|url'], 422);
        }

        if (config('queue.default') === 'sync') {
            $scan = app(\App\Services\Scanner\ScanOrchestrator::class)->run($website, $type, 'api');

            return response()->json($this->scanPayload($scan), 201);
        }

        RunScanJob::dispatch($website, $type, 'api');

        return response()->json(['message' => 'Scan masuk antrian'], 202);
    }

    /**
     * GET /api/v1/scans/{scan}
     */
    public function showScan(Scan $scan)
    {
        return response()->json($this->scanPayload($scan));
    }

    private function scanPayload(Scan $scan): array
    {
        return [
            'id' => $scan->id,
            'code' => $scan->code,
            'website' => $scan->website?->domain,
            'status' => $scan->status,
            'type' => $scan->scan_type,
            'trigger' => $scan->trigger,
            'score' => $scan->score,
            'risk_level' => $scan->risk_level,
            'files_scanned' => $scan->files_scanned,
            'threats_found' => $scan->threats_found,
            'threats' => $scan->threats()->get(['engine', 'threat_type', 'severity', 'signature', 'file_path', 'line']),
            'engines' => $scan->engines,
            'summary' => $scan->summary,
            'started_at' => $scan->started_at,
            'completed_at' => $scan->completed_at,
        ];
    }
}
