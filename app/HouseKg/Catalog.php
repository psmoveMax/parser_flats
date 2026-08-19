<?php

namespace App\HouseKg;

class Catalog
{
    private static ?array $items = null;

    private static ?array $cells = null;

    public static function path(): string
    {
        return database_path('data/bishkek_districts.json');
    }

    public static function cellsPath(): string
    {
        return database_path('data/bishkek_district_cells.json');
    }

    public static function all(): array
    {
        if (self::$items === null) {
            $raw = file_get_contents(self::path());
            self::$items = json_decode($raw, true) ?: [];
        }

        return self::$items;
    }

    /**
     * @return array{type: string, features: list<array<string, mixed>>}
     */
    public static function cells(): array
    {
        if (self::$cells === null) {
            $raw = is_file(self::cellsPath()) ? file_get_contents(self::cellsPath()) : false;
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            self::$cells = is_array($decoded) ? $decoded : ['type' => 'FeatureCollection', 'features' => []];
        }

        return self::$cells;
    }

    public static function forget(): void
    {
        self::$items = null;
        self::$cells = null;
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
     * @return list<string>
     */
    public static function idsByParent(string $parentId): array
    {
        $parentId = trim($parentId);
        $ids = [];
        foreach (self::all() as $item) {
            if ((string) $item['parent_id'] === $parentId) {
                $ids[] = (string) $item['child_id'];
            }
        }

        return $ids;
    }

    public static function parentName(string $parentId): string
    {
        foreach (self::all() as $item) {
            if ((string) $item['parent_id'] === trim($parentId)) {
                return (string) $item['parent_name'];
            }
        }

        return '';
    }

    /**
     * @return list<array{0: string, 1: string, 2: list<array<string, mixed>>}>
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
