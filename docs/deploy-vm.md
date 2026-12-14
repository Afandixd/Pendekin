# Deploy Pendekin ke Azure VM (Jalur IaaS)

VM hanya menjalankan image hasil pipeline Jenkins dari Docker Hub
(`keyshaap01/pendekin:latest`). Kode sumber tidak di-build ulang di VM.
File yang dibutuhkan di VM hanya `compose.yaml` dan `.env`.

## 1. Prasyarat

- VM `vm-k01-pendekin` di `rg-k01-pendekin`: Ubuntu Server LTS x64, ukuran B2ats v2 / B1s
- Autentikasi SSH key ed25519 (`ssh-keygen -t ed25519`), bukan password
- NSG inbound hanya port 22, 80, 443. Port 3306 dan 6379 tidak dibuka.
- IP publik VM: `<IP_PUBLIK_VM>` · username: `<USERNAME>`

## 2. Siapkan VM

```bash
ssh -i ~/.ssh/id_ed25519 <USERNAME>@<IP_PUBLIK_VM>
```

Install Docker sesuai Modul Praktikum 2 Bagian 2, lalu:

```bash
sudo systemctl enable docker      # syarat uji restart
sudo usermod -aG docker $USER     # keluar lalu SSH lagi agar berlaku

# Swap 2 GB (app + MySQL + Redis di VM 1 GB RAM)
sudo fallocate -l 2G /swapfile
sudo chmod 600 /swapfile
sudo mkswap /swapfile
sudo swapon /swapfile
echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
```

## 3. Kirim file

Buat `.env` dari `.env.vm.example`, lalu isi:

- `APP_URL=http://<IP_PUBLIK_VM>`
- `APP_KEY`, dibuat dengan:
  `docker run --rm keyshaap01/pendekin:latest php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"`
- `DB_PASSWORD` dan `MYSQL_ROOT_PASSWORD` dengan password kuat yang berbeda

```bash
ssh -i ~/.ssh/id_ed25519 <USERNAME>@<IP_PUBLIK_VM> "mkdir -p ~/pendekin"
scp -i ~/.ssh/id_ed25519 compose.yaml .env <USERNAME>@<IP_PUBLIK_VM>:~/pendekin/
```

## 4. Deploy

```bash
cd ~/pendekin
docker compose pull
docker compose up -d --wait --wait-timeout 300
docker compose exec app php artisan db:seed --force
docker compose ps
```

`db:seed` wajib dijalankan karena di VM tidak ada Jenkins yang menjalankan seeder.
Tanpa langkah ini `/contoh` akan 404. Seeder bersifat idempotent
(`updateOrCreate`), jadi aman dijalankan berulang.

## 5. Verifikasi

```bash
curl -s -o /dev/null -w "%{http_code}\n" http://<IP_PUBLIK_VM>/health
# 200
curl -s -o /dev/null -w "%{http_code} %{redirect_url}\n" http://<IP_PUBLIK_VM>/contoh
# 302 https://www.google.com
```

## 6. Uji persistensi dan restart

| Uji | Langkah | Bukti lulus |
|---|---|---|
| Persistensi | Buat link baru lewat halaman `/` → `docker compose down` → `docker compose up -d --wait` → buka link itu lagi | Link masih ada dan masih redirect |
| Restart | `sudo reboot` → tunggu 1–2 menit → SSH lagi → `docker compose ps` | Ketiga container jalan lagi tanpa perintah manual |

Jangan pakai `docker compose down -v`, karena volume data ikut terhapus.
Setelah reboot, container app bisa restart sekali sebelum MySQL siap, dan itu normal.

## 7. Kendala yang ditemui

**MySQL unhealthy saat gladi bersih di laptop.** Nama project Compose `pendekin`
sama dengan stack Tubes 1 yang masih ada di laptop, sehingga volume MySQL lama
(dengan password lama) terpakai ulang dan healthcheck gagal login.

**Solusi:** pakai `COMPOSE_PROJECT_NAME=pendekin-vm` di `.env`. Volume baru
terbentuk dan stack Tubes 1 tidak tersentuh. Nama project yang tetap juga
menjaga nama volume sama walau nama folder berbeda.
