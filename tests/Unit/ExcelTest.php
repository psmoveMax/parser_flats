<?php

namespace Tests\Unit;

use App\Excel\Workbook;
use Tests\TestCase;

class ExcelTest extends TestCase
{
    public function test_upsert_new_then_closed(): void
    {
        $path = sys_get_temp_dir().'/house-kg-'.uniqid().'.xlsx';
        $store = new Workbook($path, 'квартиры');
        $listing = [
            'id' => 'abc-1',
            'title' => '2-комн. кв., 44 м2',
            'rooms' => 2,
            'area_m2' => 44,
            'district' => 'КНУ',
            'address' => 'Бишкек, КНУ, Фрунзе',
            'price_som' => 45000,
            'price_usd' => 500,
            'period' => 'мес',
            'ownership' => 'Собственник',
            'url' => 'https://www.house.kg/details/abc-1',
            'description' => 'Тестовая квартира',
            'phone' => '+996 555 00-00-00',
        ];

        $stats = $store->upsert([$listing], false);
        $this->assertSame(1, $stats['new']);
        $this->assertSame(1, $stats['total_active']);

        $stats2 = $store->upsert([$listing], true);
        $this->assertSame(0, $stats2['new']);
        $this->assertSame(1, $stats2['updated']);

        $stats3 = $store->upsert([], true);
        $this->assertSame(1, $stats3['closed']);
        $rows = $store->loadRows();
        $this->assertSame('closed', $rows['abc-1']['status']);
        $this->assertSame('+996 555 00-00-00', $rows['abc-1']['phone']);

        @unlink($path);
    }
}
