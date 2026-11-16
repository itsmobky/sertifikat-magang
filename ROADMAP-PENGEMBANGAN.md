# Roadmap implementasi Sertika — status terverifikasi

Dokumen ini menggantikan klaim penyelesaian pada roadmap prototipe untuk aplikasi Laravel. Sumber prototipe di `C:/Users/offic/sertifikat-magang-prototype` tidak diubah. Checklist prototipe bukan bukti fitur backend selesai.

## Draft sertifikat demo (selesai)
Admin/Petugas dapat membuat, melihat preview HTML, dan mengedit draft dari peserta aktif. Draft berstatus `Draft`, diaudit, tidak tampil di publik, dan belum mencakup PDF/QR/TTE/persetujuan/penerbitan.

## Selesai dan diuji
- [x] Konversi tampilan pertama index.html ke layout Blade, CSS pertama (termasuk blok CSS publik), sidebar navy, aksen emas, font Segoe UI; tambahan CSS formulir v2. Tidak menyematkan SPA, data contoh, atau simulasi penerbitan.
- [x] Login/logout session nyata, CSRF, pembatasan percobaan login, akses admin melalui middleware auth.
- [x] Form lengkap peserta, tambah/baca/edit/hapus lunak, arsip/aktifkan, pencarian, filter, pagination, validasi tanggal/email/bidang.
- [x] Riwayat perubahan peserta dan audit database dalam transaksi; filter pengguna/tanggal/tindakan dan detail aktivitas.
- [x] Profil dan ubah kata sandi dengan pemeriksaan kata sandi lama, konfirmasi, minimal 12 karakter.
- [x] Model/database sertifikat, daftar/filter/detail, status pencabutan dan relasi pengganti, riwayat audit yang benar-benar tersedia.
- [x] Pencarian referensi publik dari database: hanya Terbit/Dicabut, data pribadi dibatasi, draft disembunyikan, tidak mengklaim verifikasi kriptografis.
- [x] Empty state, validasi form, halaman 403/404/419/429/500/503. Browser menguji 404; status lain tidak semuanya dipicu melalui browser.
- [x] Command bootstrap akun interaktif tanpa password bawaan: `php artisan sertika:create-officer`. Help diverifikasi; pembuatan akun permanen tidak dijalankan.
- [x] Migrasi additive pada MySQL aktif; tidak migrate:fresh atau reset data.

## Belum tersedia — sengaja dinonaktifkan
- [ ] SOP penyelesaian, bukti laporan, persetujuan kelengkapan, permintaan perbaikan resmi.
- [ ] Template resmi dan nomor sertifikat resmi.
- [ ] Generate/preview/unduh PDF final, QR pada PDF.
- [ ] Integrasi penyedia TTE, tanda tangan, verifikasi kriptografis, callback dan retry.
- [ ] Persetujuan, penerbitan, pencabutan dan penerbitan ulang resmi. UI menampilkan alasan/riwayat dan tombol disabled; tidak ada endpoint mutasi palsu.
- [ ] Role/granular authorization, reset password via email, deployment produksi dan security review menyeluruh.

## Bukti eksekusi
- RED: 6 tes implementasi awal gagal (4 assertion failures dan 2 model-not-found), setelah mengaktifkan pdo_sqlite untuk runner langsung.
- GREEN setelah format Pint: PHPUnit 14 tests passed, 80 assertions.
- `npm run build`: sukses Vite 8.3.5; warning opsional fontaine, bukan kegagalan.
- `php artisan view:cache`: sukses.
- Edge Playwright live `http://127.0.0.1:8082`: 12 kelompok pemeriksaan berhasil, zero JS errors; login MySQL nyata, CRUD/search/archive/delete peserta, profil/password, logout, akses tamu, 404, CSS/JS HTTP 200.
- Responsif publik/dashboard 1440, 768, 390 px; semua halaman admin utama 1440/390 px tanpa overflow dokumen, menu mobile diuji.
- Pencarian referensi terbit/dicabut/draft, detail sertifikat/history dan larangan hapus peserta bersertifikat diuji melalui HTTP feature tests SQLite. Belum diuji browser dengan sertifikat resmi karena tidak ada dokumen resmi dan tidak membuat sertifikat palsu di database aktif.
- Artefak: `storage/app/verification/browser-report.json`, screenshots `public-{1440,768,390}.png`, `admin-{1440,768,390}.png`.
- Akun browser dibuat dengan password acak, tidak ditampilkan, lalu dihapus bersama data uji, audit miliknya, dan session. Tidak membuat akun admin permanen.

## Menjalankan ulang
Dari root aplikasi, PHP yang digunakan: `C:/laragon/bin/php/php-8.5.12-Win32-vs17-x64/php.exe`.

```sh
"C:/laragon/bin/php/php-8.5.12-Win32-vs17-x64/php.exe" -d extension=pdo_sqlite vendor/phpunit/phpunit/phpunit
npm run build
"C:/laragon/bin/php/php-8.5.12-Win32-vs17-x64/php.exe" tests/browser-fixture.php
node tests/browser.cjs
"C:/laragon/bin/php/php-8.5.12-Win32-vs17-x64/php.exe" tests/browser-fixture.php cleanup
```
Jalankan cleanup meskipun browser gagal. Script browser bergantung pada Playwright lokal prototipe dan Edge msedge. Jangan jalankan fixture di produksi.
