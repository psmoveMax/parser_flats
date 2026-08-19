<?php

namespace App\Console\Commands;

use App\HouseKg\Pipeline;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Throwable;

class ParseListings extends Command
{
    protected $signature = 'listings:parse
                            {--seed : записать текущую выдачу в базу без рассылки}
                            {--no-telegram : не отправлять в Telegram}
                            {--no-details : не открывать карточки}
                            {--keep-closed : не помечать пропавшие как closed}
                            {--output= : путь к Excel}';

    protected $description = 'Снять квартиру на house.kg → Excel + Telegram (только новые)';

    public function handle(Pipeline $pipeline): int
    {
        $lock = null;
        if (! app()->environment('testing')) {
            $lock = Cache::lock('listings-parse', 1200);
            if (! $lock->get()) {
                $this->warn('skip: already running');

                return self::SUCCESS;
            }
        }

        $opts = [
            'seed' => (bool) $this->option('seed'),
            'notify' => ! $this->option('no-telegram'),
            'mark_closed' => ! $this->option('keep-closed'),
            'output' => $this->option('output') ?: null,
        ];
        if ($this->option('no-details')) {
            $opts['fetch_details'] = false;
        }

        try {
            $stats = $pipeline->run($opts);
        } catch (Throwable $e) {
            $this->error('Сбой: '.$e->getMessage());

            return self::FAILURE;
        } finally {
            $lock?->release();
        }

        $this->newLine();
        $this->line('=== Итог ===');
        $this->line('Поиск:              '.($stats['search_url'] ?? '?'));
        $this->line('Страниц:            '.($stats['pages'] ?? 0));
        $this->line('Карточек с сайта:   '.($stats['fetched'] ?? 0));
        $this->line('После фильтра:      '.($stats['accepted'] ?? 0));
        $this->line('Новых в Excel:      '.($stats['new'] ?? 0));
        $this->line('Обновлено:          '.($stats['updated'] ?? 0));
        $this->line('Помечено closed:    '.($stats['closed'] ?? 0));
        $this->line('Активных сейчас:    '.($stats['total_active'] ?? 0));
        $this->line('Новых для TG:       '.($stats['telegram_new'] ?? 0));
        $this->line('Отправлено в TG:    '.($stats['telegram_sent'] ?? 0));
        $this->line('Ошибок TG:          '.($stats['telegram_failed'] ?? 0));
        $this->line('Засеяно без TG:     '.($stats['seeded'] ?? 0));
        $this->line('Файл:               '.($stats['excel'] ?? ''));
        $rejected = $stats['rejected'] ?? [];
        if ($rejected) {
            $this->line('Отсеяно:');
            arsort($rejected);
            foreach ($rejected as $reason => $cnt) {
                $this->line("  - {$reason}: {$cnt}");
            }
        }

        return self::SUCCESS;
    }
}
