<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Listing extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'first_seen_at',
        'last_seen_at',
        'notified_at',
        'title',
        'url',
        'price_som',
        'district',
        'address',
        'phone',
        'rooms',
        'area_m2',
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'notified_at' => 'datetime',
            'payload' => 'array',
            'price_som' => 'integer',
            'rooms' => 'integer',
            'area_m2' => 'float',
        ];
    }

    public static function upsertSeen(array $listing): void
    {
        $id = trim((string) ($listing['id'] ?? ''));
        if ($id === '') {
            return;
        }

        $now = now();
        $existing = static::query()->find($id);
        $price = $listing['price_som'] ?? null;
        $priceI = is_numeric($price) ? (int) $price : null;
        $rooms = $listing['rooms'] ?? null;
        $area = $listing['area_m2'] ?? null;

        $data = [
            'last_seen_at' => $now,
            'title' => $listing['title'] ?? '',
            'url' => $listing['url'] ?? '',
            'price_som' => $priceI,
            'district' => $listing['district'] ?? null,
            'address' => $listing['address'] ?? null,
            'phone' => $listing['phone'] ?? null,
            'rooms' => is_numeric($rooms) ? (int) $rooms : null,
            'area_m2' => is_numeric($area) ? $area : null,
            'payload' => $listing,
        ];

        if (! $existing) {
            $data['id'] = $id;
            $data['first_seen_at'] = $now;
            $data['notified_at'] = null;
            static::query()->create($data);

            return;
        }

        $existing->fill($data);
        $existing->save();
    }

    public static function markNotified(string $listingId): void
    {
        $id = trim($listingId);
        if ($id === '') {
            return;
        }
        static::query()
            ->where('id', $id)
            ->whereNull('notified_at')
            ->update(['notified_at' => now()]);
    }

    public static function notifiedIds(): array
    {
        return static::query()
            ->whereNotNull('notified_at')
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->all();
    }

    public static function unnotified(array $listings): array
    {
        $known = array_flip(static::notifiedIds());
        $out = [];
        $seen = [];
        foreach ($listings as $item) {
            $id = trim((string) ($item['id'] ?? ''));
            if ($id === '' || isset($seen[$id]) || isset($known[$id])) {
                continue;
            }
            $seen[$id] = true;
            $out[] = $item;
        }

        return $out;
    }

    public function viewData(): array
    {
        $item = $this->toArray();
        $payload = is_array($this->payload) ? $this->payload : [];
        foreach ([
            'district', 'address', 'phone', 'rooms', 'area_m2', 'floor', 'floors',
            'ownership', 'description', 'period', 'complex', 'series', 'condition',
            'furniture', 'rental_term', 'photo',
        ] as $key) {
            if (! isset($item[$key]) || $item[$key] === null || $item[$key] === '') {
                $item[$key] = $payload[$key] ?? '';
            }
        }
        foreach (['first_seen_at', 'last_seen_at', 'notified_at'] as $key) {
            if (isset($item[$key]) && $this->{$key}) {
                $item[$key] = $this->{$key}->timezone(config('app.timezone'))->format('Y-m-d H:i:s');
            }
        }

        return $item;
    }
}
