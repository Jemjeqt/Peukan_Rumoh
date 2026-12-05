<?php

namespace Tests\Feature\Pedagang;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfilApiTest extends TestCase
{
    use DataUji, RefreshDatabase;

    public function test_c7_profil_api_divalidasi_seperti_web(): void
    {
        $seller = $this->user('pedagang', ['store_name' => 'Toko']);
        Sanctum::actingAs($seller);

        $this->putJson('/api/user/profile', ['store_name' => '', 'store_description' => str_repeat('a', 1001)])
            ->assertJsonValidationErrors(['store_name', 'store_description']);
        $this->assertSame('Toko', $seller->fresh()->store_name);
    }
}
