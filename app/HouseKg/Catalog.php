<?php

namespace App\HouseKg;

class Catalog
{
    private static ?array $items = null;

    public static function path(): string
    {
        return database_path('data/bishkek_districts.json');
    }

    public static function all(): array
    {
        if (self::$items === null) {
            $raw = file_get_contents(self::path());
            self::$items = json_decode($raw, true) ?: [];
        }

        return self::$items;
    }

    public static function forget(): void
    {
        self::$items = null;
    }

    public static function byChildId(): array
    {
        $out = [];
        foreach (self::all() as $item) {
            $out[(string) $item['child_id']] = $item;
        }

        return $out;
    }

    public static function get(string $childId): ?array
    {
        return self::byChildId()[trim($childId)] ?? null;
    }

    /**
     * @return list<array{0: string, 1: string, 2: list<array<string, string>>}>
     */
    public static function grouped(): array
    {
        $groups = [];
        $order = [];
        foreach (self::all() as $item) {
            $key = (string) $item['parent_id'];
            if (! isset($groups[$key])) {
                $groups[$key] = [];
                $order[] = [$key, $item['parent_name']];
            }
            $groups[$key][] = $item;
        }

        $out = [];
        foreach ($order as [$pid, $pname]) {
            $out[] = [$pid, $pname, $groups[$pid]];
        }

        return $out;
    }

    public static function search(string $query): array
    {
        $q = mb_strtolower(trim($query));
        if ($q === '') {
            return self::all();
        }

        return array_values(array_filter(self::all(), function (array $item) use ($q) {
            return str_contains(mb_strtolower($item['name']), $q)
                || str_contains(mb_strtolower($item['parent_name']), $q)
                || $q === (string) $item['child_id'];
        }));
    }
}
