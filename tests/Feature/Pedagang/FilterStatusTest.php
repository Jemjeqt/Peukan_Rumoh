<?php

namespace Tests\Feature\Pedagang;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilterStatusTest extends TestCase
{
    use DataUji, RefreshDatabase;

    public function test_c2_filter_memuat_semua_status(): void
    {
        $page = $this->actingAs($this->user('pedagang'))->get(route('pedagang.orders.index'));
        foreach (['delivered', 'cancelled'] as $status) {
            $page->assertSee("value=\"$status\"", false);
        }

        $page = $this->get(route('pedagang.returns.index'));
        foreach (['delivering', 'replacement_shipping', 'replacement_delivered', 'refund_sent'] as $status) {
            $page->assertSee("value=\"$status\"", false);
        }
    }
}
