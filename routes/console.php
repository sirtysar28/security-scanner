<?php

use App\Jobs\RunScanJob;
use App\Models\Website;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Automatic Scan — Laravel Scheduler
|--------------------------------------------------------------------------
| Setiap 5 menit scheduler memeriksa website yang sudah jatuh tempo
| berdasarkan frekuensinya (5min / hourly / 6hours / daily / weekly),
| lalu membuat scan job baru. * * * * * php artisan schedule:run
*/
Schedule::call(function () {
    Website::where('status', 'active')
        ->where('frequency', '!=', 'manual')
        ->get()
        ->filter(fn (Website $w) => $w->isDueForScan())
        ->each(fn (Website $w) => RunScanJob::dispatch($w, 'full', 'schedule'));
})->everyFiveMinutes()->name('auto-scan')->withoutOverlapping();
