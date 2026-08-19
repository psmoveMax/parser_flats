<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class TelegramClient extends Model
{
    public $incrementing = false;

    protected $primaryKey = 'chat_id';

    protected $keyType = 'string';

    protected $fillable = [
        'chat_id',
        'name',
        'enabled',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
        ];
    }

    public static function addClient(string $chatId, string $name = ''): self
    {
        $chatId = trim($chatId);
        if ($chatId === '') {
            throw new InvalidArgumentException('пустой Telegram id');
        }
        $digits = ltrim($chatId, '-');
        if ($digits === '' || ! ctype_digit($digits)) {
            throw new InvalidArgumentException('Telegram id должен быть числом');
        }

        return static::query()->updateOrCreate(
            ['chat_id' => $chatId],
            [
                'name' => trim($name),
                'enabled' => true,
            ]
        );
    }
}
