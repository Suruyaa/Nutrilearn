# Implementation Plan: IMT KMK 509/2025 di Menu Composer, Penyesuaian Persentase AKG/Makro, & Ekspor Excel Siap SPSS

## Goal Description

Menambahkan 3 kapabilitas inti Ilmu Gizi dan penelitian ke **Nutrilearn UYM** berbasis pedoman resmi terbaru Kemenkes RI (**KMK No. HK.01.07/MENKES/509/2025 — PNPK Tata Laksana Obesitas Dewasa** & **Permenkes No. 28/2019 — AKG**), dengan seluruh perhitungan berjalan secara deterministik (**Zero LLM Math**):

1. **Alur Wajib Input IMT di Tab `/menu` (Clean, Tanpa Bar Stepper `1 → 2`):**
   - Setiap kali pengguna memulai sesi di **`/menu`**, halaman **Input Indeks Massa Tubuh (IMT)** muncul lebih dulu dengan tampilan bersih dan ringkas: **Jenis Kelamin, Umur (tahun), Berat Badan (kg), Tinggi Badan (cm), dan Lingkar Pinggang (cm, opsional)**. *(Bila pengguna sudah pernah mengisi sebelumnya, nilai terakhir otomatis terisi ulang sehingga tinggal cek/ubah lalu klik **`Simpan & Lanjut ke Input Makanan →`**).*
   - Tanpa pilihan radio mode koreksi dan tanpa kotak penjelasan panjang — target harian langsung otomatis menyesuaikan dari **Profil AKG** aktif dan **status IMT (KMK 509/2025)**.
   - Kartu kanan menampilkan **Hasil Analisis IMT** secara *live*: nilai IMT, klasifikasi **Asia Pasifik (Tabel 3.1 KMK 509/2025)**, **Risiko Komorbid**, status **Obesitas Sentral (Tabel 3.2)** bila lingkar pinggang diisi, **BB Ideal / BB *Adjusted***, **Faktor Koreksi AKG**, dan perbandingan **Target AKG Tabel vs Terkoreksi**.
   - Setelah klik **`Simpan & Lanjut ke Input Makanan →`**, pengguna langsung masuk ke tampilan **Menu Composer** (4 kartu metrik tanpa strip dobel — cukup 1 pill IMT bersih di header atas yang bisa diklik kapan saja untuk mengubah IMT).
2. **Penyesuaian Persentase Terhadap IMT, AKG, dan Asupan Makanan Individu:**
   - Menghitung **Estimasi Kebutuhan AKG Terkoreksi BB** dari **Profil AKG Permenkes 2019** (terpisah dari target defisit terapi):
     - **Dewasa 18–64 tahun** memakai klasifikasi IMT Asia Pasifik **KMK 509/2025 Tabel 3.1**. Dasar koreksi BB untuk estimasi AKG: Normal (`18,5–22,9`) → `BB Aktual`; BB Kurang (`<18,5`), BB Lebih (`23,0–24,9`), Obesitas I (`25,0–29,9`) → `BBI (Broca modifikasi)`; Obesitas II (`≥30,0`) → `BB Adjusted` = $\text{BBI} + 0{,}25 \times (\text{BB Aktual} - \text{BBI})$.
     - **Lansia (≥65 tahun):** klasifikasi tetap Tabel 3.1 dengan catatan KMK bahwa IMT optimal sedikit lebih tinggi; BB 23–24,9 tidak diturunkan ke BBI.
     - **Anak/remaja (<18 tahun):** klasifikasi IMT dewasa tidak berlaku. Usia 5–17 tahun dinilai dengan IMT/U (LMS WHO 2007, sesuai Permenkes 2/2020) memakai z-score; usia <5 tahun (0–59 bulan) dinilai dengan BB/U, PB/U atau TB/U (PB/U untuk <24 bulan), dan BB/PB atau BB/TB (BB/PB untuk <24 bulan) memakai LMS WHO Child Growth Standards 2006. BBI Broca tidak dipakai dan koreksi estimasi AKG memakai BB aktual anak.
     - **Atribusi rumus:** rumus Broca modifikasi dan koefisien BB Adjusted `0,25` adalah rumus praktis, **bukan** ketetapan yang dirumuskan di KMK 509/2025. KMK hal. 73 hanya menyebut rule-of-thumb `20–30 kkal/kg BB ideal` (IMT 25–30) atau `BB adjusted` (IMT >30) untuk konteks klinis/rawat inap.
     - **Faktor Koreksi:** $k = \frac{\text{BB Dasar Koreksi}}{\text{BB Referensi Tabel AKG}}$, dengan **batas aman Natrium** tidak dinaikkan melebihi batas AKG. Nilai ini adalah estimasi kebutuhan, bukan target defisit.
   - Menampilkan **Target Terapi Penurunan BB** secara terpisah untuk dewasa/lansia sesuai indikasi KMK (IMT ≥25 atau IMT 23–27,5 dengan komorbid/obesitas sentral): defisit ±500 kkal/hari, lemak <30% total kalori, target turun 5–10% BB dalam 6 bulan, laju 0,5–1 kg/minggu, serta rule-of-thumb klinis/rawat inap.
   - Menampilkan **Persentase Kecukupan (`% AKG Individu`)** + kategori **WNPG / Depkes RI** (`< 80%` Kurang, `80–110%` Cukup, `> 110%` Lebih).
   - Menampilkan **Kartu Proporsi Energi Makronutrien (Atwater 4-9-4)** langsung di **Menu Composer** dan **Pop-up Detail Rekap Mahasiswa** (misal Karbohidrat `58,6%` vs PGS `55–65%`, Protein `15,5%` vs `10–15%`, Lemak `25,9%` vs `20–<30%` / restriksi `< 30%` KMK 509/2025).
3. **Ekspor Excel (`.xlsx`) Siap Olah SPSS:**
   - Generator `.xlsx` native berbasis PHP `ZipArchive` (OOXML standar, **tanpa dependensi Composer tambahan**, hemat RAM untuk server `cloud.uym.ac.id` 1 GB).
   - 100% **SPSS-ready**: baris 1 nama variabel valid SPSS, tanpa *merged cells*/judul di atas baris 1, angka murni bertipe numerik Excel, dilengkapi kolom **kode numerik** (`Kategori_IMT_Kode`, `Obesitas_Sentral_Kode`, `Status_Energi_Kode`, dll.) dan sheet **`Codebook_SPSS`**.
   - Tersedia di **Rekap Mahasiswa (Dosen & Admin)** (ekspor semua responden & per mahasiswa) serta di **Riwayat Log Pribadi** untuk seluruh pengguna.

---

## Workflow End-to-End

```mermaid
flowchart TD
    A["Pengguna Buka Tab /menu"] --> B["Halaman Input IMT (JK, Umur, BB, TB, Lingkar Pinggang Opsional)"]
    B --> C["AnthropometryService: Hitung IMT mentah, kategori dewasa KMK 509/2025 atau IMT/U anak (z-score), lansia diberi catatan, obesitas sentral, estimasi koreksi AKG, dan target terapi terpisah"]
    C --> D["Klik 'Simpan & Lanjut ke Input Makanan'"]
    D --> E["Simpan ke Tabel users & Sinkronisasi Profil AKG Permenkes 2019"]
    E --> F["Tampilan Menu Composer (Strip Ringkasan IMT + Tombol 'Ubah IMT')"]
    F -- "Klik 'Ubah IMT' (draft menu tetap aman)" --> B
    F --> G["Cari & Masukkan Makanan TKPI / Hasil Scan Foto"]
    G --> H["NutritionCalculatorService: 28 Zat Gizi + % AKG Individu Terkoreksi + % Energi KH/P/L (Atwater)"]
    H --> I["Kartu Proporsi Energi Makronutrien (vs PGS) & Rincian Zat Gizi Mikro"]
    I --> J["Simpan Log Makan (meal_logs + meal_log_items)"]
    J --> K["Riwayat Log Pribadi -> Ekspor Excel .xlsx Siap SPSS"]
    J --> L["Rekap Mahasiswa & Pop-up Detail (Dosen/Admin) -> Ekspor Excel .xlsx 3-Sheet Siap SPSS"]
    K --> M["Import Langsung ke IBM SPSS Statistics (File -> Import Data -> Excel)"]
    L --> M
```

---

## Rumus & Standar Klinis Resmi (Zero LLM Math)

### 1. IMT, Risiko Komorbid, & Lingkar Pinggang (KMK RI No. HK.01.07/MENKES/509/2025)
- **Rumus IMT (Hal. 13):** $\text{IMT} = \frac{\text{BB (kg)}}{(\text{TB (cm)} / 100)^2}$ (2 desimal)
- **Tabel 3.1 — Klasifikasi IMT Asia Pasifik (Hal. 13):**
  | Rentang IMT ($\text{kg/m}^2$) | Klasifikasi | Risiko Komorbid | Kode SPSS (`Kategori_IMT_Kode`) |
  |---|---|---|---|
  | `< 18,5` | Berat badan kurang (*Underweight*) | Rendah *(meningkatkan risiko sakit lain)* | `1` |
  | `18,5 – 22,9` | Normal | Rata-rata | `2` |
  | `23,0 – 24,9` | Berat badan lebih (BB lebih) | Meningkat | `3` |
  | `25,0 – 29,9` | Obesitas I | Sedang | `4` |
  | `≥ 30,0` | Obesitas II | Berat | `5` |
- **Tabel 3.2 — Lingkar Pinggang Obesitas Sentral (Hal. 13, opsional):**
  - Laki-laki `> 90 cm` → Obesitas Sentral (`Obesitas_Sentral_Kode = 1`), `≤ 90 cm` → Normal (`0`)
  - Perempuan `> 80 cm` → Obesitas Sentral (`Obesitas_Sentral_Kode = 1`), `≤ 80 cm` → Normal (`0`)
- **BBI (Broca Modifikasi) & BB *Adjusted* — atribusi:**
  - $\text{BBI} = (\text{TB} - 100) \times 0{,}9$ untuk Laki-laki $\text{TB} \ge 160\text{ cm}$ / Perempuan $\text{TB} \ge 150\text{ cm}$; selain itu $\text{TB} - 100$ (fallback aman ke BB Ref AKG bila $\text{TB} \le 100\text{ cm}$). **Rumus praktis ini tidak ditetapkan dalam KMK 509/2025.**
  - $\text{BB Adjusted} = \text{BBI} + 0{,}25 \times (\text{BB Aktual} - \text{BBI})$ (dipakai sebagai dasar estimasi AKG pada Obesitas II / IMT ≥30 dewasa; **koefisien 0,25 bukan rumus dari KMK**).
  - KMK 509/2025 hal. 73 hanya menyebut *rule-of-thumb* `20–30 kkal/kg BB ideal` (IMT 25–30) atau `BB adjusted` (IMT >30) untuk pasien klinis/rawat inap.
- **Kelompok usia & klasifikasi:**
  - Dewasa 18–64 tahun: Tabel 3.1 Asia Pasifik (kode `1–5`).
  - Lansia ≥65 tahun: Tabel 3.1 dengan catatan KMK bahwa IMT optimal sedikit lebih tinggi.
  - Anak/remaja 5–17 tahun: IMT/U dengan LMS WHO 2007 (Permenkes 2/2020), kategori Gizi Buruk (`<-3 SD`, kode `7`), Gizi Kurang (`-3 s.d. <-2 SD`, kode `8`), Gizi Baik (`-2 s.d. <=+1 SD`, kode `9`), Gizi Lebih (`>+1 s.d. <=+2 SD`, kode `10`), Obesitas (`>+2 SD`, kode `11`); tanpa Broca/BB Adjusted dan tanpa ambang lingkar pinggang dewasa.
  - Anak <5 tahun (0–59 bulan): indeks BB/U (kode `1–4`), PB/U atau TB/U (kode `1–4`), dan BB/PB atau BB/TB (kode `1–6`); kategori utama `Kategori_IMT_Kode` diambil dari BB/PB atau BB/TB dengan kode `12–17`. `umur_bulan` wajib diisi untuk usia <5 tahun dan `umur_tahun` disimpan sebagai `intdiv(umur_bulan, 12)`.
  - Klasifikasi memakai IMT mentah (IMT/U dan indeks balita memakai z-score mentah); pembulatan 2 desimal hanya untuk tampilan/ekspor.
  - Data LMS WHO 2007 disimpan di `resources/data/imt_u_who_2007.json`, data LMS WHO 2006 di `resources/data/balita_who_2006.json`, keduanya disematkan ke `public/js/imt-preview.js` agar pratinjau frontend sama dengan backend.

### 2. Penyesuaian Persentase AKG & Makronutrien
- **Faktor Koreksi AKG Individu:** $k = \frac{\text{BB Dasar Koreksi}}{\text{BB Ref Tabel AKG}}$ (Natrium dibatasi $\min(\text{AKG Na}, k \times \text{AKG Na})$).
- **Kategori Kecukupan Gizi (WNPG / Depkes RI):** `< 80%` Kurang (`1`), `80–110%` Cukup (`2`), `> 110%` Lebih (`3`).
- **Proporsi Kontribusi Energi Makronutrien (Atwater `4/9/4` vs PGS & KMK 509/2025):**
  - Karbohidrat: `55% – 65%`
  - Protein: `10% – 15%`
  - Lemak: `20% – <30%` *(batas restriksi lemak `< 30%` sesuai KMK 509/2025 Hal. 32; 30,0% dihitung Berlebih)*

---

## Proposed Changes

### 1. Database & Model Layer

#### [NEW] `database/migrations/2026_12_07_000002_add_anthropometry_to_users_table.php`
Menambahkan 5 kolom nullable pada tabel `users`:
- `jenis_kelamin` (`enum('L', 'P')` nullable)
- `umur_tahun` (`unsignedTinyInteger` nullable)
- `umur_bulan` (`unsignedTinyInteger` nullable, migrasi `2026_12_24_000001_add_umur_bulan_to_users_table.php`)
- `berat_badan_kg` (`decimal(5, 2)` nullable)
- `tinggi_badan_cm` (`decimal(5, 2)` nullable)
- `lingkar_pinggang_cm` (`decimal(5, 2)` nullable)

#### [MODIFY] [User.php](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/app/Models/User.php)
- Menambahkan 5 kolom antropometri ke `#[Fillable([...])]` dan casting numerik di `casts()`.

---

### 2. Service Layer (Business Logic Deterministik)

#### [NEW] `app/Services/AnthropometryService.php`
- `evaluate(?User $user, ?AkgStandard $akg = null): array` — menghitung IMT mentah & tampilan, kategori dewasa KMK 509/2025 (`1–5`), IMT/U anak 5–17 tahun (`7–11`) beserta `imt_z_score`, atau indeks balita WHO 2006 (`status_balita`, `klasifikasi_balita_berlaku`, `umur_bulan`) dengan kategori utama kode `12–17`; kode `6` untuk data acuan yang tidak tersedia; kelompok umur (anak/dewasa muda/dewasa/lansia), catatan usia, obesitas sentral dewasa (`>90 cm` L / `>80 cm` P), BBI Broca/BB *Adjusted* (khusus dewasa), BB dasar koreksi, faktor koreksi AKG, serta `target_terapi` terpisah.
- `classifyImtU(string $gender, int $umurTahun, float $imtMentah): ?array` — z-score IMT/U metode LMS WHO 2007 dengan ekstrapolasi khusus di luar ±3 SD.
- `classifyBalita(string $gender, int $umurBulan, float $beratKg, float $tinggiCm): ?array` — z-score BB/U, PB/U atau TB/U, dan BB/PB atau BB/TB memakai LMS WHO 2006 dengan interpolasi 0,5 cm pada tabel panjang/tinggi badan; tinggi di luar rentang tabel ditandai perlu penilaian.
- `resolveAkgForDemographics(string $jenisKelamin, int $umurTahun, ?int $umurBulan = null): ?AkgStandard` — auto-mapping ke baris `akg_standards` Permenkes 2019 yang sesuai, termasuk kelompok `0 - 5 bulan` dan `6 - 11 bulan` untuk balita.
- `classifyAdequacy(?float $percent): array` — klasifikasi WNPG (`1=Kurang`, `2=Cukup`, `3=Lebih`).
- `evaluateMacroDistribution(array $macroEnergyPercent): array` — evaluasi `%` Karbohidrat (`55–65%`), Protein (`10–15%`), Lemak (`20–<30%`).

#### [MODIFY] [NutritionCalculatorService.php](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/app/Services/NutritionCalculatorService.php)
- Menerima `?User $user = null` pada `calculateMenu()` dan `summarizeLoggedItems()`.
- Mengalikan target AKG dasar dengan `correction_factor` (dengan batas aman Natrium).
- Mengembalikan `anthropometry`, `akg_evaluation.base_targets`, `akg_evaluation.adequacy_categories`, dan `macro_balance`.

#### [NEW] `app/Services/SpssExcelExportService.php`
Generator `.xlsx` native (OOXML + `ZipArchive`, zero dependency, hemat RAM):
- `buildWorkbook(array $sheets): string` — multi-sheet, bold frozen header row, auto-width, sel numerik murni (`<c><v>...</v></c>`) & inline string (`<c t="inlineStr">`).
- `exportAllStudentsRecap(): string` — 3 worksheet siap SPSS (`Data_SPSS_Responden`, `Data_SPSS_PerLog`, `Codebook_SPSS`).
- `exportSingleStudent(User $student): string` — 3 worksheet yang sama untuk 1 individu.

---

### 3. Routes & Controller Layer

#### [MODIFY] [web.php](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/routes/web.php)
- `GET /api/profile/anthropometry` & `POST /api/profile/anthropometry`
- `GET /api/menu/logs/export-xlsx`
- `GET /api/dosen/recap/export-xlsx` & `GET /api/dosen/recap/{studentId}/export-xlsx` (`role:admin,dosen`)

#### [MODIFY] [NutrilearnController.php](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/app/Http/Controllers/NutrilearnController.php)
- Handler 5 endpoint baru + pembaruan `listAkg()`, `calculateMenu()`, `saveMealLog()`, `dosenRecap()`, dan `dosenRecapDetail()`.

---

### 4. Modular Frontend Views (Blade + Alpine.js)

- **[NEW]** `resources/views/partials/tabs/menu-imt-step.blade.php` — Halaman awal Input Data Tubuh yang bersih (tanpa bar angka `1–2`): JK, umur (tahun), umur (bulan) untuk <5 tahun, BB, TB/PB, dan lingkar pinggang opsional (usia ≥18 tahun), kartu hasil analisis di kanan (IMT dewasa, IMT/U usia 5–17 tahun, atau tiga indeks WHO 2006 untuk balita), skala kategori berpanah, dan tombol **`Simpan & Lanjut ke Input Makanan →`**.
- **[MODIFY]** `resources/views/partials/tabs/menu.blade.php` — Selalu membuka halaman Input IMT lebih dulu sebelum masuk ke panel input makanan; di panel input makanan langsung tampil 4 kartu metrik (tanpa strip dobel) serta kartu **Proporsi Energi Makronutrien**.
- **[MODIFY]** `resources/views/partials/header.blade.php` — Pill status IMT ringkas di samping `Profil AKG` yang ketika diklik membuka form Input IMT di `/menu`.
- **[MODIFY]** `resources/views/partials/tabs/logs.blade.php` — Tombol **`Ekspor Excel (SPSS)`** pribadi.
- **[MODIFY]** `resources/views/partials/tabs/recap.blade.php` & `resources/views/partials/modals/student-recap-detail.blade.php` — Kolom **`IMT`**, strip IMT + lingkar pinggang + kartu proporsi makro di pop-up detail, dan tombol **`Ekspor Excel (SPSS)`** (semua & per mahasiswa).
- **[MODIFY]** `resources/views/partials/scripts.blade.php` & **[NEW]** `public/js/imt-preview.js` — State `menuStep`, `anthropometry`, `antroForm`, `liveImtPreview()` (memanggil fungsi pratinjau bersama `computeImtPreview` agar paritas dengan backend dapat diuji), `saveAnthropometryAndContinue()`, `openImtStep()`, dan sinkronisasi target AKG terkoreksi.

---

### 5. Dokumentasi API & Testing

- **[MODIFY]** `public/openapi.yaml` — Dokumentasi 5 endpoint baru.
- **[NEW]** `tests/Feature/AnthropometryAndExportTest.php` — Uji kalkulasi IMT dewasa KMK 509/2025 (termasuk batas IMT mentah), Obesitas Sentral (Tabel 3.2), BBI Broca & BB *Adjusted* (atribusi rumus praktis), koreksi AKG + batas aman Natrium, anak (<18) & lansia (≥65), pemisahan target terapi, paritas frontend-backend, proporsi makro PGS, RBAC, dan validitas `.xlsx` 3-sheet siap SPSS.

---

## Verification Plan

### Automated Tests
1. `php -l` pada seluruh file PHP + `node --check` pada blok JavaScript di `partials/scripts.blade.php`.
2. Validasi file `.xlsx` hasil `SpssExcelExportService` melalui script PHP `ZipArchive` + `SimpleXMLElement`.
3. `php artisan test --filter=AnthropometryAndExportTest` & `AuthAndRoleTest`.

### Manual Verification
1. Buka `/menu` → pastikan langsung muncul halaman **Input IMT** yang clean (tanpa bar `1–2`) → isi JK, Umur, BB, TB, dan opsional Lingkar Pinggang → cek **Hasil Analisis IMT (KMK 509/2025)** → klik **`Simpan & Lanjut ke Input Makanan →`**.
2. Susun menu → cek strip IMT, target AKG terkoreksi, dan kartu **Proporsi Energi Makronutrien** (`%` KH/Protein/Lemak vs PGS) → klik **`Ubah IMT`** dan pastikan draft makanan tetap aman.
3. Klik **`Ekspor Excel (SPSS)`** di **Riwayat Log** dan **Rekap Mahasiswa** → buka `.xlsx` di Excel / SPSS dan pastikan 3 sheet & seluruh kolom angka terbaca sebagai `Numeric / Scale`.
