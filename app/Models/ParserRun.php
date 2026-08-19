<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ParserRun extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'started_at',
        'finished_at',
        'ok',
        'fetched',
        'accepted',
        'telegram_new',
        'telegram_sent',
        'telegram_failed',
        'error',
        'search_url',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'ok' => 'boolean',
        ];
    }

    public static function start(): self
    {
        return static::query()->create([
            'started_at' => now(),
            'ok' => null,
        ]);
    }

    public function finish(array $data): void
    {
        $this->fill([
            'finished_at' => now(),
            'ok' => (bool) ($data['ok'] ?? false),
            'fetched' => $data['fetched'] ?? 0,
            'accepted' => $data['accepted'] ?? 0,
            'telegram_new' => $data['telegram_new'] ?? 0,
            'telegram_sent' => $data['telegram_sent'] ?? 0,
            'telegram_failed' => $data['telegram_failed'] ?? 0,
            'error' => mb_substr((string) ($data['error'] ?? ''), 0, 2000),
            'search_url' => $data['search_url'] ?? '',
        ]);
        $this->save();
    }
}
