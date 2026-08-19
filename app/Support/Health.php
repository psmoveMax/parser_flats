<?php

namespace App\Support;

use App\Models\District;
use App\Models\Listing;
use App\Models\ParserRun;
use App\Models\TelegramClient;
use Illuminate\Support\Facades\Schema;

class Health
{
    public function get(): array
    {
        if (! Schema::hasTable('parser_runs')) {
            return [
                'status' => 'unknown',
                'detail' => 'ещё не было прогонов',
                'age_sec' => null,
                'last_run' => null,
                'listings' => 0,
                'districts' => 0,
                'clients' => 0,
            ];
        }

        $last = ParserRun::query()->orderByDesc('id')->first();
        $ageSec = null;
        $status = 'unknown';
        $detail = 'ещё не было прогонов';
        $staleAfter = (int) config('house.stale_after_sec', 25 * 60);

        if ($last) {
            $finished = $last->finished_at ?? $last->started_at;
            if ($finished) {
                $ageSec = max(0, now()->getTimestamp() - $finished->getTimestamp());
            }
            $ok = $last->ok;
            if ($ok === true && $ageSec !== null && $ageSec <= $staleAfter) {
                $status = 'ok';
                $detail = 'последний успешный прогон '.intdiv($ageSec, 60).' мин назад';
            } elseif ($ok === true) {
                $status = 'stale';
                $detail = 'давно не было прогона ('.intdiv($ageSec ?? 0, 60).' мин)';
            } elseif ($ok === false) {
                $status = 'error';
                $detail = $last->error ?: 'последний прогон с ошибкой';
            } elseif ($ok === null) {
                $status = 'running';
                $detail = 'идёт прогон';
            }
        }

        return [
            'status' => $status,
            'detail' => $detail,
            'age_sec' => $ageSec,
            'last_run' => $last,
            'listings' => Listing::query()->count(),
            'districts' => District::query()->where('enabled', true)->count(),
            'clients' => TelegramClient::query()->where('enabled', true)->count(),
        ];
    }

    public function cronInstalled(): bool
    {
        $out = [];
        exec('crontab -l 2>/dev/null', $out);

        $text = implode("\n", $out);

        return str_contains($text, 'listings:parse')
            || str_contains($text, 'parser_flats')
            || str_contains($text, 'house-kg-rent/run.sh');
    }

    public function adminUnit(): string
    {
        foreach (['house-kg-admin.service', 'parser-flats.service'] as $unit) {
            $out = [];
            exec('systemctl is-active '.escapeshellarg($unit).' 2>/dev/null', $out);
            $status = trim($out[0] ?? '');
            if (in_array($status, ['active', 'inactive', 'failed', 'activating'], true)) {
                return $status;
            }
        }

        return 'unknown';
    }

    public function logMtime(): string
    {
        $path = (string) config('house.cron_log');
        if (! is_file($path)) {
            return 'нет файла';
        }

        return date('Y-m-d H:i:s', filemtime($path));
    }
}
