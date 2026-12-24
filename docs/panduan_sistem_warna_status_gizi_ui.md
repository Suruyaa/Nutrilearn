# Panduan Sistem Warna & Status Visual Analisis Gizi

Dokumen ini berisi spesifikasi kode warna (*design tokens*) dan logika status visual untuk antarmuka pelacakan gizi agar konsisten, bebas konflik semantik, serta mudah dibaca oleh pengguna.

---

## 1. Palet Warna Utama (Brand & Kategori Zat Gizi)

Memisahkan warna *brand* interaktif dengan warna kategori zat gizi agar pengguna dapat langsung membedakan elemen tombol aksi dan indikator data nutrisi.

| Kategori / Elemen | Warna | Kode Hex | Penggunaan Utama |
| :--- | :--- | :--- | :--- |
| **Brand UI & Zat Gizi Mikro** | Ungu Utama | `#6D28D9` | Tombol aksi (`+ Tambah`, `Simpan Log`, `Data Lengkap`), header modal, judul section, dan *progress bar* zat gizi mikro. |
| **Energi (Kalori)** | Biru Elektrik | `#0284C7` | Kartu KPI Energi, ikon petir, dan indikator progres kalori harian. |
| **Karbohidrat** | Oranye | `#F97316` | *Stacked bar* proporsi energi dan dot legenda Karbohidrat. |
| **Protein** | Hijau Emerald | `#10B981` | Kartu KPI Protein, ikon centang, *stacked bar*, dan dot legenda Protein. |
| **Lemak** | Kuning Emas | `#EAB308` | Menggantikan warna ungu pada *stacked bar* dan dot legenda Lemak. |
| **Kalium & Rasio Na:K** | Amber | `#F59E0B` | Kartu KPI Kalium & Rasio Na:K beserta ikon timbangan. |

> **Catatan Penerapan Teks:** Pada bagian *Proporsi Energi Makronutrien* maupun modal rincian, gunakan warna kategori (Oranye, Hijau, Kuning) hanya pada **dot legenda, grafik batang, atau ikon**. Teks angka persentase (`88.7%`, `8.2%`, `3.1%`) disarankan menggunakan warna gelap netral (`#1E293B`) agar tidak bentrok dengan warna *badge* status.

---

## 2. Logika Warna Dinamis Kartu KPI Atas (Berdasarkan AKG / Batas Harian)

Kartu **Natrium (Na)** berfungsi sebagai batas maksimal konsumsi harian (bukan target minimal seperti Energi atau Protein), sehingga warnanya harus berubah secara dinamis mengikuti tingkat risikonya.

| Kartu KPI | Kondisi Persentase | Warna Ikon & Bar | Kode Hex | Ikon / Keterangan Visual |
| :--- | :--- | :--- | :--- | :--- |
| **Natrium (Na)** | `0% – 74%` (Aman) | Slate / Abu-abu | `#64748B` | Ikon netral / informasi. Menghindari kesan bahaya saat konsumsi masih `0 mg`. |
| **Natrium (Na)** | `75% – 99%` (Mendekati Batas) | Amber / Kuning | `#F59E0B` | Ikon peringatan ringan (*warning*). |
| **Natrium (Na)** | `>= 100%` (Melebihi Batas) | Merah | `#EF4444` | Ikon segitiga peringatan (`!`). |
| **Energi & Protein** | `0% – 100%` (Target Harian) | Biru / Hijau | `#0284C7` / `#10B981` | Tetap menggunakan warna identitas masing-masing selama progres berjalan. |

---

## 3. Sistem Warna Badge Status (Proporsi Energi Makronutrien)

Warna *badge* di sisi kanan daftar makronutrien dibuat seragam berdasarkan status evaluasi terhadap **Pedoman Gizi Seimbang**, terlepas dari warna kategori zat gizinya.

| Status Badge | Latar (*Background*) | Warna Teks | Kode Hex (BG / Text) | Makna Semantik |
| :--- | :--- | :--- | :--- | :--- |
| **Kurang** | Biru Muda | Biru | `#EFF6FF` / `#2563EB` | Asupan berada di bawah rentang anjuran (perlu ditingkatkan). |
| **Ideal / Sesuai** | Hijau Muda | Hijau | `#ECFDF5` / `#059669` | Proporsi sudah masuk dalam rentang anjuran harian. |
| **Berlebih** | Merah Muda | Merah | `#FEF2F2` / `#DC2626` | Proporsi melampaui batas anjuran harian (perlu dikurangi). |

---

## 4. Aturan Modal "Total Analisis Gizi Lengkap"

* **Header & Judul Kategori:** Tetap gunakan Ungu Utama (`#6D28D9`) untuk *banner* atas dan judul grup (`ENERGI & MAKRONUTRIEN`, `MINERAL`, `VITAMIN & KAROTEN`).
* **Daftar Mineral & Vitamin (28 Zat Gizi):** Pertahankan gaya monokrom (label abu-abu gelap `#475569` dan nilai hitam tebal `#0F172A`) agar tabel tetap bersih dan tidak membebani visual pengguna.
* **Sinkronisasi Persentase Makro:** Pastikan warna teks persentase `(3.1%)` pada baris **Lemak** disesuaikan menjadi Kuning Emas gelap (`#CA8A04` agar terbaca jelas di atas latar putih) mengikuti perubahan warna grafik utama.