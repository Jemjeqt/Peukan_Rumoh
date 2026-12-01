<?php

namespace Tests\Feature\Pedagang;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GrafikBulananTest extends TestCase
{
    use DataUji, RefreshDatabase;

    public function test_b1_grafik_enam_bulan_berurutan_pada_tanggal_31(): void
    {
        $this->travelTo('2026-12-31 10:00:00');

        $months = array_column($this->dashboard($this->user('pedagang'))->viewData('monthlyRevenue'), 'month');

        $this->assertCount(6, array_unique($months));
        $this->assertSame(
            collect(range(7, 12))->map(fn($m) => now()->setDate(2026, $m, 1)->translatedFormat('M Y'))->all(),
            $months,
        );
    }
}
