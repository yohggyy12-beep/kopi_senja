# Sistem Informasi Kedai Kopi Senja

## 1. Ringkasan

Sistem Informasi Kedai Kopi Senja merupakan aplikasi untuk membantu kegiatan operasional kedai kopi, terutama pengelolaan menu, resep, bahan baku, stok, pesanan, dan laporan.

Aplikasi web desktop yang telah dikerjakan digunakan oleh dua peran, yaitu Manajer dan Kasir. Manajer mengelola menu, resep, bahan baku, pembelian stok, batas minimum stok, dan laporan. Kasir membuat pesanan, melihat daftar menu, mengubah status pesanan, membatalkan pesanan yang masih berstatus Baru, serta membantu proses reset password pelanggan.

Sistem menggunakan resep untuk menghitung kebutuhan bahan setiap menu. Saat pesanan dibuat, sistem menghitung kebutuhan bahan dari seluruh item, menggabungkan bahan yang sama, lalu memeriksa kecukupan stok. Jika stok cukup, pesanan disimpan dan stok dikurangi. Jika stok tidak cukup, pesanan ditolak agar stok tidak menjadi minus.

Pengerjaan saat ini berfokus pada aplikasi web Manajer dan Kasir. Aplikasi Android (APK) untuk Pelanggan belum dibuat. REST API untuk autentikasi pelanggan sudah tersedia, tetapi fitur pemesanan dan pemantauan pesanan melalui APK belum tersedia.

## 2. Teknologi

Teknologi yang digunakan dalam proyek ini:

1. **PHP 8.3** — bahasa pemrograman untuk menjalankan logika aplikasi di sisi server.
2. **Laravel 13** — framework backend untuk routing, controller, model, validasi, middleware, autentikasi, dan proses bisnis.
3. **Blade** — template engine untuk membuat halaman web Manajer dan Kasir.
4. **Tailwind CSS 4** — utility-first CSS untuk mengatur tampilan dan tata letak.
5. **Vite 7** — alat untuk menjalankan dan membangun aset frontend.
6. **MySQL** — database relasional untuk menyimpan pengguna, menu, bahan baku, resep, pesanan, dan pembelian stok.
7. **Laravel Sanctum 4** — autentikasi berbasis token untuk endpoint REST API pelanggan.
8. **PHPUnit 12** — framework pengujian otomatis.

APK Android belum dikembangkan sehingga belum ada teknologi APK yang digunakan dalam implementasi.

## 3. Cara Menjalankan Server

Petunjuk ini dibuat untuk Windows menggunakan PowerShell. Perangkat perlu memiliki PHP 8.3, Composer, Node.js, NPM, MySQL, dan Git.

### 3.1. Mengambil proyek dan memasang dependensi

Clone repositori, lalu masuk ke folder proyek:

    git clone https://github.com/yohggyy12-beep/kopi_senja.git
    cd kopi_senja

Pasang dependensi backend dan frontend:

    composer install
    npm install

### 3.2. Menyiapkan file konfigurasi

Buat file konfigurasi lokal dari contoh:

    Copy-Item .env.example .env

Buat database MySQL dengan nama **kopi_senja**. Buka file .env dan sesuaikan nama database, username, serta password MySQL pada komputer yang digunakan.

Buat application key:

    php artisan key:generate

### 3.3. Mengatur koneksi Supplier

Harga bahan diperbarui dari layanan Supplier melalui server Laravel. Isi variabel berikut di file .env dengan API key yang diberikan panitia:

    SUPPLIER_API_URL=https://ukksmkn1katapang.next-it.co.id/kafe
    SUPPLIER_API_KEY=ISI_API_KEY_DARI_PANITIA

Jangan mengisi API key ke README, source code, atau repositori. Simpan nilai rahasia hanya di file .env lokal. Setelah mengubah konfigurasi, jalankan:

    php artisan config:clear

Jika Supplier tidak dapat dihubungi atau API key ditolak, aplikasi menggunakan harga terakhir yang tersimpan di database beserta tanggal pembaruannya.

### 3.4. Menjalankan migration

Setelah konfigurasi database selesai, buat tabel database:

    php artisan migrate

### 3.5. Mengimpor data awal CSV

Data awal bahan baku, menu, dan resep berada di folder:

    database/import/original/

File yang digunakan adalah bahan.csv, menu.csv, dan resep.csv. Jalankan perintah import:

    php artisan kedai:import-csv

Proses import menormalkan nama bahan, mengonversi satuan ke satuan dasar, mencocokkan alias nama bahan pada resep, serta melewati bahan yang tidak dikenal atau satuannya tidak sesuai. Hasil normalisasi disimpan di database/import/normalized/ dan laporan baris yang dilewati disimpan di database/import/reports/.

### 3.6. Menyiapkan akun uji

Jalankan seeder akun:

    php artisan db:seed

Perintah tersebut menjalankan DatabaseSeeder yang memanggil AkunSeeder untuk menyiapkan akun Manajer, Kasir, dan Pelanggan.

### 3.7. Menyiapkan keadaan data demo

Setelah import CSV selesai, jalankan seeder demo secara terpisah:

    php artisan db:seed --class=DemoStateSeeder

Seeder ini menetapkan stok Susu UHT menjadi 300 ml atau 0,3 liter. Seeder demo tidak menggantikan proses import CSV.

### 3.8. Membangun aset dan menjalankan server

Bangun aset frontend:

    npm run build

Jalankan server Laravel:

    php artisan serve

Buka alamat berikut di browser:

    http://127.0.0.1:8000

Untuk pengembangan frontend, jalankan Vite di terminal PowerShell terpisah:

    npm run dev

### 3.9. Menjalankan pengujian otomatis

Jalankan seluruh pengujian yang tersedia:

    php artisan test

Periksa hasil perintah untuk mengetahui test yang berhasil maupun yang gagal.

## 4. Cara Memasang APK

**Status: Belum dikerjakan.**

Aplikasi Android untuk Pelanggan belum dibuat sehingga belum tersedia file APK di folder /apk dan belum ada langkah pemasangan yang dapat diberikan.

Endpoint REST API pelanggan yang tersedia saat ini berfokus pada autentikasi:

- POST /api/v1/register — pendaftaran pelanggan.
- POST /api/v1/login — login pelanggan menggunakan nomor telepon.
- POST /api/v1/logout — logout pelanggan.
- GET /api/v1/me — melihat profil pelanggan yang sedang login.
- PUT /api/v1/password — mengganti password pelanggan.

Endpoint untuk membuat pesanan pelanggan, memilih nomor meja, melihat status pesanan, dan melihat struk melalui APK belum tersedia.

## 5. Akun Uji

Akun berikut disiapkan oleh AkunSeeder untuk pengujian lokal. Gunakan pada database yang telah menjalankan seeder.

| Peran | Username / Nomor HP | Password sementara | Penggunaan |
|---|---|---|---|
| Manajer | manager | Manajer#123 | Login web Manajer |
| Kasir | kasir | Kasir#124 | Login web Kasir |
| Pelanggan | 08123456789 | Pelanggan#125 | Uji endpoint autentikasi pelanggan; APK belum tersedia |

Akun tersebut hanya untuk pengujian lokal. Ganti kredensial apabila sudah diubah pada database. Jangan menggunakan password contoh untuk akun produksi.

## 6. Letak Berkas

- Migration database: database/migrations/
- Model: app/Models/
- Controller: app/Http/Controllers/
- Validasi Form Request: app/Http/Requests/
- Middleware: app/Http/Middleware/
- Service atau logika proses bisnis: app/Services/
- Route web: routes/web.php
- Route API: routes/api.php
- Perintah import CSV: app/Console/Commands/ImportKedaiCsv.php
- Normalisasi data CSV: app/Support/Import/CsvValueNormalizer.php
- Konfigurasi import dan alias bahan: config/import.php
- Konfigurasi Supplier: config/services.php dan variabel .env
- Data CSV asli: database/import/original/
- Hasil CSV yang dinormalisasi: database/import/normalized/
- Laporan hasil import: database/import/reports/
- Seeder akun: database/seeders/AkunSeeder.php
- Seeder utama: database/seeders/DatabaseSeeder.php
- Seeder kondisi demo: database/seeders/DemoStateSeeder.php
- Dokumentasi ERD: docs/erd/
- Dokumentasi UML: docs/uml/

Perintah import data awal:

    php artisan kedai:import-csv

Perintah seeder data demo:

    php artisan db:seed --class=DemoStateSeeder

## 7. Keputusan Anda

### 7.1. Format nomor telepon pelanggan

Nomor telepon pelanggan menerima angka dengan panjang 10 sampai 20 digit. Huruf atau karakter selain angka ditolak. Nomor telepon harus unik agar tidak digunakan oleh dua akun.

### 7.2. Penyeragaman nama bahan

Nama bahan dinormalisasi dengan menghapus spasi di awal dan akhir, mengubah huruf menjadi huruf kecil, serta merapikan spasi berulang. Dengan demikian, nama yang hanya berbeda huruf besar/kecil atau spasi dapat dikenali sebagai nama yang sama.

### 7.3. Penyeragaman satuan bahan

Data CSV diseragamkan ke satuan dasar agar stok, resep, dan harga menggunakan satuan yang konsisten.

1. Kilogram (kg) diubah menjadi gram (g). Setiap 1 kg dihitung sebagai 1.000 g. Contoh: 2 kg menjadi 2.000 g.
2. Liter atau l diubah menjadi mililiter (ml). Setiap 1 liter dihitung sebagai 1.000 ml. Contoh: 1,5 liter menjadi 1.500 ml.
3. Gram (g) tetap menggunakan gram (g), tanpa konversi.
4. Mililiter (ml) tetap menggunakan mililiter (ml), tanpa konversi.
5. Pieces (pcs) tetap menggunakan pcs, tanpa konversi.

Harga bahan juga diubah menjadi harga per satuan dasar dengan membagi harga awal berdasarkan faktor konversi. Contohnya, harga per kilogram dibagi 1.000 untuk mendapatkan harga per gram.

### 7.4. Pencocokan nama bahan pada resep

Nama bahan pada resep dinormalisasi dan dicocokkan menggunakan daftar alias pada config/import.php. Contoh alias yang digunakan adalah biji kopi arabica yang dipetakan ke biji kopi arabika.

Bahan yang tidak ditemukan pada data bahan baku tidak diimpor ke detail resep. Baris tersebut dicatat dalam laporan import dan menu terkait ditandai memiliki resep yang belum lengkap.

### 7.5. Batas minimum stok

Batas minimum awal setiap bahan ditetapkan menjadi 0 setelah proses import. Manajer dapat mengubah batas minimum melalui fitur pengelolaan stok.

### 7.6. Keadaan stok demo

Seeder demo membaca data dari database/import/original/seed_stok_demo.csv dan menetapkan stok Susu UHT menjadi 0,3 liter atau 300 ml. Nilai stok ditetapkan, bukan ditambahkan, sehingga menjalankan seeder kembali tidak menggandakan stok.

### 7.7. Harga dari Supplier

Harga bahan diperbarui melalui Supplier dari sisi server menggunakan header X-API-Key. Apabila layanan gagal dihubungi, API key ditolak, atau response tidak sesuai, aplikasi menggunakan harga terakhir yang tersimpan di database dan menampilkan tanggal pembaruannya.

## 8. Lembar Self-Check

Klaim nomor 1 sampai 11 ditulis berdasarkan pengujian langsung yang telah dilakukan pada aplikasi web. Butir 12 sampai 14 belum terpenuhi karena aplikasi Android untuk Pelanggan belum dibuat.

| No. | Butir penerimaan | Klaim | Langkah uji singkat |
|---:|---|---|---|
| 1 | Mengelola bahan baku, menu yang dapat dinonaktifkan, serta resep multi-bahan dengan takaran. | Ya | Login sebagai Manajer. Uji tambah dan ubah bahan, menu, serta resep. Uji nama bahan yang berbeda huruf besar/kecil atau spasi. |
| 2 | Mencatat stok masuk, mengatur batas minimum, dan menampilkan bahan menipis sesuai batas tersebut. | Ya | Catat pembelian stok, ubah batas minimum, lalu periksa daftar bahan menipis. |
| 3 | Membuat pesanan beberapa menu dan mengurangi stok sesuai resep dikalikan jumlah porsi. Menu tanpa resep atau nonaktif tidak dapat dipesan. | Ya | Login sebagai Kasir. Buat pesanan beberapa menu, periksa pengurangan stok, lalu coba menu tanpa resep dan menu nonaktif. |
| 4 | Menolak pesanan jika stok tidak cukup dan menghitung kebutuhan bahan gabungan antar-item dengan benar (butir inti). | Ya | Pesan beberapa menu yang memakai bahan sama saat stok tidak mencukupi kebutuhan gabungan. Pastikan pesanan ditolak dan stok tidak berubah. |
| 5 | Menu otomatis berstatus Habis jika bahan tidak cukup untuk satu porsi. | Ya | Atur stok hingga tidak cukup untuk satu porsi, lalu periksa status dan ketersediaan menu. |
| 6 | Status pesanan berurutan; pembatalan hanya saat Baru oleh Kasir dan stok dikembalikan. | Ya | Uji Baru ke Diproses ke Selesai, coba melompati status, lalu batalkan pesanan Baru. Pastikan stok kembali satu kali. |
| 7 | Struk menampilkan subtotal, service 5%, pajak 10% dengan urutan benar, total, dan harga transaksi lama tidak berubah (butir inti). | Ya | Buat pesanan dan periksa perhitungan. Ubah harga menu, lalu buka kembali struk lama dan pastikan nilainya tetap. |
| 8 | HPP dan margin dihitung berdasarkan resep. | Ya | Login sebagai Manajer. Cocokkan HPP dengan takaran resep dan harga bahan, lalu periksa margin. |
| 9 | Laporan penjualan per menu, bahan menipis, margin, serta pembatasan hak akses sesuai peran. | Ya | Periksa laporan sebagai Manajer. Coba akses URL Manajer sebagai Kasir dan pastikan ditolak. Pastikan Kasir tidak melihat resep, HPP, atau margin. |
| 10 | Import CSV menormalkan satuan, mencocokkan nama bahan yang salah ketik, melewati bahan tidak dikenal, dan menetapkan batas minimum awal 0. | Ya | Jalankan import CSV. Periksa konversi satuan, alias bahan, laporan baris yang dilewati, dan batas minimum awal. |
| 11 | Integrasi Supplier memakai API key dan menggunakan harga terakhir beserta tanggalnya ketika layanan gagal. | Ya | Perbarui harga dengan konfigurasi Supplier yang benar. Uji alamat atau API key yang salah, lalu pastikan harga terakhir tetap digunakan. |
| 12 | Akun pelanggan lengkap melalui APK: daftar, login, ganti password, reset oleh Kasir dan wajib ganti saat login berikutnya, serta logout. | Tidak | APK belum dibuat. Endpoint autentikasi pelanggan tersedia, tetapi alur lengkap melalui APK belum dapat diuji. |
| 13 | Pelanggan memesan melalui APK dengan nomor meja, aturan stok yang sama dengan Kasir, dan satu pesanan Baru pada satu waktu. | Tidak | Fitur pemesanan pelanggan melalui APK belum tersedia. |
| 14 | Pelanggan memantau status dan struk pesanan sendiri melalui APK; pesanan milik pelanggan lain tidak dapat dibuka. | Tidak | Fitur pemantauan status dan struk pelanggan melalui APK belum tersedia. |

### Fitur Opsional

- **O1. Ukuran Reguler dan Large untuk kategori Minuman:** Tidak dikerjakan.
- **O2. Promo Happy Hour:** Tidak dikerjakan.
- **O3. Penyesuaian stok karena bahan rusak atau opname dengan alasan wajib:** Tidak dikerjakan.
- **O4. Laporan jam ramai berdasarkan jumlah pesanan per jam:** Tidak dikerjakan.
- **O5. Reset password melalui email menggunakan server email tiruan lokal:** Tidak dikerjakan.

## 9. Belum Selesai / Keterbatasan

1. Aplikasi Android (APK) untuk Pelanggan belum dibuat.
2. Fitur pemesanan pelanggan melalui APK, termasuk pemilihan nomor meja, belum tersedia.
3. Endpoint REST API untuk membuat pesanan pelanggan dan memantau status pesanan belum tersedia.
4. Fitur untuk melihat struk pesanan sendiri melalui APK belum tersedia.
5. Endpoint API yang tersedia saat ini berfokus pada registrasi, login, logout, profil, dan perubahan password pelanggan.
6. Fitur opsional O1 sampai O5 belum dikerjakan.

Aplikasi web untuk Manajer dan Kasir menjadi fokus implementasi pada proyek ini. Keterbatasan tersebut dicantumkan agar kondisi pengembangan sesuai dengan hasil pengerjaan sebenarnya.

## 10. Referensi dan Bantuan

### 10.1. Dokumentasi dan Referensi Teknologi

1. **Dokumentasi Laravel** — https://laravel.com/docs  
   Digunakan untuk mempelajari routing, controller, model, migration, validasi, middleware, autentikasi, dan seeder.

2. **Dokumentasi Tailwind CSS** — https://tailwindcss.com/docs  
   Digunakan sebagai panduan pembuatan tampilan web dan pengaturan tata letak.

3. **Dokumentasi Vite** — https://vite.dev/guide/  
   Digunakan untuk memahami proses menjalankan server pengembangan dan membangun aset frontend.

4. **Dokumentasi Laravel Sanctum** — https://laravel.com/docs/sanctum  
   Digunakan sebagai referensi autentikasi berbasis token pada endpoint API.

5. **Dokumentasi MySQL** — https://dev.mysql.com/doc/  
   Digunakan untuk mempelajari pengelolaan database relasional dan struktur tabel.

### 10.2. Alat Pengembangan

- **Visual Studio Code:** editor untuk menulis, mengubah, dan memeriksa source code.
- **PowerShell:** terminal untuk menjalankan perintah Laravel, pengujian, dan server lokal.
- **Composer:** mengelola dependensi PHP.
- **Node.js dan NPM:** mengelola dependensi frontend serta menjalankan Vite dan Tailwind CSS.
- **Git dan GitHub:** mencatat riwayat perubahan dan menyimpan source code dalam repositori.

### 10.3. Bantuan Pengembangan

**ChatGPT (OpenAI)** digunakan sebagai alat bantu untuk memahami konsep pemrograman, menyusun tahapan pengerjaan, menganalisis pesan kesalahan, meninjau logika program, dan menyusun dokumentasi.

Saran dan kode dari AI tidak langsung digunakan tanpa pemeriksaan. Hasil bantuan dipelajari, disesuaikan dengan struktur dan aturan bisnis proyek, kemudian diperiksa dan diuji kembali agar sesuai dengan kebutuhan Sistem Informasi Kedai Kopi Senja.
