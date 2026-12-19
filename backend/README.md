# Dapur Admin

UAS Pemrograman Web, D4 Manajemen Informatika 2025, Universitas Negeri Surabaya.

- Nama: Achmad Mohammad Rivaldi
- NIM: 25091397061
- Kelompok: B10 (kelas B, angkatan 2025), proposal website resep makanan
- Dosen: Ari Kurniawan, S.Kom., M.T.

Folder ini berisi panel admin (HTML, CSS, jQuery) dan API PHP yang melayani seluruh website, termasuk frontend pengunjung. API ditulis berbasis class (`src/`) dengan autoload Composer. Cara instalasi, akun demo, daftar endpoint, struktur database, penjelasan arsitektur class, Composer, dan ekstensi PHP ada di `README.md` di root repository.

## Pembagian pekerjaan

| Modul | Bagian saya (modul admin) |
|------|---------------------------|
| Layout | Layout utama `index.html`: login admin, sidebar, topbar, dashboard (kartu statistik, komposisi status, resep terbaru) |
| Moderasi | Moderasi resep: cari, filter status, setujui, tolak dengan alasan, hapus, detail resep (dengan foto) |
| Kategori | Form kelola kategori resep dengan validasi jQuery, plus daftar kategori (ubah dan hapus) |

Pengembangan lanjutan setelah terhubung ke database MySQL: API PHP berbasis class di `api/` dan `src/`, halaman Kelola Pengguna, dan halaman Kelola Ulasan.

Tampilan panel (palet biru tua-teal, font Public Sans, sidebar, komponen kotak) tetap berbeda dari modul pengguna.

## Struktur file

Path relatif terhadap folder `backend/`.

```
index.html              layout utama: login, sidebar, dashboard
pages/moderasi.html     konten moderasi, dimuat dengan Ajax
pages/kategori.html     form kategori, dimuat dengan Ajax
pages/pengguna.html     kelola pengguna
pages/ulasan.html       kelola ulasan
css/admin.css           semua gaya dan media query (tanpa framework CSS)
js/config.js            konfigurasi, aturan validasi, state bersama
js/utils.js             escape HTML, format tanggal, modal, toast, avatar, paginasi tabel
js/api.js               pembungkus Ajax ke api/
js/auth.js              validasi dan login (diperiksa server)
js/dashboard.js         kartu statistik dan resep terbaru
js/moderasi.js          fitur moderasi resep
js/kategori.js          fitur kategori
js/pengguna.js          ubah peran dan hapus pengguna
js/ulasan.js            hapus ulasan yang tidak pantas
js/main.js              sesi, navigasi hash, dan pemuatan halaman Ajax
api/                    endpoint PHP tipis (JSON), dipakai website dan panel admin
  bootstrap.php         autoload Composer, header JSON, penanganan galat, session
  auth.php  categories.php  recipes.php  recipe.php
  my_recipes.php  favorites.php  reviews.php  profile.php
  admin/                categories.php  recipes.php  reviews.php  stats.php  users.php
src/                    logika aplikasi, namespace ResepKita (PSR-4)
  Core/                 Database, Request, Response, Auth, Format
  Repository/           RecipeRepository, CategoryRepository, FavoriteRepository,
                        ReviewRepository, UserRepository
  Service/              RecipeValidator, ImageUploader, ImageResizer
vendor/                 autoloader Composer (tanpa paket pihak ketiga)
composer.json           pemetaan namespace ResepKita\ ke src/
composer.lock
config/database.php     pengaturan koneksi MySQL
uploads/                foto resep dan foto profil (dilarang menjalankan PHP)
images/                 logo (SVG)
```

## Fitur

- **Login admin:** validasi jQuery (wajib diisi, minimal 4 karakter untuk username dan 6 untuk kata sandi), lalu diperiksa server (`password_verify`, PHP session). Hanya role `admin` yang diizinkan masuk panel. Akun demo: `admin` / `admin123`. Admin yang login dari website juga langsung diarahkan ke panel ini.
- **Keluar:** tombol Keluar mengakhiri sesi di server lalu mengarahkan admin ke website umum (`location.replace`), bukan ke form login admin, sehingga tombol Kembali di browser tidak membuka panel yang sudah tidak berlaku. Jika sesi habis saat panel terbuka, panel kembali ke form login dengan pesan "Sesi berakhir".
- **Responsive:** sidebar berubah menjadi menu geser dengan tombol Menu di layar sempit (media query 900px), tabel berubah menjadi daftar kartu di HP.
- **Ajax:** menu sidebar memuat halaman ke area konten dengan `$.load()` tanpa memuat ulang sidebar, data dibaca lewat `api/`. URL memakai hash (`#dashboard`, `#moderasi`, `#kategori`, `#pengguna`, `#ulasan`).
- **Moderasi:** cari judul atau pengunggah, filter status (Menunggu, Disetujui, Ditolak), Setujui, Tolak (alasan wajib minimal 10 karakter, disimpan di `rejection_note`), Hapus, dan Detail. Foto resep tampil sebagai gambar kecil di tabel dan lebih besar di Detail, sehingga admin dapat menilai foto sebelum menyetujui. Admin yang memoderasi tercatat di `recipes.approved_by`. Setiap perubahan langsung memperbarui dashboard dan lencana "Menunggu" di sidebar.
- **Kategori:** validasi nama (wajib, 3-30 karakter, hanya huruf, tidak boleh duplikat) dan deskripsi (10-120 karakter), diperiksa ulang oleh server. Kategori yang masih dipakai resep tidak bisa dihapus. Field warna dihapus karena tidak ada di ERD.
- **Pengguna:** daftar akun dengan foto profil (avatar), ubah peran admin/anggota, hapus akun (resep, ulasan, dan favoritnya ikut terhapus). Admin tidak bisa mengubah atau menghapus akunnya sendiri.
- **Ulasan:** cari dan hapus ulasan yang tidak pantas, dengan avatar pengulas; rating resep otomatis dihitung ulang.
- **Paginasi:** tabel Moderasi, Pengguna, dan Ulasan menampilkan 10 baris per halaman dengan tombol halaman. Berpindah kata kunci atau filter mengembalikan tabel ke halaman 1.

## API dan arsitektur class

Panel admin hanya berbicara dengan endpoint di `api/admin/`. Endpoint-nya tipis: memeriksa metode HTTP, memanggil `Auth::requireAdmin()`, lalu meneruskan pekerjaan ke class di `src/`. Semua query SQL berada di class `Repository` (prepared statement PDO), dan penjelasan lengkap tiap class ada di bagian "Arsitektur backend" pada `README.md` root.

| Endpoint | Metode | Fungsi | Class yang dipakai |
|----------|--------|--------|--------------------|
| `admin/stats.php` | GET | statistik dashboard | `RecipeRepository`, `UserRepository`, `CategoryRepository` |
| `admin/recipes.php` | GET/POST | daftar semua resep; setujui, tolak, hapus | `RecipeRepository`, `ImageUploader` |
| `admin/categories.php` | GET/POST | daftar, tambah, ubah, hapus kategori | `CategoryRepository` |
| `admin/users.php` | GET/POST | daftar pengguna; ubah peran, hapus | `UserRepository`, `RecipeRepository`, `ImageUploader` |
| `admin/reviews.php` | GET/POST | daftar ulasan; hapus | `ReviewRepository` |

Semua endpoint admin membalas `401` untuk pengunjung yang belum masuk dan `403` untuk anggota biasa. Pada sisi JavaScript, `js/api.js` menangkap kedua kode itu dan memanggil `app.onSessionEnd()` sehingga panel kembali ke form login.

## Keamanan panel admin

- Hak akses diperiksa di server pada setiap endpoint admin, bukan hanya disembunyikan di tampilan.
- Semua teks dari database (judul, nama, komentar, alasan tolak) di-escape dengan `app.esc()` sebelum ditampilkan, sehingga skrip di dalam komentar tidak dijalankan.
- Permintaan POST wajib membawa header `X-Requested-With` (ditambahkan otomatis oleh jQuery) dan cookie session memakai `HttpOnly` serta `SameSite`.
- Folder `src/` dan `config/` ditutup dari akses langsung browser lewat `.htaccess`, dan `uploads/` dilarang menjalankan PHP.

## Cara menjalankan

Lihat bagian "Cara menjalankan (XAMPP)" di `README.md` root. Singkatnya: letakkan proyek di `htdocs`, nyalakan Apache dan MySQL, impor `database/resepkita.sql` lewat phpMyAdmin, lalu buka `http://localhost/<nama folder>/backend/`. Tidak perlu menjalankan `composer install` karena folder `vendor/` sudah ikut di repository.
