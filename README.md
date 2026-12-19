# ResepKita

Website Resep Makanan. Pemrograman Web, D4 Manajemen Informatika, Universitas Negeri Surabaya.

- Kelompok: B10 (kelas B, angkatan 2025), proposal "Website Resep Makanan (ResepKita)"
- Dosen: Ari Kurniawan, S.Kom., M.T.
- Versi final yang dinilai: tag [`v1.0`](https://github.com/11Boy-ops/Website_ResepMakanan/tree/v1.0)

Repository ini dikerjakan oleh **dua orang** dan berisi tiga bagian yang kini sudah terhubung:

| Bagian | Isi | Folder |
|--------|-----|--------|
| **Frontend** | Halaman pengunjung dan anggota: beranda, katalog, unggah resep, Resep Saya, favorit, profil, login | `frontend/` |
| **Backend** | API PHP (berbasis class) dan panel admin (moderasi, kategori, pengguna, ulasan) | `backend/` |
| **Database** | Skema MySQL (8 tabel sesuai ERD proposal) dan data awal | `database/resepkita.sql` |

## Tim

| Nama | NIM | Peran | Lokasi di repository |
|------|-----|-------|----------------------|
| Wahyu Adi Pratama | 25091397067 | Frontend | `frontend/` |
| Achmad Mohammad Rivaldi | 25091397061 | Backend dan sesi admin | `backend/` |

## Kebutuhan sistem

| Kebutuhan | Keterangan |
|-----------|------------|
| PHP | versi 8.1 atau lebih baru (XAMPP dengan PHP 8.1+) |
| MySQL / MariaDB | bawaan XAMPP |
| Ekstensi PHP wajib | `pdo_mysql`, `mbstring`, `fileinfo` (aktif secara bawaan di XAMPP) |
| Ekstensi PHP opsional | `gd` dan `exif`, untuk memperkecil foto profil (lihat bagian [Ekstensi PHP](#ekstensi-php)) |
| Composer | **tidak wajib** untuk menjalankan proyek (lihat bagian [Composer dan autoload](#composer-dan-autoload)) |

## Cara menjalankan (XAMPP)

Situs sekarang membutuhkan PHP dan MySQL, jadi tidak bisa lagi dibuka lewat `file://`, Live Server, atau GitHub Pages.

1. Pindahkan folder proyek ini ke `C:\xampp\htdocs\` (nama folder bebas, contoh di bawah memakai `Website_ResepMakanan`). Jika folder berganti nama (misalnya `Website_ResepMakanan-main` dari ZIP GitHub), sesuaikan nama folder pada alamat di langkah 4.
2. Buka XAMPP Control Panel, nyalakan **Apache** dan **MySQL**.
3. Buka `http://localhost/phpmyadmin`, pilih tab **Import**, pilih file `database/resepkita.sql`, klik **Import**. Database `resepkita` dan data contohnya terbentuk otomatis. Mengimpor ulang mengembalikan semua data ke kondisi awal.
4. Buka situs:
   - Website: `http://localhost/Website_ResepMakanan/frontend/`
   - Panel admin: `http://localhost/Website_ResepMakanan/backend/`
5. Jika MySQL Anda memakai user atau kata sandi lain, ubah `backend/config/database.php`. Jangan commit kata sandi MySQL asli ke GitHub: kembalikan `database.php` ke pengaturan bawaan XAMPP sebelum commit.

Tidak ada langkah `composer install`: folder `backend/vendor/` sudah ikut di repository.

Frontend dan backend harus berada di domain yang sama (seperti langkah di atas) agar sesi login terbaca oleh keduanya.

Foto yang diunggah saat testing tidak ikut ke GitHub (lihat `.gitignore`). Foto resep bawaan (`.svg`) dan data contoh tetap ikut, jadi proyek langsung bisa dijalankan setelah impor `resepkita.sql`.

### Akun demo

| Username | Kata sandi | Peran |
|----------|------------|-------|
| `admin` | `admin123` | admin |
| `user` | `user123` | member |

Akun anggota lain dari data contoh (`siti`, `budi`, `dewi`, `rizky`, `nadia`, `agus`, `lina`, `tamu`, `tim`) memakai kata sandi `user123`. Pengunjung juga bisa mendaftar sendiri lewat tombol Masuk, tab Daftar.

## Alur akses

- **Tanpa login (pengunjung):** boleh melihat beranda, membuka katalog, mencari dan memfilter resep, dan membuka detail resep.
- **Tombol Masuk** di header membuka jendela login/daftar. Fitur inti (unggah resep, favorit, rating dan ulasan, Resep Saya, profil) meminta login terlebih dahulu.
- **Role admin** yang login langsung diarahkan ke panel admin (sesuai flowchart proposal). **Role member** tetap di website.
- **Keluar** dari panel admin mengembalikan pengguna ke website umum, bukan ke form login admin.
- Resep yang diunggah berstatus `pending` sampai admin menyetujui atau menolak (disertai alasan). Statusnya bisa dilihat di halaman Resep Saya. Mengubah resep yang sudah disetujui mengembalikannya ke `pending`.

## Struktur repository

```
Website_ResepMakanan/
├── database/
│   └── resepkita.sql             skema 8 tabel + data awal
├── docs/
│   ├──bagan/                     bagan perancangan proposal (gambar 3.1 sampai 3.5
│   └── laporan/                  file pdf laporan
├── frontend/                     halaman pengunjung dan anggota (HTML, CSS, jQuery)
│   ├── index.html
│   ├── pages/                    katalog, unggah, saya, favorit, profil (dimuat dengan Ajax)
│   ├── css/  images/
│   └── js/                       config, utils, api, auth, catalog, recipe-modal, upload-form, account, main
├── backend/
│   ├── index.html                panel admin (Dapur Admin)
│   ├── pages/  css/  js/         moderasi, kategori, pengguna, ulasan
│   ├── api/                      endpoint PHP tipis (JSON): baca permintaan, panggil class, kirim respons
│   │   ├── bootstrap.php         autoload Composer, header JSON, penanganan galat, session
│   │   ├── auth.php  categories.php  recipes.php  recipe.php
│   │   ├── my_recipes.php  favorites.php  reviews.php  profile.php
│   │   └── admin/                stats, recipes, categories, users, reviews (khusus admin)
│   ├── src/                      logika aplikasi, namespace ResepKita (PSR-4)
│   │   ├── Core/                 Database, Request, Response, Auth, Format
│   │   ├── Repository/           RecipeRepository, CategoryRepository, FavoriteRepository,
│   │   │                         ReviewRepository, UserRepository
│   │   ├── Service/              RecipeValidator, ImageUploader, ImageResizer
│   │   └── .htaccess             melarang akses langsung dari browser
│   ├── vendor/                   autoloader Composer (tanpa paket pihak ketiga)
│   ├── composer.json  composer.lock
│   ├── config/database.php       pengaturan koneksi MySQL
│   └── uploads/                  foto resep dan profil (foto unggahan tidak ikut Git)
├── .gitattributes                pengaturan GitHub agar file .sql tampil di statistik bahasa
├── .gitignore                    daftar file yang tidak ikut ke GitHub (foto hasil unggahan)
└── README.md
```

## Arsitektur backend

Backend memakai PHP native tanpa framework, tetapi logikanya dipisah menjadi class dengan tiga lapisan. Endpoint di `backend/api/` sengaja dibuat tipis: hanya membaca permintaan, memanggil class, lalu mengirim JSON.

```
Browser (jQuery Ajax)
   │  permintaan HTTP
   ▼
backend/api/*.php        endpoint: memeriksa metode dan hak akses, merangkai class
   │  memanggil
   ▼
src/Service/             aturan dan pekerjaan pendukung: validasi resep, proses foto
src/Repository/          satu-satunya tempat query SQL (prepared statement PDO)
   │
   ▼
MySQL (database resepkita)
```

`src/Core/` dipakai semua lapisan di atas untuk hal dasar: koneksi database, pembacaan permintaan, bentuk respons, dan sesi login.

### Class di `backend/src`

| Lapisan | Class | Tugas |
|---------|-------|-------|
| Core | `Database` | Koneksi PDO tunggal ke MySQL dari `config/database.php` (mode galat exception, tanpa emulasi prepared statement, zona waktu +07:00) |
| Core | `Request` | Memeriksa metode HTTP dan header anti-CSRF, membaca isi permintaan (JSON atau form), serta pembersih teks dan angka |
| Core | `Response` | Membentuk respons JSON standar `{ success, ... }`, termasuk respons galat |
| Core | `Auth` | Session login, `requireLogin()` dan `requireAdmin()` (kode 401 dan 403), pembentuk data pengguna tanpa hash kata sandi |
| Core | `Format` | Fungsi format kecil yang dipakai bersama (tanggal ISO) |
| Repository | `RecipeRepository` | Resep: pencarian dan filter, daftar moderasi, resep milik pengguna, simpan, setujui, tolak, hapus, bahan dan langkah |
| Repository | `CategoryRepository` | Kategori beserta jumlah resepnya, tambah, ubah, hapus, pengecekan nama kembar |
| Repository | `FavoriteRepository` | Daftar favorit dan tombol tambah/hapus favorit (toggle) |
| Repository | `ReviewRepository` | Ulasan per resep, daftar ulasan untuk admin, simpan (satu ulasan per pengguna per resep), hapus |
| Repository | `UserRepository` | Akun dan peran, data login, pendaftaran, profil, daftar pengguna admin, ubah peran, hapus |
| Service | `RecipeValidator` | Validasi isi form resep di server, dengan aturan yang sama dengan validasi jQuery di frontend |
| Service | `ImageUploader` | Validasi, penyimpanan, dan penghapusan foto: jenis file dicek dari isinya, maksimal 2 MB, nama file diacak |
| Service | `ImageResizer` | Memperkecil foto profil menjadi paling besar 256 piksel pada sisi terpanjang (memakai ekstensi GD dan EXIF) |

### Contoh alur: menambah atau menghapus favorit

`backend/api/favorites.php` (POST):

1. `Request::requireMethod('GET', 'POST')` memeriksa metode dan header anti-CSRF.
2. `Auth::requireLogin()` menolak pengunjung yang belum masuk (401).
3. `RecipeRepository::find()` memastikan resepnya ada dan berstatus `disetujui` (jika tidak, 404).
4. `FavoriteRepository::toggle()` menambah atau menghapus favorit lewat prepared statement.
5. `Response::json()` mengirim `{ success: true, is_favorite: ... }`.

Pola yang sama dipakai di semua endpoint, termasuk yang di folder `admin/` (di sana langkah 2 memakai `Auth::requireAdmin()`).

### Menambah fitur baru

- Query SQL baru ditulis sebagai method di class `Repository` yang sesuai (atau class baru). Jangan menulis SQL langsung di endpoint.
- Aturan validasi atau pekerjaan pendukung masuk ke `Service`.
- Endpoint cukup memuat `bootstrap.php`, lalu memanggil class lewat `use ResepKita\...`.
- Satu class satu file, nama file sama dengan nama class (syarat PSR-4). Class baru langsung terbaca tanpa menjalankan perintah apa pun.

## Composer dan autoload

Composer dipakai hanya sebagai **pemuat otomatis (autoloader)** untuk class di `backend/src`. Proyek ini tidak memakai paket pihak ketiga, jadi `composer.lock` berisi daftar paket kosong.

- `backend/composer.json` memetakan namespace `ResepKita\` ke folder `src/` (standar PSR-4) dan mensyaratkan PHP 8.1+ serta ekstensi `pdo`, `mbstring`, dan `fileinfo`.
- `backend/api/bootstrap.php` memuat `vendor/autoload.php`, sehingga setiap endpoint cukup menulis `use ResepKita\Core\Auth;` tanpa `require` manual per class.
- Folder `backend/vendor/` **ikut di repository**. Karena itu proyek langsung jalan di XAMPP tanpa Composer: cukup salin folder, impor database, dan buka situs.

Kapan Composer dibutuhkan:

| Situasi | Yang dilakukan |
|---------|----------------|
| Hanya menjalankan atau menambah class baru di `src/` | Tidak perlu apa-apa |
| Mengubah bagian `autoload` di `composer.json` | Jalankan `composer dump-autoload` di folder `backend/` |
| Folder `vendor/` hilang atau rusak | Jalankan `composer install` di folder `backend/` (tidak mengunduh paket apa pun, hanya membuat ulang autoloader) |

Composer tidak ikut XAMPP; unduh dari <https://getcomposer.org> bila diperlukan.

Jika semua endpoint API mengembalikan galat 500 atau respons kosong tepat setelah folder disalin, periksa dulu bahwa `backend/vendor/autoload.php` ada.

## Ekstensi PHP

| Ekstensi | Status | Dipakai untuk | Bila tidak aktif |
|----------|--------|---------------|------------------|
| `pdo_mysql` | wajib | koneksi ke MySQL lewat PDO | situs tidak bisa memuat data |
| `mbstring` | wajib | pemotongan dan penghitungan teks UTF-8 (`mb_substr`, `mb_strlen`) | validasi dan pembersihan teks gagal |
| `fileinfo` | wajib | memeriksa jenis foto dari isinya (`finfo`) | unggah foto ditolak |
| `gd` | opsional | `ImageResizer`: memperkecil foto profil menjadi 256 piksel | foto profil disimpan apa adanya (ukuran asli, tetap maksimal 2 MB) |
| `exif` | opsional | membaca arah putar foto JPEG dari ponsel sebelum diperkecil, agar foto tidak miring | foto profil JPEG tidak diperkecil (disimpan apa adanya); PNG dan WEBP tetap diperkecil |

Semua unggahan tetap berjalan walau `gd` dan `exif` mati: `ImageResizer` hanya mengoptimalkan ukuran dan tidak pernah menggagalkan unggahan. Pemeriksaan jenis dan ukuran foto tetap dilakukan oleh `ImageUploader`.

Cara memeriksa dan mengaktifkan di XAMPP:

1. Buka `http://localhost/dashboard/phpinfo.php` dan cari "gd" serta "exif", atau jalankan `C:\xampp\php\php.exe -m` di Command Prompt.
2. Bila belum ada, buka XAMPP Control Panel, klik **Config** pada baris Apache, pilih **PHP (php.ini)**.
3. Cari baris `;extension=gd` dan `;extension=exif`, lalu hapus tanda titik koma di depannya.
4. Pastikan `extension=mbstring` juga aktif (ekstensi `exif` membutuhkannya). Jika muncul peringatan urutan ekstensi, letakkan baris `exif` di bawah `mbstring`.
5. Simpan, lalu **Stop** dan **Start** ulang Apache.

Pengubahan ukuran saat ini hanya dipakai untuk foto profil (`api/profile.php`). Foto resep disimpan sesuai ukuran unggahan yang sudah lolos validasi.

## Bagan perancangan

Bagan dari Bab 3 proposal disimpan sebagai gambar di folder `docs/bagan/`.

| Gambar | Isi | File |
|--------|-----|------|
| 3.1 | Flowchart alur sistem | [gambar-3.1-flowchart.jpg](docs/bagan/gambar-3.1-flowchart.jpg) |
| 3.2 | Use case diagram | [gambar-3.2-use-case-diagram.jpg](docs/bagan/gambar-3.2-use-case-diagram.jpg) |
| 3.3 | Activity diagram unggah dan moderasi resep | [gambar-3.3-activity-unggah-moderasi.png](docs/bagan/gambar-3.3-activity-unggah-moderasi.png) |
| 3.4 | Activity diagram pencarian, favorit, rating, dan ulasan | [gambar-3.4-activity-pencarian-interaksi.png](docs/bagan/gambar-3.4-activity-pencarian-interaksi.png) |
| 3.5 | ERD (8 tabel) | [gambar-3.5-erd.jpg](docs/bagan/gambar-3.5-erd.jpg) |

![ERD ResepKita](docs/bagan/gambar-3.5-erd.jpg)

## Database

Tabel mengikuti ERD (lihat [Bagan perancangan](#bagan-perancangan)) dan Tabel 3.1 sampai 3.8 proposal: `roles`, `users`, `categories`, `recipes`, `recipe_ingredients`, `recipe_steps`, `favorites`, `reviews`.

Catatan penyesuaian:

- `categories` memiliki kolom `description` sesuai gambar ERD (Tabel 3.3 di teks proposal hanya memuat `id` dan `category_name`).
- `recipes.status` bernilai `pending`, `disetujui`, atau `ditolak`. Admin yang memoderasi dicatat di `approved_by`.
- `favorites` dan `reviews` memiliki kunci unik (user, resep): satu pengguna hanya punya satu favorit dan satu ulasan per resep. Mengirim ulasan lagi memperbarui ulasan sebelumnya.
- Rating resep tidak disimpan, melainkan dihitung dari rata-rata `reviews.rating`.
- Warna titik kategori di panel admin tidak disimpan di database karena tidak ada di ERD, tetapi dibuat dari id kategori.

## API (backend/api)

Semua respons berupa JSON `{ "success": true/false, ... }`. Galat validasi berformat `{ "success": false, "message": "...", "errors": { "field": "pesan" } }`.

| Endpoint | Metode | Akses | Fungsi |
|----------|--------|-------|--------|
| `auth.php?action=me\|login\|register\|logout` | GET/POST | publik | sesi, masuk, daftar, keluar |
| `categories.php` | GET | publik | daftar kategori |
| `recipes.php` | GET | publik | daftar resep disetujui; parameter `q`, `category_id`, `max_time`, `difficulty`, `sort`, `limit` |
| `recipe.php?id=N` | GET | publik* | detail resep, bahan, langkah, ulasan (*resep pending hanya untuk pemilik dan admin) |
| `recipe.php` | POST | login | simpan resep baru atau ubah resep sendiri (multipart, ada foto) |
| `recipe.php?action=delete` | POST | login | hapus resep sendiri |
| `my_recipes.php` | GET | login | resep milik sendiri beserta status |
| `favorites.php` | GET/POST | login | daftar favorit, atau tambah/hapus favorit |
| `reviews.php` | POST | login | rating dan ulasan |
| `profile.php` | GET/POST | login | lihat dan ubah profil, foto, kata sandi |
| `admin/stats.php` | GET | admin | statistik dashboard |
| `admin/recipes.php` | GET/POST | admin | daftar semua resep; setujui, tolak, hapus |
| `admin/categories.php` | GET/POST | admin | tambah, ubah, hapus kategori |
| `admin/users.php` | GET/POST | admin | daftar pengguna; ubah peran, hapus |
| `admin/reviews.php` | GET/POST | admin | daftar ulasan; hapus |

## Keamanan yang diterapkan

- Kata sandi disimpan sebagai hash (`password_hash`), login memakai `password_verify`, ID session diganti saat login (`Auth::startSession`).
- Seluruh query ada di class `Repository` dan memakai prepared statement PDO (mencegah SQL injection). Semua teks pengguna di-escape saat ditampilkan (mencegah XSS).
- Hak akses dicek di server berdasarkan session dan role (`Auth::requireLogin` dan `Auth::requireAdmin`), bukan hanya disembunyikan di tampilan.
- Permintaan POST wajib membawa header `X-Requested-With` (ditambahkan otomatis oleh jQuery, diperiksa `Request::requireMethod`) dan cookie session memakai `HttpOnly` serta `SameSite=Lax`, sebagai perlindungan CSRF.
- Foto unggahan diperiksa jenis dan isinya (JPG, PNG, WEBP, maksimal 2 MB) oleh `ImageUploader`, diberi nama acak, dan folder `uploads/` dilarang menjalankan skrip PHP lewat `.htaccess`.
- Folder `backend/src/` dan `backend/config/` ditutup dari akses langsung browser lewat `.htaccess`.
- Galat server dicatat di log PHP dan tidak dicetak ke browser. Pesan galat rinci hanya ikut dikirim bila situs diakses dari `localhost`.
- Jika dipasang di server sungguhan dengan HTTPS, aktifkan juga flag `secure` pada cookie session di `backend/api/bootstrap.php`.

---

# Frontend

Dikerjakan oleh Wahyu Adi Pratama (NIM 25091397067). Seluruh file ada di folder `frontend/`.

## Pembagian pekerjaan

| Modul | Bagian frontend |
|------|-----------------|
| Layout | Layout utama `index.html` (header, tombol Masuk, hero pencarian, beranda resep pilihan, footer) |
| Katalog | Katalog resep: pencarian, filter, urutkan, detail resep, kalkulator porsi, favorit, rating dan ulasan |
| Unggah resep | Form unggah resep (baru dan ubah) dengan validasi jQuery |

Pengembangan lanjutan setelah terhubung ke database MySQL: jendela login/daftar, halaman Resep Saya (status moderasi, ubah, hapus), Favorit, dan Profil.

## Struktur file frontend

Path relatif terhadap folder `frontend/`.

```
index.html                layout utama + jendela login/daftar
pages/katalog.html        katalog, dimuat dengan Ajax
pages/unggah.html         form unggah/ubah resep
pages/saya.html           Resep Saya: status moderasi, ubah, hapus
pages/favorit.html        resep favorit
pages/profil.html         profil pengguna
css/style.css             gaya dan responsive (media query)
js/config.js              konfigurasi, aturan validasi, state bersama (app.user, app.data, app.filters)
js/utils.js               fungsi bantu (escape HTML, format, pemecah takaran, avatar, perapi data API)
js/api.js                 pembungkus Ajax ke backend/api
js/auth.js                login, daftar, keluar, menu pengguna di header
js/recipe-modal.js        modal detail, kalkulator porsi, favorit, rating dan ulasan
js/catalog.js             kartu resep, pencarian, dan filter
js/upload-form.js         baris dinamis, validasi jQuery, kirim resep
js/account.js             Resep Saya, Favorit, Profil
js/main.js                titik masuk: navigasi hash, gate login, pemuatan halaman Ajax
images/                   logo (foto resep kini ada di backend/uploads/recipes)
```

## Fitur frontend

- Responsive: grid fleksibel, gambar fleksibel, media query, menu hamburger (termasuk menu pengguna) di layar kecil.
- Ajax: halaman memuat dengan `$.load()` dan data diambil dari API dengan `$.ajax()`. URL memakai hash (`#katalog`, `#unggah`, `#saya`, `#favorit`, `#profil`, serta `#unggah/ID` untuk mengubah resep).
- Pencarian dan filter dijalankan oleh database (judul atau bahan, kategori, waktu masak, kesulitan, urutan). Mengetik di kolom cari menunggu 300 ms sebelum meminta data ke server.
- Form unggah: validasi jQuery di browser, lalu divalidasi ulang oleh server. Foto dikirim sebagai file (FormData).
- Takaran bahan (`2 sdm`, `1 1/2 gelas`) dipecah menjadi angka dan satuan sehingga ikut berubah saat porsi diubah. Takaran tanpa angka (`secukupnya`) ditampilkan apa adanya.
- Ulasan menampilkan foto profil (avatar) pengulas.

## Konvensi penulisan JavaScript (frontend)

- Satu file satu tanggung jawab, dimuat berurutan di `index.html` (config, utils, api, auth, modul fitur, main).
- Tiap modul dibungkus IIFE dengan `'use strict'` dan menerima namespace `window.ResepKita` sebagai `app`.
- Konfigurasi, aturan validasi, dan state bersama dikumpulkan di `config.js`.
- Nama fungsi dan variabel deskriptif, fungsi kecil dengan satu tugas.
- Komentar pembuka di setiap file dan pemisah bagian `/* ---------- ... ---------- */`.
- Event pada halaman yang dimuat lewat Ajax memakai delegasi `$(document).on(...)`.
- Setiap modul hanya membuka fungsi yang dipakai modul lain lewat `app.namaModul = { ... }`.

---

# Backend dan sesi admin

Dikerjakan oleh Achmad Mohammad Rivaldi (NIM 25091397061). Folder `backend/`; detail panel admin ada di `backend/README.md`, sedangkan arsitektur class, Composer, dan ekstensi PHP dijelaskan di bagian [Arsitektur backend](#arsitektur-backend) di atas.

| Modul | Bagian (modul admin) |
|------|---------------------------|
| Layout | Layout utama `index.html`: login admin, sidebar, topbar, dashboard (kartu statistik, komposisi status, resep terbaru) |
| Moderasi | Moderasi resep: cari, filter status, setujui, tolak dengan alasan, hapus, detail resep (dengan foto) |
| Kategori | Form kelola kategori resep dengan validasi jQuery, plus daftar kategori (ubah dan hapus) |

Pengembangan lanjutan setelah terhubung ke database MySQL: API PHP (folder `backend/api/`) yang kemudian dirapikan menjadi class di `backend/src/` dengan autoload Composer, halaman Kelola Pengguna (ubah peran dan hapus akun), dan halaman Kelola Ulasan (hapus ulasan yang tidak pantas).
