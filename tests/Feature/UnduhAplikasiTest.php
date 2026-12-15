<?php

namespace Tests\Feature;

use App\Http\Controllers\UnduhAplikasiController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class UnduhAplikasiTest extends TestCase
{
    use RefreshDatabase;

    private string $berkas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->berkas = UnduhAplikasiController::berkas();
        File::ensureDirectoryExists(dirname($this->berkas));
        if (File::exists($this->berkas)) {
            File::move($this->berkas, $this->berkas.'.simpan');
        }
    }

    protected function tearDown(): void
    {
        File::delete($this->berkas);
        if (File::exists($this->berkas.'.simpan')) {
            File::move($this->berkas.'.simpan', $this->berkas);
        }
        parent::tearDown();
    }

    public function test_tamu_melihat_section_dan_bisa_mengunduh_apk(): void
    {
        File::put($this->berkas, 'isi apk uji');

        $this->get('/')->assertOk()->assertSee('id="aplikasi"', false)->assertSee(route('apk.unduh'));
        $this->get(route('apk.unduh'))->assertOk()->assertDownload('peukan-rumoh.apk');
    }

    public function test_tanpa_berkas_section_tersembunyi_dan_unduhan_404(): void
    {
        $this->get('/')->assertOk()->assertDontSee('id="aplikasi"', false);
        $this->get(route('apk.unduh'))->assertNotFound();
    }
}
