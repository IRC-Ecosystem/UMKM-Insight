# UMKM Insight

UMKM Insight adalah aplikasi analitik bisnis UMKM untuk laporan penjualan, arus kas, performa produk, pengaduan, langganan, operator, admin, dan integrasi API. Runtime aktif sekarang kembali memakai legacy stack:

- PHP 8.2 Apache
- PHP native dengan struktur app/core/controller/service/repository
- MySQL
- HTML/CSS/JS legacy
- Docker

## URL Docker

Dari root folder `Microservice RPL II`:

```powershell
Copy-Item .env.example .env
docker compose up --build -d
```

URL:

- UI/Dashboard: `http://localhost:3006`
- API: `http://localhost:4006`
- MySQL host: `localhost:3316`

Catatan: port `3006` dan `4006` diarahkan ke service PHP yang sama. Ini sengaja dibuat agar pembagian port tetap mengikuti `Setting PORT.txt`, walaupun UI legacy disajikan oleh Apache.

## Setup Manual

1. Buat database `umkm_insight`.
2. Import SQL berurutan:
   - `dokumentasi/database.sql`
   - `dokumentasi/database_patch.sql`
   - `dokumentasi/database_patch_2.sql`
3. Copy `.env.example` menjadi `.env`.
4. Sesuaikan `DB_HOST`, `DB_NAME`, `DB_USER`, dan `DB_PASSWORD`.
5. Jalankan lewat Apache/PHP server dengan document root ke folder `UMKM-Insight`.

## Akun Internal Bootstrap

Password default: `password`.

| Role | Username |
|---|---|
| Client | `client_demo` |
| Operator | `op_jaya` |
| Admin | `admin_super` |

## Endpoint Integrasi

| Method | Endpoint | Fungsi |
|---|---|---|
| `GET` | `/api/health.php` | Cek status service dan database |
| `POST` | `/api/transactions.php` | Terima transaksi dari SmartBank, WarungPOS, atau service lain |
| `GET` | `/api/transactions.php?user_id=...` | Ambil transaksi user |
| `POST` | `/api/market_trends.php` | Terima tren pasar dari marketplace |
| `GET` | `/api/sync_data.php` | Pull data dari URL eksternal jika env URL diisi |
| `POST` | `/insight/data_transaksi` | Endpoint ringkasan data untuk API-Integrator |

Jika `UMKM_API_KEY` diisi, endpoint integrasi wajib memakai header:

```http
X-API-Key: nilai-api-key
```

## Struktur Folder

```text
UMKM-Insight/
|-- api/              # Endpoint JSON integrasi
|-- app/              # Core, controller, service, repository
|-- assets/           # CSS, JS, image
|-- config/           # Konfigurasi database
|-- includes/         # Layout/header/sidebar/topbar
|-- insight/          # Endpoint insight compatibility
|-- *.php             # Halaman UI legacy aktif
|-- dokumentasi/      # SQL dan catatan teknis
|-- _archive/         # Prototype lama/scratch
```

Kontrak integrasi lintas service ada di root repo: `INTEGRATION-API.md`.
