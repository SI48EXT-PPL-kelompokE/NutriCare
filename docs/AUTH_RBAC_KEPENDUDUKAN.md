# Dokumentasi Modul Autentikasi, RBAC, & Kependudukan (KF-01 s/d KF-12)

Ringkasan arsitektur, proteksi keamanan, rute, dan panduan pengujian otomatis untuk modul yang dikerjakan pada branch `adhani`.

## 1. Daftar Kebutuhan Fungsional

| Kode KF | Tiket Jira | Fitur | Komponen Utama |
| :--- | :--- | :--- | :--- |
| **KF-01** | `SCRUM-36` | Login pengguna (bcrypt, redirect per role, rate limit 5x/menit) | `Auth\SessionController`, `resources/views/auth/login.blade.php` |
| **KF-02** | `SCRUM-39` | Logout & session timeout otomatis 30 menit idle | `Auth\SessionController@destroy`, `EnsureActiveSession` |
| **KF-03** | `SCRUM-42` | Proteksi halaman per role (middleware & halaman 403 kustom) | `EnsureRoleAccess` (`role`), `resources/views/errors/403.blade.php`, `routes/web.php`, `routes/paket4.php` |
| **KF-04** | `SCRUM-45` | CRUD akun petugas + waktu login terakhir (WIB) | `Settings\AccountController`, `resources/views/settings/accounts/*` |
| **KF-05** | `SCRUM-48` | CRUD role pengguna (proteksi role sistem & role terpakai) | `Settings\RoleController`, `resources/views/settings/roles/*` |
| **KF-06** | `SCRUM-51` | Matriks hak akses per modul (17 modul Sprint 1–3) | `Settings\PermissionMatrixController`, `AppServiceProvider` |
| **KF-07** | `SCRUM-54` | CRUD profil orang tua / ibu hamil (API & Web UI) | `Api\OrangTuaController`, `OrangTuaViewController`, `Store/UpdateOrangTuaRequest` |
| **KF-08** | `SCRUM-57` | Validasi NIK 16 digit ASCII & pencegahan NIK ganda | `Store/UpdateOrangTuaRequest`, `bootstrap/app.php` (lihat `docs/VALIDASI_NIK_KEPENDUDUKAN.md`) |
| **KF-09** | `SCRUM-60` | Pencarian nama/NIK & filter status/wilayah orang tua | `OrangTuaViewController`, `Api\OrangTuaController`, `orang-tua/index.blade.php` |
| **KF-10** | `SCRUM-63` | CRUD data balita + proteksi hapus 7 layanan kesehatan | `Api\BalitaController`, `BalitaViewController`, `Store/UpdateBalitaRequest` |
| **KF-11** | `SCRUM-66` | Hitung usia balita otomatis dalam bulan penuh | `BalitaResource::calculateUsiaBulan()`, `BalitaResource::formatUsia()` |
| **KF-12** | `SCRUM-69` | QR Code unik & cetak Kartu Identitas Balita | `BalitaViewController@qr`, `BalitaViewController@identityCard`, `identity-card.blade.php` |

## 2. Arsitektur Proteksi & RBAC

- **Autentikasi (`KF-01`/`KF-02`)**: Seluruh rute internal berada di bawah `auth:web` dan middleware global `EnsureActiveSession` yang memutus sesi bila akun nonaktif atau tidak aktif selama ≥ 30 menit.
- **Otorisasi (`KF-03`/`KF-06`)**:
  - Alias middleware `role` (`EnsureRoleAccess`) memvalidasi login, `active_status`, dan kesesuaian role.
  - Gate `access-module` membaca tabel `permissions` secara langsung sehingga perubahan matriks hak akses langsung berlaku pada permintaan berikutnya.
  - Request web tanpa hak menampilkan halaman kustom berbahasa Indonesia `resources/views/errors/403.blade.php`, sedangkan request `api/*` / JSON menerima respons JSON `401`/`403`.

## 3. Menjalankan Seluruh Automated Test (SQLite Terisolasi)

Seluruh pengujian terisolasi berikut dapat dijalankan tanpa menyentuh database MySQL development:

```powershell
$env:APP_ENV="testing"; $env:CACHE_STORE="array"; $env:SESSION_DRIVER="array"; $env:DB_CONNECTION="sqlite"; $env:DB_DATABASE=":memory:"
php -d extension=pdo_sqlite -d extension=sqlite3 vendor/phpunit/phpunit/phpunit --no-configuration `
  tests/Feature/Auth/LoginFlowIsolatedTest.php `
  tests/Feature/Auth/SessionTimeoutIsolatedTest.php `
  tests/Feature/Auth/RoleProtectionMiddlewareTest.php `
  tests/Feature/Settings/AkunPetugasCrudTest.php `
  tests/Feature/Settings/RoleAndPermissionMatrixTest.php `
  tests/Feature/SettingsManagementTest.php `
  tests/Feature/OrangTuaNikValidationTest.php `
  tests/Feature/OrangTuaSearchFilterTest.php `
  tests/Feature/BalitaCrudTest.php `
  tests/Unit/BalitaUsiaCalculationTest.php `
  tests/Feature/BalitaQrCardTest.php
```
