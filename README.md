# Nutrilearn — NutriSurvey+ & Zero-Hallucination AI Nutrition Analyzer

Aplikasi analisis gizi berbasis **Full Laravel + MariaDB + Direct Gemini REST API** untuk mahasiswa Ilmu Gizi UYM. Dirancang khusus untuk **Plan A (Low-Spec Hosting: 1 GB RAM / 5 GB Storage di `cloud.uym.ac.id`)** dengan deploy via GitHub.

## Fitur Utama
- **Menu Composer (NutriSurvey+):** Pencarian `FULLTEXT` ke 5.294 bahan TKPI 2019 & 1.105 referensi NutriSurvey (`indo.fta`), perhitungan deterministik BDD%, **Natrium**, Kalium, Rasio Na:K, `% AKG` (Permenkes 2019), peringatan klinis DBMP PERSAGI, dan *Smart Food Swap*.
- **Scan Makanan AI (Gemini Vision + IRL Visual RAG):** Unggah foto makanan IRL → kompresi otomatis (~50KB) → Gemini Vision (`temperature: 0.0`) mendeteksi bahan → *grounding* ke TKPI & resep Nusantara → konfirmasi porsi sebelum dihitung oleh PHP/SQL.
- **Chatbot Gizi Anti-Halusinasi:** 100% angka gizi diambil dari MariaDB (dengan sitasi `[TKPI]`, `[DBMP]`, `[AKG 2019]`), plus *fallback* DuckDuckGo untuk konteks tambahan.
- **Automated Background Learning (Quality Gate Full Otomatis):** Koreksi user masuk `learning_queue` → diproses otomatis oleh `php artisan nutrilearn:learn` (validasi kode TKPI + kewajaran gramasi) → masuk `verified_dish_memory` + *auto-cleanup* foto sementara.

## Menjalankan Secara Lokal (Docker)
```bash
docker compose up -d --build
docker exec nutrilearn_app php artisan migrate --force
docker exec nutrilearn_app php artisan nutrilearn:ingest --fresh
docker exec nutrilearn_app php artisan storage:link
```
Buka `http://localhost:8000` di browser. Isi `GEMINI_API_KEY` di `.env` untuk mengaktifkan Gemini Vision & Chatbot.

## Deploy via GitHub ke `cloud.uym.ac.id` (1 GB RAM / 5 GB Storage)
1. Push repository ini ke GitHub.
2. Di panel `cloud.uym.ac.id`, hubungkan repo GitHub dan set variabel `.env` (`DB_*`, `GEMINI_API_KEY`, `APP_KEY`).
3. Jalankan perintah deploy (tanpa `npm run build` agar Anti-OOM):
   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan migrate --force
   php artisan nutrilearn:ingest
   php artisan storage:link
   php artisan config:cache && php artisan route:cache
   ```
4. Tambahkan cron job untuk *automated learning* & *auto-cleanup* foto sementara:
   ```cron
   * * * * * cd /path/to/nutrilearn && php artisan schedule:run >> /dev/null 2>&1
   ```

## Opsional: Import 69.900 Resep Nusantara (`junwatu/indonesian-recipes`)
Jalankan sekali dari laptop (hanya menyimpan `title` + `ingredients`, tanpa `steps` agar hemat storage):
```bash
pip install datasets pymysql
python scripts/ingest_recipes_hf.py --host 127.0.0.1 --port 3306 --user nutrilearn --password nutrilearn_secret --db nutrilearn
```
