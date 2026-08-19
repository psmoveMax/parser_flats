<?php

namespace App\HouseKg;

use Symfony\Component\DomCrawler\Crawler;

class Parser
{
    public const BASE_URL = 'https://www.house.kg';

    public const KNOWN_DISTRICTS = ['КНУ', 'Филармония', 'Академия наук', 'Академия Наук'];

    private const TITLE_RE = '/(?P<rooms>\d+)\s*[-–]?\s*комн[.,]?\s*(?:кв\.?)?(?:,\s*(?P<area>[\d.,]+)\s*м2)?(?:,\s*(?P<floor>\d+)\s*этаж(?:\s+из\s+(?P<floors>\d+))?)/iu';

    private const SOMS_RE = '/(\d{1,3}(?:[ \x{00A0}]\d{3})+|\d+)\s*сом(?:\s*\/\s*(мес\.?|сутки|час|день))?/iu';

    private const USD_RE = '/\$\s*(\d{1,3}(?:[ \x{00A0}]\d{3})+|\d+)\s*\/\s*(мес\.?|сутки|час|день)?/iu';

    private const PHONE_RE = '/\+996[\d\s\-()]{7,}/';

    public function parsePriceBlock(?string $text): array
    {
        $raw = str_replace("\u{00A0}", ' ', $text ?? '');
        $somM = [];
        $usdM = [];
        preg_match(self::SOMS_RE, $raw, $somM);
        preg_match(self::USD_RE, $raw, $usdM);

        $period = '';
        if (! empty($somM[2])) {
            $period = rtrim(mb_strtolower($somM[2]), '.');
        } elseif (! empty($usdM[2])) {
            $period = rtrim(mb_strtolower($usdM[2]), '.');
        }
        if ($period === 'день') {
            $period = 'сутки';
        }

        return [
            'price_som' => $this->digits($somM[1] ?? null),
            'price_usd' => $this->digits($usdM[1] ?? null),
            'period' => $period,
        ];
    }

    public function parseTitleFields(?string $title): array
    {
        if (! preg_match(self::TITLE_RE, $title ?? '', $m)) {
            return ['rooms' => null, 'area_m2' => null, 'floor' => null, 'floors' => null];
        }

        return [
            'rooms' => $this->digits($m['rooms'] ?? null),
            'area_m2' => $this->floatNum($m['area'] ?? null),
            'floor' => $this->digits($m['floor'] ?? null),
            'floors' => $this->digits($m['floors'] ?? null),
        ];
    }

    public function extractDistrict(?string $address): string
    {
        $parts = array_values(array_filter(array_map('trim', explode(',', $address ?? '')), fn ($p) => $p !== ''));
        if (count($parts) >= 2) {
            return $parts[1];
        }
        $hay = mb_strtolower($address ?? '');
        foreach (self::KNOWN_DISTRICTS as $name) {
            if (mb_strpos($hay, mb_strtolower($name)) !== false) {
                return $name;
            }
        }

        return '';
    }

    public function lastPageNumber(string $html): int
    {
        $crawler = new Crawler($html);
        $last = 1;
        $crawler->filter('.pagination a.page-link')->each(function (Crawler $a) use (&$last) {
            $page = $a->attr('data-page');
            $n = $this->digits($page !== null && $page !== '' ? $page : $a->text(''));
            if ($n !== null && $n > $last) {
                $last = $n;
            }
        });

        return $last;
    }

    public function listingIdFromHref(?string $href): string
    {
        $href = explode('?', $href ?? '')[0];
        $href = rtrim($href, '/');
        if (str_contains($href, '/details/')) {
            return (string) substr($href, strrpos($href, '/details/') + strlen('/details/'));
        }
        $slash = strrpos($href, '/');

        return $slash === false ? $href : substr($href, $slash + 1);
    }

    public function parseListingCard(Crawler $listing, string $baseUrl = self::BASE_URL): array
    {
        $hrefEl = $listing->filter('a[href*="/details/"]');
        $href = $hrefEl->count() ? (string) $hrefEl->attr('href') : $this->meta($listing, 'url');
        $href = trim($href);
        $url = $href !== '' ? $this->absoluteUrl($baseUrl, $href) : '';

        $title = $this->text($listing, '.title');
        $address = $this->text($listing, '.address') ?: $this->meta($listing, 'address');
        $complexName = $this->text($listing, '.title-addition');
        $ownership = $this->text($listing, '.ownership');
        $description = $this->text($listing, '.description');

        $priceEl = $listing->filter('.listing-prices-block');
        if ($priceEl->count() === 0) {
            $priceEl = $listing->filter('.right-side');
        }
        $prices = $this->parsePriceBlock($this->nodeText($priceEl));

        $perM2 = $listing->filter('.sep.addit');
        $perM2Prices = $perM2->count() ? $this->parsePriceBlock($this->nodeText($perM2)) : [];

        $fields = $this->parseTitleFields($title);
        $rooms = $this->digits($this->meta($listing, 'numberOfRooms')) ?? $fields['rooms'];
        $area = $this->floatNum($this->meta($listing, 'floorSize')) ?? $fields['area_m2'];

        $views = null;
        $favorites = null;
        $posted = '';
        $extra = $listing->filter('.additional-info .left-side');
        if ($extra->count()) {
            $direct = $extra->children('span');
            if ($direct->count()) {
                $posted = $this->nodeText($direct->eq(0));
            }
            $extra->filter('span')->each(function (Crawler $span) use (&$views, &$favorites) {
                $titleAttr = mb_strtolower((string) $span->attr('title'));
                $num = $this->digits($this->nodeText($span));
                if (str_contains($titleAttr, 'просмотр')) {
                    $views = $num;
                } elseif (str_contains($titleAttr, 'избранн')) {
                    $favorites = $num;
                }
            });
        }

        $photosEl = $listing->filter('.thumb-item-carousel');
        $photos = $photosEl->count() ? $this->digits($photosEl->attr('data-count')) : null;

        return [
            'id' => $this->listingIdFromHref($href),
            'title' => $title,
            'url' => $url,
            'address' => $address,
            'district' => $this->extractDistrict($address),
            'complex' => $complexName,
            'ownership' => $ownership,
            'description' => $description,
            'rooms' => $rooms,
            'area_m2' => $area,
            'floor' => $fields['floor'],
            'floors' => $fields['floors'],
            'price_som' => $prices['price_som'] ?? null,
            'price_usd' => $prices['price_usd'] ?? null,
            'period' => $prices['period'] ?? '',
            'price_m2_som' => $perM2Prices['price_som'] ?? null,
            'posted' => $posted,
            'views' => $views,
            'favorites' => $favorites,
            'photos' => $photos,
            'photo' => $this->meta($listing, 'photo'),
            'phone' => '',
            'rental_term' => '',
            'series' => '',
            'condition' => '',
            'furniture' => '',
            'building' => '',
            'upped' => '',
            'details' => [],
        ];
    }

    public function parseSearchPage(string $html, string $baseUrl = self::BASE_URL): array
    {
        $crawler = new Crawler($html);
        $listings = [];
        $crawler->filter('div.listing')->each(function (Crawler $card) use (&$listings, $baseUrl) {
            $item = $this->parseListingCard($card, $baseUrl);
            if (! empty($item['id'])) {
                $listings[] = $item;
            }
        });

        return $listings;
    }

    public function parseDetails(string $html, ?array $listing = null): array
    {
        $crawler = new Crawler($html);
        $item = $listing ?? [];

        $h1 = $this->text($crawler, 'h1');
        if ($h1 !== '') {
            $item['title'] = $h1;
            foreach ($this->parseTitleFields($h1) as $key => $value) {
                if ($value !== null) {
                    $item[$key] = $value;
                }
            }
        }

        $address = $this->text($crawler, '.details-header .address');
        if ($address !== '') {
            $item['address'] = $address;
            $item['district'] = $this->extractDistrict($address) ?: ($item['district'] ?? '');
        }

        $som = $this->text($crawler, '.prices-block .price-som');
        $usd = $this->text($crawler, '.prices-block .price-dollar');
        $prices = $this->parsePriceBlock(trim($usd.' '.$som));
        if (! empty($prices['price_som'])) {
            $item['price_som'] = $prices['price_som'];
        }
        if (! empty($prices['price_usd'])) {
            $item['price_usd'] = $prices['price_usd'];
        }
        if (! empty($prices['period'])) {
            $item['period'] = $prices['period'];
        }

        $details = [];
        $crawler->filter('.info-row')->each(function (Crawler $row) use (&$details) {
            $label = $this->text($row, '.label');
            $value = $this->text($row, '.info');
            if ($label !== '') {
                $details[$label] = $value;
            }
        });
        $item['details'] = $details;

        $mapping = [
            'Тип предложения' => 'ownership',
            'Период аренды' => 'rental_term',
            'Серия' => 'series',
            'Дом' => 'building',
            'Состояние' => 'condition',
            'Мебель' => 'furniture',
            'Этаж' => 'floor_raw',
        ];
        foreach ($mapping as $label => $key) {
            if (! empty($details[$label])) {
                $item[$key] = $details[$label];
            }
        }

        $floorRaw = $item['floor_raw'] ?? ($details['Этаж'] ?? '');
        if (preg_match('/(\d+)\s*этаж(?:\s+из\s+(\d+))?/iu', $floorRaw, $floorM)) {
            $item['floor'] = $this->digits($floorM[1]);
            if (! empty($floorM[2])) {
                $item['floors'] = $this->digits($floorM[2]);
            }
        }
        unset($item['floor_raw']);

        $area = $this->floatNum($details['Площадь'] ?? '');
        if ($area !== null) {
            $item['area_m2'] = $area;
        }

        $desc = $crawler->filter('.description');
        if ($desc->count()) {
            $desc->filter('.translate-description-link, .translate-description-link-original')->each(function (Crawler $junk) {
                $node = $junk->getNode(0);
                $node?->parentNode?->removeChild($node);
            });
            $htmlDesc = $desc->html('');
            $htmlDesc = preg_replace('/<\s*br\s*\/?>/i', "\n", $htmlDesc) ?? $htmlDesc;
            $htmlDesc = preg_replace('/<\/(p|h3|div|li)>/i', "\n", $htmlDesc) ?? $htmlDesc;
            $text = html_entity_decode(strip_tags($htmlDesc), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $text = preg_replace("/\n{3,}/", "\n\n", trim($text)) ?? $text;
            if (str_starts_with(mb_strtolower($text), 'описание от арендодателя')) {
                $parts = explode("\n", $text, 2);
                $text = trim($parts[1] ?? $text);
            }
            $item['description'] = $text;
        }

        $phoneEl = $crawler->filter('a.show-number .number');
        if ($phoneEl->count() === 0) {
            $phoneEl = $crawler->filter('.show-number .number');
        }
        $phone = $this->nodeText($phoneEl);
        if ($phone === '') {
            $block = $crawler->filter('.phone-fixable-block');
            if ($block->count() && preg_match_all(self::PHONE_RE, $block->html(''), $found) && $found[0]) {
                usort($found[0], fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
                $phone = $found[0][0];
            }
        }
        $item['phone'] = trim(preg_replace('/[ \x{00A0}]+/u', ' ', $phone) ?? $phone);

        $added = $this->text($crawler, '.added-span');
        $upped = $this->text($crawler, '.upped-span');
        if ($added !== '') {
            $item['posted'] = $added;
        }
        if ($upped !== '') {
            $item['upped'] = $upped;
        }
        $viewsEl = $crawler->filter('.view-count');
        if ($viewsEl->count()) {
            $item['views'] = $this->digits($this->nodeText($viewsEl));
        }

        return $item;
    }

    public function digits(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        $digits = preg_replace('/\D/', '', (string) $value);
        if ($digits === null || $digits === '') {
            return null;
        }

        return (int) $digits;
    }

    public function floatNum(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        $text = str_replace(["\u{00A0}", ','], [' ', '.'], (string) $value);
        if (! preg_match('/\d+(?:\.\d+)?/', $text, $m)) {
            return null;
        }

        return (float) $m[0];
    }

    private function meta(Crawler $listing, string $itemprop): string
    {
        $tag = $listing->filter('meta[itemprop="'.$itemprop.'"]');
        if ($tag->count() === 0) {
            return '';
        }

        return trim((string) $tag->attr('content'));
    }

    private function text(Crawler $root, string $selector): string
    {
        $node = $root->filter($selector);

        return $this->nodeText($node);
    }

    private function nodeText(Crawler $node): string
    {
        if ($node->count() === 0) {
            return '';
        }
        $raw = preg_replace('/\s+/u', ' ', trim($node->text(''))) ?? '';

        return trim($raw);
    }

    private function absoluteUrl(string $baseUrl, string $href): string
    {
        if (str_starts_with($href, 'http://') || str_starts_with($href, 'https://')) {
            return $href;
        }

        return rtrim($baseUrl, '/').'/'.ltrim($href, '/');
    }
}
