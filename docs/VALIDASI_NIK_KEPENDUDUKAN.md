# Validasi NIK 16 Digit & Pencegahan NIK Ganda (KF-08)

Dokumentasi teknis aturan validasi NIK pada modul Kependudukan NutriCare (`SCRUM-57` / `KF-08`).

## 1. Aturan Validasi Aplikasi

Diterapkan pada:
- `app/Http/Requests/StoreOrangTuaRequest.php`
- `app/Http/Requests/UpdateOrangTuaRequest.php`

```php
'nik' => [
    'bail',
    'required',
    'string',
    'size:16',
    'regex:/^[0-9]{16}$/',
    Rule::unique('orang_tua', 'nik'), // ditambah ->ignore($orangTuaId) saat UPDATE
],
```

Ketentuan utama:
- **Wajib string ASCII 0–9 tepat 16 karakter**: menolak huruf, spasi, simbol, array, angka JSON, dan digit Unicode non-ASCII.
- **Leading zero dipertahankan**: NIK disimpan sebagai kolom string `CHAR`/`VARCHAR` dan tidak pernah dikonversi ke integer.
- **Tidak di-trim otomatis**: spasi di awal/akhir/tengah NIK ditolak agar tidak menyamarkan input tidak valid.
- **Pengecekan duplikat saat UPDATE**: record yang sedang diedit boleh mempertahankan NIK miliknya sendiri (`->ignore($orangTuaId)`).

## 2. Proteksi Database & Race Condition

- Tabel `orang_tua` memiliki constraint `UNIQUE` pada kolom `nik` (`orang_tua_nik_unique`).
- Handler `UniqueConstraintViolationException` di `bootstrap/app.php` menangkap benturan khusus index `orang_tua_nik_unique` / `orang_tua.nik` pada request API/JSON dan mengembalikan respons terstandar:

```json
{
  "message": "NIK sudah terdaftar dalam sistem.",
  "errors": {
    "nik": ["NIK sudah terdaftar dalam sistem."]
  }
}
```

- Constraint unique pada tabel lain (misalnya `users.username`) **tidak** disamarkan sebagai error NIK.

## 3. Pengujian Otomatis

Seluruh skenario dijalankan pada `tests/Feature/OrangTuaNikValidationTest.php` menggunakan database terisolasi SQLite `:memory:`:
- NIK valid 16 digit (termasuk awalan `000` saat CREATE & UPDATE).
- NIK < 16 digit, > 16 digit, kosong, huruf, simbol, spasi, Unicode non-ASCII, array, dan JSON number.
- Duplikasi NIK saat CREATE dan saat UPDATE ke NIK milik record lain.
- Update dengan NIK milik sendiri tetap diizinkan.
- Kegagalan validasi NIK saat `create_account = true` tidak membuat akun `users` yatim.
- Simulasi pelanggaran unique constraint konkuren mengembalikan HTTP `422` khusus untuk NIK dan tetap `500` untuk unique constraint tabel lain.
