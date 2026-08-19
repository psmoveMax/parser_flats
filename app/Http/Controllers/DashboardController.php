<?php

namespace App\Http\Controllers;

use App\Models\ParserRun;
use App\Support\Health;
use App\Support\SearchSettings;

class DashboardController extends Controller
{
    public function index(Health $health)
    {
        $snapshot = $health->get();

        return view('admin.dashboard', [
            'health' => $snapshot,
            'runs' => ParserRun::query()->orderByDesc('id')->limit(12)->get(),
            'search' => SearchSettings::current(),
            'searchLabel' => SearchSettings::format(SearchSettings::current()),
            'cronOk' => $health->cronInstalled(),
            'adminUnit' => $health->adminUnit(),
            'logMtime' => $health->logMtime(),
            'now' => now()->format('Y-m-d H:i:s'),
        ]);
    }

    public function runNow()
    {
        $log = storage_path('logs/manual.log');
        if (! is_dir(dirname($log))) {
            mkdir(dirname($log), 0775, true);
        }
        $stamp = now()->toIso8601String();
        file_put_contents($log, "\n===== {$stamp} manual =====\n", FILE_APPEND);
        $cmd = sprintf(
            'nohup %s %s listings:parse >> %s 2>&1 &',
            escapeshellarg(PHP_BINARY),
            escapeshellarg(base_path('artisan')),
            escapeshellarg($log)
        );
        exec($cmd);

        return redirect()->route('dashboard')->with('ok', 'Прогон запущен в фоне');
    }
}
