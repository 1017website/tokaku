# Super Admin Tokaku

## Pemasangan melalui cPanel

Paket ZIP ini berisi perubahan Laravel dari versi `3ec4b96` yang sudah memiliki menu Notifikasi, tes email dan pengelolaan QR WhatsApp. Gunakan satu metode pemasangan agar versi Git dan salinan di hosting tetap konsisten.

1. Cadangkan database dan kode yang sedang berjalan. Pastikan migrasi lain yang masih tertunda juga siap dijalankan.
2. Buka **Super Admin → Maintenance**. Jika aplikasi memakai cache rute, jalankan **Run Optimize Clear** sebelum memperbarui kode.
3. Perbarui seluruh perubahan melalui Git, termasuk berkas baru, atau ekstrak ZIP di direktori Laravel yang berisi `artisan` seperti `public_html/tokaku`. Hindari mengekstraknya di folder `public` atau `tokaku-wa`.
4. Di **Maintenance**, jalankan **Run Migrate** dan pastikan migrasi `2026_12_29_000002_create_admin_operations` berhasil. Migrasi ini menambah tabel `admin_activities`, `announcements`, `message_templates` dan kolom `pricing_plans.enabled_modules`. Tombol ini menjalankan seluruh migrasi yang tertunda.
5. Jalankan **Run Optimize Clear**, lalu muat ulang halaman. Konfigurasi SMTP, WhatsApp, Node.js, dan jadwal cron lama tetap dipakai.
6. Setelah satu putaran cron, lihat **Monitor Sistem**. Buka **Riwayat Pesan**, **Template Pesan** dan **Bisnis SaaS** untuk memeriksa data. Membuka halaman ini tidak mengirim pesan.

## Penggunaan

- **Riwayat Pesan** menampilkan antrean notifikasi otomatis. Cari penerima atau judul, pilih kanal dan status, lalu buka judul untuk membaca isi. Status terkirim berarti server email atau gateway menerima permintaan. Periksa penerima jika hasil pengiriman sebelumnya meragukan.
- **Coba lagi** mengantrekan kembali pesan gagal dengan ID lama. **Kirim salinan** membuat ID baru untuk pesan terkirim dan perlu konfirmasi. Keduanya diproses oleh cron. Pengingat trial yang sudah terkirim dan pesan yang dibatalkan tidak dapat disalin.
- **Template Pesan** menyediakan 17 kombinasi peristiwa dan kanal. Pilih jenisnya, edit judul dan teks, lalu cek pratinjau data contoh. Gunakan `{pesan}` sekali untuk mempertahankan isi bawaan. Email mempertahankan tabel, catatan dan tombol. Pada WhatsApp, penggantian seluruh isi juga mengganti tautan bawaan. Template berlaku untuk pesan baru. **Pulihkan bawaan** menghapus penyesuaian untuk pilihan tersebut.
- **Bisnis SaaS** menghitung pendapatan berdasarkan nilai dasar tagihan lunas pada bulan konfirmasi, tanpa kode unik transfer. Grafik mencakup enam bulan. Tenant baru mencakup pendaftar yang belum disetujui. Konversi membandingkan tenant yang membayar setelah persetujuan dengan seluruh tenant yang memiliki tanggal persetujuan.
- **Estimasi churn** memakai tenant yang pernah membayar sebelum awal bulan dan tanggal akhir terbaru yang jatuh pada atau setelah awal bulan. Persentase menunjukkan bagian kelompok itu yang sudah lewat masa aktif. Perpanjangan manual atau pembayaran baru dapat mengubah estimasi. Angka ini tidak menonaktifkan toko.
- **Fitur Paket** mengatur 12 modul. Perubahan berlaku untuk seluruh tenant dengan paket tersebut pada tagihan lunas terakhir. Tanpa paket berbayar atau tanpa pengaturan fitur, akses lama tetap berlaku. Izin staf tetap dibatasi oleh owner. Dashboard, profil dan tagihan tetap tersedia bagi owner.
- **Kelola Tenant → Detail → Masuk sebagai owner** memerlukan alasan dan password Super Admin. Akun owner aktif pertama digunakan selama maksimal 15 menit. Semua tab dalam sesi yang sama mengikuti mode hanya baca. Klik **Kembali ke Super Admin** untuk keluar lebih awal.
- **Log Aktivitas** mencatat tindakan pengguna yang teridentifikasi sejak migrasi, termasuk pengujian notifikasi, perubahan paket dan sesi bantuan. Cari tindakan, pengguna atau nama toko. **Log aktivitas toko** pada detail tenant membuka riwayat khusus toko tersebut.
- **Pengumuman** dapat disimpan sebagai draf atau dijadwalkan untuk semua toko, toko trial atau toko aktif. Pengguna melihatnya di halaman aplikasi sesuai zona waktu yang tertera. Pengumuman tidak mengirim email atau WhatsApp.
- **Monitor Sistem** memeriksa database, antrean, izin penyimpanan, waktu mulai cron notifikasi dan status WhatsApp. Kapasitas disk dapat berbeda dari kuota cPanel. **Uji koneksi SMTP** membuka lalu menutup koneksi tanpa mengirim email. Pengiriman percobaan dan pemindaian QR tetap ada di **Notifikasi**.
