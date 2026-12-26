# Proposal Judul Penelitian — Sisi Penjaminan Mutu (QA)

## Judul Final
**Penerapan *Exploratory Testing* dan *Automated Regression Testing* Berbasis Playwright pada Aplikasi Web Analisis Gizi Nutrilearn di Program Studi Ilmu Gizi Universitas Yatsi Madani**

---

## 1. Jenis & Pendekatan Penelitian
- **Pendekatan:** Kualitatif Berbasis Proyek (*Project-Based Qualitative Research*).
- **Lokasi / Objek:** Aplikasi Web Analisis Gizi **Nutrilearn** pada Program Studi Ilmu Gizi, Universitas Yatsi Madani (UYM).
- **Kerangka & Alat Pengujian:**
  - ***Exploratory Testing*** (*Session-Based Test Management / Test Charter*) untuk eksplorasi celah, *edge case*, dan validasi kesesuaian domain secara kualitatif.
  - ***Automated Regression Testing*** menggunakan **Playwright (JavaScript/TypeScript — `@playwright/test`)** dengan dukungan `npx playwright test --ui` dan *HTML Trace Report* otomatis.

---

## 2. Teknik Pengumpulan & Analisis Data (Kualitatif)
1. **Observasi & Dokumentasi Sesi Pengujian (*Exploratory Test Charter*):** Pencatatan skenario eksplorasi, *defect log*, *root-cause analysis*, serta jejak perbaikan lintas iterasi (*regression tracking*).
2. **Analisis Artefak Pengujian Otomatis Playwright:** Evaluasi *trace*, *screenshot*, *network log*, dan *HTML Report* pada tiga lapisan uji yang dijalankan dalam satu ekosistem Playwright:
   - **Antarmuka (UI Desktop & Mobile):** Alur login, input IMT, pencarian TKPI, Menu Composer, pop-up 28 zat gizi, Scan Makanan, Chatbot Gizi, Riwayat Log, Rekap Dosen, Audit Memori, Manajemen Akun, dan verifikasi unduhan Excel `.xlsx`.
   - **API & Keamanan (`APIRequestContext` + Multi-Context):** Validasi endpoint `/api/*`, kode status HTTP (`200`, `401`, `403`, `422`), kontrol akses berbasis peran (RBAC Mahasiswa/Dosen/Admin), validasi domain kampus, serta simulasi *single-device session* menggunakan dua *browser context* paralel.
   - **Validasi Logika Perhitungan Gizi & IMT:** Pengecekan nilai batas (*boundary*) dan ketepatan output 28 zat gizi (TKPI + BDD), klasifikasi IMT dewasa KMK 509/2025 pada IMT mentah, penanganan anak/remaja (IMT/U 5–17 tahun, anak <5 tahun perlu BB/U, TB/U, BB/TB) dan lansia (≥65 tahun), BBI/BB *Adjusted* sebagai rumus praktis, pemisahan estimasi AKG terkoreksi dari target terapi penurunan BB, paritas tampilan frontend-backend, batas aman Natrium, dan proporsi energi makronutrien (Atwater 4-9-4).
3. **Wawancara Semi-Terstruktur & Observasi Penggunaan (*Think-Aloud*):** Wawancara kualitatif dengan dosen dan mahasiswa Ilmu Gizi UYM (tanpa kuesioner skala Likert/SUS agar tetap murni kualitatif), diolah dengan **analisis tematik (*thematic analysis*)**.

---

## 3. Draf Rumusan Masalah
1. Bagaimana perancangan dan pelaksanaan *Exploratory Testing* berbasis *test charter* untuk mengidentifikasi cacat fungsional, keamanan sesi, dan ketidaksesuaian perhitungan gizi pada aplikasi web Nutrilearn?
2. Bagaimana penerapan *Automated Regression Testing* berbasis Playwright pada lapisan antarmuka (UI), API, dan validasi logika perhitungan gizi untuk mencegah kemunculan ulang cacat (*regression defect*) lintas iterasi pengembangan?
3. Bagaimana hasil evaluasi kualitatif terhadap efektivitas proses pengujian dan pengalaman penggunaan aplikasi Nutrilearn oleh dosen serta mahasiswa Program Studi Ilmu Gizi Universitas Yatsi Madani?

---

## 4. Referensi Jurnal Terverifikasi (Landasan Metodologi & Pemilihan *Tool*)

### A. Landasan Metode Kualitatif dalam *Software Testing* / QA
1. **Ardıç, B., Brandt, C., Khatami, A., Swillus, M., & Zaidman, A. (2025).** *The qualitative factor in software testing: A systematic mapping study of qualitative methods.* **Journal of Systems and Software** *(Elsevier, Scopus Q1)*.  
   DOI: https://doi.org/10.1016/j.jss.2025.112447  
   *(Memetakan 102 studi kualitatif 2003–2023; menegaskan studi kasus, wawancara semi-terstruktur, dan analisis tematik sebagai metode utama, sekaligus mengungkap celah riset pada validasi test oracle domain-spesifik & sistem ber-AI.)*
2. **Florea, R., Stray, V. G., & Sjøberg, D. I. K. (2023).** *On the roles of software testers: An exploratory study.* **Journal of Systems and Software** *(Elsevier, Scopus Q1)*.  
   DOI: https://doi.org/10.1016/j.jss.2023.111742
3. **Strandberg, P. E., Enoiu, E. P., Afzal, W., Sundmark, D., & Feldt, R. H. (2019).** *Information Flow in Software Testing – An Interview Study With Embedded Software Engineering Practitioners.* **IEEE Access**.  
   DOI: https://doi.org/10.1109/access.2019.2909093
4. **Garousi, V., Felderer, M., Kuhrmann, M., Herkiloğlu, K., & Eldh, S. (2020).** *Exploring the industry's challenges in software testing: An empirical study.* **Journal of Software: Evolution and Process** *(Wiley)*.  
   DOI: https://doi.org/10.1002/smr.2251

### B. Landasan Pemilihan & Evaluasi Playwright
5. **Melyawati, N. L. P., Asana, I. M. D. P., Putri, N. N. S., Atmaja, K. J., & Sudipa, I. G. I. (2024).** *Comparison of Automation Testing On Card Printer Project Using Playwright And Selenium Tools.* **CNAHPC** *(SINTA)*.  
   DOI: https://doi.org/10.47709/cnahpc.v6i3.4362
6. **Gosik, P., & Miłosz, M. (2025).** *Comparative analysis of Cypress and Playwright frameworks in end-to-end testing for applications based on Angular.* **Journal of Computer Sciences Institute**.  
   DOI: https://doi.org/10.35784/jcsi.7662
7. **Utomo, A., Wijaya, G., & Setiawan, Y. (2023).** *Implementation of Crowdfunding Web Application Using AWS Amplify Architecture with End-to-End Testing Using Playwright.* **Indonesian Journal of Multidisciplinary Science**.  
   DOI: https://doi.org/10.55324/ijoms.v2i11.620
8. **Di Meglio, S. (2025).** *End-to-End Testing in Web Environments: Addressing Practical Challenges.* **IEEE ICST 2025**.  
   DOI: https://doi.org/10.1109/icst62969.2025.10988957
