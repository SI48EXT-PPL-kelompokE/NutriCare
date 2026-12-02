# Jadwal Imunisasi Rutin

Fitur Jadwal Imunisasi menyusun perkiraan tanggal pemberian imunisasi wajib berdasarkan tanggal lahir balita dan catatan yang tersimpan. Jadwal mencakup dosis rutin bayi dan baduta sampai usia 18 bulan; rentang pemantauan balita pada aplikasi adalah 0–60 bulan.

## Acuan jadwal

Jadwal mengacu pada program imunisasi rutin Kementerian Kesehatan: [Pekan Imunisasi Dunia 2025: Ayo Lengkapi Imunisasi untuk Generasi Sehat Menuju Indonesia Emas](https://kemkes.go.id/id/pekan-imunisasi-dunia-2025-ayo-lengkapi-imunisasi-untuk-generasi-sehat-menuju-indonesia-emas).

| Kode | Label catatan | Usia |
|---|---|---:|
| `hb0` | Hepatitis B (HB-0) | Lahir, sebelum 24 jam |
| `bcg` | BCG | Lahir |
| `opv1` | Polio Tetes 1 (OPV 1) | Lahir |
| `dpthbhib1` | DPT-HB-Hib 1 | 2 bulan |
| `opv2` | Polio Tetes 2 (OPV 2) | 2 bulan |
| `pcv1` | PCV 1 | 2 bulan |
| `rv1` | Rotavirus 1 | 2 bulan |
| `dpthbhib2` | DPT-HB-Hib 2 | 3 bulan |
| `opv3` | Polio Tetes 3 (OPV 3) | 3 bulan |
| `pcv2` | PCV 2 | 3 bulan |
| `rv2` | Rotavirus 2 | 3 bulan |
| `dpthbhib3` | DPT-HB-Hib 3 | 4 bulan |
| `opv4` | Polio Tetes 4 (OPV 4) | 4 bulan |
| `ipv1` | Polio Suntik 1 (IPV 1) | 4 bulan |
| `rv3` | Rotavirus 3 | 4 bulan |
| `mr1` | Campak-Rubella (MR) 1 | 9 bulan |
| `ipv2` | Polio Suntik 2 (IPV 2) | 9 bulan |
| `pcv3` | PCV 3 | 12 bulan |
| `dpthbhib4` | DPT-HB-Hib 4 (Lanjutan) | 18 bulan |
| `mr2` | Campak-Rubella (MR) 2 (Lanjutan) | 18 bulan |

JE (Japanese Encephalitis) usia 10 bulan tidak dimasukkan secara default karena hanya untuk daerah endemis. Opsi `include_je` pada konfigurasi dapat diaktifkan sesuai kebijakan setempat.

## Penghitungan tanggal dan status

- Tanggal mulai dihitung dari tanggal lahir ditambah usia jadwal. Penambahan bulan tidak melewati akhir bulan (contoh: 31 Januari + 1 bulan menjadi 28/29 Februari).
- Untuk dosis seri, tanggal mulai menyesuaikan tanggal pemberian dosis sebelumnya ditambah jarak minimum 28 hari bila tanggal tersebut melewati tanggal jadwal.
- Tenggat umum adalah 30 hari setelah tanggal mulai. BCG dan OPV 1 memiliki tenggat khusus satu bulan setelah lahir; HB-0 tujuh hari setelah lahir.
- Jarak 28 hari dan toleransi 30 hari adalah usulan teknis sistem, bukan pengganti arahan klinis. Tenggat HB-0 perlu dikonfirmasi tenaga kesehatan.
- Item yang sudah memiliki catatan berstatus **Selesai**. Item dalam rentang tanggal berstatus **Waktunya diberikan**; sebelum tanggal mulai berstatus **Belum waktunya**. Item yang melewati tenggat tanpa catatan tetap ditampilkan netral sebagai **Belum diberikan**. Status data `lewat_batas` disediakan untuk kebutuhan KF-19; fitur ini tidak menampilkan lencana terlambat.
- Jika dosis sebelumnya belum tercatat dan jadwal dosis sebelumnya sudah dimulai, item berikutnya diberi catatan informasi “Menunggu dosis sebelumnya”. Catatan ini tidak menghalangi petugas untuk mencatat pemberian.
- Catatan yang labelnya tidak dapat dipetakan secara pasti muncul terpisah sebagai **Catatan di luar jadwal**. Catatan duplikat tidak dihapus; tanggal paling awal digunakan dan peringatan ditampilkan.

Jadwal ini adalah alat bantu pemantauan. Jadwal tidak menangani bayi prematur, kondisi medis khusus, atau kebijakan imunisasi kejar (catch-up) lanjutan. Jadwal mengikuti program Kemenkes dan tidak menerapkan perbedaan rekomendasi IDAI. Keputusan pemberian imunisasi tetap ditetapkan tenaga kesehatan.

## Label lama dan penyelarasan

Alias berikut dipetakan hanya karena dosisnya jelas:

| Label lama | Kode jadwal |
|---|---|
| `HB-0` | `hb0` |
| `Polio 1` | `opv1` |
| `Polio 2` | `opv2` |
| `Polio 3` | `opv3` |
| `Polio 4` | `opv4` |
| `IPV` | `ipv1` |
| `DPT-HB-Hib Lanjutan` | `dpthbhib4` |
| `Campak/MR` | `mr1` |
| `MR Lanjutan` | `mr2` |

Label umum seperti `Rotavirus` dan `PCV` tidak memiliki nomor dosis yang pasti dan tidak dipetakan otomatis. Gunakan perintah berikut untuk meninjau data lama; mode default hanya menampilkan ringkasan:

```bash
php artisan imunisasi:selaraskan-label
php artisan imunisasi:selaraskan-label --apply
```

Jalankan `--apply` hanya setelah hasil dry-run ditinjau. Perintah tidak menghapus catatan atau mengubah label yang ambigu.

## Mengubah jadwal

`config/imunisasi.php` adalah sumber tunggal daftar jadwal, label, kode, antigen, nomor dosis, usia, dan tenggat khusus. Daftar pilihan form dan validasi dibuat dari jadwal ini. Parameter teknis `include_je`, `toleransi_hari`, `jarak_min_hari`, dan `alias_legacy` juga berada di file tersebut. Setelah mengubah file konfigurasi pada deployment yang memakai cache konfigurasi, jalankan `php artisan config:clear` atau bangun ulang cache konfigurasi.
