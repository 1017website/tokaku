# Notifikasi Tokaku di cPanel

Implementasi mencakup request trial ke admin (email/WA), tanda terima pendaftaran ke pemilik (email), persetujuan/penolakan trial ke pemilik (email/WA), pengingat H-3/H-1 ke pemilik (email/WA), bukti pembayaran ke admin (email/WA), dan keputusan pembayaran ke pemilik (email/WA).

## Laravel di shared hosting Biznet

Di cPanel, gunakan **Cron Jobs** untuk Laravel dan **Setup Node.js App** untuk gateway. Proses Laravel selesai setiap kali cron dijalankan. Tidak diperlukan akses root, Supervisor, PM2, atau worker permanen.

Jeda cron notifikasi selama pembaruan. Dari direktori aplikasi, tinjau `php artisan migrate:status` lalu jalankan `php artisan migrate --force` setelah memastikan migrasi yang tertunda siap diterapkan. Instalasi lama juga membutuhkan migrasi `2026_12_29_000001` untuk memeriksa ulang pengingat. Jika Terminal tidak tersedia, jalankan perintah lewat proses deployment cPanel atau jadwalkan sekali di Cron Jobs dengan path absolut dan hapus setelah berhasil. Jangan membuat rute web untuk menjalankan Artisan.

Contoh pengaturan awal di `.env` server. Aktifkan kanal setelah pengujian.

```dotenv
TOKAKU_NOTIFICATIONS_ENABLED=false
TOKAKU_NOTIFY_ADMIN_EMAIL=admin@example.com
TOKAKU_NOTIFY_ADMIN_PHONE=6281234567890
TOKAKU_WHATSAPP_ENABLED=false
TOKAKU_WHATSAPP_URL=https://wa.example.com
TOKAKU_WHATSAPP_TOKEN=GANTI_DENGAN_TOKEN_ACAK_MINIMAL_32_KARAKTER
MAIL_MAILER=smtp
MAIL_HOST=mail.example.com
MAIL_PORT=465
MAIL_SCHEME=smtps
MAIL_USERNAME=notifikasi@example.com
MAIL_PASSWORD=ISI_PASSWORD_EMAIL
MAIL_FROM_ADDRESS=notifikasi@example.com
MAIL_FROM_NAME=Tokaku
```

Gunakan pengaturan SMTP yang diberikan penyedia hosting; port 587 umumnya menggunakan `MAIL_SCHEME=smtp` dengan STARTTLS. Jalankan `php artisan config:cache` setelah perubahan. Pastikan APP_URL berisi URL HTTPS aplikasi. Gunakan CACHE_STORE=file atau database dengan tabel cache tersedia, agar kunci pengiriman dibagi antarproses.

Di **Cron Jobs**, pilih interval satu menit jika diizinkan oleh paket hosting. Bila ada batas interval, gunakan interval terpendek yang diizinkan. Masukkan hanya perintah berikut di kolom **Command**. Sesuaikan lokasi PHP CLI dan folder Laravel dengan akun hosting. Mulai dengan lima pesan per proses untuk membatasi durasi saat koneksi lambat.

```sh
/usr/local/bin/php /home/USER/tokaku/artisan notifications:send --limit=5 >> /home/USER/tokaku/storage/logs/notifications-cron.log 2>&1
```

Tidak perlu menjalankan queue worker permanen. Satu proses mengirim maksimal 20 pesan, menggunakan kunci 10 menit untuk mencegah cron bersamaan. Pengingat dihitung berdasarkan tanggal dalam timezone aplikasi. Pengingat yang tanggalnya terlewat ketika cron mati tidak dikirim retroaktif.

## Gateway Baileys

1. Buat subdomain khusus dengan HTTPS, misalnya wa.example.com.
2. Upload isi folder `gateway` ke `/home/USER/tokaku-wa` di luar public_html. Jangan upload node_modules Windows.
3. Di **Setup Node.js App**, pilih Node.js 22 atau lebih baru yang tersedia dan kompatibel dengan dependensi, mode Production, root `tokaku-wa`, URL subdomain dan startup `app.cjs`.
4. Tambahkan environment `GATEWAY_TOKEN` dengan token acak minimal 32 karakter yang sama dengan Laravel. Buat token menggunakan `php -r "echo bin2hex(random_bytes(32));"`. Jangan menaruh token pada URL.
5. Set `GATEWAY_DATA_DIR=/home/USER/tokaku-wa-data`. Folder ini menyimpan sesi WA dan tanda terima pengiriman. Jangan letakkan di web root atau commit ke Git.
6. Instal dependensi melalui tombol instalasi npm di panel jika tersedia, atau jalankan `npm ci --omit=dev` di environment Node cPanel. Restart aplikasi melalui panel.
7. Konfirmasikan ke Biznet bahwa paket mengizinkan WebSocket keluar dan satu proses aplikasi untuk satu sesi WA. Periksa batas idle sebelum mengaktifkan WA.
8. Buka **Super Admin → Notifikasi** di `/superadmin/notifikasi`. Saat muncul **Perlu dipindai**, klik **Tampilkan QR** lalu pindai melalui WhatsApp → Perangkat tertaut → Tautkan perangkat. QR diperbarui otomatis, disembunyikan saat pindah tab, dan ditutup setelah dua menit atau saat terhubung.

Laravel menyimpan token di sisi server dan menggunakannya untuk GET `/status`, GET dan POST `/pairing` serta POST `/send`. Gateway membuat matriks QR secara lokal. Endpoint lama GET `/qr` tetap tersedia untuk `pair.cjs`. Jangan membagikan kode QR atau file sesi.

Jika sesi berakhir (`logged_out`), klik **Tautkan ulang**. Gateway memindahkan sesi yang dicabut ke folder privat `revoked-*` di direktori data sebelum membuka sesi baru. Restart biasa memakai sesi tersimpan. Untuk memperbarui gateway 7.3.1 yang sudah berjalan, salin hanya `gateway/app.cjs` ke root aplikasi Node.js di cPanel lalu restart. Memperbarui repo Laravel saja tidak memperbarui aplikasi Node.js yang berada di direktori lain.

## Tes langsung dari Super Admin

Pilih contoh admin atau pelanggan lalu **Kirim email uji**, atau periksa nomor tujuan dan klik **Kirim WhatsApp uji**. Tes mengirim pesan nyata ke tujuan pilihan tanpa membuat tenant, mengubah alamat admin, atau memproses antrean. Setiap kanal dibatasi lima percobaan per menit per superadmin. Tes dapat dilakukan walau notifikasi otomatis dinonaktifkan. Periksa penerima sebelum mengulang jika respons terlambat. Cron tetap diperlukan untuk antrean dan pengingat otomatis.

## Verifikasi sebelum mengaktifkan

- Cek pengaturan email dari hosting. Untuk menguji SMTP dari server, `php artisan notifications:test-email` mengirim satu email nyata ke alamat admin. Jika timeout, periksa host, port, dan skema dengan Biznet. Hasil koneksi dari komputer lokal bisa berbeda.
- Jika GET `/status` dengan token menghasilkan HTTP 404 atau HTML, periksa pemetaan **Application URL** dan subdomain. Pastikan URL dasar di `TOKAKU_WHATSAPP_URL` cocok, tanpa akhiran `/send` atau `/status`. Respons yang diharapkan setelah pairing adalah JSON dengan `connected: true`.
- Untuk menjalankan email dahulu, set `TOKAKU_NOTIFICATIONS_ENABLED=true` setelah SMTP siap dan pertahankan `TOKAKU_WHATSAPP_ENABLED=false`. Setelah gateway siap, aktifkan juga WhatsApp. Jalankan `php artisan config:cache` setiap kali mengubah konfigurasi, lalu aktifkan kembali cron.
- Cek status tersambung, lalu gunakan halaman Notifikasi untuk mengirim pesan uji ke nomor sendiri.
- Uji restart dan idle, pastikan sesi tersambung kembali. Jika hosting mematikan proses idle, permintaan pengiriman akan membangunkan aplikasi dan Laravel akan mencoba ulang; ini bukan jaminan always-on.
- Daftar trial uji, setujui/tolak, upload bukti, lalu konfirmasi pembayaran. Jalankan cron manual dan cek email/WA tujuan.
- Putuskan WA dan pastikan baris outbox tetap tertunda, lalu sambungkan kembali.

`notification_outbox` mencatat `sent_at` untuk pengiriman yang berhasil dan `cancelled_at` untuk pengingat yang sudah tidak relevan. Cek kedua kolom saat memeriksa antrean. Sebelum setiap percobaan, Laravel memeriksa ulang status trial, waktu berakhir, hari pengingat dan penerima. Untuk tenant lama tanpa alamat email yang valid, sistem mencari email akun owner aktif di tenant yang sama.

Percobaan gagal ditunda bertahap hingga 10 kali. Setelah memperbaiki konfigurasi, reset `attempts` ke 0 dan `available_at` ke waktu sekarang hanya pada baris gagal yang dipilih dengan `sent_at` dan `cancelled_at` kosong. Laravel menerima konfirmasi WhatsApp hanya untuk HTTP 2xx dengan status JSON `sent` atau `already_processed`.

Pemicu baru dibuat ketika fitur aktif. Data pendaftaran/pembayaran lama tidak otomatis dikirimi pesan. Pengiriman WA otomatis berhenti ketika kanal WA dinonaktifkan. API sukses menunjukkan pesan diterima library pengiriman, bukan bukti pesan telah dibaca.

Tanda terima gateway mencegah pengiriman ulang id yang sudah selesai. Ada celah duplikasi apabila proses mati setelah WA/SMTP menerima pesan tetapi sebelum tanda terima tersimpan; pengiriman exactly-once tidak dapat dijamin. Simpan direktori data dan batasi aksesnya. Baileys unofficial dapat memerlukan pairing atau pembaruan saat protokol WA berubah.
