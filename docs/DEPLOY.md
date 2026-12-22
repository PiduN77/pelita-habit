# Memasang Pelita di VPS

Contoh ini memakai Ubuntu, Nginx, PHP-FPM 8.3, dan MySQL. Ganti `pelita.domainmu.com` dengan domainmu.

Domain dan HTTPS wajib ada. Tanpa HTTPS, Pelita tidak bisa dipasang di HP dan pengingat tidak berfungsi.

## 1. Siapkan server

Yang dibutuhkan:

- PHP 8.2+ dengan ekstensi `mysql`, `mbstring`, `xml`, `curl`, dan `bcmath`
- Composer
- Node.js 20.19+ atau 22.12+
- MySQL 8
- Nginx dan Certbot

Buat database dan user khusus:

```sql
CREATE DATABASE pelita CHARACTER SET utf8mb4;
CREATE USER 'pelita'@'localhost' IDENTIFIED BY 'ganti-kata-sandi-ini';
GRANT ALL PRIVILEGES ON pelita.* TO 'pelita'@'localhost';
```

## 2. Ambil kode

```bash
sudo mkdir -p /var/www/pelita && sudo chown $USER /var/www/pelita
git clone https://github.com/PiduN77/pelita-habit.git /var/www/pelita
cd /var/www/pelita
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
php artisan reminders:key
```

Perintah terakhir menampilkan satu baris `VAPID_PRIVATE_KEY=...` untuk langkah berikutnya. Jangan menggantinya setelah dipakai, karena semua perangkat harus mengaktifkan pengingat lagi.

## 3. Isi `.env`

```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://pelita.domainmu.com
SESSION_SECURE_COOKIE=true

DB_DATABASE=pelita
DB_USERNAME=pelita
DB_PASSWORD=ganti-kata-sandi-ini

REGISTRATION_CODE=kode-rahasia-untuk-teman
VAPID_PRIVATE_KEY=hasil-dari-reminders:key
```

Supaya lupa kata sandi bisa mengirim email, isi juga bagian `MAIL_*` dengan akun SMTP.

## 4. Build dan migrasi

```bash
npm ci && npm run build
php artisan migrate --force
php artisan optimize
sudo chown -R $USER:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
```

Jangan memakai `--seed`. Data contoh hanya untuk komputer sendiri.

## 5. Nginx dan HTTPS

Simpan sebagai `/etc/nginx/sites-available/pelita`:

```nginx
server {
    listen 80;
    server_name pelita.domainmu.com;
    root /var/www/pelita/public;
    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ ^/(sw|push)\.js$ {
        add_header Cache-Control "no-cache";
    }

    location /build/assets/ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_buffer_size 32k;
        fastcgi_buffers 16 16k;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

```bash
sudo ln -s /etc/nginx/sites-available/pelita /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
sudo certbot --nginx -d pelita.domainmu.com
```

## 6. Pengingat dan cadangan

Pengingat dikirim oleh penjadwal Laravel. Buka cron milik `www-data` dengan `sudo crontab -u www-data -e`, lalu tambahkan:

```cron
* * * * * cd /var/www/pelita && php artisan schedule:run >> /dev/null 2>&1
```

Untuk cadangan, buat file `/root/.pelita.cnf` yang hanya bisa dibaca root (`chmod 600`):

```ini
[client]
user=pelita
password=ganti-kata-sandi-ini
```

Lalu buka `sudo crontab -e` dan tambahkan cadangan setiap jam 2 pagi:

```cron
0 2 * * * mysqldump --defaults-extra-file=/root/.pelita.cnf --no-tablespaces pelita | gzip > /var/backups/pelita-$(date +\%F).sql.gz
```

Salin hasilnya ke tempat lain secara berkala. Cadangan di server yang sama ikut hilang kalau servernya rusak.

## 7. Buat akun

Buka `https://pelita.domainmu.com/register?kode=kode-rahasia-untuk-teman`. Kirim tautan yang sama ke teman yang ingin ikut.

Untuk menutup pendaftaran, kosongkan `REGISTRATION_CODE` lalu jalankan `php artisan optimize`. Akun yang sudah ada tetap bisa masuk.

## Memperbarui

```bash
cd /var/www/pelita
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
```
