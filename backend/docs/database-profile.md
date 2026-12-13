# Database Profile (lokal vs Supabase)

Aplikasi memilih database otomatis: **PostgreSQL lokal** kalau servernya hidup,
**Supabase** kalau tidak. Default-nya `auto`, jadi tidak perlu ubah `.env` apa pun.

## Kenapa

Query ke Supabase dari Makassar butuh ~320 ms per query. Query ke PostgreSQL
lokal ~1 ms. Pindah tab yang tadinya belasan detik jadi di bawah 1 detik.

| | Connect | Query pertama | 10 query |
|---|---|---|---|
| Supabase | 1314 ms | 309 ms | 3181 ms |
| Lokal | 41 ms | 9 ms | 5 ms |

## Tiga mode

Setel `DB_PROFILE` di `.env`:

| Nilai | Perilaku |
|---|---|
| `auto` (default) | Pakai lokal kalau menjawab, selain itu Supabase |
| `local` | Wajib lokal. Gagal keras kalau server mati, supaya tidak diam-diam menulis ke cloud |
| `cloud` | Selalu Supabase, server lokal tidak dicek sama sekali |

## Perintah harian

```bash
./scripts/local-db.sh start     # nyalakan PostgreSQL lokal
./scripts/local-db.sh stop      # matikan (aplikasi otomatis pakai Supabase)
./scripts/local-db.sh status    # cek server + isi database

php artisan db:profile          # database mana yang aktif sekarang
php artisan db:profile --ping   # sekalian tes satu query
```

`start` juga berjalan otomatis saat Windows login supaya tidak perlu diingat.

## Menyalin data dari Supabase

Data lokal adalah **salinan** saat dump dibuat, bukan sinkronisasi. Kalau mau
data terbaru, dump ulang:

```bash
cd backend
export PATH="$HOME/scoop/apps/postgresql/current/bin:$PATH"

pg_dump "host=$DB_HOST port=$DB_PORT dbname=$DB_DATABASE \
  user=$DB_USERNAME password=$DB_PASSWORD sslmode=$DB_SSLMODE" \
  --schema=public --no-owner --no-privileges --clean --if-exists \
  -f storage/app/backups/sigap-public-clean.sql

psql -h 127.0.0.1 -U postgres -d sigap -f storage/app/backups/sigap-public-clean.sql
```

`--schema=public` penting: tanpa itu, pg_dump ikut membawa schema `auth` dan
`storage` milik Supabase dan import-nya gagal.

## Catatan mesin ini

PostgreSQL 18.6 terpasang lewat scoop (`scoop/apps/postgresql`), data di
`scoop/persist/postgresql/data`, database `sigap`.

Autovacuum dimatikan di `postgresql.conf` karena di build Windows ini
autovacuum worker mati dengan `0xC0000142` dan menjatuhkan seluruh server tiap
2 menit. Untuk mesin dev ini aman; jangan dijadikan contoh untuk server
produksi.
