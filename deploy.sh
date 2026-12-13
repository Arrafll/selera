#!/usr/bin/env bash
# Deploy ulang Selera di VPS: ./deploy.sh [branch]  (default: main)
set -euo pipefail

cd "$(dirname "$0")"

BRANCH="${1:-main}"

echo "==> Ambil kode terbaru ($BRANCH)"
git fetch origin
git checkout "$BRANCH"
git pull --ff-only origin "$BRANCH"

echo "==> Build image & jalankan container"
APP_VERSION="$(git rev-parse --short HEAD)" docker compose up -d --build

echo "==> Mode maintenance"
docker compose exec -T app php artisan down --retry=15 || true

echo "==> Migrasi database"
docker compose exec -T app php artisan migrate --force

echo "==> Bersihkan & bangun ulang cache Laravel"
docker compose exec -T app php artisan optimize:clear
docker compose exec -T app php artisan package:discover
docker compose exec -T app php artisan optimize

echo "==> Aktifkan kembali"
docker compose exec -T app php artisan up

echo "==> Cek kesehatan"
sleep 3
if curl -fsS http://127.0.0.1:8000/up > /dev/null; then
  echo "OK: Selera jalan, versi $(git rev-parse --short HEAD)"
else
  echo "GAGAL: /up tidak merespons, cek: docker compose logs app nginx" >&2
  exit 1
fi

echo "==> Hapus image lama"
docker image prune -f
