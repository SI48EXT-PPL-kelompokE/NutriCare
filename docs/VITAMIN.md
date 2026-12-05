# Pemberian Vitamin & Suplemen

## Jenis catatan

Jenis yang tersedia berasal dari `config/vitamin.php`:

- **Vitamin A**
- **Tablet Fe**
- **Obat Cacing**

Untuk menambah jenis, tambahkan entri dengan `nama` dan `keterangan` pada konfigurasi. `contoh_dosis` bersifat opsional dan hanya dipakai untuk pintasan pilihan pada form.

Vitamin A adalah satu jenis catatan. Kapsul biru atau merah dicatat di kolom dosis agar periode unik tetap membedakan satu jenis pemberian per bulan. Pilihan cepat yang tersedia adalah `100.000 IU (kapsul biru)` dan `200.000 IU (kapsul merah)`. Pilihan ini hanya pintasan input, bukan anjuran dosis.

## Tanggal dan periode

Periode tidak diisi petugas. Sistem selalu menghitung `YYYY-MM` dari tanggal pemberian, termasuk saat catatan diperbarui. Label periode pada halaman adalah nama bulan dan tahun, misalnya `Feb 2026`. Tanggal pemberian wajib valid, tidak di masa depan, dan tidak lebih awal dari tanggal lahir balita.

Dosis berupa teks yang diisi petugas, wajib, dipangkas spasi tepinya, dan dibatasi 100 karakter. Untuk Tablet Fe dan Obat Cacing, isi sesuai arahan petugas kesehatan.

## Validasi interval

Aturan berlaku saat catatan dibuat maupun diperbarui. Data aturan bersumber dari program Bulan Vitamin A [Kementerian Kesehatan](https://sehatnegeriku.kemkes.go.id/?p=45202); tim perlu mengonfirmasikannya dengan bidan karena panduan dapat berubah.

| Jenis | Bulan pemberian | Usia balita saat pemberian | Kesesuaian pilihan kapsul |
|---|---|---|---|
| Vitamin A | Februari dan Agustus | 6–59 bulan | Kapsul biru 100.000 IU untuk bayi 6–11 bulan; kapsul merah 200.000 IU untuk anak 12–59 bulan |
| Tablet Fe | Tidak dibatasi | Tidak dibatasi | Tidak dibatasi |
| Obat Cacing | Tidak dibatasi | Tidak dibatasi | Tidak dibatasi |

Usia dihitung sebagai bulan penuh pada tanggal pemberian, bukan usia hari ini. Jika bulan atau usia Vitamin A tidak sesuai, tanggal ditolak. Nilai dosis yang persis sama dengan salah satu pilihan cepat (setelah normalisasi huruf dan spasi) juga diperiksa terhadap rentang usia kapsul. Teks bebas seperti `1 kapsul` tidak ditafsirkan sebagai pilihan kapsul dan tidak diperiksa kecocokannya.

Ubah daftar bulan dan batas usia melalui kunci `aturan` di `config/vitamin.php`. Kapsul pilihan cepat dan rentang usianya berada pada bagian konfigurasi yang sama dengan `contoh_dosis`, sehingga nilai pilihannya tidak diduplikasi. Tablet Fe dan Obat Cacing sengaja belum memiliki aturan terverifikasi; tambahkan aturan melalui config setelah dikonfirmasi bidan.

Data lama tidak diubah otomatis. Membuka dan menyimpan ulang catatan Vitamin A yang melanggar aturan baru akan ditolak sampai nilainya diperbaiki. Jalankan `php artisan vitamin:audit-aturan` untuk laporan pelanggaran saat ini; perintah tersebut hanya membaca dan tidak memperbarui data.

## Duplikasi dan hak akses

Tabel memiliki batas unik balita + jenis + periode. Saat benturan terjadi ketika menyimpan atau memperbarui, sistem menampilkan pesan ramah pada jenis tanpa menampilkan error server. Ini hanya jaring pengaman integritas database; pencegahan duplikasi sebagai aturan validasi lengkap berada di KF-23.

Nakes/Bidan dan Kader Posyandu mengikuti permission modul `vitamin`. Admin hanya dapat mengakses tindakan yang diberikan melalui matriks hak akses. Warga/Orang Tua tidak memperoleh akses modul ini.

## Batasan dan implementasi

CRUD menggunakan route resource `vitamin.*`, model `PemberianVitamin`, dan tabel `pemberian_vitamin`. Petugas pencatat ditetapkan dari akun yang sedang login dan tidak berubah saat catatan diedit. Hapus adalah hard delete. Tidak ada perubahan skema tabel.

Fitur ini mencatat informasi yang diinput petugas dan tidak menetapkan keputusan medis. Kesesuaian dosis maupun waktu pemberian harus mengikuti arahan tenaga kesehatan.
