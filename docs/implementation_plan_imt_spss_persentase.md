# Implementation Plan: IMT KMK 509/2025 di Menu Composer, Penyesuaian Persentase AKG/Makro, & Ekspor Excel Siap SPSS

## Goal Description

Menambahkan 3 kapabilitas inti Ilmu Gizi dan penelitian ke **Nutrilearn UYM** berbasis pedoman resmi terbaru Kemenkes RI (**KMK No. HK.01.07/MENKES/509/2025 — PNPK Tata Laksana Obesitas Dewasa** & **Permenkes No. 28/2019 — AKG**), dengan seluruh perhitungan berjalan secara deterministik (**Zero LLM Math**):

1. **Alur Wajib Input IMT di Tab `/menu` (Clean, Tanpa Bar Stepper `1 → 2`):**
   - Setiap kali pengguna memulai sesi di **`/menu`**, halaman **Input Indeks Massa Tubuh (IMT)** muncul lebih dulu dengan tampilan bersih dan ringkas: **Jenis Kelamin, Umur (tahun), Berat Badan (kg), Tinggi Badan (cm), dan Lingkar Pinggang (cm, opsional)**. *(Bila pengguna sudah pernah mengisi sebelumnya, nilai terakhir otomatis terisi ulang sehingga tinggal cek/ubah lalu klik **`Simpan & Lanjut ke Input Makanan →`**).*
   - Tanpa pilihan radio mode koreksi dan tanpa kotak penjelasan panjang — target harian langsung otomatis menyesuaikan dari **Profil AKG** aktif dan **status IMT (KMK 509/2025)**.
   - Kartu kanan menampilkan **Hasil Analisis IMT** secara *live*: nilai IMT, klasifikasi **Asia Pasifik (Tabel 3.1 KMK 509/2025)**, **Risiko Komorbid**, status **Obesitas Sentral (Tabel 3.2)** bila lingkar pinggang diisi, **BB Ideal / BB *Adjusted***, **Faktor Koreksi AKG**, dan perbandingan **Target AKG Tabel vs Terkoreksi**.
   - Setelah klik **`Simpan & Lanjut ke Input Makanan →`**, pengguna langsung masuk ke tampilan **Menu Composer** (4 kartu metrik tanpa strip dobel — cukup 1 pill IMT bersih di header atas yang bisa diklik kapan saja untuk mengubah IMT).
2. **Penyesuaian Persentase Terhadap IMT, AKG, dan Asupan Makanan Individu:**
   - Menghitung **Target AKG Individu Terkoreksi** dari **Profil AKG Permenkes 2019** berdasarkan dasar berat badan sesuai **KMK 509/2025 (Hal. 73)**:
     - **Normal (`IMT 18,5–22,9`)** → `BB Aktual`
     - **BB Kurang (`< 18,5`), BB Lebih (`23,0–24,9`), Obesitas I (`25,0–29,9`)** → `BB Ideal (Broca Modifikasi)`
     - **Obesitas II (`≥ 30,0`)** → `BB Adjusted` = $\text{BBI} + 0{,}25 \times (\text{BB Aktual} - \text{BBI})$
     - **Faktor Koreksi:** $k = \frac{\text{BB Dasar Koreksi}}{\text{BB Referensi Tabel AKG}}$, dengan **batas aman Natrium** tidak dinaikkan melebihi batas AKG.
   - Menampilkan **Persentase Kecukupan (`% AKG Individu`)** + kategori **WNPG / Depkes RI** (`< 80%` Kurang, `80–110%` Cukup, `> 110%` Lebih).
   - Menampilkan **Kartu Proporsi Energi Makronutrien (Atwater 4-9-4)** langsung di **Menu Composer** dan **Pop-up Detail Rekap Mahasiswa** (misal Karbohidrat `58,6%` vs PGS `55–65%`, Protein `15,5%` vs `10–15%`, Lemak `25,9%` vs `20–30%` / restriksi `< 30%` KMK 509/2025).
3. **Ekspor Excel (`.xlsx`) Siap Olah SPSS:**
   - Generator `.xlsx` native berbasis PHP `ZipArchive` (OOXML standar, **tanpa dependensi Composer tambahan**, hemat RAM untuk server `cloud.uym.ac.id` 1 GB).
   - 100% **SPSS-ready**: baris 1 nama variabel valid SPSS, tanpa *merged cells*/judul di atas baris 1, angka murni bertipe numerik Excel, dilengkapi kolom **kode numerik** (`Kategori_IMT_Kode`, `Obesitas_Sentral_Kode`, `Status_Energi_Kode`, dll.) dan sheet **`Codebook_SPSS`**.
   - Tersedia di **Rekap Mahasiswa (Dosen & Admin)** (ekspor semua responden & per mahasiswa) serta di **Riwayat Log Pribadi** untuk seluruh pengguna.

---

## Workflow End-to-End

```mermaid
flowchart TD
    A["Pengguna Buka Tab /menu"] --> B["Halaman Input IMT (JK, Umur, BB, TB, Lingkar Pinggang Opsional)"]
    B --> C["AnthropometryService (KMK 509/2025): Hitung IMT, Kategori Asia Pasifik, Risiko Komorbid, Obesitas Sentral, BBI / BB Adjusted"]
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
- **BBI (Broca Modifikasi) & BB *Adjusted* (Hal. 73):**
  - $\text{BBI} = (\text{TB} - 100) \times 0{,}9$ untuk Laki-laki $\text{TB} \ge 160\text{ cm}$ / Perempuan $\text{TB} \ge 150\text{ cm}$; selain itu $\text{TB} - 100$ (fallback aman ke BB Ref AKG bila $\text{TB} \le 100\text{ cm}$).
  - $\text{BB Adjusted} = \text{BBI} + 0{,}25 \times (\text{BB Aktual} - \text{BBI})$ (dipakai sebagai dasar koreksi pada **Obesitas II / IMT `≥ 30`**).

### 2. Penyesuaian Persentase AKG & Makronutrien
- **Faktor Koreksi AKG Individu:** $k = \frac{\text{BB Dasar Koreksi}}{\text{BB Ref Tabel AKG}}$ (Natrium dibatasi $\min(\text{AKG Na}, k \times \text{AKG Na})$).
- **Kategori Kecukupan Gizi (WNPG / Depkes RI):** `< 80%` Kurang (`1`), `80–110%` Cukup (`2`), `> 110%` Lebih (`3`).
- **Proporsi Kontribusi Energi Makronutrien (Atwater `4/9/4` vs PGS & KMK 509/2025):**
  - Karbohidrat: `55% – 65%`
  - Protein: `10% – 15%`
  - Lemak: `20% – 30%` *(batas restriksi lemak `< 30%` sesuai KMK 509/2025 Hal. 32)*

---

## Proposed Changes

### 1. Database & Model Layer

#### [NEW] `database/migrations/2026_12_07_000002_add_anthropometry_to_users_table.php`
Menambahkan 5 kolom nullable pada tabel `users`:
- `jenis_kelamin` (`enum('L', 'P')` nullable)
- `umur_tahun` (`unsignedTinyInteger` nullable)
- `berat_badan_kg` (`decimal(5, 2)` nullable)
- `tinggi_badan_cm` (`decimal(5, 2)` nullable)
- `lingkar_pinggang_cm` (`decimal(5, 2)` nullable)

#### [MODIFY] [User.php](file:///d:/Kampus/Semester%207/KKM/Nutrilearn/app/Models/User.php)
- Menambahkan 5 kolom antropometri ke `#[Fillable([...])]` dan casting numerik di `casts()`.

---

### 2. Service Layer (Business Logic Deterministik)

#### [NEW] `app/Services/AnthropometryService.php`
- `evaluate(?User $user, ?AkgStandard $akg = null): array` — menghitung IMT, kategori KMK 509/2025 + kode SPSS (`1–5`) + risiko komorbid, status obesitas sentral dari lingkar pinggang (`>90 cm` L / `>80 cm` P), BBI Broca, BB *Adjusted*, BB dasar koreksi, dan faktor koreksi AKG.
- `resolveAkgForDemographics(string $jenisKelamin, int $umurTahun): ?AkgStandard` — auto-mapping ke baris `akg_standards` Permenkes 2019 yang sesuai.
- `classifyAdequacy(?float $percent): array` — klasifikasi WNPG (`1=Kurang`, `2=Cukup`, `3=Lebih`).
- `evaluateMacroDistribution(array $macroEnergyPercent): array` — evaluasi `%` Karbohidrat (`55–65%`), Protein (`10–15%`), Lemak (`20–30%`).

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

- **[NEW]** `resources/views/partials/tabs/menu-imt-step.blade.php` — Halaman awal Input IMT yang bersih (tanpa bar angka `1–2`, tanpa badge `Tahap 1 dari 2`, tanpa kotak info biru) dengan 5 field (JK, Umur, BB, TB, Lingkar Pinggang opsional), kartu **Hasil Analisis IMT (KMK 509/2025)** di kanan, dan tombol **`Simpan & Lanjut ke Input Makanan →`**.
- **[MODIFY]** `resources/views/partials/tabs/menu.blade.php` — Selalu membuka halaman Input IMT lebih dulu sebelum masuk ke panel input makanan; di panel input makanan langsung tampil 4 kartu metrik (tanpa strip dobel) serta kartu **Proporsi Energi Makronutrien**.
- **[MODIFY]** `resources/views/partials/header.blade.php` — Pill status IMT ringkas di samping `Profil AKG` yang ketika diklik membuka form Input IMT di `/menu`.
- **[MODIFY]** `resources/views/partials/tabs/logs.blade.php` — Tombol **`Ekspor Excel (SPSS)`** pribadi.
- **[MODIFY]** `resources/views/partials/tabs/recap.blade.php` & `resources/views/partials/modals/student-recap-detail.blade.php` — Kolom **`IMT`**, strip IMT + lingkar pinggang + kartu proporsi makro di pop-up detail, dan tombol **`Ekspor Excel (SPSS)`** (semua & per mahasiswa).
- **[MODIFY]** `resources/views/partials/scripts.blade.php` — State `menuStep`, `anthropometry`, `antroForm`, `liveImtPreview()`, `saveAnthropometryAndContinue()`, `openImtStep()`, dan sinkronisasi target AKG terkoreksi.

---

### 5. Dokumentasi API & Testing

- **[MODIFY]** `public/openapi.yaml` — Dokumentasi 5 endpoint baru.
- **[NEW]** `tests/Feature/AnthropometryAndExportTest.php` — Uji kalkulasi IMT KMK 509/2025, Obesitas Sentral (Tabel 3.2), BBI Broca & BB *Adjusted* (Hal. 73), koreksi AKG + batas aman Natrium, proporsi makro PGS, RBAC, dan validitas `.xlsx` 3-sheet siap SPSS.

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
