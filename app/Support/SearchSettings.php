<?php

namespace App\Support;

use App\Models\SearchSetting;
use InvalidArgumentException;

class SearchSettings
{
    public const ROOM_OPTIONS = [
        ['1', '1-комн.'],
        ['2', '2-комн.'],
        ['3', '3-комн.'],
        ['5', '4-комн.'],
        ['6', '5-комн.'],
        ['7', '6 и более'],
        ['8', 'своб. планировка'],
    ];

    public static function validRoomValues(): array
    {
        return array_column(self::ROOM_OPTIONS, 0);
    }

    public static function parseRooms(mixed $value): array
    {
        if (is_array($value)) {
            $raw = array_map(fn ($x) => trim((string) $x), $value);
        } else {
            $raw = array_map('trim', explode(',', (string) ($value ?? '')));
        }
        $valid = array_flip(self::validRoomValues());
        $out = [];
        foreach ($raw as $item) {
            if ($item !== '' && isset($valid[$item]) && ! in_array($item, $out, true)) {
                $out[] = $item;
            }
        }

        return $out;
    }

    public static function current(): array
    {
        $raw = SearchSetting::query()->pluck('value', 'key')->all();

        return self::normalize($raw);
    }

    public static function normalize(array $raw): array
    {
        $defaults = config('house.default_rooms');
        $rooms = self::parseRooms($raw['rooms'] ?? implode(',', $defaults));
        if ($rooms === []) {
            $rooms = $defaults;
        }
        $priceFrom = self::optInt($raw['price_from'] ?? null) ?? (int) config('house.default_price_from');
        $priceTo = self::optInt($raw['price_to'] ?? null) ?? (int) config('house.default_price_to');

        return [
            'price_from' => $priceFrom,
            'price_to' => $priceTo,
            'rooms' => $rooms,
            'square_from' => self::optInt($raw['square_from'] ?? null),
            'square_to' => self::optInt($raw['square_to'] ?? null),
            'updated_at' => (string) ($raw['updated_at'] ?? ''),
        ];
    }

    public static function save(mixed $priceFrom, mixed $priceTo, mixed $rooms, mixed $squareFrom = null, mixed $squareTo = null): array
    {
        $from = self::reqInt($priceFrom, 'цену от');
        $to = self::reqInt($priceTo, 'цену до');
        if ($from < 0 || $to < 0) {
            throw new InvalidArgumentException('цена не может быть отрицательной');
        }
        if ($from > $to) {
            throw new InvalidArgumentException('цена «от» больше цены «до»');
        }
        $roomValues = self::parseRooms($rooms);
        if ($roomValues === []) {
            throw new InvalidArgumentException('выберите хотя бы одно количество комнат');
        }
        $areaFrom = self::optInt($squareFrom);
        $areaTo = self::optInt($squareTo);
        if ($areaFrom !== null && $areaFrom < 0) {
            throw new InvalidArgumentException('площадь не может быть отрицательной');
        }
        if ($areaTo !== null && $areaTo < 0) {
            throw new InvalidArgumentException('площадь не может быть отрицательной');
        }
        if ($areaFrom !== null && $areaTo !== null && $areaFrom > $areaTo) {
            throw new InvalidArgumentException('площадь «от» больше площади «до»');
        }

        $payload = [
            'price_from' => (string) $from,
            'price_to' => (string) $to,
            'rooms' => implode(',', $roomValues),
            'square_from' => $areaFrom === null ? '' : (string) $areaFrom,
            'square_to' => $areaTo === null ? '' : (string) $areaTo,
            'updated_at' => now()->format('Y-m-d H:i:s'),
        ];
        foreach ($payload as $key => $value) {
            SearchSetting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }

        return self::current();
    }

    public static function format(array $settings): string
    {
        $labels = [];
        foreach (self::ROOM_OPTIONS as [$value, $label]) {
            $labels[$value] = $label;
        }
        $rooms = implode(', ', array_map(fn ($v) => $labels[$v] ?? $v, $settings['rooms'] ?? []));
        $priceFrom = number_format((int) ($settings['price_from'] ?? 0), 0, '.', ' ');
        $priceTo = number_format((int) ($settings['price_to'] ?? 0), 0, '.', ' ');
        $lo = $settings['square_from'] ?? null;
        $hi = $settings['square_to'] ?? null;
        if ($lo === null && $hi === null) {
            $area = 'площадь любая';
        } else {
            $left = $lo === null ? '…' : $lo;
            $right = $hi === null ? '…' : $hi;
            $area = "{$left}–{$right} м²";
        }

        return "{$priceFrom}–{$priceTo} сом · {$rooms} · {$area}";
    }

    public static function minRooms(array $roomValues): int
    {
        $mapping = ['1' => 1, '2' => 2, '3' => 3, '5' => 4, '6' => 5, '7' => 6];
        $counts = [];
        foreach ($roomValues as $v) {
            if (isset($mapping[$v])) {
                $counts[] = $mapping[$v];
            }
        }

        return $counts ? min($counts) : 1;
    }

    private static function optInt(mixed $value): ?int
    {
        if ($value === null) {
            return null;
        }
        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }
        if (! is_numeric($text)) {
            return null;
        }

        return (int) $text;
    }

    private static function reqInt(mixed $value, string $field): int
    {
        $parsed = self::optInt($value);
        if ($parsed === null) {
            throw new InvalidArgumentException("укажите {$field}");
        }

        return $parsed;
    }
}
