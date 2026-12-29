<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Pembaruan sertifikat resmi (konten, tetap DEMO)

Data peserta diketik manual, termasuk NIS/NIM/NPM, tempat/tanggal lahir, sekolah/universitas, jurusan dan penempatan. Nomor resmi diketik saat penerbitan dan unik secara global (termasuk sertifikat dicabut); aplikasi tidak mengambil nomor otomatis. Nama/jabatan dan NIP penandatangan diisi saat penerbitan. Ini **DEMO / BUKAN TTE RESMI**, bukan integrasi tanda tangan elektronik resmi. Area QR sengaja kosong.

Penilaian baru memakai lima komponen Prestasi dan lima komponen Etos Kerja. Hanya angka diisi petugas; server menetapkan nama/kelompok, predikat, rata-rata kelompok dan nilai akhir. Angka input maksimal dua desimal; rata-rata masing-masing kelompok dibulatkan dua desimal (half-up), lalu nilai akhir adalah rata-rata kedua hasil tersebut, dibulatkan dua desimal. Predikat memakai ambang kontinu `<30`, `<51`, `<65`, `<80`, selebihnya Baik Sekali. Jadi 50,99 adalah Kurang; 51 adalah Cukup. Tabel indikator informatif tetap mencetak **31–64** sesuai dokumen rujukan yang disetujui, tetapi perhitungan Cukup dimulai **51**, bukan 31.

### Instalasi pembaruan untuk mitra

1. Cadangkan database dan `storage/app` secara privat; jangan commit `.env`, cadangan, unggahan atau data peserta. Simpan `APP_KEY` yang sudah digunakan.
2. Pastikan working tree bersih, lalu `git pull --ff-only origin main`.
3. Jalankan `composer install --no-dev --optimize-autoloader`, `npm ci`, `npm run build`.
4. Jalankan `php artisan migrate --force`, lalu `php artisan optimize:clear`. **Jangan** menjalankan `migrate:fresh`, reset database, atau seeder pada data mitra.
5. Migrasi `2026_11_24_000001_add_certificate_content_version` hanya menambahkan kolom versi, default 1 untuk arsip lama; tidak menulis ulang nomor, nilai, identitas atau tanda tangan lama. Draft baru versi 2. Draft lama beralih ke sepuluh komponen hanya saat nilai disimpan ulang; tinjau dan isi seluruh komponen. Arsip terbit lama tetap memakai lampiran/rubrik lama.
6. Periksa formulir peserta, simpan sepuluh nilai, ajukan/setujui, isi nomor unik dan pejabat secara manual, lalu unduh PDF dua halaman. Latar, ukuran A4 lanskap dan ruang tanda tangan asli dipertahankan.

Pengujian pengembang: `php artisan test --compact` (SQLite in-memory lewat phpunit.xml; tidak mengubah data mitra). Opsional `OFFICIAL_PDF_ARTIFACT=/path/fixture.pdf` untuk menyimpan hasil PDF fixture fiktif dari `OfficialContentTest`. Pemutakhiran database mitra harus dilakukan dengan cadangan dan perintah migrasi di atas, bukan menyalin database pengembang.

## Data contoh fiktif untuk demo (DummyDataSeeder)

Untuk setup demo/mitra dari nol (database kosong), jalankan:

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed --class=DummyDataSeeder
```

Catatan penting:

- Seeder hanya membuat **data contoh fiktif yang tampak nyata**: nama peserta dan pembimbing umum namun rekaan, NIM/NPM pola umum namun bukan nomor mahasiswa nyata, email pada domain institusi rekaan yang tidak terdaftar (tidak dapat dikirim/diterima), institusi setempat yang wajar, catatan magang yang masuk akal, serta pejabat penandatangan dan NIP rekaan. Tidak ada data pribadi orang nyata.
- **Tidak ada akun pengguna yang dibuat seeder.** `DatabaseSeeder` sengaja dikosongkan agar tidak ada kredensial bawaan; akun admin/petugas dibuat manual melalui `php artisan tinker` (lihat bagian setup di atas).
- Cakupan data: satu peserta aktif (belum selesai magang, tanpa sertifikat) dan lima sertifikat untuk setiap status alur persetujuan — `Draft`, `Diajukan`, `Disetujui`, `Terbit`, `Dicabut` — semuanya memakai versi konten template resmi saat ini (versi 2). Sertifikat terbit/cabut memakai nomor contoh pada format resmi (contoh `800.1.12.8/0157/DISKOMINFOTIK/XI/2026`), penandatangan dari nilai default pengaturan (nama pejabat rekaan; pengaturan yang sudah diisi pengguna tidak ditimpa), nilai evaluasi yang dihitung lewat logika rubrik resmi, serta token tautan berbagi yang dibuat acak saat seeding (bukan nilai tetap). Sertifikat dicabut memakai alasan pencabutan yang wajar.
- Seeder idempoten: dijalankan ulang, data contoh tidak digandakan. **Jangan** menjalankan seeder ini pada database mitra yang sudah berisi data nyata — untuk pembaruan data mitra, gunakan langkah migrasi pada bagian sebelumnya.
- File `database.sql` (dump contoh lama) telah dihapus dari repositori. Karena riwayat Git bersifat publik, file tersebut masih dapat ditemukan di commit lama; risiko paparan riwayat ini telah diketahui dan disetujui pemilik repositori.


## Login dua langkah dengan OTP (Admin/Petugas)

- Saat `OTP_ENABLED=true`, login Admin/Petugas berlangsung dua langkah di `/login`: langkah 1 email + kata sandi, lalu kode OTP 6 digit dikirim ke email dan dimasukkan pada halaman kedua. Sesi hanya menyimpan ID challenge, bukan kode.
- Kode berlaku 5 menit, maksimal 5 percobaan salah per kode (setelah itu challenge dinonaktifkan), kirim ulang hanya diizinkan setelah 60 detik, dan maksimal 5 challenge aktif per akun per jam. Kode disimpan sebagai hash, tidak pernah plaintext.
- Role di luar Admin/Petugas tidak menerima OTP dan tetap login satu langkah.
- Lupa kata sandi mandiri tersedia dari halaman login: minta kode OTP ke email, lalu atur kata sandi baru (minimal 12 karakter) pada `/lupa-password/reset`. Semua challenge pengguna dinonaktifkan setelah reset dan tindakan tercatat di audit log.
- Ketika `OTP_ENABLED=false` atau tidak diatur, login kembali satu langkah (perilaku lama) dan alur lupa kata sandi via OTP dinonaktifkan.
- Jika pengiriman email gagal, login tidak crash: pesan kegagalan ditampilkan dan error dicatat di log; challenge tidak dibuat.
- Perintah pengembangan `php artisan otp:last` menampilkan kode OTP terakhir hanya di lingkungan lokal (`APP_ENV=local` atau `APP_DEBUG=true`); di production ditolak.
- Variabel `.env`: `OTP_ENABLED` (`true`/`false`, default `false`). Akun Admin/Petugas tetap dibuat manual (tidak ada registrasi publik untuk fitur ini).


## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
