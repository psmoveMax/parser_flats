<?php

namespace App\HouseKg;

use App\Excel\Workbook;
use App\Models\Listing;
use App\Models\ParserRun;
use App\Telegram\Notifier;
use Illuminate\Support\Facades\Log;
use Throwable;

class Pipeline
{
    public function __construct(
        private readonly Runtime $runtime,
        private readonly Parser $parser,
        private readonly Filter $filter,
    ) {}

    public function run(array $options = []): array
    {
        $fetchDetails = array_key_exists('fetch_details', $options)
            ? (bool) $options['fetch_details']
            : (bool) config('house.fetch_details');
        $markClosed = $options['mark_closed'] ?? true;
        $seed = (bool) ($options['seed'] ?? false);
        $notify = $options['notify'] ?? true;
        $output = $options['output'] ?? null;

        $run = ParserRun::start();
        $searchUrl = '';

        try {
            $client = Client::fromConfig();
            $params = $this->runtime->houseParams();
            $filterCfg = $this->runtime->filterOptions();
            $searchPath = (string) config('house.search_path');
            $searchUrl = $client->searchUrl($searchPath, $params);

            [$listings, $collect] = $this->collect($client, $searchPath, $params, $fetchDetails, $filterCfg);

            $excelPath = $output ?: storage_path('app/private/'.config('house.excel_path'));
            $excel = new Workbook($excelPath, (string) config('house.excel_sheet'));
            $excelStats = $excel->upsert($listings, $markClosed);

            $notifier = $notify ? Notifier::fromConfig($this->runtime->chatIds()) : null;
            $tgStats = $this->notifyNew($listings, $notifier, $seed);

            $stats = array_merge($collect, $excelStats, $tgStats, [
                'excel' => $excelPath,
                'fetch_details' => $fetchDetails,
                'search_url' => $searchUrl,
            ]);

            $run->finish([
                'ok' => true,
                'fetched' => $stats['fetched'] ?? 0,
                'accepted' => $stats['accepted'] ?? 0,
                'telegram_new' => $stats['telegram_new'] ?? 0,
                'telegram_sent' => $stats['telegram_sent'] ?? 0,
                'telegram_failed' => $stats['telegram_failed'] ?? 0,
                'search_url' => $searchUrl,
            ]);

            return $stats;
        } catch (Throwable $e) {
            $run->finish([
                'ok' => false,
                'error' => $e->getMessage(),
                'search_url' => $searchUrl,
            ]);
            throw $e;
        }
    }

    public function collect(Client $client, string $searchPath, array $params, bool $fetchDetails, array $filterCfg): array
    {
        $rejected = [];
        $allCards = [];

        $html = $client->fetchSearch($searchPath, $params, 1);
        $pages = $this->parser->lastPageNumber($html);
        $firstCards = $this->parser->parseSearchPage($html, rtrim((string) config('house.base_url'), '/') ?: Parser::BASE_URL);
        if (count($firstCards) < 10) {
            $pages = 1;
        }
        Log::info("страниц в выдаче: {$pages}");

        for ($page = 1; $page <= $pages; $page++) {
            if ($page > 1) {
                $html = $client->fetchSearch($searchPath, $params, $page);
            }
            $base = rtrim((string) config('house.base_url'), '/') ?: Parser::BASE_URL;
            $cards = $page === 1 ? $firstCards : $this->parser->parseSearchPage($html, $base);
            Log::info("страница {$page}/{$pages}: карточек ".count($cards));
            array_push($allCards, ...$cards);
        }

        $accepted = [];
        $seen = [];
        foreach ($allCards as $card) {
            $id = (string) ($card['id'] ?? '');
            if ($id === '' || isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            [$ok, $reason] = $this->filter->accept($card, $filterCfg);
            if (! $ok) {
                $rejected[$reason] = ($rejected[$reason] ?? 0) + 1;

                continue;
            }
            $accepted[] = $card;
        }

        if ($fetchDetails) {
            $detailed = [];
            foreach ($accepted as $i => $card) {
                $url = $card['url'] ?? '';
                Log::info('карточка '.($i + 1).'/'.count($accepted).': '.$url);
                try {
                    $merged = $this->parser->parseDetails($client->fetchDetails($url), $card);
                } catch (Throwable $e) {
                    Log::warning('не удалось открыть '.$url.': '.$e->getMessage());
                    $merged = $card;
                }
                [$ok, $reason] = $this->filter->accept($merged, $filterCfg);
                if (! $ok) {
                    $rejected[$reason] = ($rejected[$reason] ?? 0) + 1;

                    continue;
                }
                $detailed[] = $merged;
            }
            $accepted = $detailed;
        }

        return [$accepted, [
            'fetched' => count($allCards),
            'pages' => $pages,
            'accepted' => count($accepted),
            'rejected' => $rejected,
        ]];
    }

    public function notifyNew(array $listings, ?Notifier $notifier, bool $seed): array
    {
        foreach ($listings as $item) {
            Listing::upsertSeen($item);
        }

        if ($seed) {
            foreach ($listings as $item) {
                Listing::markNotified((string) ($item['id'] ?? ''));
            }
            if ($notifier) {
                $notifier->sendText(Notifier::formatStartup(count($listings), count($listings)), true);
            }

            return ['telegram_new' => 0, 'telegram_sent' => 0, 'telegram_failed' => 0, 'seeded' => count($listings)];
        }

        $fresh = Listing::unnotified($listings);
        $sent = 0;
        $failed = 0;
        if ($notifier === null) {
            Log::info('Telegram выключен, новых без отправки: '.count($fresh));

            return ['telegram_new' => count($fresh), 'telegram_sent' => 0, 'telegram_failed' => 0, 'seeded' => 0];
        }

        foreach ($fresh as $item) {
            $id = (string) ($item['id'] ?? '');
            try {
                $notifier->sendListing($item);
                Listing::markNotified($id);
                $sent++;
                Log::info('в Telegram: '.$id);
            } catch (Throwable $e) {
                $failed++;
                Log::error('не ушло в Telegram '.$id.': '.$e->getMessage());
            }
        }

        return [
            'telegram_new' => count($fresh),
            'telegram_sent' => $sent,
            'telegram_failed' => $failed,
            'seeded' => 0,
        ];
    }
}
