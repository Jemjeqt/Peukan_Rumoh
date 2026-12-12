<?php

namespace Tests\Feature\Pedagang;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KeteranganRefundTest extends TestCase
{
    use DataUji, RefreshDatabase;

    public function test_c4_layar_refund_menyebut_ongkir(): void
    {
        $seller = $this->user('pedagang');
        $return = $this->returnFor($this->order($this->product($seller)), ['type' => 'refund', 'status' => 'received']);

        $this->actingAs($seller)->get(route('pedagang.returns.show', $return))
            ->assertSeeInOrder(['Rp 15.000', 'Sudah termasuk ongkos kirim', 'Rp 5.000']);
    }
}
