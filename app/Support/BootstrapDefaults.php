<?php

namespace App\Support;

use App\HouseKg\Catalog;
use App\Models\District;
use App\Models\SearchSetting;
use Illuminate\Support\Facades\Schema;

class BootstrapDefaults
{
    public function ensure(): void
    {
        if (! Schema::hasTable('districts')) {
            return;
        }

        if (District::query()->count() === 0) {
            foreach (config('house.default_districts') as $childId) {
                $info = Catalog::get((string) $childId);
                District::query()->create([
                    'child_id' => (string) $childId,
                    'name' => $info['name'] ?? (string) $childId,
                    'parent_id' => $info['parent_id'] ?? '',
                    'parent_name' => $info['parent_name'] ?? '',
                    'enabled' => true,
                ]);
            }
        }

        if (SearchSetting::query()->count() === 0) {
            SearchSettings::save(
                config('house.default_price_from'),
                config('house.default_price_to'),
                config('house.default_rooms'),
            );
        }
    }
}
