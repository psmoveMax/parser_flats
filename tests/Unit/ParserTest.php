<?php

namespace Tests\Unit;

use App\HouseKg\Filter;
use App\HouseKg\Parser;
use Symfony\Component\DomCrawler\Crawler;
use Tests\TestCase;

class ParserTest extends TestCase
{
    private Parser $parser;

    private Filter $filter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->parser = new Parser;
        $this->filter = new Filter;
    }

    public function test_parse_title_fields(): void
    {
        $fields = $this->parser->parseTitleFields('2-комн. кв., 44 м2, 7 этаж из 10');
        $this->assertSame(2, $fields['rooms']);
        $this->assertSame(44.0, $fields['area_m2']);
        $this->assertSame(7, $fields['floor']);
        $this->assertSame(10, $fields['floors']);
        $this->assertSame(44.0, $this->parser->floatNum('44 м2'));
        $this->assertSame(60.0, $this->parser->floatNum('60 м2'));
    }

    public function test_parse_price_monthly(): void
    {
        $prices = $this->parser->parsePriceBlock('$ 571/мес. 50 000 сом/мес.');
        $this->assertSame(50000, $prices['price_som']);
        $this->assertSame(571, $prices['price_usd']);
        $this->assertSame('мес', $prices['period']);
    }

    public function test_parse_price_daily(): void
    {
        $prices = $this->parser->parsePriceBlock('$ 51/сутки 4 500 сом/сутки');
        $this->assertSame(4500, $prices['price_som']);
        $this->assertSame('сутки', $prices['period']);
    }

    public function test_parse_search_page_skips_daily_via_accept(): void
    {
        $html = file_get_contents(base_path('tests/fixtures/search_page.html'));
        $listings = $this->parser->parseSearchPage($html);
        $this->assertSame(1, $this->parser->lastPageNumber($html));
        $this->assertGreaterThanOrEqual(2, count($listings));

        $daily = collect($listings)->first(fn ($x) => ($x['period'] ?? '') === 'сутки');
        $monthly = collect($listings)->first(fn ($x) => ($x['period'] ?? '') === 'мес');

        [$okD, $reasonD] = $this->filter->accept($daily, ['skip_daily' => true, 'max_price_som' => 50000]);
        [$okM, $reasonM] = $this->filter->accept($monthly, ['skip_daily' => true, 'max_price_som' => 50000]);
        $this->assertFalse($okD);
        $this->assertSame('посуточно', $reasonD);
        $this->assertTrue($okM);
        $this->assertSame('ok', $reasonM);
        $this->assertSame('Академия Наук', $monthly['district']);
        $this->assertSame('КНУ', $daily['district']);
    }

    public function test_parse_monthly_card(): void
    {
        $html = file_get_contents(base_path('tests/fixtures/listing_monthly.html'));
        $card = (new Crawler($html))->filter('div.listing')->first();
        $item = $this->parser->parseListingCard($card);
        $this->assertSame('360769166e7e541c97717-83633266', $item['id']);
        $this->assertSame(2, $item['rooms']);
        $this->assertSame(44.0, $item['area_m2']);
        $this->assertSame(7, $item['floor']);
        $this->assertSame(10, $item['floors']);
        $this->assertSame(50000, $item['price_som']);
        $this->assertSame('Собственник', $item['ownership']);
        $this->assertStringContainsString('Академия', $item['district']);
        $this->assertStringEndsWith('/details/360769166e7e541c97717-83633266', $item['url']);
    }

    public function test_rooms_allowed_house_kg_values(): void
    {
        $this->assertTrue($this->filter->roomsAllowed(2, ['2', '3', '5']));
        $this->assertTrue($this->filter->roomsAllowed(4, ['5']));
        $this->assertFalse($this->filter->roomsAllowed(1, ['2', '3']));
        $this->assertTrue($this->filter->roomsAllowed(6, ['7']));
        $this->assertTrue($this->filter->roomsAllowed(8, ['7']));
        $this->assertFalse($this->filter->roomsAllowed(5, ['7']));
        $this->assertTrue($this->filter->roomsAllowed(null, ['2']));
        $this->assertTrue($this->filter->roomsAllowed(3, ['8']));
    }

    public function test_accept_listing_price_and_area(): void
    {
        [$ok, $reason] = $this->filter->accept(
            ['rooms' => 2, 'price_som' => 15000, 'period' => 'мес', 'area_m2' => 30],
            ['min_price_som' => 20000, 'max_price_som' => 50000]
        );
        $this->assertFalse($ok);
        $this->assertStringContainsString('15000', $reason);

        [$ok, $reason] = $this->filter->accept(
            ['rooms' => 2, 'price_som' => 30000, 'period' => 'мес', 'area_m2' => 28],
            ['min_area_m2' => 40, 'max_price_som' => 50000]
        );
        $this->assertFalse($ok);
        $this->assertStringContainsString('площадь', $reason);

        [$ok, $reason] = $this->filter->accept(
            ['rooms' => 2, 'price_som' => 30000, 'period' => 'мес', 'area_m2' => 90],
            ['max_area_m2' => 70, 'max_price_som' => 50000]
        );
        $this->assertFalse($ok);
        $this->assertStringContainsString('площадь', $reason);

        [$ok, $reason] = $this->filter->accept(
            ['rooms' => 1, 'price_som' => 25000, 'period' => 'мес', 'area_m2' => 44],
            ['room_values' => ['2', '3', '5'], 'max_price_som' => 50000]
        );
        $this->assertFalse($ok);
        $this->assertStringContainsString('комнат', $reason);

        [$ok, $reason] = $this->filter->accept(
            ['rooms' => 2, 'price_som' => 30000, 'period' => 'мес', 'area_m2' => 50],
            [
                'min_price_som' => 20000,
                'max_price_som' => 50000,
                'room_values' => ['2', '3'],
                'min_area_m2' => 40,
                'max_area_m2' => 80,
            ]
        );
        $this->assertTrue($ok);
        $this->assertSame('ok', $reason);
    }

    public function test_parse_details_phone_and_fields(): void
    {
        $html = file_get_contents(base_path('tests/fixtures/details.html'));
        $item = $this->parser->parseDetails($html);
        $this->assertStringContainsString('996 772', $item['phone']);
        $this->assertSame('на долгий срок', $item['rental_term']);
        $this->assertSame('элитка', $item['series']);
        $this->assertSame('евроремонт', $item['condition']);
        $this->assertStringContainsString('сентября', mb_strtolower($item['description']));
        $this->assertSame(50000, $item['price_som']);
    }
}
