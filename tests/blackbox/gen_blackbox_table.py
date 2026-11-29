import json
from pathlib import Path

data = json.loads(Path("tests/blackbox/artifacts/BB-results.json").read_text(encoding="utf-8"))
print(f"Total {data['total']} | Lulus {data['lulus']} | Gagal {data['gagal']} | {data['dijalankan_pada']}")
print()
print("| ID | Skenario UAT | Hasil yang Diharapkan | Status | Durasi (s) | Bukti |")
print("| --- | --- | --- | --- | --- | --- |")
slug = {
    "BB-01": "BB-01-login-berhasil",
    "BB-02": "BB-02-login-gagal",
    "BB-03": "BB-03-guard-tanpa-login",
    "BB-04": "BB-04-dashboard",
    "BB-05": "BB-05-daftar-produk",
    "BB-06": "BB-06-pencarian-produk",
    "BB-07": "BB-07-tambah-produk",
    "BB-08": "BB-08-validasi-produk",
    "BB-09": "BB-09-ubah-produk",
    "BB-10": "BB-10-detail-produk",
    "BB-11": "BB-11-daftar-pesanan",
    "BB-12": "BB-12-filter-pesanan",
    "BB-13": "BB-13-detail-pesanan",
    "BB-14": "BB-14-proses-pesanan",
    "BB-15": "BB-15-siap-diambil",
    "BB-16": "BB-16-akses-ditolak",
    "BB-17": "BB-17-daftar-return",
    "BB-18": "BB-18-setujui-return",
    "BB-19": "BB-19-tolak-return",
    "BB-20": "BB-20-ulasan",
    "BB-21": "BB-21-filter-ulasan",
    "BB-22": "BB-22-profil-toko",
    "BB-23": "BB-23-ekspor-pdf",
    "BB-24": "BB-24-logout",
    "BB-25": "BB-25-hapus-produk",
}
for k in data["kasus"]:
    bukti = f"[{slug[k['id']]}.png](../tests/blackbox/artifacts/{slug[k['id']]}.png)"
    print(f"| {k['id']} | {k['skenario']} | {k['harapan']} | {k['status']} | {k['durasi']} | {bukti} |")
