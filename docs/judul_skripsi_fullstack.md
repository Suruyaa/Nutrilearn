# Proposal Judul Penelitian — Sisi Pengembangan Aplikasi (Fullstack)

## Judul Final
**Perancangan dan Implementasi Aplikasi Web Analisis Gizi dengan Asisten *Chatbot* dan Pemindaian Makanan Berbasis Kecerdasan Buatan pada Program Studi Ilmu Gizi Universitas Yatsi Madani**

---

## 1. Jenis & Pendekatan Penelitian
- **Pendekatan:** Kualitatif Berbasis Proyek (*Project-Based Qualitative Research*).
- **Lokasi / Objek:** Program Studi Ilmu Gizi, Universitas Yatsi Madani (UYM).
- **Sistem yang Dibangun:** **Nutrilearn** (`https://nutrilearn.cloud.uym.ac.id/`).

---

## 2. Teknik Pengumpulan & Analisis Data (Kualitatif)
1. **Wawancara Semi-Terstruktur:** Menggali kebutuhan fungsional, alur praktik Survei Konsumsi Pangan, dan kendala perhitungan gizi manual bersama dosen dan mahasiswa Program Studi Ilmu Gizi UYM.
2. **Observasi Langsung:** Mengamati alur perhitungan nilai gizi, pencatatan asupan harian, serta proses evaluasi rekap mahasiswa sebelum dan sesudah penggunaan aplikasi.
3. **Studi Dokumentasi:** Menelaah acuan standar gizi nasional sebagai basis pengetahuan sistem:
   - **TKPI 2019 & Panganku.org (Kemenkes RI)** — 5.294 bahan pangan & 28 parameter zat gizi per 100 g BDD.
   - **AKG — Permenkes RI No. 28 Tahun 2019** — 26 kelompok umur dan jenis kelamin.
   - **DBMP PERSAGI** — 164 daftar bahan makanan penukar, URT, dan peringatan klinis.
   - **KMK RI No. HK.01.07/MENKES/509/2025** — PNPK Tata Laksana Obesitas Dewasa (klasifikasi IMT Asia Pasifik dewasa, lingkar pinggang obesitas sentral, indikasi & prinsip terapi diet: defisit ±500 kkal/hari, lemak <30%, target 5–10% BB/6 bulan, rule-of-thumb klinis 20–30 kkal/kg BB ideal/BB adjusted). Rumus Broca modifikasi dan koefisien BB Adjusted 0,25 diposisikan sebagai rumus praktis pendukung, bukan ketetapan KMK.
4. **Analisis Data Kualitatif:** Analisis deskriptif kebutuhan sistem, dokumentasi keputusan arsitektur (*design rationale*), serta refleksi iterasi pengembangan aplikasi.

---

## 3. Draf Rumusan Masalah
1. Bagaimana mengidentifikasi kebutuhan fungsional dan alur kerja analisis gizi pada Program Studi Ilmu Gizi Universitas Yatsi Madani?
2. Bagaimana merancang dan mengimplementasikan arsitektur aplikasi web analisis gizi yang mengintegrasikan perhitungan deterministik berbasis data pangan nasional dengan fitur asisten *chatbot* dan pemindaian foto makanan berbasis kecerdasan buatan?
3. Bagaimana hasil implementasi fitur pemantauan asupan mahasiswa, manajemen peran pengguna, serta ekspor data dalam mendukung kegiatan akademik Ilmu Gizi UYM?

---

## 4. Ruang Lingkup Arsitektur & Fitur Utama
- **Stack Teknologi:** Laravel 13, MariaDB, Alpine.js, Tailwind CSS (arsitektur tampilan Blade modular), Direct Gemini REST API, OpenAPI 3.1 + Redoc (`/docs`).
- **Arsitektur Deterministik (*Zero LLM Math*):** Seluruh kalkulasi 28 zat gizi, `% AKG`, rasio `Na:K`, proporsi energi makronutrien (Atwater 4-9-4), dan klasifikasi IMT dihitung secara deterministik di *backend* PHP — AI hanya berperan pada pengenalan visual dan penjelasan edukatif terverifikasi.
- **Fitur Inti Aplikasi:**
  1. **Menu Composer & Profil IMT:** Pencarian bahan TKPI, komposisi menu, rincian 28 zat gizi, peringatan klinis DBMP, serta alur input IMT dengan klasifikasi dewasa KMK 509/2025, IMT/U anak 5–17 tahun (WHO 2007/Permenkes 2/2020), catatan untuk lansia dan anak <5 tahun, estimasi target AKG terkoreksi BB yang dipisahkan dari target terapi penurunan BB, dan proporsi makronutrien.
  2. **Pemindaian Foto Makanan (*AI Scan*):** Deteksi bahan & estimasi porsi dari foto makanan yang langsung dicocokkan ke TKPI, ditambah antrean pembelajaran & memori hidangan (*Learning Queue* & *Verified Dish Memory*).
  3. **Asisten *Chatbot* Gizi (*Grounded RAG*):** Tanya jawab gizi yang dibumikan langsung pada TKPI, DBMP PERSAGI, dan AKG Permenkes 2019 untuk mencegah halusinasi.
  4. **Manajemen Peran, Keamanan & Pelaporan:** Google OAuth khusus domain kampus (`@uym.ac.id`), RBAC (`mahasiswa`, `dosen`, `admin`), kebijakan sesi *single-device* & *idle timeout* 24 jam, Rekap Asupan Mahasiswa + pop-up detail 28 zat gizi, Audit Memori, Manajemen Akun, dan Ekspor Excel (`.xlsx`) siap olah data.
