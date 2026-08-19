<?php

namespace App\HouseKg;

class Filter
{
    public function isDaily(array $listing): bool
    {
        $period = mb_strtolower((string) ($listing['period'] ?? ''));
        $term = mb_strtolower((string) ($listing['rental_term'] ?? ''));
        if (in_array($period, ['сутки', 'час'], true)) {
            return true;
        }
        foreach (['посуточн', 'по час', 'час'] as $word) {
            if ($word !== '' && str_contains($term, $word)) {
                return true;
            }
        }

        return false;
    }

    public function districtMatches(array $listing, array $districts): bool
    {
        if ($districts === []) {
            return true;
        }
        $hay = mb_strtolower(($listing['district'] ?? '').' '.($listing['address'] ?? ''));
        foreach ($districts as $name) {
            if ($name !== '' && str_contains($hay, mb_strtolower((string) $name))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Сопоставляет число комнат с value house.kg (4-комн. = 5, 6+ = 7).
     */
    public function roomsAllowed(?int $listingRooms, ?array $roomValues): bool
    {
        if (! $roomValues) {
            return true;
        }
        if ($listingRooms === null) {
            return true;
        }
        $allowed = [];
        $sixPlus = false;
        foreach ($roomValues as $value) {
            $value = (string) $value;
            if ($value === '1') {
                $allowed[1] = true;
            } elseif ($value === '2') {
                $allowed[2] = true;
            } elseif ($value === '3') {
                $allowed[3] = true;
            } elseif ($value === '5') {
                $allowed[4] = true;
            } elseif ($value === '6') {
                $allowed[5] = true;
            } elseif ($value === '7') {
                $sixPlus = true;
            }
        }
        if (isset($allowed[$listingRooms])) {
            return true;
        }
        if ($sixPlus && $listingRooms >= 6) {
            return true;
        }
        if ($allowed !== [] || $sixPlus) {
            return false;
        }

        return true;
    }

    /**
     * @return array{0: bool, 1: string}
     */
    public function accept(array $listing, array $options = []): array
    {
        $minRooms = (int) ($options['min_rooms'] ?? 2);
        $maxPrice = (int) ($options['max_price_som'] ?? 50000);
        $minPrice = $options['min_price_som'] ?? null;
        $skipDaily = (bool) ($options['skip_daily'] ?? true);
        $districts = $options['districts'] ?? [];
        $roomValues = $options['room_values'] ?? null;
        $minArea = $options['min_area_m2'] ?? null;
        $maxArea = $options['max_area_m2'] ?? null;

        $rooms = $listing['rooms'] ?? null;
        $roomsI = ($rooms !== null && $rooms !== '') ? (int) $rooms : null;

        if ($roomValues) {
            if (! $this->roomsAllowed($roomsI, $roomValues)) {
                return [false, 'комнат '.$rooms.' не в фильтре'];
            }
        } elseif ($roomsI !== null && $roomsI < $minRooms) {
            return [false, "комнат {$rooms} < {$minRooms}"];
        }

        if ($skipDaily && $this->isDaily($listing)) {
            return [false, 'посуточно'];
        }

        $price = $listing['price_som'] ?? null;
        if ($price !== null && $price !== '') {
            $priceI = (int) $price;
            if ($minPrice !== null && $minPrice !== '' && $priceI < (int) $minPrice) {
                return [false, "цена {$priceI} < {$minPrice}"];
            }
            if ($priceI > $maxPrice) {
                return [false, "цена {$priceI} > {$maxPrice}"];
            }
        }

        $area = $listing['area_m2'] ?? null;
        if ($area !== null && $area !== '') {
            $areaF = is_numeric($area) ? (float) $area : null;
            if ($areaF !== null) {
                if ($minArea !== null && $minArea !== '' && $areaF < (float) $minArea) {
                    return [false, "площадь {$areaF} < {$minArea}"];
                }
                if ($maxArea !== null && $maxArea !== '' && $areaF > (float) $maxArea) {
                    return [false, "площадь {$areaF} > {$maxArea}"];
                }
            }
        }

        if ($districts && ! $this->districtMatches($listing, $districts)) {
            return [false, 'другой район'];
        }

        return [true, 'ok'];
    }
}
