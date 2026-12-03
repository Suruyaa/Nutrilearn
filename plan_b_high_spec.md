# Plan B — Nutrilearn (High-Spec Server / Skala Lanjut — Dibahas Nanti)

> [!NOTE]
> Dokumen ini adalah kerangka awal untuk migrasi ke server spesifikasi tinggi (**4+ vCPU, 8–16+ GB RAM, NVMe SSD**) ketika trafik pengguna dan koleksi foto IRL sudah besar. Detail konfigurasi akan dibahas lebih lanjut setelah **Plan A** berjalan.

## Target Infrastruktur
- **Server:** VPS / Cloud Dedicated (**4+ vCPU, 8–16+ GB RAM, NVMe SSD**) atau orkestrasi multi-container.
- **Database:** **MariaDB 11.7+** (dengan dukungan *native* `VECTOR` + HNSW index) atau MariaDB + **Qdrant** terpisah.
- **Aturan Inti:** Tetap mempertahankan 100% aturan *Zero-Hallucination* dari Plan A (FastAPI + MariaDB + Direct Gemini API).

---

## Komponen Upgrade dari Plan A → Plan B (Poin Pembahasan Nanti)

1. **Multi-Worker API & Load Balancing:**
   - Menjalankan FastAPI dengan **Gunicorn + multi-worker Uvicorn** di belakang reverse proxy (Nginx / Traefik / Caddy).
2. **Task Queue Terpisah (`Redis + Celery / RQ`):**
   - Memindahkan *automated background learning*, *batch embedding*, dan pemrosesan resep dari `APScheduler` *in-process* ke worker terpisah agar API utama tetap responsif meski beban berat.
   - Menggunakan **Redis** untuk distributed cache (menggantikan in-memory LRU cache).
3. **Dedicated Vector Search:**
   - Mengganti pencarian NumPy di RAM dengan **MariaDB Native `VECTOR` (HNSW)** atau **Qdrant** untuk menangani puluhan ribu hingga jutaan foto IRL dengan latensi milidetik.
4. **Object Storage & CDN:**
   - Memindahkan seluruh foto IRL dari disk lokal VPS ke **Object Storage (S3 / Cloudflare R2 / MinIO)** + CDN.
5. **Dataset Resep & Enrichments Penuh:**
   - Menyimpan versi penuh `junwatu/indonesian-recipes` (termasuk `steps` bila diperlukan untuk fitur panduan masak sehat).
6. **Observability, Security & Backup:**
   - Automated daily backup MariaDB, rate-limiting terpusat di Redis, dan monitoring (Prometheus / Grafana / Sentry).
