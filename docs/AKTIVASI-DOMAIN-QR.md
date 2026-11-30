# Checklist aktivasi QR pada domain resmi

**Status sekarang: menunggu domain resmi.** Biarkan `settings.verification_base_url` kosong. Jangan mengaktifkan domain contoh/lokal atau membagikan PDF sebagai versi final. QR adalah tautan verifikasi publik, **bukan TTE tersertifikasi**.

## 1. Siapkan deployment (pengelola server)

- [ ] Terima domain/base path resmi dan persetujuan pengelola; arahkan DNS ke server, pasang sertifikat HTTPS valid, dan arahkan document root ke direktori `public/` Laravel. Pastikan rewrite ke `public/index.php` bekerja, termasuk bila memakai subdirektori.
- [ ] Backup database dan berkas operasional; deploy kode dari repositori privat. Jangan menaruh `.env`, kredensial, dump database atau PDF peserta di Git.
- [ ] Gunakan PHP yang memenuhi `composer.json` (>=8.3 dalam rentang ^8.3), ekstensi aplikasi termasuk PDO driver database, GD, DOM/mbstring, serta dependensi dari lockfile: `composer install --no-dev --prefer-dist --optimize-autoloader`.
- [ ] Pada `.env` **server tujuan**, atur `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` ke base URL HTTPS resmi (termasuk base path jika ada), koneksi DB dan konfigurasi operasional yang benar. Pertahankan `APP_KEY` deployment yang sudah ada; jangan regenerasi sembarangan. Simpan rahasia hanya di server.
- [ ] Jalankan `php artisan config:clear`, `php artisan migrate:status`. Bila ada migrasi pending, setelah backup jalankan `php artisan migrate --force`, lalu periksa status lagi. **Jangan gunakan `migrate:fresh` atau seed data contoh.** Aktivasi QR sendiri tidak menambah migrasi; tabel `settings` dan kolom unik `certificates.access_token` sudah memiliki migrasi. Migrasi token lama melakukan backfill baris bernomor; pastikan semua sertifikat Terbit memiliki token, jangan menerbitkan ulang massal untuk memperbaikinya.
- [ ] Deploy aset hasil build dari lockfile (`npm ci --ignore-scripts`, `npm run build` pada mesin build), termasuk `public/build`, gambar blanko dan ikon lokal. Pastikan storage/cache dapat ditulis. Tidak ada perubahan aset/desain khusus untuk mengisi URL QR.
- [ ] Setelah konfigurasi final, `php artisan config:cache`, `php artisan view:clear`; reload proses aplikasi yang berjalan lama bila digunakan. Periksa `php artisan route:list --path=verifikasi -vv` dan aset HTTPS, tanpa mixed content. Bila ada reverse proxy, pastikan skema/host HTTPS diteruskan dengan benar.

## 2. Isi satu pengaturan QR (Admin/Petugas)

- [ ] Login → **Template sertifikat**, alamat **`/admin/template`** → bagian **URL dasar verifikasi QR**.
- [ ] Isi kolom **URL dasar aplikasi publik (tanpa /verifikasi/t)** dengan base URL HTTPS resmi, bukan URL satu sertifikat, bukan `/admin`, bukan `/public`. Sertakan subdirektori hanya jika aplikasi benar-benar dilayani di sana. Maksimal 200 karakter; tanpa kredensial, query atau fragmen. Slash penutup dinormalisasi otomatis.
- [ ] Klik **Simpan URL verifikasi** (endpoint `PUT /admin/template/verifikasi`), lalu reload dan pastikan nilai tersimpan. Pengaturan DB ini terpisah dari `APP_URL`; keduanya harus sesuai deployment. Tautan salin/WhatsApp memakai base verifikasi yang tersimpan, dan memakai `APP_URL` sebagai fallback ketika pengaturan kosong.

## 3. Uji sebelum distribusi

- [ ] Buka **`{base-resmi}/verifikasi/t/{access_token}`** untuk sertifikat Terbit dari browser privat tanpa login. Harus menampilkan sertifikat yang benar; route publik memakai pembatasan 30 request/menit, bukan middleware login.
- [ ] Uji token tidak dikenal, Draft dan Dicabut: halaman hasil tidak menemukan sertifikat. PDF publik untuk Draft/Dicabut tidak tersedia (404); PDF admin hanya untuk Draft/Terbit. Pencarian kode referensi manual dapat menampilkan status Dicabut, berbeda dari tautan token.
- [ ] Unduh ulang PDF sertifikat Terbit lewat admin dan publik; uji **Lihat PDF** (inline) dan **Unduh** (attachment). Pastikan QR ada hanya pada area yang disediakan di halaman 1, nama/jabatan di bawahnya, serta seluruh desain lain dan halaman 2 tetap sama. Bandingkan dengan PDF sebelum aktivasi; jangan mengubah snapshot peserta/nilai atau desain untuk pengujian.
- [ ] Scan QR **dari PDF yang benar-benar dihasilkan** dan hasil cetak menggunakan ponsel melalui **jaringan seluler publik**, bukan Wi-Fi/LAN server. Pastikan URL hasil scan adalah HTTPS resmi, data tepat, halaman dan PDF bisa dibuka tanpa login. Uji juga salin tautan/WhatsApp. Uji subdirektori bila digunakan.
- [ ] Distribusi final hanya setelah semua pemeriksaan lulus. Pengujian otomatis SQLite membuktikan perilaku aplikasi, bukan DNS, firewall, TLS, reverse proxy, ketersediaan server atau keterbacaan cetak di lapangan.

## 4. Dokumen lama dan rollback

- PDF admin/publik dibuat ulang saat diminta, bukan berkas final yang disimpan. Sertifikat **Terbit dengan token yang sudah ada tidak perlu diterbitkan ulang**: unduh kembali setelah konfigurasi untuk memperoleh QR baru. Nomor, status, token dan snapshot tidak perlu diubah. Ini bukan mekanisme untuk memodifikasi dokumen TTE yang sudah ditandatangani secara kriptografis.
- PDF yang **sudah diunduh/dikirim** dan QR **yang sudah dicetak bersifat statis**. Mengganti setting tidak mengubahnya; dokumen tanpa QR perlu diunduh/didistribusikan ulang jika QR diperlukan.
- Bila aktivasi gagal, kosongkan kolom yang sama dan simpan untuk meniadakan QR pada unduhan berikutnya; hentikan distribusi. Jangan menghapus token atau mereset DB. Pulihkan konfigurasi/deployment yang diketahui baik sesuai backup bila diperlukan.
- Jika domain berubah setelah distribusi, pertahankan kepemilikan, HTTPS dan routing domain lama (atau redirect aman dengan path `/verifikasi/t/{token}` tetap utuh). Bila tidak dapat dipertahankan, unduh/cetak ulang dan distribusikan pengganti; jangan menjanjikan QR lama otomatis berubah.
