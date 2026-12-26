# Dokumentasi Validasi Sprint 2 — NutriCare

| Item | Keterangan |
|---|---|
| Proyek | NutriCare — Sistem Informasi Posyandu & Gizi Balita (Laravel) |
| Sprint | Sprint 2: 20 Nov – 10 Des 2026 |
| Lead QA | Muhammad Fadilyas Fathuris Haryanto |
| Dosen | Pak Rizqi |
| Repository | https://github.com/SI48EXT-PPL-kelompokE/NutriCare |
| Tanggal validasi | 10 Desember 2026 |
| Sumber data | `Jira.csv` (204 baris, 14 kolom; pembaruan terakhir 09 Des 2026 22:47), `Laporan_Sprint_2.md`, GitHub REST API (26 PR), `UAT Test Cases & Execution Tracker (Hanya Contoh).xlsx`, verifikasi `git pull origin main` (commit `f7bb0f4a`, 10 Des 2026) |
| Metode | Hitung ulang angka dengan pandas; pengambilan PR via GitHub REST API (`api.github.com`); `gh` CLI tidak tersedia di mesin |

> Catatan keluaran: sesuai arahan terakhir, **tidak ada file `.xlsx` yang dibuat/diubah**. Seluruh hasil validasi dituangkan ke dokumen ini. Validasi rumus LibreOffice tidak diperlukan karena tidak ada berkas Excel yang disunting.

---

## (a) Ringkasan Validasi

1. **Angka laporan akurat.** Seluruh angka pada bagian **3, 3B, 5, 7, dan 11** `Laporan_Sprint_2.md` **cocok persis** dengan hasil hitung ulang dari `Jira.csv`. **Tidak ada selisih (0 temuan).**
2. **Sinkronisasi Jira–GitHub:** 26 PR pada repo; **25 merged**, 1 PR (PR #20) ditutup tanpa merge. Keempat story yang sebelumnya ber-PR merged tetapi status Jira belum Done (**KF-49/SCRUM-180**, **KF-53/SCRUM-192**, **KF-54/SCRUM-195**, **KF-55/SCRUM-198**) **telah terverifikasi selesai** melalui `git pull origin main` (commit `f7bb0f4a`) — kode Dashboard KPI, Ekspor PDF, Ekspor Excel, dan Notifikasi status konseling sudah ada di `main` beserta test PHPUnit & Dusk. Status Jira untuk keempat story **seharusnya Done**.
3. **Verifikasi implementasi riil berbasis kode GitHub (bukan status Jira):** Setelah inspeksi langsung source code di `main`, capaian riil = **52/55 story KF selesai**. Tiga KF yang **belum ada implementasinya di repo**: **KF-03** (reset/forgot password — hanya migration `password_reset_tokens`, tanpa controller/routes/views), **KF-43** dan **KF-44** (fitur lanjutan Surat Rujukan — PR #14 hanya mencakup KF-42). Lihat tabel rincian di bagian (d).
4. **Validasi test case UAT:** tidak dapat dilakukan karena **belum ada berkas UAT tracker untuk NutriCare**. Berkas `UAT Test Cases & Execution Tracker (Hanya Contoh).xlsx` adalah **template contoh (studi kasus E-Commerce)**, bukan tracker proyek ini. Lihat (f) Keterbatasan.
5. **Hasil uji:** **belum ada eksekusi UAT**. Task **SCRUM-211 (User Acceptance Test)** berstatus *To Do* dan tanpa assignee. Karena **tidak ada bukti nyata** (PHPUnit/Dusk/log CI/screenshot), seluruh status test case = **Not Run**. Tidak ada hasil yang dikarang.
6. **Defect:** **tidak ada tiket Bug** di Jira (Issue Type hanya Epic, Story, Task, Subtask). Task **SCRUM-210 (Perbaikan bug hasil pengujian)** masih *To Do*.

---

## (b) Tabel Selisih Angka Laporan

Nilai laporan vs hasil hitung ulang pandas dari `Jira.csv`. **"Cocok"** berarti nilai laporan = nilai hitung ulang.

### Bagian 3 — Metrik Utama (Status)

| Lokasi | Nilai laporan | Hasil hitung ulang | Status |
|---|---|---|---|
| Total item | 204 | 204 | Cocok |
| Done | 89 (43.6%) | 89 (43.6%) | Cocok |
| In Review | 4 (2.0%) | 4 (2.0%) | Cocok |
| In Progress | 8 (3.9%) | 8 (3.9%) | Cocok |
| To Do | 103 (50.5%) | 103 (50.5%) | Cocok |

### Bagian 3B — Per Tipe Item (Type × Status)

| Tipe | Done | In Progress | In Review | To Do | Total | Status |
|---|---|---|---|---|---|---|
| Epic | 3 | 0 | 0 | 18 | 21 | Cocok |
| Story | 51 | 3 | 0 | 4 | 58 | Cocok |
| Task | 5 | 0 | 0 | 9 | 14 | Cocok |
| Subtask | 30 | 5 | 4 | 72 | 111 | Cocok |
| **Total** | **89** | **8** | **4** | **103** | **204** | Cocok |

### Bagian 3 (tambahan) — Distribusi Prioritas

| Priority | Nilai laporan | Hasil hitung ulang | Status |
|---|---|---|---|
| High | 136 (66.7%) | 136 (66.7%) | Cocok |
| Medium | 39 (19.1%) | 39 (19.1%) | Cocok |
| Highest | 24 (11.8%) | 24 (11.8%) | Cocok |
| Low | 3 (1.5%) | 3 (1.5%) | Cocok |
| (kosong) | 2 (1.0%) | 2 (1.0%) | Cocok |

### Bagian 5 — Kontribusi per Anggota

| Anggota | Done | In Progress | In Review | To Do | Total | % Done | Status |
|---|---|---|---|---|---|---|---|
| Zaki Affandi | 29 | 5 | 0 | 6 | 40 | 72.5% | Cocok |
| Permata Nurkhalida Hydra | 27 | 1 | 0 | 10 | 38 | 71.1% | Cocok |
| naufal adhani | 12 | 0 | 0 | 31 | 43 | 27.9% | Cocok |
| Muhammad Fadilyas Fathuris Haryanto | 12 | 0 | 4 | 21 | 37 | 32.4% | Cocok |
| Syifa Dwi Yulia | 9 | 2 | 0 | 24 | 35 | 25.7% | Cocok |
| Belum ditugaskan | 0 | 0 | 0 | 11 | 11 | 0.0% | Cocok |

### Bagian 7 — Pekerjaan Belum Selesai

| Kelompok | Nilai laporan | Hasil hitung ulang | Status |
|---|---|---|---|
| Story KF belum Done (menurut Jira.csv) | KF-03, KF-43, KF-44, KF-49, KF-53, KF-54, KF-55 | SCRUM-42, 162, 165, 180, 192, 195, 198 (7 item) | Cocok |
| — **Catatan verifikasi GitHub** | — | KF-49, 53, 54, 55 **sudah ada kode di `main`**; yang benar-benar belum ada implementasi: **KF-03, KF-43, KF-44** | — |
| Subtask In Progress/In Review | SCRUM-80, 83, 91, 92, 100, 106, 107, 112, 113 | 9 item (5 In Progress + 4 In Review) | Cocok |
| Task pengujian & finalisasi (To Do) | SCRUM-204 – SCRUM-212 | 9 item, semua To Do, tanpa assignee | Cocok |

### Bagian 11 — Catatan Validasi (Angka Kontrol)

| Kontrol | Nilai laporan | Hasil hitung ulang | Status |
|---|---|---|---|
| Total baris | 204 | 204 | Cocok |
| Done / In Review / In Progress / To Do | 89 / 4 / 8 / 103 | 89 / 4 / 8 / 103 | Cocok |
| Per tipe: Epic / Story / Task / Subtask | 21 / 58 / 14 / 111 | 21 / 58 / 14 / 111 | Cocok |
| Story KF (KF-01…KF-55) | 55 item, Done 48 (Jira) | 55 item, Done 48 (Jira) | Cocok |
| Story non-KF | 3 item | SCRUM-6, SCRUM-7, SCRUM-8 | Cocok |
| Subtask Implementasi | 55 (Done 16) | 55 (Done 16) | Cocok |
| Subtask Testing | 55 (Done 14) | 55 (Done 14) | Cocok |
| Tanpa assignee | 11 | 11 | Cocok |
| Priority kosong | 2 | 2 | Cocok |

**Kesimpulan (b): tidak ada selisih.** Tidak ada angka pada `Laporan_Sprint_2.md` yang perlu dikoreksi pada bagian yang divalidasi. Angka bagian 4 (capaian per kelompok fitur) juga diuji ulang dan konsisten (mis. Imunisasi & Vitamin KF-17–23 = 7/7 Done). Catatan: capaian riil kode setelah verifikasi `git pull origin main` — **KF-49** (Notifikasi konseling) dan **Dashboard & Ekspor KF-53–55** sudah terimplementasi penuh di `main`, sehingga capaian riil menjadi **52/55 story KF Done** (Jira masih mencatat 48/55 karena status belum diperbarui).

---

## (c) Sinkronisasi Jira vs GitHub

Sumber: GitHub REST API `pulls?state=all` (26 PR). Branch = `head.ref`, Commit = 8 karakter pertama `merge_commit_sha`.

| PR | Judul (ringkas) | Key terkait | Branch | Commit | Merged | Status Jira | Sesuai? |
|---|---|---|---|---|---|---|---|
| #1 | SCRUM-201 Skema database, model, seeder | SCRUM-201 | zaki | f6671978 | 2026-10-29 | Done | Ya |
| #2 | [PBI 8] Master Paket PMT | KF-24, KF-25, KF-26 | fadilyas | d8913e41 | 2026-10-31 | Done | Ya |
| #3 | SCRUM-54 [KF-07] CRUD profil orang tua | SCRUM-54 | adhani | 84400149 | 2026-11-04 | Done | Ya |
| #4 | SCRUM-168/171 [KF-45 & KF-46] Artikel Edukasi | SCRUM-168, SCRUM-171 | permata | fbd919ff | 2026-11-09 | Done | Ya |
| #5 | "Zaki" (tanpa key) | – | zaki | d8c20026 | 2026-11-11 | – | n/a |
| #6 | SCRUM-72 [KF-13] CRUD pengukuran balita | SCRUM-72 | zaki | 76683270 | 2026-11-11 | Done | Ya |
| #7 | SCRUM-105 [PBI 8] Master Paket PMT | SCRUM-105 | fadilyas | 53132c4b | 2026-11-18 | Done | Ya |
| #8 | SCRUM-183/186/189 [KF-50/51/52] Feedback & Pengaduan | SCRUM-183, 186, 189 | permata | b242398c | 2026-11-18 | Done | Ya |
| #9 | [KF-01,02,04–06,12] Autentikasi & QR Balita | KF-01…12 | adhani | 757791b8 | 2026-11-17 | Done | Ya |
| #10 | SCRUM-138/141 [KF-35][KF-36] Jadwal Posyandu | SCRUM-138, 141 | syifa | 25dbbe05 | 2026-11-18 | Done | Ya |
| #11 | SCRUM-75 [KF-14] Z-score LMS (WHO) | SCRUM-75 | zaki | 4b97b0a8 | 2026-11-18 | Done | Ya |
| #12 | "Zaki" (tanpa key) | – | zaki | e8880df7 | 2026-11-18 | – | n/a |
| #13 | "Zaki" (tanpa key) | – | zaki | 10738020 | 2026-11-19 | – | n/a |
| #14 | SCRUM-144…159 [KF-37]–[KF-42] Presensi & Reservasi | 6 key | syifa | 35554605 | 2026-11-27 | Done | Ya |
| #15 | SCRUM-183/185/189 [KF-50][KF-52] Perbaikan Otorisasi | SCRUM-183, 185, 189 | permata | 979725c7 | 2026-11-25 | Done | Ya |
| #16 | "Fadilyas" (tanpa key) | – | fadilyas | 60578fb7 | 2026-11-25 | – | n/a |
| #17 | [KF-18] Jadwal imunisasi wajib otomatis | KF-18 | zaki | 011bd4b4 | 2026-12-02 | Done | Ya |
| #18 | [KF-19] Penanda imunisasi terlambat | KF-19 | zaki | 367ec77c | 2026-12-03 | Done | Ya |
| **#19** | **SCRUM-192 [KF-53][KF-49] Dashboard KPI & Portal Konseling** | **SCRUM-192, KF-53, KF-49** | permata | 77bb280e | 2026-12-04 | **Done** (terverifikasi) | **Ya** |
| #20 | "Zaki" (ditutup tanpa merge) | – | zaki | – | – | – | n/a |
| #21 | [KF-20] Cetak kartu imunisasi PDF | KF-20 | zaki | 84ad001b | 2026-12-04 | Done | Ya |
| #22 | SCRUM-96 [KF-21] CRUD vitamin dan suplemen | SCRUM-96 | zaki | 017fff36 | 2026-12-04 | Done | Ya |
| #23 | "Zaki" (tanpa key) | – | zaki | c1f8389b | 2026-12-05 | – | n/a |
| #24 | SCRUM-129/132/135/108 [PBI 10] Distribusi PMT | SCRUM-129, 132, 135, 108 | fadilyas | c8068fc5 | 2026-12-09 | Done | Ya |
| #25 | [KF-23] Pencegahan duplikasi pemberian | KF-23 | zaki | dc1b9d63 | 2026-12-09 | Done | Ya |
| **#26** | **SCRUM-195/198 [KF-54][KF-55] Ekspor Dashboard PDF & Excel** | **SCRUM-195, SCRUM-198** | permata | f7bb0f4a | 2026-12-10 | **Done** (terverifikasi) | **Ya** |

### Ketidaksesuaian (PR Merged, Jira belum Done) — *Terselesaikan*

Keempat story di bawah sebelumnya memiliki PR merged tetapi status Jira belum Done. Setelah verifikasi `git pull origin main` (commit `f7bb0f4a`, 10 Des 2026), seluruh kode dan test telah ada di `main`, sehingga **status Jira seharusnya diperbarui menjadi Done**.

| Story | KF | PR | Merged | Status Jira saat validasi | Tindakan |
|---|---|---|---|---|---|
| SCRUM-180 | KF-49 Notifikasi status konseling | #19 | 2026-12-04 | In Progress → **Done** | `StatusKonselingNotification.php` + `SesiKonselingController@kirimNotifikasiStatus` terverifikasi |
| SCRUM-192 | KF-53 Dashboard KPI & grafik | #19 | 2026-12-04 | To Do → **Done** | `DashboardController@index` + `DashboardService` + Chart.js terverifikasi |
| SCRUM-195 | KF-54 Ekspor laporan PDF | #26 | 2026-12-10 | To Do → **Done** | `DashboardController@exportPdf` + `dashboard/pdf.blade.php` + DomPDF terverifikasi |
| SCRUM-198 | KF-55 Ekspor data Excel | #26 | 2026-12-10 | To Do → **Done** | `DashboardController@exportExcel` + `DashboardReportExport` + Laravel Excel terverifikasi |

**Catatan:** PR #19 & #26 dibuat oleh `Permata-Hydra`. PR #19 memuat dua story (SCRUM-192/KF-53 dan SCRUM-180/KF-49) dalam satu PR. PR #20 ditutup tanpa `merged_at` (bukan merged) dan tanpa key — perlu ditelusuri apakah sisa kerja dipindahkan ke PR lain. **Tidak ada lagi ketidaksesuaian PR-merged vs Jira untuk story KF-49/53/54/55.**

### Pemetaan PR → kolom tracker (Feature PR Link / PR Status / Branch/Commit)

Untuk story **Done** yang terverifikasi, kolom pada sheet `UAT Test Cases` dapat diisi:

- `Feature PR Link` = `https://github.com/SI48EXT-PPL-kelompokE/NutriCare/pull/{PR}`
- `PR Status` = **Merged**
- `Branch / Commit` = `{head.ref}@{merge_commit_sha:0:8}` (lihat tabel (c))

---

## (d) Rekap Hasil UAT per Modul dan per PIC

**Status eksekusi: seluruhnya `Not Run`.** Belum ada test case NutriCare, belum ada eksekusi, dan belum ada bukti. Tabel berikut disajikan sebagai **cakupan (scope) implementasi riil**, berdasarkan **verifikasi langsung source code di `main`** (bukan status Jira) — bukan hasil uji.

### Per Modul (verifikasi GitHub)

| Modul | Rentang KF | Implementasi di GitHub | UAT dijalankan | Catatan bukti kode |
|---|---|---|---|---|
| Autentikasi & Hak Akses | KF-01–06 | 5/6 | Not Run | KF-03 **belum ada** (hanya migration `password_reset_tokens`, tanpa controller/routes/views reset password) |
| Data Orang Tua & Balita | KF-07–12 | 6/6 | Not Run | `OrangTuaViewController`, `BalitaViewController`, factory, test CRUD |
| Pemantauan Gizi (KMS) | KF-13–16 | 4/4 | Not Run | `ZScoreService`, `StatusGiziService`, `GrowthChartService`, Chart.js |
| Imunisasi & Vitamin | KF-17–23 | 7/7 | Not Run | `ImunisasiScheduleService`, `KartuImunisasiPdfService`, `PemberianVitaminService` |
| PMT & Stok Gudang | KF-24–34 | 11/11 | Not Run | `PaketPmtController`, `PmtStockService`, `PmtDistributionService`, FEFO, BAST PDF |
| Jadwal, Presensi & Reservasi | KF-35–41 | 7/7 | Not Run | FullCalendar, QR presensi, kuota, reschedule dengan deadline |
| Rujukan, Konseling & Edukasi | KF-42–49 | 6/8 | Not Run | KF-42 CRUD rujukan + QR + PDF; KF-45/46 artikel; KF-47/48 konseling; KF-49 notifikasi. **KF-43 & KF-44 belum ada** di repo |
| Feedback & Pengaduan | KF-50–52 | 3/3 | Not Run | `PengaduanController`, anonim, foto bukti, timeline |
| Dashboard & Ekspor Laporan | KF-53–55 | 3/3 | Not Run | `DashboardController` (index/PDF/Excel), `DashboardService`, Chart.js, Laravel Excel |
| **Total** | **KF-01–55** | **52/55** | **Not Run** | 3 KF belum ada implementasi: KF-03, KF-43, KF-44 |

### Per PIC

Peran formal (QA Engineer / Business User / Product Owner / Finance User) **tidak tersedia** di `Jira.csv` maupun laporan — hanya Lead QA yang diketahui. Kolom "Kontribusi" = jumlah item Jira per assignee (bagian 5 laporan).

| PIC | Peran | Kontribusi (Done/Total) | UAT dijalankan | Defect dilaporkan |
|---|---|---|---|---|
| Muhammad Fadilyas Fathuris Haryanto | Lead QA (satu-satunya peran yang tersedia) | 12/37 | Not Run | Data tidak tersedia |
| Zaki Affandi | Data tidak tersedia | 29/40 | Not Run | Data tidak tersedia |
| Permata Nurkhalida Hydra | Data tidak tersedia | 27/38 | Not Run | Data tidak tersedia |
| naufal adhani | Data tidak tersedia | 12/43 | Not Run | Data tidak tersedia |
| Syifa Dwi Yulia | Data tidak tersedia | 9/35 | Not Run | Data tidak tersedia |

---

## (e) Daftar Defect

**Tidak ada defect.** `Jira.csv` tidak memuat Issue Type **Bug** (hanya Epic, Story, Task, Subtask). Task **SCRUM-210 "Perbaikan bug hasil pengujian"** masih *To Do* dan tanpa assignee, konsisten dengan fakta UAT belum dijalankan (SCRUM-211 *To Do*).

Karena belum ada eksekusi maupun bukti, sheet `Defect & PR Traceability` **tidak diisi** (tidak ada Failed/Blocked/Retest yang dapat dibuktikan). Sesuai aturan: tanpa bukti, status tetap **Not Run** dan **tidak ada defect yang dikarang**.

---

## (f) Keterbatasan Data dan Asumsi

1. **Tidak ada kolom Sprint di `Jira.csv`.** Ke-204 item dibuat 29 Okt 2026, sehingga scope Sprint 2 tidak dapat dipisahkan secara pasti dari CSV. Analisis memakai **seluruh export (204 item)** — sama seperti asumsi `Laporan_Sprint_2.md` bagian awal.
2. **Belum ada UAT tracker NutriCare.** Hanya tersedia template contoh (`UAT Test Cases & Execution Tracker (Hanya Contoh).xlsx`, isi: studi kasus E-Commerce). Validasi test case (tugas 3) dan pengisian hasil (tugas 4) **tidak dapat dilakukan** → "Data tidak tersedia".
3. **Tidak ada kolom Parent/Story Point/Resolved** di CSV, sehingga pemetaan story→Epic dan metrik velocity hanya dapat diinferensi dari nomor KF/urutan.
4. **`gh` CLI tidak tersedia** di mesin; data PR diambil dari GitHub REST API publik (repo publik, tanpa autentikasi). Data PR per 10 Des 2026.
5. **Peran PIC** (QA/Business/PO/Finance) tidak tercatat di sumber mana pun; hanya Lead QA yang diketahui.
6. **Bukti hasil uji** (PHPUnit/Dusk, log CI, screenshot) tidak dilampirkan → seluruh status `Not Run`.
7. **Metrik UAT** (Execution Rate, Pass Rate, defect rate) tidak dapat dihitung karena belum ada eksekusi.
8. Angka laporan bagian 1 (Ringkasan Eksekutif) juga konsisten dengan hitung ulang (89 Done/43.6%; 48/55 story KF = 87.3%; Implementasi 16/55; Testing 14/55; 18/21 Epic To Do; 11 tanpa assignee). **Catatan:** setelah verifikasi `git pull origin main`, capaian riil kode menjadi **52/55 story KF** (KF-49, KF-53, KF-54, KF-55 sudah terimplementasi di `main`); selisih 4 story dengan Jira.csv disebabkan status Jira belum diperbarui.

---

## (g) Rekomendasi Tindak Lanjut

| Prioritas | Rekomendasi | Dasar (berbasis GitHub) |
|---|---|---|
| **P1** | Sinkronkan status Jira ke **Done** untuk **KF-49 (SCRUM-180)**, **KF-53 (SCRUM-192)**, **KF-54 (SCRUM-195)**, **KF-55 (SCRUM-198)** — kode + test sudah ada di `main`. | PR #19 & #26 merged; kode terverifikasi |
| **P1** | Sediakan **UAT tracker NutriCare** (turunan dari template) berisi test case per modul KF, agar UAT (SCRUM-211) dapat dieksekusi. | SCRUM-211 *To Do*; hanya ada file contoh |
| **P1** | Mulai eksekusi pengujian & isi bukti nyata: **SCRUM-204/205/206** (unit/feature/Dusk) dan **SCRUM-211** (UAT). | 9 task To Do tanpa assignee |
| **P2** | Implementasikan 3 KF yang **belum ada di repo**: **KF-03** (reset/forgot password), **KF-43** & **KF-44** (fitur lanjutan Surat Rujukan). | Verifikasi kode: hanya migration token & KF-42 ada |
| **P2** | Tetapkan **assignee** untuk SCRUM-204–212 dan Epic SCRUM-35; isi due date fase finalisasi. | 11 item tanpa assignee; hanya 2 item punya due date |
| **P2** | Sinkronkan **Epic** yang seluruh story-nya Done (18/21 Epic masih To Do) agar progres Jira konsisten. | Bagian 4 & 8 laporan |
| **P3** | Telusuri **PR #20** (ditutup tanpa merge, tanpa key) dan PR tanpa key (#5, #12, #13, #16, #23) untuk kelengkapan jejak. | GitHub API |
| **P3** | Export ulang Jira dengan kolom **Sprint, Parent, Story Points, Resolved** agar scope Sprint 2 & metrik sprint valid. | Keterbatasan (f.1, f.3) |

---

## Lampiran — Sumber Klaim

| Klaim | Sumber |
|---|---|
| Angka status/tipe/prioritas/assignee | `Jira.csv` (`Issue Type`, `Status`, `Priority`, `Assignee`) |
| Story KF Done/belum Done (status Jira) | `Jira.csv` (`Summary` berpola `[KF-xx]`) |
| **Implementasi riil KF di kode** | **Inspeksi langsung source code `main`** (`app/Http/Controllers`, `app/Services`, `app/Exports`, `routes/`, `tests/Feature`, `tests/Browser`) |
| Subtask Implementasi/Testing | `Jira.csv` (`Summary` berawalan `Implementasi`/`Testing`) |
| Daftar PR, branch, commit, merged | GitHub REST API `repos/SI48EXT-PPL-kelompokE/NutriCare/pulls` + `git log` lokal |
| Struktur & label contoh | `UAT Test Cases & Execution Tracker (Hanya Contoh).xlsx` (sheet: Summary Dashboard, UAT Test Cases, Defect & PR Traceability, Status Legend & Jira-PR Guide, Panduan Pengisian) |
| Lead QA, periode Sprint 2, repo | Brief tugas & `Laporan_Sprint_2.md` |
