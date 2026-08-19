<?php

namespace App\HouseKg;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Client
{
    private float $lastRequestAt = 0;

    public function __construct(
        private readonly string $baseUrl = 'https://www.house.kg',
        private readonly ?string $userAgent = null,
        private readonly float $timeoutSec = 30,
        private readonly float $delaySec = 1.0,
    ) {}

    public static function fromConfig(): self
    {
        return new self(
            baseUrl: (string) config('house.base_url'),
            userAgent: config('house.user_agent'),
            timeoutSec: (float) config('house.timeout_sec'),
            delaySec: (float) config('house.delay_sec'),
        );
    }

    public function get(string $pathOrUrl, array $params = []): string
    {
        $url = $pathOrUrl;
        if (! str_starts_with($pathOrUrl, 'http://') && ! str_starts_with($pathOrUrl, 'https://')) {
            $url = rtrim($this->baseUrl, '/').'/'.ltrim($pathOrUrl, '/');
        }

        $this->throttle();
        Log::debug('GET '.$url);

        $pending = Http::withHeaders([
            'User-Agent' => $this->userAgent ?: config('house.user_agent'),
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            'Accept-Language' => 'ru-RU,ru;q=0.9,en;q=0.8',
        ])->timeout((int) $this->timeoutSec);

        // Http::get($url, []) затирает query string в URL — фильтр house.kg пропадает.
        $response = $params === []
            ? $pending->send('GET', $url)
            : $pending->get($url, $params);

        $this->lastRequestAt = microtime(true);
        $response->throw();

        return $response->body();
    }

    public function searchUrl(string $searchPath, array $params, int $page = 1): string
    {
        $query = [];
        foreach ($params as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $query[$key] = $value;
        }
        if ($page > 1) {
            $query['page'] = $page;
        }

        $qs = $query ? str_replace('%2C', ',', http_build_query($query)) : '';

        return rtrim($this->baseUrl, '/').$searchPath.($qs !== '' ? '?'.$qs : '');
    }

    public function fetchSearch(string $searchPath, array $params, int $page = 1): string
    {
        $query = [];
        foreach ($params as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $query[$key] = $value;
        }
        if ($page > 1) {
            $query['page'] = $page;
        }

        return $this->get(rtrim($this->baseUrl, '/').$searchPath, $query);
    }

    public function fetchDetails(string $pathOrUrl): string
    {
        return $this->get($pathOrUrl);
    }

    private function throttle(): void
    {
        if ($this->delaySec <= 0 || $this->lastRequestAt <= 0) {
            return;
        }
        $wait = $this->delaySec - (microtime(true) - $this->lastRequestAt);
        if ($wait > 0) {
            usleep((int) ($wait * 1_000_000));
        }
    }
}
