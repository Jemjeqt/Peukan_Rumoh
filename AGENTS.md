# Peukan Rumoh

## Konteks
- Laravel 13, PHP 8.3, MySQL. Repo private: github.com/Jemjeqt/Peukan_Rumoh
- Peran: Pembeli, Pedagang, Kurir. Admin sudah dihapus, diganti pemantauan otomatis (`app/Support/Pemantau.php`, `config/pemantauan.php`)
- Je pegang modul Pedagang. Fokus ke situ

## Tampilan
- Gaya "luwes": lengkung, foto bulat, tanpa kisi kartu kaku
- CSS hanya di `public/css/peukan.css`, tanpa build front-end
- Acuan: `docs/pedagang-modul/mockup/peukan-rumoh-luwes.html`
- Halaman Belanja memakai kisi 3x3, bukan seperti mockup
- Panel lengkung: isi dan tombol diberi jarak dari ujung lengkung, bentuknya jangan diubah
- Layar kosong memakai ikon, bukan foto

## Git
- Jangan commit langsung ke `main`. Alur: issue, branch, commit `jenis: perubahan`, pull request
- Jangan tambahkan co-author atau footer Codex di commit dan pull request
- Push hanya kalau Je minta
- `docs/`, `evidence/`, dan file ini tidak masuk repo

## Menjalankan dan menguji
- `php artisan serve`, MySQL dari Laragon
- `php artisan test` (53 test, SQLite di memori)
- Aturan otomatis: `php artisan schedule:work`

## Belum beres
- `tests/blackbox` (Selenium Pedagang) belum disesuaikan dengan tampilan baru
- Issue, label, milestone, project board, collaborator, dan perlindungan `main` belum dibuat
- Pembayaran masih simulasi
- Dokumen di `docs/` banyak yang masih menggambarkan tampilan lama dan Admin
