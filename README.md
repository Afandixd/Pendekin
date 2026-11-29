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
docker compose -p pendekin-local --env-file .env exec -T app php artisan db:seed --force
curl.exe -i http://localhost:18080/health
curl.exe -i http://localhost:18080/contoh
```

Target: `app`, `mysql`, dan `redis` berstatus **healthy**, serta `/health` membalas
HTTP **200** dengan `{"status":"ok","database":"up"}`. Buka aplikasi di
http://localhost:18080. Route `/` saat ini menampilkan halaman welcome Laravel;
fitur pembuatan link tersedia melalui `POST /api/links` dan redirect melalui `/{code}`.

Seeder membuat satu link contoh dengan kode `contoh`. Seeder memakai
`updateOrCreate`, sehingga aman dijalankan berulang kali (Jenkins menjalankannya
pada setiap deploy). `GET /contoh` harus membalas HTTP **302** dengan header
`Location: https://www.google.com`. Inilah yang diperiksa stage Smoke Test.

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

### Perintah untuk macOS/Linux (bash)

Langkahnya sama, hanya sintaks shell yang berbeda:

```bash
git clone https://github.com/Afandixd/Pendekin.git
cd Pendekin
[ -f .env ] || cp .env.example .env
# Edit .env seperti pada langkah 1.

docker pull keyshaap01/pendekin:latest
# Jalankan key:generate hanya jika APP_KEY masih kosong.
docker run --rm --entrypoint php keyshaap01/pendekin:latest artisan key:generate --show
# Salin hasil base64:... ke APP_KEY di .env sebelum melanjutkan.
# Pertahankan APP_KEY yang sudah dipakai untuk instalasi lama.

docker compose -p pendekin-local --env-file .env config --quiet
docker compose -p pendekin-local --env-file .env up -d --wait --wait-timeout 300
docker compose -p pendekin-local --env-file .env exec -T app php artisan db:seed --force
curl -i http://localhost:18080/health
curl -i http://localhost:18080/contoh

docker compose -p pendekin-local --env-file .env down
```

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
