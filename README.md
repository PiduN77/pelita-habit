# Pelita by Nusarerea

Pelacak kebiasaan harian berbasis web yang bisa dipasang di HP. Setiap habit punya streak dan heatmap setahun, dan di akhir tahun semuanya dirangkum menjadi poster Year in Review.

| Hari Ini | Progres | Poster setahun |
|---|---|---|
| ![Daftar habit hari ini](docs/screenshots/hari-ini.png) | ![Heatmap setahun dan konsistensi per habit](docs/screenshots/progres.png) | ![Poster Year in Review](docs/screenshots/poster.png) |

Dibuat dengan Laravel 12, Inertia, Vue 3, TypeScript, Tailwind CSS, dan MySQL.

## Menjalankan

Butuh PHP 8.2+, Composer, Node.js 20.19+, dan MySQL.

```bash
git clone https://github.com/PiduN77/pelita-habit.git
cd pelita-habit
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Buat database `habit_tracker`, sesuaikan `DB_*` di `.env`, lalu:

```bash
php artisan migrate --seed
npm run build
php artisan serve
```

Buka http://localhost:8000 dan masuk dengan akun contoh `demo` / `password`.

Panduan memasang di server ada di [docs/DEPLOY.md](docs/DEPLOY.md).
