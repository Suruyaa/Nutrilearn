# Walkthrough: Fitur IMT, Persentase Gizi Individu, & Ekspor Excel

Semua fitur dari rencana yang disetujui sudah selesai diimplementasikan beserta pembersihan komentar AI-slop di seluruh file proyek Nutrilearn.

---

## Ringkasan Perubahan

### 1. Database & Model Antropometri
- `database/migrations/2026_12_15_000001_add_anthropometry_to_users_table.php`: Menambahkan kolom `jenis_kelamin`, `umur_tahun`, `berat_badan_kg`, `tinggi_badan_cm`, dan `lingkar_pinggang_cm` (semuanya nullable) ke tabel `users`.
- `app/Models/User.php`: Menambahkan 5 atribut antropometri ke `$fillable` dan numeric casts.

### 2. Service Antropometri, Koreksi AKG, & Ekspor Excel Native
- `app/Services/AnthropometryService.php`:
  - Perhitungan IMT & klasifikasi Asia-Pasifik (`<18,5` BB Kurang; `18,5–22,9` Normal; `23,0–24,9` BB Lebih; `25,0–29,9` Obesitas I; `≥30,0` Obesitas II) dengan kode numerik `1–5`.
  - Evaluasi lingkar pinggang opsional (`>90 cm` laki-laki / `>80 cm` perempuan) untuk deteksi obesitas sentral.
  - Perhitungan BBI Broca modifikasi dan BB Adjusted untuk Obesitas II (`BBI + 0,25 × (BB − BBI)`) sebagai rumus praktis (bukan ketetapan KMK 509/2025), faktor koreksi estimasi AKG (`BB Dasar / BB Ref AKG`), serta klasifikasi tingkat kecukupan (`<80%` Kurang, `80–110%` Cukup, `>110%` Lebih) dan proporsi energi makronutrien (Karbohidrat `55–65%`, Protein `10–15%`, Lemak `20–<30%`).
  - Klasifikasi memakai IMT mentah sebelum pembulatan tampilan. Kelompok umur dibedakan: anak/remaja 5–17 tahun memakai IMT/U (LMS WHO 2007/Permenkes 2/2020, z-score, kategori kode `7–11`), anak `<5` tahun memakai indeks WHO 2006 (BB/U, PB/U atau TB/U, BB/PB atau BB/TB; `umur_bulan` wajib 0–59; kategori utama kode `12–17`), lansia `≥65` tahun diberi catatan interpretasi KMK, dan target terapi penurunan BB (defisit ±500 kkal/hari, lemak <30%, target 5–10% BB/6 bulan) ditampilkan terpisah dari estimasi kebutuhan AKG terkoreksi BB serta tidak berlaku untuk anak.
- `app/Services/NutritionCalculatorService.php`:
  - Menyatukan evaluasi target AKG individu (dengan batas aman Natrium tidak pernah dinaikkan melebihi batas tabel AKG) dan perhitungan proporsi energi makronutrien untuk `calculateMenu()` dan `summarizeLoggedItems()`.
- `app/Services/SpssExcelExportService.php`:
  - Generator `.xlsx` OOXML native 3 worksheet (`Data_Responden`, `Data_PerLog`, `Kamus_Variabel`) tanpa perlu `composer install` — otomatis memakai `ZipArchive` jika tersedia dan memiliki fallback pure-PHP PKZIP (`gzdeflate` / STORE) jika ekstensi `ext-zip` tidak aktif di server.
  - Sel angka ditulis sebagai numeric OOXML (`<v>...</v>`), nama kolom baris pertama bersih untuk olah data statistik, dan tersedia kode numerik kategori (`Jenis_Kelamin_Kode`, `Kelompok_Umur_Kode`, `Kategori_IMT_Kode`, `Obesitas_Sentral_Kode`, `Indikasi_Terapi_BB_Kode`, `Status_*_Kode`, `Waktu_Makan_Kode`, `Sumber_Kode`), termasuk kolom pemisah `Umur_Bulan`, `IMT_ZScore`, `BB_U_ZScore/Kode/Kategori`, `TB_U_ZScore/Kode/Kategori`, `BB_TB_ZScore/Kode/Kategori`, `Metode_Klasifikasi_IMT`, `Metode_Koreksi_BB`, `Target_Terapi_Energi_kkal`, dan `RuleOfThumb_Min/Max_kkal`.

### 3. Controller, Routing, & OpenAPI
- `routes/web.php` & `app/Http/Controllers/NutrilearnController.php`:
  - `GET /api/profile/anthropometry` & `POST /api/profile/anthropometry` (otomatis menyinkronkan `akg_standard_id` user sesuai jenis kelamin & umur).
  - `GET /api/menu/logs/export-xlsx` (ekspor Excel riwayat makan akun aktif).
  - `GET /api/dosen/recap/export-xlsx` & `GET /api/dosen/recap/{studentId}/export-xlsx` (ekspor Excel semua mahasiswa / per mahasiswa khusus Dosen & Admin).
  - Memperkaya payload `dosenRecap()` dan `dosenRecapDetail()` dengan ringkasan IMT, target terkoreksi, dan proporsi energi makronutrien.
- `public/openapi.yaml`: Mendokumentasikan 5 endpoint baru.

### 4. Antarmuka Modular (Clean UI)
- `resources/views/partials/tabs/menu-imt-step.blade.php` & `resources/views/partials/tabs/menu.blade.php`:
  - Membuka `/menu` selalu menampilkan form **Input IMT** terlebih dahulu (terisi otomatis jika pernah disimpan), lalu masuk ke komposisi makanan lewat tombol **`Simpan & Lanjut ke Input Makanan`**.
  - Menambahkan kartu **Proporsi Energi Makronutrien** (stacked bar 3 warna + `% energi` vs anjuran + `% AKG` + status).
- `resources/views/partials/header.blade.php`: Satu pill IMT klik-ulang di sebelah `Profil AKG` untuk kembali mengedit IMT tanpa menghapus draft menu.
- `resources/views/partials/tabs/logs.blade.php`, `resources/views/partials/tabs/recap.blade.php`, & `resources/views/partials/modals/student-recap-detail.blade.php`: Menambahkan kolom IMT, ringkasan antropometri & proporsi makronutrien di modal detail, serta tombol **`Ekspor Excel`**.
- `resources/views/partials/scripts.blade.php` & `public/js/imt-preview.js`: State Alpine.js untuk pratinjau IMT live, sinkronisasi AKG otomatis, penyimpanan antropometri, dan metrik makronutrien; logika pratinjau dipisahkan di `public/js/imt-preview.js` agar paritas dengan backend teruji.

---

## Hasil Verifikasi

| Pemeriksaan | Hasil |
|---|---|
| `php -l` seluruh file PHP baru & ubahan | **Lulus (0 error)** |
| `node --check` pada script Alpine.js (`scripts.blade.php`) | **Lulus (exit 0)** |
| `php artisan view:cache` seluruh template Blade | **Lulus (semua Blade terkompilasi bersih)** |
| PHPUnit (`php artisan test`: batas IMT mentah, IMT/U anak, obesitas sentral, lansia, pemisahan target terapi, paritas frontend-backend, makro, `.xlsx`, RBAC) | **Lulus (34 passed, 2 skipped tanpa Node di container; 386 assertions); paritas Node diverifikasi terpisah di host** |
| Validasi `.xlsx` dengan .NET `System.IO.Compression.ZipFile::OpenRead` (mode fallback tanpa `ext-zip`) | **Lulus (8/8 OOXML parts terbaca valid)** |
| Audit klaim atribusi KMK | **Konsisten: Broca/BB Adjusted ditandai rumus praktis; rule-of-thumb hal. 73 dibatasi untuk konteks klinis/rawat inap** |

---

## Langkah Deploy ke `cloud.uym.ac.id`

Setelah commit & push dari lokal, jalankan di terminal server **satu baris per satu baris**:

```bash
git pull
```

```bash
php artisan migrate --force
```

```bash
php artisan optimize:clear
```

```bash
php artisan optimize
```
