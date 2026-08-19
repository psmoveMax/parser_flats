<?php

namespace Tests\Feature;

use App\HouseKg\Catalog;
use App\HouseKg\Runtime;
use App\Models\District;
use App\Models\Listing;
use App\Models\TelegramClient;
use App\Support\BootstrapDefaults;
use App\Support\SearchSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_known_districts(): void
    {
        $knu = Catalog::get('171');
        $this->assertSame('КНУ', $knu['name'] ?? null);
        $this->assertSame('Филармония', Catalog::get('116')['name']);
        $this->assertSame('Академия Наук', Catalog::get('150')['name']);
        $this->assertEqualsWithDelta(42.88521, (float) $knu['lat'], 0.0002);
        $this->assertEqualsWithDelta(74.584036, (float) $knu['lng'], 0.0002);
        $this->assertSame('Первомайский район', $knu['parent_name']);

        foreach (Catalog::all() as $item) {
            $this->assertIsNumeric($item['lat'] ?? null, $item['name']);
            $this->assertIsNumeric($item['lng'] ?? null, $item['name']);
        }

        $cells = Catalog::cells();
        $this->assertSame('FeatureCollection', $cells['type'] ?? null);
        $this->assertCount(count(Catalog::all()), $cells['features']);
        $cellIds = array_map(fn ($f) => (string) ($f['properties']['child_id'] ?? ''), $cells['features']);
        $this->assertContains('171', $cellIds);
        $this->assertContains('36', Catalog::idsByParent('4'));
        $this->assertSame('Свердловский район', Catalog::parentName('4'));
    }

    public function test_apply_runtime_districts_and_clients(): void
    {
        app(BootstrapDefaults::class)->ensure();
        District::addFromCatalog('36');
        TelegramClient::addClient('111');
        TelegramClient::addClient('222', 'друг');

        $runtime = app(Runtime::class);
        $params = $runtime->houseParams();
        $child = explode(',', $params['child_district']);
        $this->assertContains('171', $child);
        $this->assertContains('36', $child);
        $this->assertContains('4', explode(',', $params['district']));
        $this->assertSame([], $runtime->filterOptions()['districts']);
        $this->assertContains('111', $runtime->chatIds());
        $this->assertContains('222', $runtime->chatIds());
        $this->assertSame('2,3,5,6,7', $params['rooms']);
        $this->assertSame(20000, (int) $params['price_from']);
        $this->assertSame(50000, (int) $params['price_to']);
        $this->assertArrayNotHasKey('square_from', $params);

        SearchSettings::save(25000, 40000, ['2', '5'], 40, 80);
        $params2 = $runtime->houseParams();
        $filter2 = $runtime->filterOptions();
        $this->assertSame('2,5', $params2['rooms']);
        $this->assertSame(25000, (int) $params2['price_from']);
        $this->assertSame(40, (int) $params2['square_from']);
        $this->assertSame(['2', '5'], $filter2['room_values']);
        $this->assertSame(40, $filter2['min_area_m2']);

        District::query()->where('child_id', '36')->delete();
        TelegramClient::query()->where('chat_id', '222')->delete();
        $this->assertFalse(District::query()->where('child_id', '36')->where('enabled', true)->exists());
    }

    public function test_search_settings_validation(): void
    {
        app(BootstrapDefaults::class)->ensure();
        try {
            SearchSettings::save(10, 5, ['2']);
            $this->fail('expected InvalidArgumentException');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('от', $e->getMessage());
        }
        try {
            SearchSettings::save(20000, 50000, []);
            $this->fail('expected InvalidArgumentException');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('комнат', $e->getMessage());
        }
        $saved = SearchSettings::save(22000, 48000, ['3', '5'], '', '');
        $this->assertNull($saved['square_from']);
        $this->assertStringContainsString('3-комн.', SearchSettings::format(SearchSettings::current()));
    }

    public function test_admin_pages(): void
    {
        $this->get('/')->assertRedirect('/login?next=%2F');
        $this->post('/login', ['password' => 'wrong'])->assertOk()->assertSee('Неверный пароль');
        $this->post('/login', ['password' => 'test-pass'])->assertRedirect('/');
        $this->get('/')->assertOk()->assertSee('Сервис');

        $this->get('/districts')->assertOk()->assertSee('КНУ')->assertSee('district-map')->assertSee('зоны');
        $this->post('/districts', ['action' => 'add', 'child_id' => '36'])
            ->assertRedirect();
        $this->get('/districts')->assertSee('Восток-5');

        $json = $this->post('/districts', ['action' => 'toggle', 'child_id' => '36'], [
            'Accept' => 'application/json',
            'X-Requested-With' => 'XMLHttpRequest',
        ]);
        $json->assertOk()->assertJsonPath('ok', true);
        $this->assertNotContains('36', $json->json('enabled_ids'));

        $this->post('/districts', ['action' => 'add_parent', 'parent_id' => '4'], [
            'Accept' => 'application/json',
            'X-Requested-With' => 'XMLHttpRequest',
        ])->assertOk()->assertJsonPath('ok', true);
        $this->assertTrue(District::query()->where('child_id', '36')->exists());
        $this->assertGreaterThan(50, District::query()->count());

        $this->post('/districts', ['action' => 'remove_parent', 'parent_id' => '4'])
            ->assertRedirect();
        $this->assertFalse(District::query()->where('child_id', '36')->exists());

        $this->post('/clients', ['action' => 'add', 'chat_id' => '999', 'name' => 'тест'])
            ->assertRedirect('/clients');
        $this->get('/clients')->assertSee('999');

        $this->get('/listings')->assertOk();
        $this->get('/filter')->assertOk()->assertSee('Фильтр поиска');
        $this->post('/filter', [
            'price_from' => '22000',
            'price_to' => '45000',
            'rooms' => ['2', '3'],
            'square_from' => '40',
            'square_to' => '90',
        ])->assertRedirect('/filter');
        $this->get('/filter')->assertSee('22000')->assertSee('40');

        Listing::upsertSeen([
            'id' => 'del-1',
            'title' => '2-комн. кв., 44 м2',
            'url' => 'https://www.house.kg/details/del-1',
            'price_som' => 30000,
            'rooms' => 2,
            'area_m2' => 44,
            'district' => 'КНУ',
        ]);
        $this->get('/listings')->assertSee('2-комн');
        $this->post('/listings/del-1/delete')->assertRedirect();
        $this->assertNull(Listing::query()->find('del-1'));
    }
}
