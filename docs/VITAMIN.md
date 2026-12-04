# Pemberian Vitamin & Suplemen

## Jenis catatan

Jenis yang tersedia berasal dari `config/vitamin.php`:

- **Vitamin A**
- **Tablet Fe**
- **Obat Cacing**

Untuk menambah jenis, tambahkan entri dengan `nama` dan `keterangan` pada konfigurasi. `contoh_dosis` bersifat opsional dan hanya dipakai untuk pintasan pilihan pada form.

Vitamin A adalah satu jenis catatan. Kapsul biru atau merah dicatat di kolom dosis agar periode unik tetap membedakan satu jenis pemberian per bulan. Pilihan cepat yang tersedia adalah `100.000 IU (kapsul biru)` dan `200.000 IU (kapsul merah)`. Pilihan ini hanya pintasan input, bukan anjuran dosis. Menurut [Kementerian Kesehatan](https://sehatnegeriku.kemkes.go.id/?p=45202), kapsul biru 100.000 IU untuk bayi usia 6–11 bulan dan kapsul merah 200.000 IU untuk anak usia 12–59 bulan, dengan program pada Februari dan Agustus.

## Tanggal dan periode

Periode tidak diisi petugas. Sistem selalu menghitung `YYYY-MM` dari tanggal pemberian, termasuk saat catatan diperbarui. Label periode pada halaman adalah nama bulan dan tahun, misalnya `Feb 2026`. Tanggal pemberian wajib valid, tidak di masa depan, dan tidak lebih awal dari tanggal lahir balita.

Dosis berupa teks yang diisi petugas, wajib, dipangkas spasi tepinya, dan dibatasi 100 karakter. Untuk Tablet Fe dan Obat Cacing, isi sesuai arahan petugas kesehatan. Fitur ini tidak memvalidasi dosis, interval bulan, atau kesesuaian usia dengan jenis kapsul; aturan usia dan jadwal berada di KF-22.

## Duplikasi dan hak akses

Tabel memiliki batas unik balita + jenis + periode. Saat benturan terjadi ketika menyimpan atau memperbarui, sistem menampilkan pesan ramah pada jenis tanpa menampilkan error server. Ini hanya jaring pengaman integritas database; aturan pencegahan duplikasi yang lengkap berada di KF-23.

Nakes/Bidan dan Kader Posyandu mengikuti permission modul `vitamin`. Admin hanya dapat mengakses tindakan yang diberikan melalui matriks hak akses. Warga/Orang Tua tidak memperoleh akses modul ini.

## Batasan dan implementasi

CRUD menggunakan route resource `vitamin.*`, model `PemberianVitamin`, dan tabel `pemberian_vitamin`. Petugas pencatat ditetapkan dari akun yang sedang login dan tidak berubah saat catatan diedit. Hapus adalah hard delete. Tidak ada perubahan skema tabel.

Fitur ini mencatat informasi yang diinput petugas dan tidak menetapkan keputusan medis. Kesesuaian dosis maupun waktu pemberian harus mengikuti arahan tenaga kesehatan.
