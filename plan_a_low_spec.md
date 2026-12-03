# Plan A — Nutrilearn (Full Laravel + MariaDB di `cloud.uym.ac.id`)

## Goal Description
Membangun **Nutrilearn** (NutriSurvey+ dengan Food Scan Gemini Vision, RAG anti-halusinasi, dan Chatbot AI yang terus belajar) menggunakan **Full Laravel + MariaDB** agar mudah di-deploy via **GitHub** ke hosting kampus **`cloud.uym.ac.id`** (**1 GB RAM & 5 GB Storage non-OS**) dan berjalan stabil selama **1 tahun+**.

---

## Arsitektur & Aturan Inti (Zero-Hallucination Policy)
- **Fullstack Monolith:** **Laravel (PHP 8.2+) + Blade / Livewire** (ringan, tanpa perlu deploy frontend terpisah).
- **Database:** **MariaDB** (*low-memory tuning* + `FULLTEXT` index + Database Queue).
- **AI Integration:** Langsung ke **Gemini REST API** (`generativelanguage.googleapis.com`) via Laravel `Http` client dengan API Key di `.env` server (tanpa `9router` dan tanpa model ML lokal).
- **One-Time Data Ingestion (Lokal):** Script Python hanya dipakai **sekali di laptop** untuk mem-parsing `indo.fta` dan CSV (`pangan_tkpi_master.csv`, `dbmp_persagi.csv`, `akg_permenkes_2019.csv`, `junwatu/indonesian-recipes`) ke MariaDB.
- **Zero-Hallucination Rules:**
  1. **No LLM Math:** Semua kalkulasi kalori, makro/mikro (termasuk **Natrium**), BDD%, dan `% AKG` dihitung oleh **kode PHP/SQL**.
  2. **Strict RAG & Tool Calling:** AI wajib mengambil fakta gizi dari fungsi database MariaDB.
  3. **Temperature:** Kunci `temperature: 0.0` (maksimal `0.1`).
  4. **Standarisasi Satuan:** Semua nilai gizi dinormalisasi ke **per 100 gram Berat Dapat Dimakan (BDD)**.

---

## Optimasi `cloud.uym.ac.id` (1 GB RAM, 5 GB Storage, Deploy via GitHub)
1. **GitHub Deploy Anti-OOM:**
   - **Hindari `npm run build` di server 1 GB RAM.** Aset frontend (CSS/JS) di-build di laptop (atau via GitHub Actions) lalu hasil `public/build/` siap pakai, atau pakai Livewire + Tailwind yang ringan.
   - Server saat deploy dari GitHub cukup menjalankan `composer install --no-dev --optimize-autoloader` dan `php artisan migrate --force`.
2. **MariaDB Memory Tuning:** Set `innodb_buffer_pool_size=128M` dan `performance_schema=OFF` (target ~150 MB RAM).
3. **MariaDB `FULLTEXT` Index:** Pencarian cepat tanpa Vector DB eksternal. Untuk `junwatu/indonesian-recipes` (~69.900 baris), hanya simpan `title` + `ingredients` (kolom `steps` dibuang saat *ingestion*).
4. **Visual RAG Ringan & Storage Hygiene (5 GB Aman 1 Tahun):**
   - Foto scan harian biasa **langsung dihapus** setelah dianalisis (atau auto-delete TTL 7–30 hari).
   - Hanya foto IRL yang masuk `verified_dish_memory` yang disimpan permanen setelah dikompresi (maks. `640–800px`, WebP/JPEG ~40–60 KB/foto).
   - Embedding dari Gemini Embedding API disimpan di MariaDB dan dicocokkan via *cosine similarity* langsung di PHP 8.2+ (milidetik untuk ribuan foto).
5. **Caching & API Rate-Limit:** Cache query TKPI/AKG yang sering diakses dengan Laravel Cache (`file`/`database`), dan pasang **rate-limit per user** (mis. maks. 10–15 scan/hari & 30 chat/hari) agar kuota Gemini API aman sepanjang tahun.
6. **Automasi Bawaan Laravel:** Gunakan **Laravel Scheduler (`schedule:run`) + Database Queue** (tanpa Redis/Celery).
7. **Tiered Web Search:** DuckDuckGo hanya dipanggil via HTTP dari Laravel sebagai *fallback* dengan timeout ketat saat makanan belum ada di MariaDB.

---

## Arsitektur Sistem (Plan A — Laravel)

```mermaid
flowchart LR
    U["Browser / Mobile PWA"] --> APP["Laravel (Blade/Livewire + Scheduler)"]
    APP --> V["Gemini Vision & Tool Calling (REST API)"]
    V -->|"Daftar Bahan & Estimasi Porsi"| C["Konfirmasi User: Bahan & Gram/URT"]
    C --> RAG["Hybrid Search: MariaDB FULLTEXT + PHP Visual RAG"]
    RAG -->|"Kode Pangan Terverifikasi"| CALC["Deterministic PHP/SQL Nutrition Engine"]
    CALC -->|"Hitung BDD% & Total Gizi"| AKG["Evaluasi AKG Permenkes 2019 & Flag DBMP"]
    AKG --> UI["Hasil Scan, Komposisi, Grafik %AKG"]
    AKG --> CHAT["AI Nutrition Chatbot"]
    C -->|"Foto IRL + Koreksi"| MEM[("MariaDB: verified_dish_memory & learning_queue")]
    MEM --> RAG
```

---

## Proposed Components (Eksekusi Bertahap)

### Tahap 1: Setup Laravel & Data Ingestion (`MariaDB`)
- Inisialisasi project **Laravel** di [Nutrilearn](file:///d:/Kampus/Semester%207/KKM/Nutrilearn) + migrasi skema MariaDB:
  - **`foods_tkpi`** ← [pangan_tkpi_master.csv](file:///d:/Kampus/Semester%207/KKM/Database%20Nutrition%20Food/pangan_tkpi_master.csv) (5.294 entri bersih, per 100g BDD, termasuk `natrium_mg`, `bdd_persen`, vitamin, mineral).
  - **`foods_nutrisurvey`** ← [indo.fta](file:///d:/Kampus/Semester%207/KKM/Database%20Nutrition%20Food/indo.fta) (diekstrak sekali di laptop dengan script Python).
  - **`dbmp_exchanges`** ← [dbmp_persagi.csv](file:///d:/Kampus/Semester%207/KKM/Database%20Nutrition%20Food/dbmp_persagi.csv) (164 entri: URT, standar makro, dan flag `tinggi_natrium`, `tinggi_kalium`, `tinggi_purin`, `tinggi_kolesterol`, `serat_level`).
  - **`akg_standards`** ← [akg_permenkes_2019.csv](file:///d:/Kampus/Semester%207/KKM/Database%20Nutrition%20Food/akg_permenkes_2019.csv) (26 kelompok umur/kategori; koma desimal dinormalisasi).
  - **`indonesian_recipes`** ← `junwatu/indonesian-recipes` (~69.900 resep, `title` + `ingredients` + `FULLTEXT` index).
  - **`verified_dish_memory` & `learning_queue`**: Foto IRL terkompresi, *visual embedding*, daftar `kode_pangan` terverifikasi, dan antrean pembelajaran otomatis.

### Tahap 2: Core Nutrition Engine & Menu Composer (`Laravel`)
- Fitur pencarian makanan (`FULLTEXT` ke TKPI & `indo.fta`) + penyusunan menu harian (Pagi, Siang, Malam, Selingan).
- Service kalkulator deterministik PHP: BDD%, total makro + mikro (**Natrium**, Kalium, Rasio Na:K), `% AKG`, peringatan flag DBMP, dan *Smart Food Swap*.

### Tahap 3: Food Scan & Visual RAG (`Gemini Vision REST API`)
- Upload foto → kompresi (`Intervention Image` / GD) → cek kemiripan di `verified_dish_memory` (PHP *cosine similarity*).
- Panggil **Gemini Vision** (`temperature: 0.0`, *structured output*) dengan 2–3 foto IRL mirip (*few-shot*) jika ada.
- Cocokkan komponen dengan `indonesian_recipes` & `foods_tkpi` → konfirmasi gramasi/URT di UI → hitung gizi.

### Tahap 4: Grounded Chatbot, Quality Gate & Automated Learning
- **Tiered Tool Calling:** MariaDB (`search_nutrition_db`, `get_food_detail`, `search_recipes`, `search_verified_dishes`) sebagai prioritas utama; DuckDuckGo sebagai cadangan.
- **Laravel Scheduler + Quality Gate (Full Otomatis):** Job terjadwal malam hari memproses `learning_queue`, memetakan bahan ke kode TKPI, dan menjalankan validasi aturan ketat (wajib punya `kode_pangan` TKPI valid + kewajaran gramasi per porsi) sebelum langsung berstatus `auto_verified` di `verified_dish_memory` (disertai log audit agar tetap bisa ditinjau/dihapus admin jika perlu).

---

## Status Keputusan Plan A
- **Stack:** Full Laravel + MariaDB + Direct Gemini REST API.
- **Hosting:** `cloud.uym.ac.id` (1 GB RAM / 5 GB Storage non-OS), deploy via GitHub (aset di-build di laptop/GitHub Actions).
- **Quality Gate Learning Loop:** **Full Otomatis** (lolos validasi kode TKPI & kewajaran gramasi → langsung aktif).

---

## Verification Plan
### Automated Tests
- PHPUnit / Pest test untuk *Nutrition Calculation Service* (BDD%, natrium, makro/mikro, `% AKG`) dan *Visual RAG cosine similarity*.
- Script verifikasi *CSV & `.fta` ingestion* di MariaDB.

### Manual Verification
- Uji scan foto makanan IRL dan verifikasi angka gizi 100% cocok dengan `pangan_tkpi_master.csv`.
- Uji deploy dari GitHub ke `cloud.uym.ac.id` serta jalannya *Laravel Scheduler* untuk `learning_queue` dan *auto-cleanup* foto sementara.

