<?php

namespace App\Telegram;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class Notifier
{
    private const API = 'https://api.telegram.org';

    private const CAPTION_LIMIT = 1024;

    private const MESSAGE_LIMIT = 4000;

    private string $token;

    /** @var list<string> */
    public array $chatIds = [];

    public function __construct(
        string $token,
        array $chatIds = [],
        private readonly float $timeoutSec = 30,
    ) {
        $token = trim($token);
        if ($token === '') {
            throw new RuntimeException('пустой telegram bot_token');
        }
        $this->token = $token;
        $this->chatIds = array_values(array_filter(array_map(
            fn ($id) => trim((string) $id),
            $chatIds
        )));
        if ($this->chatIds === []) {
            throw new RuntimeException('пустой telegram chat_id');
        }
    }

    public static function fromConfig(?array $chatIds = null): ?self
    {
        if (! config('house.telegram_enabled')) {
            return null;
        }
        $token = trim((string) config('house.telegram_bot_token'));
        $ids = $chatIds ?? [];
        if ($token === '' || $ids === []) {
            Log::warning('Telegram: нет bot_token или chat_id — рассылка выключена');

            return null;
        }

        return new self($token, $ids);
    }

    public static function formatListing(array $listing): string
    {
        $title = $listing['title'] ?? 'Квартира';
        $bits = ['🏠 <b>Новая квартира</b>', '', '<b>'.self::esc($title).'</b>'];
        if (! empty($listing['district'])) {
            $bits[] = '📍 '.self::esc($listing['district']);
        }
        if (! empty($listing['address'])) {
            $bits[] = self::esc($listing['address']);
        }
        $bits[] = '💰 <b>'.self::esc(self::fmtPrice(
            $listing['price_som'] ?? null,
            $listing['price_usd'] ?? null,
            $listing['period'] ?? 'мес'
        )).'</b>';

        $meta = [];
        foreach (['ownership', 'series', 'condition', 'furniture'] as $key) {
            if (! empty($listing[$key])) {
                $meta[] = self::esc($listing[$key]);
            }
        }
        if (isset($listing['floor']) && $listing['floor'] !== null && $listing['floor'] !== '') {
            $fl = (string) $listing['floor'];
            if (isset($listing['floors']) && $listing['floors'] !== null && $listing['floors'] !== '') {
                $fl .= '/'.$listing['floors'];
            }
            $meta[] = 'этаж '.self::esc($fl);
        }
        if ($meta) {
            $bits[] = '🔑 '.implode(' · ', $meta);
        }
        if (! empty($listing['phone'])) {
            $bits[] = '📞 '.self::esc($listing['phone']);
        }

        $description = trim((string) ($listing['description'] ?? ''));
        if ($description !== '') {
            if (mb_strlen($description) > 700) {
                $description = mb_substr($description, 0, 700).'…';
            }
            $bits[] = '';
            $bits[] = self::esc($description);
        }
        if (! empty($listing['url'])) {
            $bits[] = '';
            $bits[] = '<a href="'.self::escAttr($listing['url']).'">Открыть на house.kg</a>';
        }

        $text = implode("\n", $bits);
        if (mb_strlen($text) > self::MESSAGE_LIMIT) {
            $text = mb_substr($text, 0, self::MESSAGE_LIMIT - 1).'…';
        }

        return $text;
    }

    public static function formatStartup(int $count, int $seeded): string
    {
        return "✅ Мониторинг house.kg запущен.\n"
            ."Сейчас в выдаче: <b>{$count}</b>.\n"
            ."В базу записано (без рассылки): <b>{$seeded}</b>.\n"
            .'Дальше присылаю только <b>новые</b> квартиры.';
    }

    public function sendText(string $text, bool $disablePreview = false, ?string $chatId = null): void
    {
        $targets = $chatId ? [$chatId] : $this->chatIds;
        $lastErr = null;
        $ok = 0;
        foreach ($targets as $cid) {
            try {
                $this->api('sendMessage', [
                    'chat_id' => $cid,
                    'text' => $text,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => $disablePreview ? 'true' : 'false',
                ]);
                $ok++;
            } catch (\Throwable $e) {
                $lastErr = $e;
                Log::error('telegram text '.$cid.': '.$e->getMessage());
            }
        }
        if ($ok === 0 && $lastErr) {
            throw $lastErr;
        }
    }

    public function sendListing(array $listing): void
    {
        $text = self::formatListing($listing);
        $photo = trim((string) ($listing['photo'] ?? ''));
        $lastErr = null;
        $ok = 0;
        foreach ($this->chatIds as $cid) {
            try {
                $this->sendOne($cid, $text, $photo);
                $ok++;
            } catch (\Throwable $e) {
                $lastErr = $e;
                Log::error('telegram listing '.($listing['id'] ?? '').' -> '.$cid.': '.$e->getMessage());
            }
        }
        if ($ok === 0 && $lastErr) {
            throw $lastErr;
        }
    }

    private function sendOne(string $chatId, string $text, string $photo): void
    {
        if (str_starts_with($photo, 'http')) {
            $caption = mb_strlen($text) <= self::CAPTION_LIMIT
                ? $text
                : mb_substr($text, 0, self::CAPTION_LIMIT - 1).'…';
            try {
                $this->api('sendPhoto', [
                    'chat_id' => $chatId,
                    'photo' => $photo,
                    'caption' => $caption,
                    'parse_mode' => 'HTML',
                ]);

                return;
            } catch (\Throwable $e) {
                Log::warning('фото не ушло, шлю текстом');
            }
        }
        $this->sendText($text, false, $chatId);
    }

    private function api(string $method, array $data): array
    {
        try {
            $response = Http::timeout((int) $this->timeoutSec)
                ->withOptions(['http_errors' => false])
                ->asForm()
                ->post($this->methodUrl($method), $data);
        } catch (\Throwable) {
            throw new RuntimeException("telegram {$method} failed: network error");
        }

        $body = $response->json();
        if (! is_array($body)) {
            $body = ['ok' => false, 'description' => 'bad response'];
        }
        if (! $response->successful() || empty($body['ok'])) {
            $desc = $body['description'] ?? 'request failed';
            throw new RuntimeException("telegram {$method} failed: {$desc}");
        }

        return $body;
    }

    private function methodUrl(string $method): string
    {
        return self::API.'/bot'.$this->token.'/'.$method;
    }

    private static function esc(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_NOQUOTES | ENT_HTML5, 'UTF-8');
    }

    private static function escAttr(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    private static function fmtPrice(mixed $som, mixed $usd, string $period): string
    {
        $parts = [];
        if ($som !== null && $som !== '') {
            $parts[] = is_numeric($som)
                ? number_format((int) $som, 0, '.', ' ').' сом'
                : (string) $som;
        }
        if ($usd !== null && $usd !== '') {
            $parts[] = '$'.$usd;
        }
        $text = $parts ? implode(' / ', $parts) : 'цена не указана';
        if ($period !== '') {
            $text .= '/'.$period;
        }

        return $text;
    }
}
