# Proyek Akhir Teknologi Web Service — Komunitas Resep Masakan

- **Nama**: NABIL ULIL ALBAB
- **NIM**: 23670010
- **Objek UTS / Resource Utama**: Resep Masakan (`/resep`)
- **Resource Kedua**: Ulasan (`/ulasan` & `/resep/{id}/ulasan`)
- **Arsitektur**: PHP + MySQL/MariaDB + PDO dengan pendekatan modular ala **Django / Django REST Framework** (`config/`, `core/`, `apps/` dengan pemisahan `Model`, `Serializer`, `Permissions`, `Views`).

---

## Cara Menjalankan

### Opsi 1: Docker Compose (Satu Perintah)
1. Salin `.env.example` menjadi `.env`:
   ```bash
   cp .env.example .env
   ```
2. Jalankan API + Database MariaDB:
   ```bash
   docker compose up -d --build
   ```
3. Akses:
   - **Web Client**: `http://localhost:8080/client/`
   - **Swagger UI**: `http://localhost:8080/docs/`
   - **REST API**: `http://localhost:8080/resep`

### Opsi 2: Lokal (PHP + MySQL/MariaDB)
1. Import database `database/schema_seed.sql` ke MySQL/MariaDB.
2. Salin `.env.example` ke `.env` dan sesuaikan `DB_HOST=127.0.0.1`, `DB_USER`, `DB_PASS`, `JWT_SECRET`.
3. Jalankan server pengembangan PHP:
   ```bash
   php -S 127.0.0.1:8080 server/router_dev.php
   ```

---

## Akun Uji (Password semua akun: `Password123!`)

| Role | Username | Email |
| :--- | :--- | :--- |
| `admin` | `admin_nabil` | `admin@komunitasresep.id` |
| `moderator` | `mod_sari` | `moderator@komunitasresep.id` |
| `anggota` | `budi_masak` | `budi@komunitasresep.id` |
| `anggota` | `citra_dapur` | `citra@komunitasresep.id` |

---

## Matriks Akses (RBAC & Kepemilikan Data)

| Endpoint | Publik | `anggota` | `moderator` | `admin` |
| :--- | :---: | :---: | :---: | :---: |
| `POST /auth/register`, `POST /auth/login` | ✅ | ✅ | ✅ | ✅ |
| `GET /auth/me` | ❌ (401) | ✅ | ✅ | ✅ |
| `GET /users`, `PATCH /users/{id}/role` | ❌ (401) | ❌ (403) | ❌ (403) | ✅ |
| `GET /logs` | ❌ (401) | ❌ (403) | ❌ (403) | ✅ |
| `GET /resep`, `GET /resep/{id}`, `GET /resep/{id}/ulasan` | ✅ | ✅ | ✅ | ✅ |
| `POST /resep`, `POST /resep/{id}/ulasan`, `POST /ulasan` | ❌ (401) | ✅ | ✅ | ✅ |
| `PUT/PATCH/DELETE /resep/{id}` | ❌ (401) | Pemilik (403 jika bukan) | ✅ | ✅ |
| `GET /ulasan`, `GET/PUT/PATCH/DELETE /ulasan/{id}` | ❌ (401) | **Pemilik saja** (403 jika bukan) | ✅ | ✅ |
| `GET /integrations/inspirasi`, `GET /resep/{id}/info-negara` | ✅ | ✅ | ✅ | ✅ |

---

## Integrasi API Pihak Ketiga
1. **TheMealDB** (`https://www.themealdb.com/api/json/v1/{KEY}/search.php`)
   - Endpoint: `GET /integrations/inspirasi?q=...`
   - API key disimpan di `.env` (`THEMEALDB_API_KEY=1`).
   - Timeout maksimal 5 detik, dilengkapi cache fallback di tabel `api_cache` dan pencatatan status di `log_api`.
2. **REST Countries** (`https://restcountries.com/v3.1/name/{negara}`)
   - Endpoint: `GET /resep/{id}/info-negara`
   - Timeout maksimal 5 detik. Jika layanan eksternal lambat/tidak dapat dihubungi, sistem menggunakan data fallback dari `api_cache` (atau mengembalikan `503` bila cache belum tersedia) serta mencatatnya di `log_api`.

---

## Pernyataan Penggunaan AI
Proyek ini dikembangkan dengan bantuan asisten AI untuk perancangan struktur modular ala Django pada PHP, pembuatan skema database, dokumentasi OpenAPI/Postman, serta penulisan antarmuka client web. Seluruh kode telah diuji dan diverifikasi secara langsung oleh mahasiswa.
