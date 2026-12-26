# Implementation Plan: Guided Tour Interaktif (`Driver.js`) & Akun Khusus Testing QA di Nutrilearn UYM

## 1. Tujuan & Prinsip Desain

Menambahkan panduan interaktif (*Guided Tour*) berbasis **`driver.js`** (`github.com/nilbuild/driver.js`) ke aplikasi web **Nutrilearn UYM** agar pengguna baru (Mahasiswa & Dosen Ilmu Gizi) cepat memahami alur kerja aplikasi, sekaligus menyiapkan **akun khusus pengujian (*QA Testing Accounts*)** agar pengujian otomatis **Playwright E2E** (untuk kebutuhan QA & Tugas Akhir) tidak pernah terganggu oleh *overlay* atau *popup* tour.

### Prinsip Utama
1. **Zero Build Step & Ramah `cloud.uym.ac.id` (1 GB RAM):** Memakai bundle IIFE `driver.js` + `driver.css` yang ringan (~5–10 KB gzipped, *zero-dependency*), langsung terintegrasi dengan **Laravel Blade + Alpine.js** tanpa perlu `npm run build` di server.
2. **Steril untuk Playwright E2E (*Zero Flaky Overlay*):**
   - Setiap akun pengujian QA (`QaTestUserSeeder`) memiliki flag database `skip_guided_tour = true`, sehingga *auto-start* tour **tidak akan pernah muncul** saat akun QA login — meskipun Playwright selalu memulai setiap tes dari *browser context* baru dengan `localStorage` kosong.
   - Status selesai tour bagi pengguna biasa disimpan di **database (`tour_completed_at`)** (bukan semata `localStorage`), sehingga tidak muncul berulang kali saat pengguna ganti perangkat atau membersihkan cache browser.
3. **Kontekstual, Ringkas, & *Role-Aware*:**
   - Tour menyesuaikan *role* (`mahasiswa`, `dosen`, `admin`) dan kondisi tampilan `/menu` (`menuStep === 'imt'` vs `menuStep === 'compose'`) agar tidak pernah menyorot elemen DOM yang sedang disembunyikan oleh `x-show` Alpine.js.
   - Tombol **"Panduan"** tetap tersedia di header agar pengguna mana pun (termasuk akun QA bila suatu saat ingin menguji fitur tour secara eksplisit) dapat memutar ulang panduan kapan saja.

---

## 2. Alur Kerja & Logika Keputusan *Auto-Start* Tour

```mermaid
flowchart TD
    A["User Login ke Nutrilearn (/menu)"] --> B{"Cek user.skip_guided_tour?"}
    B -- "true (Akun QA Testing)" --> Z["Skip Auto-Start Tour (UI langsung interaktif untuk Playwright)"]
    B -- "false (User Biasa / Demo)" --> C{"Cek tour_completed_at & localStorage?"}
    C -- "Sudah selesai" --> Z
    C -- "Belum pernah" --> D["Jalankan Micro-Tour A: Pengenalan & Input Data Tubuh"]
    D --> E["User klik Selesai / Lewati"]
    E --> F["POST /api/profile/tour-complete -> simpan tour_completed_at"]
    F --> G{"User lanjut ke menuStep === 'compose' pertama kali?"}
    G -- "Ya & belum selesai compose tour" --> H["Jalankan Micro-Tour B: Menu Composer & Analisis Gizi"]
    G -- "Tidak / Sudah" --> Z
    Z --> I["Tombol 'Panduan' di Header selalu tersedia untuk replay manual"]
```

---

## 3. Spesifikasi Akun Khusus Testing QA (`QaTestUserSeeder`)

Akun QA dipisahkan dari [DemoUserSeeder.php](file:///mnt/D/Kampus/Semester%207/KKM/Nutrilearn/database/seeders/DemoUserSeeder.php) agar akun demo (`admin`, `dosen01`, `23050001`) tetap dapat dipakai untuk presentasi/demo fitur Guided Tour, sementara akun QA khusus dipakai untuk otomasi Playwright E2E.

### Daftar Akun QA yang Disiapkan

| Role | Username | Email | Password Default (Lokal/Staging) | `skip_guided_tour` | `auth_provider` | Fungsi Pengujian E2E |
|---|---|---|---|---|---|---|
| `mahasiswa` | `qa_mhs01` | `qa.mahasiswa@uym.ac.id` | `env('QA_TEST_PASSWORD', 'QaTest!2026')` | `true` | `local` | Alur lengkap Mahasiswa: Login, Input Data Tubuh (IMT/IMT-U/Balita), Menu Composer TKPI, Scan AI, Chatbot, Riwayat Log, Ekspor Excel SPSS pribadi. |
| `dosen` | `qa_dosen01` | `qa.dosen@uym.ac.id` | `env('QA_TEST_PASSWORD', 'QaTest!2026')` | `true` | `local` | Alur Dosen: Rekap Mahasiswa, modal detail log, Ekspor Excel SPSS 3-sheet, Audit Memori AI, dan batas akses non-admin (403 pada `/akun`). |
| `admin` | `qa_admin01` | `qa.admin@uym.ac.id` | `env('QA_TEST_PASSWORD', 'QaTest!2026')` | `true` | `local` | Alur Admin: Manajemen Akun (`/akun`), tambah/hapus/ubah role akun kampus, serta akses penuh seluruh modul. |
| `mahasiswa` *(opsional)* | `qa_mhs_tour` | `qa.tour@uym.ac.id` | `env('QA_TEST_PASSWORD', 'QaTest!2026')` | `false` | `local` | Khusus 1 *test spec* terpisah apabila ingin menguji perilaku *auto-start*, tombol *Lewati*, dan persistensi *Guided Tour* itu sendiri. |

### Aturan Tambahan untuk Keamanan & Stabilitas Playwright
1. **Idempoten (`updateOrCreate`):** `QaTestUserSeeder` aman dijalankan berulang kali (`php artisan db:seed --class=QaTestUserSeeder --force`) tanpa menduplikasi baris user.
2. **Keamanan Lingkungan Produksi (`cloud.uym.ac.id`):**
   - Password dibaca dari variabel lingkungan `QA_TEST_PASSWORD` (fallback lokal `QaTest!2026`).
   - Di lingkungan produksi publik, jalankan `QaTestUserSeeder` hanya jika memang diperlukan pengujian *staging/production* dengan password kuat di `.env`, atau cukup jalankan di lingkungan lokal/Docker QA.
3. **Kompatibilitas *Single-Device Session* (`active_session_id`):**
   - Karena Nutrilearn menerapkan *single-device session*, skenario Playwright yang berjalan paralel sebaiknya memetakan **1 akun QA per worker/role** (atau menjalankan *spec* pada akun yang sama secara serial) agar sesi antar-tes tidak saling menggugurkan.
4. **Lapisan Bypass Tambahan untuk Testing:**
   - Selain `skip_guided_tour = true` di level user database, skrip tour juga menghormati flag klien `localStorage.getItem('nutrilearn_tour_disabled') === '1'` dan parameter URL `?notour=1` sebagai *escape hatch* darurat.

---

## 4. Desain Alur Step Guided Tour (`Driver.js`)

Untuk menghindari error sorotan pada elemen tersembunyi (`x-show="false"`), panduan dibagi menjadi **2 Micro-Tour Kontekstual** yang singkat dan fokus:

### A. Micro-Tour 1 — Pengenalan & Input Data Tubuh (`intro`)
Berjalan saat pengguna berada di halaman awal (`/menu`, `menuStep === 'imt'`).

| Urutan | Target Selector (`data-tour`) | Judul Popover | Ringkasan Penjelasan | Visibilitas Role |
|---|---|---|---|---|
| 1 | *(tanpa target — tengah layar)* | Selamat Datang di Nutrilearn UYM | Pengenalan singkat platform analisis gizi berbasis TKPI, AKG 2019, DBMP, & AI. | Semua role |
| 2 | `[data-tour="imt-form"]` | Langkah 1: Input Data Tubuh | Isi jenis kelamin, umur (termasuk bulan untuk balita <5 tahun), berat, tinggi, dan lingkar pinggang opsional. | Semua role |
| 3 | `[data-tour="imt-preview"]` | Analisis Status Gizi Real-Time | Pratinjau otomatis IMT dewasa (KMK 509/2025), IMT/U anak-remaja, atau status balita WHO beserta kebutuhan gizi harian. | Semua role |
| 4 | `[data-tour="header-akg"]` | Profil AKG & Pintasan Data Tubuh | Profil AKG aktif otomatis tersinkronisasi dan bisa diubah kapan saja dari header. | Semua role |
| 5 | `[data-tour="nav-core"]` *(desktop)* / `[data-tour="mobile-menu-btn"]` *(mobile)* | Navigasi Fitur Utama | Akses Menu Composer, Scan Makanan AI, Chatbot Gizi anti-halusinasi, dan Riwayat Log (Ekspor SPSS). | Semua role |
| 6 | `[data-tour="nav-dosen"]` | Panel Dosen & Audit | Pantau Rekap Mahasiswa (Ekspor Excel 3-sheet siap SPSS) dan Audit Memori AI. | `dosen`, `admin` |
| 7 | `[data-tour="nav-admin"]` | Manajemen Akun Kampus | Kelola pendaftaran email kampus dan pengaturan hak akses role pengguna. | `admin` |

### B. Micro-Tour 2 — Panduan Menu Composer (`compose`)
Berjalan otomatis **hanya sekali** saat pengguna (non-QA) pertama kali menekan **"Simpan & Lanjut ke Input Makanan"** dan masuk ke `menuStep === 'compose'`, atau saat pengguna menekan tombol **"Panduan"** ketika sedang berada di tampilan Menu Composer.

| Urutan | Target Selector (`data-tour`) | Judul Popover | Ringkasan Penjelasan |
|---|---|---|---|
| 1 | `[data-tour="compose-search"]` | Cari 5.294 Bahan TKPI | Ketik minimal 2 huruf nama makanan lalu klik **+ Tambah** ke daftar menu. |
| 2 | `[data-tour="compose-list"]` | Atur Gramasi & Simpan Log | Ubah berat (gram), pilih waktu makan, lalu klik **Simpan Log** agar tercatat di riwayat & rekap. |
| 3 | `[data-tour="compose-metrics"]` | Ringkasan 4 Metrik Utama | Pantau progres Energi, Natrium (batas aman), Protein, dan Kalium/Rasio Na:K terhadap AKG individu. |
| 4 | `[data-tour="compose-analysis"]` | Proporsi Makro & 28 Zat Gizi | Lihat keseimbangan Karbo/Protein/Lemak (Atwater) dan klik **Data Lengkap** untuk 28 zat gizi mikro. |

### C. Opsi Tahap Lanjutan — `Driver.js Hints` (Opsional)
Setelah tour utama stabil, modul terpisah `driver.js/hints` (*pulsing beacons* non-intrusif) dapat ditambahkan sebagai fase kedua untuk tooltip istilah klinis (mis. *Faktor Kebutuhan*, *Rasio Na:K*, *Ekspor Excel SPSS*) tanpa memblokir layar.

---

## 5. Rencana Perubahan File (Modular & Terisolasi)

> **Catatan:** Daftar di bawah adalah rencana implementasi. Belum ada kode aplikasi yang diubah pada tahap dokumen ini.

### 1. Database & Model
- **[NEW] `database/migrations/2026_12_26_000001_add_guided_tour_fields_to_users_table.php`**
  - Tambah kolom `skip_guided_tour` (`boolean`, default `false`, after `auth_provider`).
  - Tambah kolom `tour_completed_at` (`timestamp`, nullable, after `skip_guided_tour`).
  - Tambah kolom `compose_tour_completed_at` (`timestamp`, nullable, after `tour_completed_at`).
- **[MODIFY] `app/Models/User.php`**
  - Tambahkan 3 kolom ke `#[Fillable]` dan `casts()` (`boolean`, `datetime`).
  - Tambahkan helper `shouldAutoStartIntroTour(): bool` dan `shouldAutoStartComposeTour(): bool` (mengembalikan `false` jika `skip_guided_tour === true`).
- **[NEW] `database/seeders/QaTestUserSeeder.php`**
  - Membuat akun `qa_mhs01`, `qa_dosen01`, `qa_admin01` (`skip_guided_tour = true`) dan opsional `qa_mhs_tour` (`skip_guided_tour = false`).

### 2. Routes & Controller
- **[MODIFY] `routes/web.php`**
  - Tambah `POST /api/profile/tour-status` di dalam grup middleware `auth`.
- **[MODIFY] `app/Http/Controllers/NutrilearnController.php`**
  - Tambah method `updateTourStatus(Request $request)` untuk menyimpan status selesai/lewati (`scope`: `intro` | `compose` | `all`) ke kolom timestamp user.
  - Kirim konfigurasi tour aman ke view `nutrilearn.blade.php` (atau lewat `$user` yang sudah tersedia di view).

### 3. Aset & Frontend Modular (Tanpa `npm run build`)
- **[NEW] `public/vendor/driverjs/driver.css` & `public/vendor/driverjs/driver.js.iife.js`**
  - Diunduh sekali dan disimpan lokal di `public/vendor/driverjs/` agar tetap 100% berfungsi di Docker lokal / jaringan kampus tanpa ketergantungan CDN saat tes Playwright *(alternatif: CDN jsDelivr `https://cdn.jsdelivr.net/npm/driver.js@latest/dist/...`)*.
- **[NEW] `public/css/nutrilearn-tour.css`**
  - Override styling popover Driver.js agar selaras dengan tema Nutrilearn (`#6D28D9` / `#4C0B8C`, sudut `rounded-2xl`, font `Plus Jakarta Sans` & `Inter`, mendukung `prefers-reduced-motion`).
- **[NEW] `public/js/nutrilearn-tour.js`**
  - Modul mandiri `window.NutrilearnTour` berisi:
    - Definisi step `intro` (role-aware & mobile-aware) dan `compose`.
    - Label tombol Bahasa Indonesia: `Lanjut`, `Kembali`, `Selesai`, `Lewati`, indikator `{{current}} dari {{total}}`.
    - Sinkronisasi ke `POST /api/profile/tour-status` saat klik **Selesai**, **Lewati**, atau menutup popover (`onDestroyed`).
    - Guard otomatis: abaikan auto-start jika `skipGuidedTour === true`, `?notour=1`, atau `localStorage.nutrilearn_tour_disabled === '1'`.
- **[MODIFY] `resources/views/nutrilearn.blade.php`**
  - Load `driver.css`, `nutrilearn-tour.css`, `driver.js.iife.js`, dan `nutrilearn-tour.js` dengan cache-busting `?v={{ filemtime(...) }}`.
- **[MODIFY] `resources/views/partials/header.blade.php`**
  - Tambah tombol ringkas **Panduan** (`data-testid="btn-start-tour"`, `@click="startGuidedTour(true)"`) serta atribut `data-tour="header-akg"` dan `data-tour="mobile-menu-btn"`.
- **[MODIFY] `resources/views/partials/sidebar.blade.php`**
  - Tambah atribut `data-tour="nav-core"`, `data-tour="nav-dosen"`, dan `data-tour="nav-admin"`.
- **[MODIFY] `resources/views/partials/tabs/menu-imt-step.blade.php`**
  - Tambah atribut `data-tour="imt-form"` dan `data-tour="imt-preview"`.
- **[MODIFY] `resources/views/partials/tabs/menu.blade.php`**
  - Tambah atribut `data-tour="compose-search"`, `data-tour="compose-list"`, `data-tour="compose-metrics"`, dan `data-tour="compose-analysis"`.
- **[MODIFY] `resources/views/partials/scripts.blade.php`**
  - Tambah pemanggilan `this.maybeStartIntroTour()` di `init()`, `this.maybeStartComposeTour()` setelah `menuStep = 'compose'`, dan `this.startGuidedTour(force)`.

---

## 6. Rencana Verifikasi (Setelah Tahap Implementasi)

### A. Automated Feature Tests (PHPUnit)
- **[NEW] `tests/Feature/GuidedTourAndQaAccountTest.php`**
  1. Verifikasi `QaTestUserSeeder` membuat 3 akun QA (`qa_mhs01`, `qa_dosen01`, `qa_admin01`) dengan `skip_guided_tour === true` dan `shouldAutoStartIntroTour() === false`.
  2. Verifikasi akun biasa/demo memiliki `skip_guided_tour === false` dan `shouldAutoStartIntroTour() === true`.
  3. Verifikasi `POST /api/profile/tour-status` mengisi `tour_completed_at` / `compose_tour_completed_at` sehingga `shouldAutoStart*Tour()` menjadi `false` pada kunjungan berikutnya.
  4. Verifikasi idempotensi seeder (dijalankan 2x tidak menyebabkan error duplikat).

### B. Verifikasi Manual & Browser (Desktop & Mobile)
1. **Login sebagai `23050001` (akun demo biasa):** pastikan Micro-Tour 1 muncul otomatis, hanya menampilkan step Mahasiswa (tanpa step Dosen/Admin), lalu klik **Selesai** → refresh halaman → pastikan tidak muncul lagi.
2. **Simpan Data Tubuh → masuk Menu Composer:** pastikan Micro-Tour 2 muncul sekali, menyorot 4 area Menu Composer dengan rapi.
3. **Login sebagai `qa_mhs01`, `qa_dosen01`, `qa_admin01` (akun QA):** pastikan **tidak ada overlay Driver.js yang muncul otomatis** bahkan di *incognito window* baru.
4. **Klik tombol `Panduan` di header pada akun QA:** pastikan tour tetap bisa dipicu secara manual bila diperlukan.
5. **Uji viewport mobile (`375×812`):** pastikan popover tidak terpotong ke luar layar dan tidak menyangkut pada sidebar tertutup.

### C. Checklist Deploy ke `cloud.uym.ac.id` (Setelah Implementasi Selesai)
```bash
php artisan migrate --force
php artisan optimize:clear && php artisan optimize
# Jalankan seeder QA hanya jika akun QA diperlukan di server tersebut:
# php artisan db:seed --class=QaTestUserSeeder --force
```
*(Tidak perlu `npm run build`.)*

---

## 7. Catatan Arsitektur Playwright Node.js (`@playwright/test` + `@playwright/mcp`)

Sebagai acuan tahap pengujian E2E otomatis (TA QA Software):

1. **Pemisahan Peran Paket Node.js Resmi Microsoft:**
   - **`@playwright/test` (Playwright Test Runner):** Inti *test suite* E2E otomatis berbasis Node.js/TypeScript dengan pola **Page Object Model (POM)**. Berjalan deterministik (`npx playwright test`) dan menghasilkan artefak bukti objektif (HTML Report, Trace `.zip`, screenshot, video).
   - **`@playwright/mcp` (`npx @playwright/mcp@latest`):** Server MCP berbasis Node.js untuk membantu tahap *exploratory testing*, inspeksi *accessibility tree*/DOM nyata, pencarian locator (`getByRole`, `data-testid`), dan debugging interaktif bersama AI Agent.
2. **Isolasi Lingkungan Eksekusi (Anti-OOM `cloud.uym.ac.id`):**
   - `@playwright/test`, `@playwright/mcp`, dan binary browser Chromium **hanya dijalankan di laptop/lokal QA** (menembak `http://localhost:8000` Docker atau URL staging/kampus), **tidak pernah** dipasang di server `cloud.uym.ac.id` (1 GB RAM / 5 GB Storage).
3. **Sinkronisasi dengan Onboarding Aktual (`onboarding_completed_at`):**
   - Karena tabel `users` sudah memiliki kolom `onboarding_completed_at` (`needsOnboarding()`), akun testing QA di `QaTestUserSeeder` langsung mengisi `onboarding_completed_at = now()` agar kebal dari *auto-start* panduan/tour sejak login pertama tanpa menunggu migrasi tambahan.

