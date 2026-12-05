<?php

namespace Tests\Feature\Pedagang;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProdukDitahanTest extends TestCase
{
    use DataUji, RefreshDatabase;

    public function test_b4_produk_ditahan_tetap_nonaktif_jika_tidak_dicentang(): void
    {
        $seller = $this->user('pedagang');
        $product = $this->product($seller, ['is_active' => false, 'rejection_reason' => 'foto belum ada']);

        $this->actingAs($seller)->put(route('pedagang.products.update', $product), $this->productForm($product, ['is_active' => 0]));
        $this->assertFalse((bool) $product->fresh()->is_active);
        $this->assertNull($product->fresh()->rejection_reason);

        $product->refresh()->update(['rejection_reason' => 'foto belum ada']);
        $form = $this->get(route('pedagang.products.edit', $product))->getContent();
        $this->assertMatchesRegularExpression('/name="is_active" value="1"\s+checked/', $form);
        $this->put(route('pedagang.products.update', $product), $this->productForm($product, ['is_active' => 1]));
        $this->assertTrue((bool) $product->fresh()->is_active);
    }
}
