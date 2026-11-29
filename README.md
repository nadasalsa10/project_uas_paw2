# SIPP — Sistem Informasi Pemesanan Pulang Pergi

Project UAS Mata Kuliah Pemrograman Aplikasi Web 2 (PAW 2) — Kelompok 5.

## Anggota Kelompok
1. **M. Fadhil Anhar** (2428240158)
2. **Cindy Aulia** (2428240134)
3. **Nada Salsabilah** (2428240136)
4. **Aqila Nike Indriani** (2428240130)

## Struktur Repository
- `sipp-backend/` — RESTful API Backend (Express.js, MongoDB/Mongoose, JWT) + antarmuka web di `/app`
- `app/`, `resources/`, `routes/`, `database/` — Prototipe awal aplikasi travel

## Cara Menjalankan Backend (`sipp-backend`)
1. Masuk ke folder backend dan install dependensi:
   ```bash
   cd sipp-backend
   npm install
   ```
2. Salin konfigurasi environment dan sesuaikan koneksi MongoDB:
   ```bash
   cp .env.example .env
   ```
3. Isi data awal (opsional):
   ```bash
   npm run seed
   ```
4. Jalankan server:
   ```bash
   npm start
   ```
   - Endpoint API: `http://localhost:3000/api`
   - Antarmuka Web: `http://localhost:3000/app`
   - Koleksi Postman tersedia di `sipp-backend/postman_collection.json`
