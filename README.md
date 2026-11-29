# Pendekin

## Menjalankan dengan Docker Compose

Pendekin memakai Laravel/PHP 8.4, MySQL 8.4, dan Redis 7. PHP 8.4 mengikuti
kebutuhan dependency pada `composer.lock`. Docker Desktop harus berjalan dengan
Linux containers; siapkan Git dan Docker Compose v2. PHP, Composer, dan Node.js
pada host tidak diperlukan untuk menjalankan image yang sudah dipublikasikan.
Contoh perintah berikut memakai PowerShell.

### 1. Siapkan repository dan environment

Untuk checkout baru:

```powershell
git clone https://github.com/Afandixd/Pendekin.git
cd Pendekin
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
```

Edit `.env` lokal. Pertahankan kredensial dan APP_KEY yang sudah digunakan jika
melanjutkan instalasi lama. Contoh nilai untuk instalasi lokal baru:

```dotenv
APP_NAME=Pendekin
APP_ENV=production
APP_DEBUG=false
APP_URL=http://localhost:18080
APP_PORT=18080
DOCKERHUB_IMAGE=keyshaap01/pendekin:latest
APP_KEY=
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=pendekin
DB_USERNAME=pendekin
DB_PASSWORD=GANTI_PASSWORD_DATABASE
MYSQL_ROOT_PASSWORD=GANTI_PASSWORD_ROOT_BERBEDA
CACHE_STORE=redis
REDIS_CLIENT=phpredis
REDIS_HOST=redis
REDIS_PORT=6379
REDIS_DB=0
REDIS_CACHE_DB=1
```

Ganti kedua password contoh. `.env` menyimpan rahasia lokal dan diabaikan Git;
commit hanya `.env.example` tanpa kredensial asli. Host `mysql` dan `redis` adalah
nama service di jaringan Docker. Gunakan user aplikasi `pendekin`, bukan `root`.

### 2. Tarik image dan isi APP_KEY

```powershell
docker pull keyshaap01/pendekin:latest
```

Jika repository image privat, jalankan `docker login` dengan akun yang memiliki
akses sebelum menarik image. Jika APP_KEY masih kosong, buat key memakai image:

```powershell
docker run --rm --entrypoint php keyshaap01/pendekin:latest artisan key:generate --show
```

Salin hasil `base64:...` ke APP_KEY pada `.env`, lalu pertahankan key itu untuk
instalasi tersebut. Nilai APP_KEY wajib terisi sebelum validasi Compose.

### 3. Jalankan stack lokal

```powershell
docker compose -p pendekin-local --env-file .env config --quiet
docker compose -p pendekin-local --env-file .env up -d --wait --wait-timeout 300
docker compose -p pendekin-local --env-file .env ps
curl.exe -i http://localhost:18080/health
```

Target: `app`, `mysql`, dan `redis` berstatus **healthy**, serta `/health` membalas
HTTP **200** dengan `{"status":"ok","database":"up"}`. Buka aplikasi di
http://localhost:18080. Route `/` saat ini menampilkan halaman welcome Laravel;
fitur pembuatan link tersedia melalui `POST /api/links` dan redirect melalui `/{code}`.

Compose memakai `image:` dari Docker Hub dengan `pull_policy: always`, tanpa
`build:` lokal. App menunggu MySQL dan Redis healthy. Port internal app tetap
8000; hanya port host yang mengikuti APP_PORT. MySQL/Redis hanya berada pada
network backend `internal: true` dan tidak mempublikasikan port ke host. Volume
MySQL dan Redis serta network mengikuti nama project, sehingga `pendekin-local`
terpisah dari project deployment Jenkins `pendekin`.

| Kegunaan | Image / project Compose |
| --- | --- |
| Deployment Jenkins oleh Keysha | `keyshaap01/pendekin:latest`, project `pendekin` |
| Menjalankan lokal mengikuti panduan ini | Image Keysha, project `pendekin-local` |
| Bukti uji integrasi Adithya | `adithyaananda/pendekin:docker-validation-9b19664`, hanya project `pendekin-validation` |

Image validasi Adithya adalah snapshot pengujian, bukan image deployment Jenkins.
Script `docker/smoke.php` hanya untuk project `pendekin-validation`: script tersebut
menulis fixture ke DB dan menunggu TTL. Jangan menjalankannya pada stack Jenkins
`pendekin`. Prosedur dan bukti pengujian ada di
[laporan validasi Docker/Redis](docs/validation/DOCKER_REDIS.md).

### 4. Migrasi dan diagnosis

Saat app mulai, image menjalankan `php artisan migrate --force` sebelum server
Laravel. Migrasi baru akan dijalankan ketika image terbaru yang memuat migrasi
tersebut mulai berjalan. Healthcheck app memeriksa HTTP/database dan koneksi
cache Redis; `/health` sendiri hanya melaporkan kondisi database.

Jika app gagal mulai atau healthcheck gagal, baca log:

```powershell
docker compose -p pendekin-local --env-file .env logs --tail=100 app mysql redis
```

Untuk deployment Jenkins, minta Keysha menjalankan di laptop/server deployment:

```powershell
docker inspect pendekin-app-1 --format 'image={{.Config.Image}} status={{.State.Status}}'
docker inspect pendekin-app-1 --format '{{json .State.Health}}'
docker logs --tail 100 pendekin-app-1
```

Target deployment adalah image `keyshaap01/pendekin:<tag>`, status `running`, dan
health `healthy`. Jika stage Deploy gagal karena migrasi, periksa error migrasi
pada log app bersama backend dan DevOps. Mengganti password dalam `.env` tidak
mengubah password database yang sudah tersimpan di volume. Jika port host sedang
dipakai, sesuaikan APP_PORT dan APP_URL pada `.env`, lalu jalankan ulang Compose.

### 5. Hentikan atau bersihkan stack lokal

```powershell
# Hentikan container; jalankan kembali dengan start.
docker compose -p pendekin-local --env-file .env stop
docker compose -p pendekin-local --env-file .env start

# Hapus container/network project lokal; volume data tetap tersimpan.
docker compose -p pendekin-local --env-file .env down
```

`restart: unless-stopped` tersedia pada ketiga service; container yang sengaja
dihentikan harus dimulai kembali. Tambahkan `-v` pada `down` hanya jika seluruh
data volume project tersebut memang boleh dihapus.

---

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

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
