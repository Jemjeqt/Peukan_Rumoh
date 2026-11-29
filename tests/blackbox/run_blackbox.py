"""Runner blackbox modul pedagang.

Contoh:
  python tests/blackbox/run_blackbox.py            # pakai database uji yang sudah ada
  python tests/blackbox/run_blackbox.py --reseed   # reset database uji lalu jalankan
"""

import argparse
import json
import os
import subprocess
import sys
import time
import unittest
from datetime import datetime
from pathlib import Path

HERE = Path(__file__).resolve().parent
ROOT = HERE.parents[1]
ARTIFACTS = HERE / "artifacts"
DB_PATH = ROOT / "database" / "testing.sqlite"

KASUS = {
    "test_01_login_pedagang_berhasil": ("BB-01", "Login dengan akun pedagang terverifikasi", "Masuk ke dashboard pedagang"),
    "test_02_login_password_salah_ditolak": ("BB-02", "Login dengan password salah", "Ditolak dan tetap di halaman login"),
    "test_03_area_pedagang_terkunci_tanpa_login": ("BB-03", "Buka /pedagang/dashboard tanpa sesi", "Dialihkan ke halaman login"),
    "test_04_dashboard_menampilkan_ringkasan": ("BB-04", "Buka dashboard pedagang", "Ringkasan pendapatan, pesanan, produk terlaris tampil"),
    "test_05_daftar_produk_hanya_milik_sendiri": ("BB-05", "Buka daftar produk", "Hanya produk milik pedagang yang login"),
    "test_06_pencarian_produk": ("BB-06", "Cari produk dengan kata kunci", "Hasil sesuai kata kunci"),
    "test_07_tambah_produk_baru": ("BB-07", "Tambah produk dengan data lengkap", "Produk tersimpan dan muncul di daftar"),
    "test_08_validasi_input_produk_kosong": ("BB-08", "Simpan form produk tanpa data", "Validasi server menolak dan menampilkan pesan"),
    "test_09_ubah_produk": ("BB-09", "Ubah harga produk", "Perubahan tersimpan"),
    "test_10_detail_produk_menampilkan_statistik": ("BB-10", "Buka detail produk", "Statistik terjual, pendapatan, rating tampil"),
    "test_11_daftar_pesanan_hanya_milik_sendiri": ("BB-11", "Buka daftar pesanan", "Hanya pesanan yang memuat produk sendiri"),
    "test_12_filter_pesanan_berdasarkan_status": ("BB-12", "Filter pesanan status Sudah Dibayar", "Hanya pesanan berstatus tersebut yang tampil"),
    "test_13_detail_pesanan": ("BB-13", "Buka detail pesanan", "Rincian item, alamat, dan status tampil"),
    "test_14_proses_pesanan": ("BB-14", "Klik Mulai Proses Pesanan pada order paid", "Status berubah menjadi Diproses"),
    "test_15_pesanan_siap_diambil_kurir": ("BB-15", "Pilih kurir lalu klik Siap Diambil Kurir", "Status berubah menjadi Siap Diambil Kurir"),
    "test_16_tolak_akses_pesanan_pedagang_lain": ("BB-16", "Buka detail pesanan milik pedagang lain", "Akses ditolak 403"),
    "test_17_daftar_return_dan_filter": ("BB-17", "Buka daftar return dan filter status", "Jumlah baris sesuai filter"),
    "test_18_setujui_return": ("BB-18", "Setujui return pending dengan kurir", "Status return menjadi Siap Diambil Kurir"),
    "test_19_tolak_return": ("BB-19", "Tolak return pending dengan alasan", "Status return menjadi Ditolak"),
    "test_20_ulasan_terisolasi_per_pedagang": ("BB-20", "Buka halaman ulasan", "Hanya ulasan produk sendiri yang tampil"),
    "test_21_filter_ulasan_rating": ("BB-21", "Filter ulasan bintang 3", "Hanya ulasan bintang 3 yang tampil"),
    "test_22_ubah_profil_toko": ("BB-22", "Ubah nama toko pada profil", "Nama toko tersimpan"),
    "test_23_ekspor_laporan_pdf": ("BB-23", "Unduh laporan penjualan PDF", "Berkas PDF terbentuk"),
    "test_24_logout": ("BB-24", "Klik tombol keluar", "Sesi berakhir dan area pedagang terkunci"),
    "test_25_hapus_produk": ("BB-25", "Klik Hapus pada produk lalu konfirmasi", "Produk terhapus dari daftar dan basis data"),
}


class CollectingResult(unittest.TextTestResult):
    def __init__(self, *args, **kwargs):
        super().__init__(*args, **kwargs)
        self.records = {}
        self._started = {}

    def startTest(self, test):
        self._started[test.id()] = time.time()
        super().startTest(test)

    def _record(self, test, status, message=""):
        nama = test.id().split(".")[-1]
        kasus = KASUS.get(nama, ("-", nama, ""))
        self.records[nama] = {
            "id": kasus[0],
            "skenario": kasus[1],
            "harapan": kasus[2],
            "status": status,
            "durasi": round(time.time() - self._started.get(test.id(), time.time()), 2),
            "pesan": message.strip().splitlines()[0] if message.strip() else "",
        }

    def addSuccess(self, test):
        super().addSuccess(test)
        self._record(test, "Lulus")

    def addFailure(self, test, err):
        super().addFailure(test, err)
        self._record(test, "Gagal", self._exc_info_to_string(err, test))

    def addError(self, test, err):
        super().addError(test, err)
        self._record(test, "Error", self._exc_info_to_string(err, test))

    def addSkip(self, test, reason):
        super().addSkip(test, reason)
        self._record(test, "Dilewati", reason)


def reseed():
    env = dict(os.environ, DB_CONNECTION="sqlite", DB_DATABASE=str(DB_PATH))
    if not DB_PATH.exists():
        DB_PATH.touch()
    for perintah in (
        ["php", "artisan", "migrate:fresh", "--seed", "--force"],
        ["php", "artisan", "db:seed", "--class=UatPedagangSeeder", "--force"],
    ):
        hasil = subprocess.run(
            perintah, cwd=ROOT, env=env, capture_output=True, text=True,
            encoding="utf-8", errors="replace",
        )
        if hasil.returncode != 0:
            print(hasil.stdout)
            print(hasil.stderr)
            raise SystemExit(f"Gagal menyiapkan database uji: {' '.join(perintah)}")


def main():
    for stream in (sys.stdout, sys.stderr):
        if hasattr(stream, "reconfigure"):
            stream.reconfigure(encoding="utf-8", errors="replace")

    parser = argparse.ArgumentParser()
    parser.add_argument("--reseed", action="store_true", help="Reset dan isi ulang database uji")
    args = parser.parse_args()

    if args.reseed:
        reseed()

    ARTIFACTS.mkdir(parents=True, exist_ok=True)
    os.environ.setdefault("UAT_DB", str(DB_PATH))

    loader = unittest.TestLoader()
    suite = loader.discover(str(HERE), pattern="test_*.py", top_level_dir=str(HERE))
    runner = unittest.TextTestRunner(verbosity=2, resultclass=CollectingResult, stream=sys.stdout)
    mulai = datetime.now()
    hasil = runner.run(suite)

    urut = sorted(hasil.records.items(), key=lambda item: item[1]["id"])
    lulus = sum(1 for _, r in urut if r["status"] == "Lulus")
    ringkasan = {
        "dijalankan_pada": mulai.strftime("%Y-%m-%d %H:%M:%S"),
        "total": len(urut),
        "lulus": lulus,
        "gagal": len(urut) - lulus,
        "kasus": [r for _, r in urut],
    }

    keluaran = ARTIFACTS / "BB-results.json"
    keluaran.write_text(json.dumps(ringkasan, indent=2, ensure_ascii=False), encoding="utf-8")

    print()
    print(f"Ringkasan: {lulus}/{len(urut)} kasus lulus")
    print(f"Hasil JSON: {keluaran}")
    return 0 if lulus == len(urut) else 1


if __name__ == "__main__":
    sys.exit(main())
