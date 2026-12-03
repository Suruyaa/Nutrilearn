# Implementation Plan — Sistem Akun, 3 Role & Integrasi API Yatsi (UYM)

## Goal Description
Membangun sistem autentikasi dan pembagian hak akses (**RBAC — 3 Role**) di **Nutrilearn** yang terintegrasi dengan **API Kampus Universitas Yatsi Madani (UYM)**, dengan aturan **wajib login untuk seluruh fitur** agar log makan, profil AKG pribadi, riwayat chat, dan batas kuota harian Gemini API terikat rapi per akun (`user_id`).

---

## Matriks Hak Akses (3 Role)

| Fitur / Akses | `mahasiswa` (Mahasiswa Gizi UYM) | `dosen` (Dosen / Ahli Gizi) | `admin` |
| :--- | :---: | :---: | :---: |
| Menu Composer (NutriSurvey+) | ✅ | ✅ | ✅ |
| Scan Makanan AI & Konfirmasi Porsi | ✅ | ✅ | ✅ |
| Chatbot Gizi (Asisten Gizi) | ✅ | ✅ | ✅ |
| Simpan Log Makan & Profil AKG Pribadi | ✅ | ✅ | ✅ |
| Lihat Rekap Log Makan & `% AKG` Mahasiswa | ❌ | ✅ | ✅ |
| Audit Memori AI (`verified_dish_memory` & `learning_queue`) | ❌ | ✅ | ✅ |
| Hapus/Override Memori AI & Jalankan Learning Worker Manual | ❌ | ✅ | ✅ |
| Manajemen User, Role & Pantau Kuota API Harian | ❌ | ❌ | ✅ |

---

## Alur Autentikasi API Yatsi (UYM) + Local Fallback

```mermaid
flowchart LR
    U["User: NIM/NIDN/Email + Password"] --> AUTH["AuthController (Laravel)"]
    AUTH --> CHK{"Cek Mode / Role"}
    CHK -->|"Akun Admin Lokal / Mock Mode"| DB[("MariaDB: users")]
    CHK -->|"Civitas UYM (Production)"| UYM["API Kampus Yatsi (UYM)"]
    UYM -->|"Valid + Profil (Nama, NIM/NIDN, Role)"| SYNC["JIT Upsert ke Tabel users"]
    SYNC --> DB
    DB --> SESS["Laravel Session Login + Redirect /"]
```

- **Just-In-Time (JIT) Sync:** Saat mahasiswa/dosen login menggunakan akun kampus via **API Yatsi**, backend memvalidasi kredensial ke endpoint API Yatsi, lalu otomatis menyinkronkan profil (`name`, `nim_nidn`, `prodi`, `role`) ke tabel `users` MariaDB dan membuat sesi login Laravel.
- **Keamanan:** Password kampus tidak perlu disimpan mentah; jika login via API Yatsi, Laravel hanya menyimpan hash acak internal atau token sesi aman.
- **Local Admin & Mock Mode (`UYM_AUTH_MOCK=true`):** Selama detail/kredensial API Yatsi belum dimasukkan di `.env`, disediakan *Mock UYM Adapter* + *Seeder* 3 akun demo (`admin`, `dosen`, `mahasiswa`) agar seluruh alur RBAC bisa langsung diuji secara lokal.

---

## Open Questions & Catatan Integrasi API UYM

> [!IMPORTANT]
> **Struktur Token UYM yang sudah tercatat:**
> Response `/v2/access_token` mengembalikan JWT (`RS256`) dengan claim: `uuid`, `username` (NIM/NIDN), `name`, `role` (`ROLE_MAHASISWA` / `ROLE_DOSEN`), `prodi`, dan `college_id`.
>
> Karena endpoint web `mahasiswa.lms.uym.ac.id/v2/access_token` mewajibkan `g_recaptcha_response` (reCAPTCHA domain LMS), backend Nutrilearn **tidak boleh** mengakali CAPTCHA tersebut. Oleh karena itu:
> 1. **Mode Aktif Sekarang (`UYM_AUTH_ENABLED=false`):** Menggunakan **Autentikasi Lokal MariaDB** (login NIM/NIDN/Email + Password, halaman register mahasiswa, dan manajemen user oleh Admin) + 3 akun demo siap uji.
> 2. **Siap Sambung SSO Resmi (`UYM_AUTH_ENABLED=true`):** `UymAuthService` sudah dilengkapi *JWT claim mapper* sesuai struktur token UYM di atas (`ROLE_MAHASISWA` → `mahasiswa`, `ROLE_DOSEN` → `dosen`) sehingga begitu tim IT UYM memberikan *OAuth client* resmi tanpa reCAPTCHA web, cukup aktifkan lewat `.env`.

---

## Proposed Changes

### 1. Database Migrations & User Model
#### [NEW] `database/migrations/2026_12_03_000001_add_roles_and_uym_fields_to_users_table.php`
- Menambah kolom pada tabel `users`:
  - `username` (`string`, nullable, unique — untuk NIM / NIDN)
  - `role` (`enum('admin', 'dosen', 'mahasiswa')`, default `'mahasiswa'`, indexed)
  - `prodi` (`string`, nullable — mis. `Ilmu Gizi`)
  - `akg_standard_id` (`unsignedBigInteger`, nullable — menyimpan profil AKG pilihan user secara permanen)
  - `auth_provider` (`string`, default `'uym_api'` — `'uym_api'` atau `'local'`)
  - `uym_external_id` (`string`, nullable, index)
- Menambah kolom `user_id` (`foreignId`, nullable, indexed) ke tabel `meal_logs`, `chat_messages`, dan `api_usage_logs` agar seluruh data terikat ke akun (bukan lagi ke `session_key` sementara).

#### [MODIFY] `app/Models/User.php`
- Menambahkan helper role: `isAdmin(): bool`, `isDosen(): bool`, `isMahasiswa(): bool`, `canAuditMemory(): bool` (`admin` atau `dosen`), serta relasi ke `akgStandard()` dan `mealLogs()`.

---

### 2. UYM Auth Adapter & RBAC Middleware
#### [NEW] `app/Services/UymAuthService.php`
- Membaca konfigurasi dari `config/nutrilearn.php` (`UYM_AUTH_API_URL`, `UYM_AUTH_API_KEY`, `UYM_AUTH_MOCK`).
- Jika `UYM_AUTH_MOCK=false`: menembak endpoint API Yatsi dengan `Http::timeout(10)`, memetakan response JSON ke `{external_id, username, name, email, prodi, role}`, lalu *upsert* ke tabel `users`.
- Jika `UYM_AUTH_MOCK=true` atau untuk akun `auth_provider='local'` (`admin`): melakukan autentikasi terhadap tabel `users` lokal MariaDB.

#### [NEW] `app/Http/Middleware/EnsureUserRole.php`
- Middleware alias `role:admin,dosen` untuk melindungi endpoint audit memori, rekap mahasiswa, dan manajemen admin (`403 Forbidden` jika `mahasiswa` mencoba mengakses).

#### [NEW] `app/Http/Controllers/AuthController.php`
- `GET /login` → halaman login bersih bertema Nutrilearn UYM (input NIM/NIDN/Email + Password).
- `POST /login` → autentikasi via `UymAuthService` + regenerasi sesi.
- `POST /logout` → hapus sesi & redirect ke `/login`.

---

### 3. Update Controller, Routes & UI per Role
#### [MODIFY] `routes/web.php`
- Memisahkan route publik (`/login`) dan membungkus seluruh route `/` serta `/api/*` dengan middleware `auth`.
- Membungkus endpoint audit & rekap (`/api/memory`, `/api/memory/process-now`, `/api/dosen/recap`) dengan `role:admin,dosen`.
- Membungkus endpoint manajemen akun (`/api/admin/users`, `/api/admin/usage`) dengan `role:admin`.

#### [MODIFY] `app/Http/Controllers/NutrilearnController.php`
- Mengganti `session()->getId()` pada `meal_logs`, `chat_messages`, dan `api_usage_logs` menjadi `auth()->id()`.
- Menyimpan perubahan pilihan `akg_standard_id` ke profil user (`POST /api/profile/akg`) agar tidak reset saat refresh/logout.
- Menambahkan endpoint:
  - `GET /api/dosen/recap`: rekap log makan & rata-rata `% AKG` (termasuk Natrium) seluruh mahasiswa untuk role `dosen` & `admin`.
  - `DELETE /api/memory/{id}`: hapus entri memori AI yang keliru (role `dosen` & `admin`).
  - `GET /api/admin/users` & `PATCH /api/admin/users/{id}/role`: daftar akun & ubah role (khusus `admin`).

#### [NEW] `resources/views/auth/login.blade.php` & [MODIFY] `resources/views/nutrilearn.blade.php`
- Halaman login responsif (NIM/NIDN/Email + Password UYM).
- Di header `nutrilearn.blade.php`: tampilkan nama user + badge role (`Mahasiswa` / `Dosen` / `Admin`) + tombol **Keluar**.
- Tab dinamis sesuai role:
  - `mahasiswa`: **Menu Composer**, **Scan Makanan**, **Chatbot Gizi**, **Riwayat Log Saya**.
  - `dosen`: + tab **Rekap Mahasiswa** & **Audit Memori AI**.
  - `admin`: + tab **Manajemen Akun & Kuota**.

#### [NEW] `database/seeders/DemoUserSeeder.php`
- Menyediakan 3 akun lokal siap uji (hanya untuk *development/testing*):
  - `admin@uym.ac.id` (`admin`)
  - `dosen@uym.ac.id` (`dosen`)
  - `mahasiswa@uym.ac.id` (`mahasiswa`)

---

## Verification Plan
### Automated Tests
- Tambah test di `tests/Feature/AuthAndRoleTest.php` lalu jalankan `docker exec nutrilearn_app php artisan test`:
  1. Tamu tanpa login yang mengakses `/` atau `/api/foods/search` ditolak (`302` redirect ke `/login` atau `401`).
  2. Login `mahasiswa` bisa akses Menu Composer, Scan, Chatbot, dan menyimpan log pribadi, tetapi mendapat `403` saat mengakses `/api/memory`, `/api/dosen/recap`, atau `/api/admin/users`.
  3. Login `dosen` bisa mengakses `/api/memory` dan `/api/dosen/recap`, tetapi mendapat `403` untuk `/api/admin/users`.
  4. Login `admin` bisa mengakses seluruh endpoint termasuk manajemen role.
  5. Mock/HTTP-faked test untuk `UymAuthService` memastikan JIT *upsert* dari API Yatsi membuat/memperbarui user dengan role yang benar.

### Manual Verification
- Uji login di browser untuk ketiga role (`mahasiswa`, `dosen`, `admin`) dan pastikan tab yang tampil sesuai hak akses masing-masing.
- Uji logout dan login ulang untuk memastikan profil AKG dan log makan tetap tersimpan di akun tersebut.
