# Panduan Deploy SWIT Monitoring ke VPS IDCloudHost

Hasil akhir: aplikasi bisa dibuka dari mana saja di `https://swit.beyondmedical.co.id/admin`
(ganti dengan sub-domain pilihanmu), lengkap dengan HTTPS, backup harian jam 02:00 dan pengingat jatuh tempo.

Perkiraan waktu: ±45 menit (sebagian besar menunggu instalasi berjalan).

---

## 1. Beli VPS di IDCloudHost

1. Buka idcloudhost.com → **Cloud VPS** → daftar / login.
2. Buat VPS baru dengan pilihan:
   - **Lokasi**: Jakarta (Indonesia)
   - **Sistem operasi**: **Ubuntu 24.04 LTS**
   - **Paket**: 1–2 vCPU, **RAM 2 GB**, disk 25 GB ke atas
   - **Login**: pilih **Password**, buat password root yang kuat lalu simpan di tempat aman (jangan dikirim lewat chat)
3. Setelah VPS aktif, catat **IP Public**-nya (contoh `103.xx.xx.xx`).

## 2. Arahkan sub-domain ke VPS

Minta pengelola domain beyondmedical.co.id menambahkan **satu record DNS**:

| Tipe | Nama / Host | Nilai / Points to | TTL |
|---|---|---|---|
| A | `swit` | IP Public VPS | 3600 (atau default) |

Hasilnya: `swit.beyondmedical.co.id` → VPS. Website & email kantor **tidak berubah**.
Perubahan DNS butuh 5–30 menit. Bisa dicek di https://dnschecker.org (ketik `swit.beyondmedical.co.id`).

## 3. Kirim skrip instalasi ke VPS

Di laptop, buka **PowerShell** di folder project (`C:\Users\Minnie\Herd\swit-monitoring`):

```powershell
scp deploy\install.sh root@IP_VPS:/root/
```

Ketik `yes` bila ditanya, lalu masukkan password root VPS.

## 4. Jalankan instalasi

Masih di PowerShell, login ke VPS:

```powershell
ssh root@IP_VPS
```

Lalu di VPS:

```bash
bash /root/install.sh
```

Skrip akan menanyakan:

1. **Domain** → `swit.beyondmedical.co.id`
2. **Email** → email kantor (untuk pemberitahuan sertifikat HTTPS)
3. **APP_KEY lama** → buka file `.env` di laptop, salin isi `APP_KEY=base64:...` (bagian setelah `=`).
   Wajib diisi bila data di laptop akan dipindah, agar password Tricefy tetap terbaca.
   Kosongkan bila ingin mulai dari data kosong.

Di tengah proses skrip menampilkan **kunci (deploy key)**:

1. Buka GitHub → repo **swit-monitoring** → **Settings** → **Deploy keys** → **Add deploy key**
2. Title: `VPS IDCloudHost`, Key: tempel kunci tadi, **jangan** centang *Allow write access* → **Add key**
3. Kembali ke VPS, tekan **Enter**.

Tunggu sampai muncul **SELESAI 🎉**.

## 5. Pindahkan data dari laptop

1. Di laptop, buka aplikasi → menu **Backup** → **Buat Backup Sekarang** → **Unduh** file `.zip`-nya.
2. Kirim ke VPS (PowerShell di laptop):
   ```powershell
   scp "$HOME\Downloads\backup-2026-12-31-xxxxxx.zip" root@IP_VPS:/root/
   ```
3. Di VPS:
   ```bash
   bash /var/www/swit-monitoring/deploy/restore.sh /root/backup-2026-12-31-xxxxxx.zip
   ```
   Ketik `YA` untuk konfirmasi.
4. Buka `https://swit.beyondmedical.co.id/admin` dan login dengan akun yang sama seperti di laptop.

> Bila mulai dari data kosong (tanpa langkah 5), buat akun admin pertama:
> `cd /var/www/swit-monitoring && sudo -u www-data php artisan make:filament-user`

## 6. Update aplikasi di kemudian hari

Setiap kali ada PR yang sudah di-merge ke `main`:

```bash
ssh root@IP_VPS
bash /var/www/swit-monitoring/deploy/update.sh
```

Skrip otomatis: backup dulu → ambil kode terbaru → migrasi database → bersihkan cache.

---

## Catatan penting

- **Jangan pernah mengganti `APP_KEY`** di `.env` VPS setelah data masuk — password Tricefy tidak akan terbaca.
- Password database tersimpan di `/root/swit-credentials.txt` (hanya bisa dibaca root).
- **Backup**: otomatis tiap hari jam 02:00, disimpan 14 hari di VPS. Unduh berkala lewat menu Backup dan simpan di luar server (Google Drive / laptop).
- **Email lupa kata sandi**: agar email reset benar-benar terkirim, isi pengaturan SMTP di `/var/www/swit-monitoring/.env`
  (`MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`), lalu jalankan `php artisan optimize`.
- **Sertifikat HTTPS** diperpanjang otomatis oleh Certbot.
- Bila langkah HTTPS gagal karena DNS belum aktif, tunggu sebentar lalu jalankan perintah certbot yang ditampilkan di akhir instalasi.

## Bila ada masalah

| Gejala | Cek |
|---|---|
| Halaman error 500 | `tail -50 /var/www/swit-monitoring/storage/logs/laravel.log` |
| Situs tidak bisa dibuka | `systemctl status nginx php8.4-fpm` |
| HTTPS belum aktif | `certbot certificates` · pastikan DNS sudah mengarah ke IP VPS |
| Backup harian tidak jalan | `cat /etc/cron.d/swit-monitoring` · `grep CRON /var/log/syslog \| tail` |
