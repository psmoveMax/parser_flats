<?php

namespace App\HouseKg;

use App\Models\District;
use App\Models\TelegramClient;
use App\Support\BootstrapDefaults;
use App\Support\SearchSettings;

class Runtime
{
    public function __construct(private readonly BootstrapDefaults $bootstrap) {}

    public function houseParams(): array
    {
        $this->bootstrap->ensure();

        $params = [
            'region' => '1',
            'town' => '2',
            'time_created' => 'all',
            'currency' => '1',
            'is_owner' => '1',
        ];

        $districts = District::query()
            ->where('enabled', true)
            ->orderBy('parent_name')
            ->orderBy('name')
            ->get();

        if ($districts->isNotEmpty()) {
            $params['child_district'] = $districts->pluck('child_id')->implode(',');
            $parents = $districts->pluck('parent_id')
                ->map(fn ($id) => trim((string) $id))
                ->filter()
                ->unique()
                ->values();
            if ($parents->isNotEmpty()) {
                $params['district'] = $parents->implode(',');
            }
        }

        $settings = SearchSettings::current();
        $params['rooms'] = implode(',', $settings['rooms']);
        $params['price_from'] = (int) $settings['price_from'];
        $params['price_to'] = (int) $settings['price_to'];
        if ($settings['square_from'] !== null) {
            $params['square_from'] = (int) $settings['square_from'];
        }
        if ($settings['square_to'] !== null) {
            $params['square_to'] = (int) $settings['square_to'];
        }

        return $params;
    }

    public function filterOptions(): array
    {
        $this->bootstrap->ensure();
        $settings = SearchSettings::current();

        return [
            'min_rooms' => SearchSettings::minRooms($settings['rooms']),
            'max_price_som' => (int) $settings['price_to'],
            'min_price_som' => (int) $settings['price_from'],
            'skip_daily' => (bool) config('house.skip_daily'),
            // house.kg уже режет по child_district
            'districts' => [],
            'room_values' => $settings['rooms'],
            'min_area_m2' => $settings['square_from'],
            'max_area_m2' => $settings['square_to'],
        ];
    }

    public function chatIds(): array
    {
        return TelegramClient::query()
            ->where('enabled', true)
            ->orderBy('created_at')
            ->pluck('chat_id')
            ->map(fn ($id) => (string) $id)
            ->all();
    }

    public function previewUrl(): string
    {
        $client = Client::fromConfig();

        return $client->searchUrl((string) config('house.search_path'), $this->houseParams());
    }
}
