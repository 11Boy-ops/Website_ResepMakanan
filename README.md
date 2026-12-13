# ResepKita

Website Resep Makanan. Pemrograman Web, D4 Manajemen Informatika, Universitas Negeri Surabaya.

- Kelompok: B10 (kelas B, angkatan 2025), proposal "Website Resep Makanan (ResepKita)"
- Dosen: Ari Kurniawan, S.Kom., M.T.

Repository ini dikerjakan oleh **dua orang** dan berisi tiga bagian yang kini sudah terhubung:

| Bagian | Isi | Folder |
|--------|-----|--------|
| **Frontend** | Halaman pengunjung dan anggota: beranda, katalog, unggah resep, Resep Saya, favorit, profil, login | `frontend/` |
| **Backend** | API PHP dan panel admin (moderasi, kategori, pengguna, ulasan) | `backend/` |
| **Database** | Skema MySQL (8 tabel sesuai ERD proposal) dan data awal | `database/resepkita.sql` |

## Tim

| Nama | NIM | Peran | Lokasi di repository |
|------|-----|-------|----------------------|
| Wahyu Adi Pratama | 25091397067 | Frontend | `frontend/` |
| Achmad Mohammad Rivaldi | 25091397061 | Backend dan sesi admin | `backend/` |

## Cara menjalankan (XAMPP)

Situs sekarang membutuhkan PHP dan MySQL, jadi tidak bisa lagi dibuka lewat `file://`, Live Server, atau GitHub Pages.

1. Pindahkan folder proyek ini ke `C:\xampp\htdocs\` (nama folder bebas, contoh di bawah memakai `Website_ResepMakanan`). Jika folder berganti nama (misalnya `Website_ResepMakanan-main` dari ZIP GitHub), sesuaikan nama folder pada alamat di langkah 4.
2. Buka XAMPP Control Panel, nyalakan **Apache** dan **MySQL**.
3. Buka `http://localhost/phpmyadmin`, pilih tab **Import**, pilih file `database/resepkita.sql`, klik **Import**. Database `resepkita` dan data contohnya terbentuk otomatis. Mengimpor ulang mengembalikan semua data ke kondisi awal.
4. Buka situs:
   - Website: `http://localhost/Website_ResepMakanan/frontend/`
   - Panel admin: `http://localhost/Website_ResepMakanan/backend/`
5. Jika MySQL Anda memakai user atau kata sandi lain, ubah `backend/config/database.php`. Jangan commit kata sandi MySQL asli ke GitHub: kembalikan `database.php` ke pengaturan bawaan XAMPP sebelum commit.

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
- Resep yang diunggah berstatus `pending` sampai admin menyetujui atau menolak (disertai alasan). Statusnya bisa dilihat di halaman Resep Saya. Mengubah resep yang sudah disetujui mengembalikannya ke `pending`.

## Struktur repository

```
Website_ResepMakanan/
├── database/
│   └── resepkita.sql             skema 8 tabel + data awal
├── frontend/                     halaman pengunjung dan anggota (HTML, CSS, jQuery)
│   ├── index.html
│   ├── pages/                    katalog, unggah, saya, favorit, profil (dimuat dengan Ajax)
│   ├── css/  images/
│   └── js/                       config, utils, api, auth, catalog, recipe-modal, upload-form, account, main
├── backend/
│   ├── index.html                panel admin (Dapur Admin)
│   ├── pages/  css/  js/         moderasi, kategori, pengguna, ulasan
│   ├── api/                      endpoint PHP (JSON)
│   │   ├── bootstrap.php         session, koneksi PDO, helper, validasi unggahan
│   │   ├── recipe_lib.php        query dan validasi resep
│   │   ├── auth.php  categories.php  recipes.php  recipe.php
│   │   ├── my_recipes.php  favorites.php  reviews.php  profile.php
│   │   └── admin/                stats, recipes, categories, users, reviews (khusus admin)
│   ├── config/database.php       pengaturan koneksi MySQL
│   └── uploads/                  foto resep dan profil (foto unggahan tidak ikut Git)
├── .gitattributes                pengaturan GitHub agar file .sql tampil di statistik bahasa
├── .gitignore                    daftar file yang tidak ikut ke GitHub (foto hasil unggahan)
└── README.md
```

## Database

Tabel mengikuti ERD dan Tabel 3.1 sampai 3.8 proposal: `roles`, `users`, `categories`, `recipes`, `recipe_ingredients`, `recipe_steps`, `favorites`, `reviews`.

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

- Kata sandi disimpan sebagai hash (`password_hash`), login memakai `password_verify`, ID session diganti saat login.
- Seluruh query memakai prepared statement PDO (mencegah SQL injection). Semua teks pengguna di-escape saat ditampilkan (mencegah XSS).
- Hak akses dicek di server berdasarkan session dan role, bukan hanya disembunyikan di tampilan.
- Permintaan POST wajib membawa header `X-Requested-With` (ditambahkan otomatis oleh jQuery) dan cookie session memakai `SameSite=Lax`, sebagai perlindungan CSRF.
- Foto unggahan diperiksa jenis dan isinya (JPG, PNG, WEBP, maksimal 2 MB), diberi nama acak, dan folder `uploads/` dilarang menjalankan skrip PHP lewat `.htaccess`.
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
js/utils.js               fungsi bantu (escape HTML, format, pemecah takaran, perapi data API)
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

Dikerjakan oleh Achmad Mohammad Rivaldi (NIM 25091397061). Folder `backend/`; detail panel admin ada di `backend/README.md`.

| Modul | Bagian (modul admin) |
|------|---------------------------|
| Layout | Layout utama `index.html`: login admin, sidebar, topbar, dashboard (kartu statistik, komposisi status, resep terbaru) |
| Moderasi | Moderasi resep: cari, filter status, setujui, tolak dengan alasan, hapus, detail resep |
| Kategori | Form kelola kategori resep dengan validasi jQuery, plus daftar kategori (ubah dan hapus) |

Pengembangan lanjutan setelah terhubung ke database MySQL: API PHP (folder `backend/api/`), halaman Kelola Pengguna (ubah peran dan hapus akun), dan halaman Kelola Ulasan (hapus ulasan yang tidak pantas).
