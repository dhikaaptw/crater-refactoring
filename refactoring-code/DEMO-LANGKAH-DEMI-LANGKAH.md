# Demo langsung: sebelum dan sesudah refactoring

## 1. Jalankan dua versi

Saat ini kedua server sudah dinyalakan oleh asisten. Jika nanti ditutup atau Mac direstart, buka dua tab Terminal dan jalankan:

Terminal pertama:

```sh
cd ~/Desktop/crater
sh refactoring-code/demo/serve.sh before
```

Terminal kedua:

```sh
cd ~/Desktop/crater
sh refactoring-code/demo/serve.sh after
```

Jangan tutup kedua Terminal selama demo. Ctrl+C menghentikan server pada Terminal tersebut.
Jika muncul Address already in use, jangan jalankan server kedua pada port yang sama; coba buka alamat server yang sudah berjalan.

## 2. Buka dua tab browser

- SEBELUM: http://127.0.0.1:8001/login
- SESUDAH: http://127.0.0.1:8002/login

Login memakai akun Crater yang kamu buat saat instalasi. Server memakai cookie sesi yang berbeda, jadi login di masing-masing tab.

Kedua versi memakai database lokal yang sama. Jangan mengubah atau menyimpan invoice pada salah satu versi sebelum membandingkan nomor pada versi lain: nomor berikutnya dapat berubah jika database berubah.

## 3. Tunjukkan aplikasi

Katakan: “Crater adalah aplikasi invoice. Kami merapikan kode pembentuk nomor dokumen, bukan mengubah desain halaman.”

Pada kedua tab, buka menu Invoices lalu Add Invoice (halaman /admin/invoices/create). Cari kolom Invoice Number. Catat nomor sebelum dan sesudah dengan kondisi yang sama.

Hasil pemeriksaan database ketika panduan ini dibuat: invoice berikutnya INV-000001 pada kedua implementasi. Angka ini bukan nilai tetap; data baru dapat menaikkan urutannya.

Jika formulir meminta pelanggan, pilih pelanggan yang sama pada kedua versi. Bila belum ada pelanggan, jangan mengklaim perbandingan berdasarkan pelanggan sudah dilakukan.

Tidak perlu menyimpan atau mengirim invoice untuk memperlihatkan hasil pembentukan nomor. Skenario ini menunjukkan preview nomor, bukan seluruh proses penyimpanan invoice.

## 4. Tunjukkan kode

Buka dua file berdampingan di editor:

- refactoring-code/before/SerialNumberFormatter.php
- refactoring-code/after/SerialNumberFormatter.php

Pasangkan komentar nomor yang sama. Untuk waktu singkat, utamakan:

- R1: $ob -> $modelObject. “Nama dibuat lebih jelas.”
- R5: switch dipindahkan ke formatPlaceholder(). “Perakitan nomor dipisahkan dari aturan format.”
- R6: padSequence(). “Penambahan nol di kiri yang berulang dikumpulkan dalam satu method.”

Bila ditanya perubahan lain: R2 konstanta default, R3 if yang eksplisit, R4 hasil regex per kecocokan, R7 fallback prefix yang lebih sederhana.

## 5. Tunjukkan testing

Buka Terminal ketiga:

```sh
cd ~/Desktop/crater
sh refactoring-code/run-tests.sh
```

Hasil yang sudah diverifikasi: dua kali OK (23 tests, 29 assertions).
Katakan: “Suite yang sama dijalankan pada kedua implementasi. Kasus yang diuji memberikan perilaku yang diharapkan.”

Untuk menunjukkan pemeriksaan formatter dengan data database nyata:

```sh
/opt/local/bin/php81 refactoring-code/demo/check-database.php before
/opt/local/bin/php81 refactoring-code/demo/check-database.php after
```

Kedua pemeriksaan hanya membaca data dan menghitung nomor; tidak menyimpan invoice. Hasil aktual juga ada di before/database-results.json dan after/database-results.json.

## 6. Akhiri dengan kesimpulan

Katakan: “Nama dan pembagian method lebih jelas. Hasil kasus uji sebelum dan sesudah sama. Pemeriksaan integrasi ini terbatas pada penghitungan nomor; bukan pengujian seluruh aplikasi.”

## Status verifikasi

- Unit/karakterisasi: 23 test dan 29 assertion lulus pada kedua versi.
- Integrasi formatter dengan database lokal: enam skenario menghasilkan output sama.
- HTTP halaman login, JavaScript, dan CSS: 200 pada kedua server.
- Halaman create invoice merespons HTTP 200 melalui alur server; ini belum membuktikan komponen Vue di dalamnya berhasil dirender.
- Interaksi UI langsung: belum diverifikasi asisten karena akses kontrol browser tidak tersedia. Coba langkah 2–3 sebelum giliran demo. Simpan screenshot jika berhasil.

## Cara dua versi dipilih

serve.sh memilih port dan cookie terpisah. router.php memuat kelas asli untuk before, sedangkan after memakai kelas aplikasi aktif. Tidak ada file aplikasi yang ditimpa ketika berpindah versi. Ini dua server untuk perbandingan satu kelas target, bukan dua salinan penuh repository.
