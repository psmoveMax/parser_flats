<?php

namespace Tests\Feature;

use App\HouseKg\Pipeline;
use App\Models\Listing;
use App\Telegram\Notifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreTelegramTest extends TestCase
{
    use RefreshDatabase;

    private array $sample = [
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
        'phone' => '+996 555 00-00-00',
        'url' => 'https://www.house.kg/details/abc-1',
        'description' => 'Тестовая квартира <с тегами>',
    ];

    public function test_store_unnotified_then_skip(): void
    {
        $this->assertSame([$this->sample], Listing::unnotified([$this->sample]));
        Listing::upsertSeen($this->sample);
        $this->assertSame([$this->sample], Listing::unnotified([$this->sample]));
        Listing::markNotified('abc-1');
        $this->assertSame([], Listing::unnotified([$this->sample]));
    }

    public function test_notify_seed_does_not_send_listings(): void
    {
        $tg = \Mockery::mock(Notifier::class);
        $tg->shouldReceive('sendListing')->never();
        $tg->shouldReceive('sendText')->once();

        $stats = app(Pipeline::class)->notifyNew([$this->sample], $tg, true);
        $this->assertSame(1, $stats['seeded']);
        $this->assertSame(0, $stats['telegram_sent']);
        $this->assertSame([], Listing::unnotified([$this->sample]));
    }

    public function test_notify_sends_only_once(): void
    {
        $tg = \Mockery::mock(Notifier::class);
        $tg->shouldReceive('sendListing')->once();

        $pipeline = app(Pipeline::class);
        $stats = $pipeline->notifyNew([$this->sample], $tg, false);
        $this->assertSame(1, $stats['telegram_sent']);

        $stats2 = $pipeline->notifyNew([$this->sample], $tg, false);
        $this->assertSame(0, $stats2['telegram_new']);
        $this->assertSame(0, $stats2['telegram_sent']);
    }

    public function test_failed_send_retries(): void
    {
        $boom = \Mockery::mock(Notifier::class);
        $boom->shouldReceive('sendListing')->once()->andThrow(new \RuntimeException('network'));

        $pipeline = app(Pipeline::class);
        $stats = $pipeline->notifyNew([$this->sample], $boom, false);
        $this->assertSame(1, $stats['telegram_failed']);
        $this->assertCount(1, Listing::unnotified([$this->sample]));

        $tg = \Mockery::mock(Notifier::class);
        $tg->shouldReceive('sendListing')->once();
        $stats2 = $pipeline->notifyNew([$this->sample], $tg, false);
        $this->assertSame(1, $stats2['telegram_sent']);
    }

    public function test_message_escapes_html(): void
    {
        $text = Notifier::formatListing($this->sample);
        $this->assertStringContainsString('Новая квартира', $text);
        $this->assertStringContainsString('45 000 сом', $text);
        $this->assertStringContainsString('+996 555 00-00-00', $text);
        $this->assertStringContainsString('&lt;с тегами&gt;', $text);
        $this->assertStringContainsString($this->sample['url'], $text);
        $this->assertStringStartsWith('✅', Notifier::formatStartup(3, 3));
    }
}
