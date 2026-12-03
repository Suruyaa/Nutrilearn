# Implementation Plan — Nutrilearn (Smart Nutrition Analyzer & AI Companion)

## Goal Description
Membangun **Nutrilearn**, aplikasi analisis gizi multi-device (pengembangan dari **NutriSurvey**) untuk mahasiswa gizi UYM dan pengguna umum, dengan:
1. **Kalkulator Komposisi Menu & Gizi Lengkap** (termasuk mikronutrien seperti **Natrium**, Kalium, Magnesium, Folat, Vitamin, dll.) berbasis dataset terverifikasi di [Database Nutrition Food](file:///d:/Kampus/Semester%207/KKM/Database%20Nutrition%20Food).
2. **Food Scan (Gemini Vision + RAG)**: Foto makanan → deteksi komponen bahan & estimasi porsi → *grounding* ke database TKPI, DBMP, `indo.fta`, dan resep Nusantara → kalkulasi deterministik oleh backend.
3. **Chatbot AI yang Terus Belajar (Organic IRL Visual RAG + Automated Background Learning)**: Memahami konteks gambar & profil AKG, serta terus belajar dari foto IRL pengguna tanpa halusinasi angka gizi.

---

## Arsitektur & Aturan Inti (Zero-Hallucination Policy)
- **Frontend (Thin Client):** Next.js (PWA) atau Flutter. Tidak menyimpan database utama maupun API Key.
- **Backend API:** Python (**FastAPI**) — orkestrasi langsung ke **Gemini API** (`google-genai` SDK), tanpa `9router`.
- **Database:** **MariaDB** sebagai *source of truth* tunggal.
- **Zero-Hallucination Rules:**
  1. **No LLM Math:** Seluruh perhitungan kalori, makro/mikro, BDD%, dan `% AKG` dilakukan oleh **kode Python/SQL**.
  2. **Strict RAG & Tool Calling:** AI wajib mengambil fakta gizi dari fungsi database.
  3. **Temperature:** Kunci `temperature: 0.0` (maksimal `0.1`).
  4. **Standarisasi Satuan:** Semua nilai gizi dinormalisasi ke **per 100 gram Berat Dapat Dimakan (BDD)**.

---

## Deployment & Infrastructure Tiers

Rencana dibagi menjadi dua skenario infrastruktur agar bisa langsung jalan hemat di awal (**Plan A — Fokus Utama**) dan siap di-scale nanti (**Plan B**).

### Plan A: Low-Spec Hosting (Fokus Utama Saat Ini)
Dirancang agar berjalan stabil dan cepat di **server spesifikasi rendah (1 vCPU, 1–2 GB RAM, 15–20 GB SSD)** tanpa *Out-of-Memory (OOM)*.

1. **Zero Local AI / Heavy ML Dependencies:**
   - Tidak meng-install PyTorch, TensorFlow, atau model embedding lokal.
   - Seluruh inferensi AI (Vision, Chat, & Multimodal Embedding) menggunakan **Gemini API** eksternal.
2. **Offload Frontend ke Hosting Statis/Edge Gratis:**
   - Jika memakai **Next.js (PWA)**, frontend di-*deploy* terpisah di **Vercel / Cloudflare Pages** (gratis), sehingga server VPS rendah 100% fokus menjalankan **FastAPI + MariaDB**.
3. **Backend Single-Process + In-Process Scheduler:**
   - FastAPI dijalankan dengan `uvicorn` (1–2 worker saja, hemat RAM).
   - *Automated Background Learning* memakai **APScheduler** di dalam proses FastAPI (tanpa perlu server Redis/Celery terpisah).
   - Caching query TKPI/AKG yang sering diakses menggunakan **in-memory LRU cache** (`cachetools` / `functools.lru_cache`) untuk menekan CPU & I/O MariaDB.
4. **MariaDB Low-Memory Tuning & Smart Indexing:**
   - Set `innodb_buffer_pool_size` hemat (mis. `128M–256M`).
   - Gunakan **MariaDB `FULLTEXT` Index** untuk pencarian cepat ke `foods_tkpi`, `foods_nutrisurvey`, `dbmp_exchanges`, dan `indonesian_recipes`.
   - Untuk `junwatu/indonesian-recipes` (~69.900 baris), hanya simpan kolom `title` & `ingredients` (kolom `steps` dibuang saat *ingestion* untuk menghemat ukuran database & RAM).
5. **Visual RAG Hemat RAM & Storage:**
   - Foto IRL pengguna otomatis dikompresi sebelum disimpan (maks. lebar `800px`, format WebP/JPEG ~50–100 KB).
   - Vektor `verified_dish_memory` disimpan di MariaDB (kolom JSON/BLOB). Pencarian kemiripan (*cosine similarity*) dihitung ringan di Python/NumPy (1.000 vektor × 768 dimensi hanya memakan ~3 MB RAM—tidak butuh server Vector DB terpisah).
6. **Tiered Web Search Cadangan:**
   - **DuckDuckGo (`ddgs`)** hanya dipanggil saat makanan tidak ditemukan di MariaDB (`indonesian_recipes` / TKPI) dengan timeout ketat.

---

### Plan B: High-Spec Server (Skala Lanjut — Dibahas Detail Nanti)
Disiapkan untuk migrasi saat jumlah pengguna/foto sudah sangat besar (**4+ vCPU, 8–16+ GB RAM, NVMe SSD**). Poin utama yang akan dibahas nanti:
- Arsitektur multi-container penuh dengan **Gunicorn + multi-worker Uvicorn** dan *load balancing*.
- Pemisahan *background worker* menggunakan **Redis + Celery** untuk *automated learning* & *batch indexing* berat.
- Mesin pencarian vektor khusus (**Qdrant** atau **MariaDB 11.7+ Native `VECTOR` HNSW**) untuk puluhan ribu hingga jutaan foto IRL.
- Penyimpanan foto terpisah ke **Object Storage (S3 / Cloudflare R2)** + CDN, *automated backup* MariaDB, dan *observability/monitoring*.

---

## Arsitektur Sistem (Plan A)

```mermaid
flowchart LR
    U["Thin Client (Vercel/PWA/Mobile)"] --> API["FastAPI + APScheduler (1-2 Workers)"]
    API --> V["Gemini Vision & Tool Calling"]
    V -->|"Daftar Bahan & Estimasi Porsi"| C["Konfirmasi User: Bahan & Gram/URT"]
    C --> RAG["Hybrid Search: MariaDB FULLTEXT + NumPy Visual RAG"]
    RAG -->|"Kode Pangan Terverifikasi"| CALC["Deterministic Python/SQL Engine"]
    CALC -->|"Hitung BDD% & Total Gizi"| AKG["Evaluasi AKG Permenkes 2019 & Flag DBMP"]
    AKG --> UI["Hasil Scan, Komposisi, Grafik %AKG"]
    AKG --> CHAT["AI Nutrition Chatbot"]
    C -->|"Foto IRL + Koreksi"| MEM[("MariaDB: verified_dish_memory & learning_queue")]
    MEM --> RAG
```

---

## Proposed Components (Fokus Plan A)

### 1. Database Schema & Ingestion (`MariaDB`)
Dataset dari [Database Nutrition Food](file:///d:/Kampus/Semester%207/KKM/Database%20Nutrition%20Food) dan referensi resep:
- **`foods_tkpi`** ← [pangan_tkpi_master.csv](file:///d:/Kampus/Semester%207/KKM/Database%20Nutrition%20Food/pangan_tkpi_master.csv) (5.294 entri bersih pasca-perbaikan bug desimal, per 100g BDD, termasuk `natrium_mg`, `bdd_persen`, vitamin, mineral).
- **`foods_nutrisurvey`** ← [indo.fta](file:///d:/Kampus/Semester%207/KKM/Database%20Nutrition%20Food/indo.fta) (~1,28 MB, diekstrak dengan *parser* Python khusus sebagai acuan silang & pelengkap makanan NutriSurvey).
- **`dbmp_exchanges`** ← [dbmp_persagi.csv](file:///d:/Kampus/Semester%207/KKM/Database%20Nutrition%20Food/dbmp_persagi.csv) (164 entri: URT, standar makro, dan flag `tinggi_natrium`, `tinggi_kalium`, `tinggi_purin`, `tinggi_kolesterol`, `serat_level`).
- **`akg_standards`** ← [akg_permenkes_2019.csv](file:///d:/Kampus/Semester%207/KKM/Database%20Nutrition%20Food/akg_permenkes_2019.csv) (26 kelompok umur/kategori; koma desimal dinormalisasi).
- **`indonesian_recipes`** ← `junwatu/indonesian-recipes` (~69.900 resep, hanya `title` + `ingredients` + `FULLTEXT` index agar hemat storage & RAM).
- **`verified_dish_memory` & `learning_queue`**: Menyimpan foto IRL terkompresi, *visual embedding*, daftar `kode_pangan` terverifikasi, dan antrean pembelajaran otomatis.

### 2. Core Feature: Food Scan (Gemini Vision + Konfirmasi Porsi)
1. Foto IRL dikirim ke FastAPI → dikompresi & dicek kemiripannya di `verified_dish_memory` (NumPy *cosine similarity*).
2. FastAPI memanggil **Gemini Vision** (`temperature: 0.0`, *structured output*) dengan 2–3 contoh foto mirip (*few-shot*) jika ada.
3. Jika hidangan terdeteksi, backend menarik referensi komponen dari `indonesian_recipes` / `verified_dish_memory` dan mencocokkannya ke `foods_tkpi` & `dbmp_exchanges`.
4. User mengonfirmasi/mengubah gramasi atau URT di UI → Python menghitung total zat gizi & `% AKG`.

### 3. Core Feature: NutriSurvey+ Menu Composer & Clinical Analyzer
- **Menu Builder:** Input manual/hasil scan per waktu makan + kalkulasi BDD% otomatis.
- **Full Micronutrients & Natrium:** Breakdown lengkap makro, **Natrium**, Kalium, Rasio Na:K, Serat, Vitamin, Mineral.
- **Evaluasi % AKG & Peringatan Diet:** Otomatis berdasarkan `akg_standards` + flag DBMP (`tinggi_natrium`, `tinggi_purin`, dll.) + fitur *Smart Food Swap*.

### 4. Grounded AI Chatbot + Automated Background Learning
- **Tiered Tool Calling:** Wajib cari dari MariaDB dulu (`search_nutrition_db`, `get_food_detail`, `search_recipes`, `search_verified_dishes`); `search_web_ddg` hanya sebagai cadangan konteks.
- **APScheduler + Quality Gate:** Job terjadwal di malam hari (saat trafik sepi) memproses `learning_queue`, memetakan bahan ke kode TKPI, dan memvalidasi kewajaran gramasi sebelum masuk status `pending_review` / `auto_verified`.

---

## Open Questions (Sebelum Eksekusi Plan A)
1. **Frontend:** Mulai dengan **Next.js (PWA)** atau **Flutter**?
2. **Quality Gate Learning Loop:** Hasil belajar otomatis mau **Semi-Otomatis** (`pending_review` disetujui admin/ahli gizi UYM) atau **Full Otomatis**?

---

## Verification Plan
*(Dijalankan setelah tahap implementasi Plan A disetujui)*
### Automated Tests
- Unit test *CSV & `.fta` ingestion* ke MariaDB.
- Unit test *Nutrition Engine* (BDD%, natrium, makro/mikro, `% AKG`).
- Uji penggunaan RAM & waktu respons endpoint pada konfigurasi Plan A (1–2 worker + `FULLTEXT` + NumPy Visual RAG).

### Manual Verification
- Uji scan foto makanan IRL dan verifikasi angka gizi 100% cocok dengan `pangan_tkpi_master.csv`.
- Uji koreksi menu & jalannya *background learning job* di `learning_queue`.
