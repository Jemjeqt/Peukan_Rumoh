<?php

namespace App\Http\Controllers;

use Illuminate\Support\Number;

class UnduhAplikasiController extends Controller
{
    public static function berkas(): string
    {
        return storage_path('app/apk/peukan-rumoh.apk');
    }

    public static function tersedia(): bool
    {
        return is_file(self::berkas());
    }

    public static function ukuran(): string
    {
        return Number::fileSize(filesize(self::berkas()), precision: 0);
    }

    public function __invoke()
    {
        abort_unless(self::tersedia(), 404);

        return response()->download(self::berkas(), 'peukan-rumoh.apk', [
            'Content-Type' => 'application/vnd.android.package-archive',
        ]);
    }
}
