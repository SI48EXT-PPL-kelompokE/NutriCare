# Modul Logistik PMT (Paket 3) — NutriCare

Dokumentasi teknis lengkap untuk **Paket 3: Logistik Pemberian Makanan Tambahan (PMT)** yang mencakup **PBI-08 (Master Paket PMT)**, **PBI-09 (Stok Gudang & FEFO)**, dan **PBI-10 (Distribusi PMT, Scan QR & BAST PDF)**.

- **Pengembang (PIC):** Muhammad Fadilyas Fathuris Haryanto (`102022580034`)
- **Cakupan Kebutuhan Fungsional:** `KF-24` s.d. `KF-34`
- **Issue Jira:** `SCRUM-105`, `SCRUM-108`, `SCRUM-111`, `SCRUM-114`, `SCRUM-117`, `SCRUM-120`, `SCRUM-123`, `SCRUM-126`, `SCRUM-129`, `SCRUM-132`, `SCRUM-135`

---

## 1. Arsitektur & Komponen Utama

### A. PBI-08 — Master Paket PMT (`KF-24`, `KF-25`, `KF-26`)
- **Service:** `App\Services\PmtNutritionService`
  - `calculateTotals(array $items)`: menghitung otomatis total energi (Kcal), protein, lemak, dan karbohidrat dari proporsi gramatur bahan per 100g.
  - `validateAgeTarget(int $min, int $max)`: memastikan sasaran usia balita berada dalam rentang `6–59` bulan (mencegah pemberian PMT pada masa ASI eksklusif `< 6` bulan).
- **Controller & Request:** `PaketPmtController`, `StorePaketPmtRequest`, `UpdatePaketPmtRequest`
- **Proteksi Audit:** Paket yang telah memiliki riwayat distribusi tidak dihapus permanen pada `destroy()`, melainkan dinonaktifkan (`status = false`).
- **Rute UI:** `/pmt/paket`, `/pmt/paket/create`, `/pmt/paket/{paket}`, `/pmt/paket/{paket}/edit`, `POST /pmt/paket/calculate-preview`, `PATCH /pmt/paket/{paket}/toggle-status`.

### B. PBI-09 — Stok Gudang & Metode FEFO (`KF-27` s.d. `KF-31`)
- **Service:** `App\Services\PmtStockService`
  - **FEFO (*First Expired, First Out*):** `getFefoQueueForBarang()` mengurutkan batch aktif (`stock_qty > 0` dan `exp_date >= hari ini`) berdasarkan `exp_date ASC, date_in ASC, id ASC`.
  - **Status Antrean FEFO:** `Prioritas FEFO` (urutan ke-1), `Antrean Berikutnya` (urutan ke-2), `Stok Aman` (urutan ke-3 dst.), `Kedaluwarsa`, dan `Stok Habis`.
  - **Saldo Otomatis & Atomic Deduction:** `recordStockIn()` dan `deductStockFefo()` dijalankan di dalam `DB::transaction` dengan `lockForUpdate()`.
  - **Peringatan Dini:** Hampir kedaluwarsa jika sisa hari `<= 30` hari; stok kritis jika `stock_qty <= barang.min_batas_stok`.
- **Controller & Request:** `StokGudangController`, `StoreStokGudangRequest`, `UpdateStokGudangRequest`, `PengeluaranStokFefoRequest`
- **Rute UI:** `/pmt/stok`, `POST /pmt/stok/keluarkan-fefo`, `POST /pmt/stok/preview-fefo`, `GET /pmt/stok/scan-batch`.

### C. PBI-10 — Distribusi PMT, Scan QR & BAST PDF (`KF-32`, `KF-33`, `KF-34`)
- **Service:** `App\Services\PmtDistributionService`
  - **Scan QR Balita:** `lookupBalitaByQr()` mencari balita berdasarkan `balita.qr_code` dan mengembalikan rekomendasi paket yang cocok dengan usia balita.
  - **Pengurangan Stok Otomatis (FEFO):** `createDistribution()` menghitung seluruh kebutuhan `komposisi_paket_pmt × jumlah`, memvalidasi ketersediaan stok aktif secara atomik, menolak transaksi jika ada bahan yang kurang, memotong stok FEFO, dan mencatat rincian ke `detail_distribusi_stok`.
  - **Sinkronisasi Edit & Hapus:** `updateDistribution()` dan `deleteDistribution()` mengembalikan stok lama secara otomatis sebelum memotong ulang/menghapus data.
  - **BAST PDF & Tanda Tangan Digital:** `generateBastNumber()` menghasilkan nomor resmi `BAST-PMT/YYYY/MM/XXXX`; tanda tangan digital HTML5 Canvas disimpan pada kolom `distribusi_pmt.signature_data` dan dicetak ke PDF A4 menggunakan `barryvdh/laravel-dompdf`.
- **Controller & Request:** `DistribusiPmtController`, `StoreDistribusiPmtRequest`, `UpdateDistribusiPmtRequest`
- **Rute UI:** `/pmt/distribusi`, `/pmt/distribusi/{distribusi}`, `GET /pmt/distribusi/{distribusi}/bast-pdf` (`?download=1`), `GET /pmt/distribusi/scan-balita`, `POST /pmt/distribusi/preview-stock`, `PATCH /pmt/distribusi/{distribusi}/signature`.

---

## 2. Matriks Hak Akses (RBAC)

Sesuai `database/seeders/PermissionSeeder.php` (`[view, create, edit, delete]`):

| Modul | Admin / Kepala Puskesmas | Kader Posyandu | Role Lain |
|---|---|---|---|
| `paket_pmt` | `[1, 1, 1, 1]` | `[1, 0, 0, 0]` | Tidak diizinkan (403) |
| `stok_gudang` | `[1, 1, 1, 1]` | `[1, 1, 1, 0]` | Tidak diizinkan (403) |
| `distribusi_pmt` | `[1, 1, 1, 1]` | `[1, 1, 1, 1]` | Tidak diizinkan (403) |

---

## 3. Panduan Pengujian Otomatis

### Menjalankan PHPUnit (Unit & Feature Test)
```bash
php artisan test \
  tests/Unit/PmtNutritionServiceTest.php \
  tests/Unit/PmtStockServiceTest.php \
  tests/Unit/PmtDistributionServiceTest.php \
  tests/Feature/PaketPmtCrudTest.php \
  tests/Feature/StokGudangCrudTest.php \
  tests/Feature/DistribusiPmtCrudTest.php
```

### Menjalankan Laravel Dusk (Browser Test)
Pastikan server lokal (`php artisan serve`) berjalan dan ChromeDriver terpasang (`php artisan dusk:chrome-driver --detect`):
```bash
php artisan dusk \
  tests/Browser/PaketPmtTest.php \
  tests/Browser/StokGudangTest.php \
  tests/Browser/DistribusiPmtTest.php
```
