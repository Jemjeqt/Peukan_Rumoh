<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiPedagangLaporanTest extends TestCase
{
    use RefreshDatabase;

    public function test_laporan_pdf_tetap_dibuat_untuk_pedagang_tanpa_produk(): void
    {
        $seller = User::factory()->create([
            'role' => 'pedagang',
            'is_approved' => true,
            'store_name' => 'Toko Segar Dua',
        ]);
        Sanctum::actingAs($seller);

        $response = $this->get('/api/pedagang/report/export')->assertOk();

        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString(
            'laporan_penjualan_toko_segar_dua_' . now()->format('Y-m') . '.pdf',
            $response->headers->get('content-disposition'),
        );
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_laporan_pdf_ditolak_untuk_pembeli(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'pembeli', 'is_approved' => true]));

        $this->getJson('/api/pedagang/report/export')->assertForbidden();
    }
}
