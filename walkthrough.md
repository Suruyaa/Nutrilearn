# Walkthrough — Nutrilearn (Plan A: Full Laravel + MariaDB)

Implementasi awal **Nutrilearn** sesuai [plan_a_low_spec.md](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/plan_a_low_spec.md) telah selesai dibangun, di-ingest ke MariaDB, dan lolos seluruh pengujian otomatis.

---

## Ringkasan Perubahan

### 1. Infrastruktur Lokal & Optimasi `cloud.uym.ac.id` (1 GB RAM / 5 GB Storage)
- [docker-compose.yml](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/docker-compose.yml) & [Dockerfile](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/docker/php/Dockerfile): Container PHP 8.4 (GD WebP/JPEG, PDO MySQL, Composer 2) + MariaDB 10.11.
- [my.cnf](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/docker/mariadb/my.cnf): Konfigurasi *low-memory* (`innodb_buffer_pool_size = 128M`, `performance_schema = OFF`, `ft_min_word_len = 2`).
- [nutrilearn.php](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/config/nutrilearn.php): Konfigurasi Gemini API (`temperature: 0.0`), batas kuota harian (`15 scan/hari`, `30 chat/hari`), TTL foto sementara (`7 hari`), dan aturan *Quality Gate* Full Otomatis.

### 2. Skema MariaDB & Data Ingestion
- **6 Migrasi MariaDB** di `database/migrations/2026_11_30_000001..000006_*.php`: `foods_tkpi`, `foods_nutrisurvey`, `dbmp_exchanges`, `akg_standards`, `indonesian_recipes` (tanpa `steps`), `meal_logs`, `meal_log_items`, `verified_dish_memory`, `learning_queue`, `chat_messages`, dan `api_usage_logs`.
- [extract_indo_fta.py](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/scripts/extract_indo_fta.py): Mengekstrak **1.105 entri** dari database biner NutriSurvey [indo.fta](file:///d:/Kampus/Semester%207/KKM/Database%20Nutrition%20Food/indo.fta) ke `database/data/foods_nutrisurvey.csv`.
- [IngestNutritionData.php](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/app/Console/Commands/IngestNutritionData.php) (`php artisan nutrilearn:ingest`): Mengimpor seluruh dataset ke MariaDB:
  - **TKPI 2019 Master (sudah bebas bug desimal):** `5.294` entri
  - **NutriSurvey (`indo.fta`):** `1.105` entri
  - **DBMP PERSAGI:** `164` entri
  - **AKG Permenkes 2019:** `26` kelompok umur/kategori
- [ingest_recipes_hf.py](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/scripts/ingest_recipes_hf.py): Script opsional satu kali untuk streaming `junwatu/indonesian-recipes` (`title` + `ingredients`) ke MariaDB.

### 3. Core Services, Controller, & UI Anti-OOM
- [NutritionCalculatorService.php](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/app/Services/NutritionCalculatorService.php): Kalkulator deterministik PHP (*No LLM Math*) dengan rumus BDD%, total makro + mikronutrien lengkap (**Natrium**, Kalium, Rasio Na:K, Serat, Kalsium, Besi, Magnesium, Seng, Vitamin), evaluasi `% AKG`, peringatan klinis DBMP, dan *Smart Food Swap*.
- [VisualRagService.php](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/app/Services/VisualRagService.php): Kompresi foto IRL (maks. `800px` JPEG via PHP GD) + pencarian *cosine similarity* murni di PHP 8.4.
- [GeminiApiService.php](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/app/Services/GeminiApiService.php) & [DuckDuckGoService.php](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/app/Services/DuckDuckGoService.php): Klien langsung ke Gemini REST API (`temperature: 0.0`, tanpa `9router`) + DuckDuckGo sebagai *fallback* Tier 2.
- [ProcessLearningQueue.php](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/app/Console/Commands/ProcessLearningQueue.php) (`php artisan nutrilearn:learn`) & [console.php](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/routes/console.php): *Quality Gate* **Full Otomatis** terjadwal tiap pukul 02:00 + *auto-cleanup* foto scan sementara.
- [NutrilearnController.php](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/app/Http/Controllers/NutrilearnController.php) & [nutrilearn.blade.php](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/resources/views/nutrilearn.blade.php): Antarmuka web 4 tab (*Menu Composer*, *Scan Makanan AI*, *Chatbot Gizi*, *Memori & Audit*) tanpa perlu `npm run build` di server 1 GB RAM.

---

## Hasil Verifikasi & Pengujian

### 1. Automated Tests ([NutrilearnTest.php](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/tests/Feature/NutrilearnTest.php))
Dijalankan langsung terhadap MariaDB (`docker exec nutrilearn_app php artisan test --filter=NutrilearnTest`):
- `homepage renders successfully` — **PASS**
- `food search finds sate sapi with sodium` (`FP0463`: `306 kkal`, `18g protein`, `972mg natrium`) — **PASS**
- `deterministic nutrition calculator bdd and akg` (150g Nasi + 100g Sate sapi = `576 kkal`, `973.5mg natrium`) — **PASS**
- `visual rag cosine similarity` — **PASS**
- `full auto quality gate learning loop` (`/api/scan/confirm` → `nutrilearn:learn` → `auto_verified` di `verified_dish_memory`) — **PASS**
- **Total:** `5 passed (19 assertions)`

### 2. Pengukuran RAM Aktual (Target Plan A: 1 GB RAM)
Hasil `docker stats --no-stream`:
- `nutrilearn_app` (Laravel PHP 8.4): **45.28 MiB**
- `nutrilearn_mariadb` (MariaDB 10.11 + seluruh dataset & `FULLTEXT` index): **111.1 MiB**
- **Total pemakaian RAM:** **~156,4 MiB** (<16% dari batas 1 GB di `cloud.uym.ac.id`).

---

## Langkah Berikutnya untuk Anda
1. Buka aplikasi secara lokal di `http://localhost:8000` untuk mencoba **Menu Composer**, pencarian TKPI, dan kalkulator Natrium / `% AKG`.
2. Isi `GEMINI_API_KEY=...` di [`.env`](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/.env) untuk langsung mencoba fitur **Scan Makanan AI** dan **Chatbot Gizi**.
3. Panduan deploy ke `cloud.uym.ac.id` via GitHub tersedia di [README.md](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/README.md).

---

## Update: Sistem Akun 3 Role & Validasi Email Kampus UYM

### Perubahan yang Ditambahkan
- **Migrasi RBAC & Kepemilikan Data:** [2026_12_03_000001_add_roles_and_uym_fields_to_users_table.php](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/database/migrations/2026_12_03_000001_add_roles_and_uym_fields_to_users_table.php) menambah `username` (NIM/NIDN), `role` (`admin` / `dosen` / `mahasiswa`), `prodi`, `akg_standard_id`, `auth_provider`, `uym_external_id`, serta `user_id` pada `meal_logs`, `chat_messages`, dan `api_usage_logs`.
- **Middleware & Validasi Email Kampus:** [EnsureUserRole.php](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/app/Http/Middleware/EnsureUserRole.php) dan [UymAuthService.php](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/app/Services/UymAuthService.php) membatasi pendaftaran hanya ke domain email resmi kampus (`ALLOWED_EMAIL_DOMAINS=uym.ac.id,student.uym.ac.id`) sekaligus menyiapkan *JWT claim mapper* (`college_id === 041105`) jika nanti disambungkan ke SSO resmi UYM.
- **Autentikasi & UI per Role:** [AuthController.php](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/app/Http/Controllers/AuthController.php), [login.blade.php](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/resources/views/auth/login.blade.php), [register.blade.php](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/resources/views/auth/register.blade.php), dan pembaruan tab dinamis di [nutrilearn.blade.php](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/resources/views/nutrilearn.blade.php).
- **Akun Demo ([DemoUserSeeder.php](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/database/seeders/DemoUserSeeder.php)):**
  - **Admin:** `admin@uym.ac.id` / `admin123`
  - **Dosen:** `dosen@uym.ac.id` / `dosen123`
  - **Mahasiswa:** `mahasiswa@uym.ac.id` (atau NIM `23050001`) / `mahasiswa123`

### Verifikasi Pengujian ([AuthAndRoleTest.php](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/tests/Feature/AuthAndRoleTest.php) + [NutrilearnTest.php](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/tests/Feature/NutrilearnTest.php))
- **Total:** `10 passed (40 assertions)` — mencakup redirect tamu ke `/login`, penolakan email non-kampus (`@gmail.com`), pembatasan `403 Forbidden` per role (`mahasiswa`, `dosen`, `admin`), validasi `college_id = 041105`, serta seluruh fitur gizi inti.
