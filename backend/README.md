# Dapur Admin

UAS Pemrograman Web, D4 Manajemen Informatika 2025, Universitas Negeri Surabaya.

- Nama: Achmad Mohammad Rivaldi
- NIM: 25091397061
- Kelompok: B10 (kelas B, angkatan 2025), proposal website resep makanan
- Dosen: Ari Kurniawan, S.Kom., M.T.

Folder ini berisi panel admin (HTML, CSS, jQuery) dan API PHP yang melayani seluruh website, termasuk frontend pengunjung. Cara instalasi, akun demo, daftar endpoint, dan struktur database ada di `README.md` di root repository.

## Pembagian pekerjaan

| Modul | Bagian saya (modul admin) |
|------|---------------------------|
| Layout | Layout utama `index.html`: login admin, sidebar, topbar, dashboard (kartu statistik, komposisi status, resep terbaru) |
| Moderasi | Moderasi resep: cari, filter status, setujui, tolak dengan alasan, hapus, detail resep |
| Kategori | Form kelola kategori resep dengan validasi jQuery, plus daftar kategori (ubah dan hapus) |

Tampilan panel (palet biru tua-teal, font Public Sans, sidebar, komponen kotak) tetap berbeda dari modul pengguna.

## Struktur file

```
index.html              layout utama: login, sidebar, dashboard
pages/moderasi.html     konten moderasi, dimuat dengan Ajax
pages/kategori.html     form kategori, dimuat dengan Ajax
pages/pengguna.html     kelola pengguna
pages/ulasan.html       kelola ulasan
css/admin.css           semua gaya dan media query (tanpa framework CSS)
js/config.js            konfigurasi, aturan validasi, state bersama
js/utils.js             escape HTML, format tanggal, modal, toast
js/api.js               pembungkus Ajax ke api/
js/auth.js              validasi dan login (diperiksa server)
js/dashboard.js         kartu statistik dan resep terbaru
js/moderasi.js          fitur moderasi resep
js/kategori.js          fitur kategori
js/pengguna.js          ubah peran dan hapus pengguna
js/ulasan.js            hapus ulasan yang tidak pantas
js/main.js              sesi, navigasi hash, dan pemuatan halaman Ajax
api/                    endpoint PHP (lihat README root)
config/database.php     pengaturan koneksi MySQL
uploads/                foto resep dan foto profil (dilarang menjalankan PHP)
images/                 logo (SVG)
```

## Fitur

- **Login admin:** validasi jQuery (wajib diisi, minimal 4 karakter untuk username dan 6 untuk kata sandi), lalu diperiksa server (`password_verify`, PHP session). Hanya role `admin` yang diizinkan masuk panel. Akun demo: `admin` / `admin123`. Admin yang login dari website juga langsung diarahkan ke panel ini.
- **Responsive:** sidebar berubah menjadi menu geser dengan tombol Menu di layar sempit (media query 900px), tabel berubah menjadi daftar kartu di HP.
- **Ajax:** menu sidebar memuat halaman ke area konten dengan `$.load()` tanpa memuat ulang sidebar, data dibaca lewat `api/`. URL memakai hash (`#dashboard`, `#moderasi`, `#kategori`, `#pengguna`, `#ulasan`).
- **Moderasi:** cari judul atau pengunggah, filter status (Menunggu, Disetujui, Ditolak), Setujui, Tolak (alasan wajib minimal 10 karakter, disimpan di `rejection_note`), Hapus, dan Detail. Admin yang memoderasi tercatat di `recipes.approved_by`. Setiap perubahan langsung memperbarui dashboard dan lencana "Menunggu" di sidebar.
- **Kategori:** validasi nama (wajib, 3-30 karakter, hanya huruf, tidak boleh duplikat) dan deskripsi (10-120 karakter), diperiksa ulang oleh server. Kategori yang masih dipakai resep tidak bisa dihapus. Field warna dihapus karena tidak ada di ERD.
- **Pengguna:** daftar akun, ubah peran admin/anggota, hapus akun (resep, ulasan, dan favoritnya ikut terhapus). Admin tidak bisa mengubah atau menghapus akunnya sendiri.
- **Ulasan:** cari dan hapus ulasan yang tidak pantas; rating resep otomatis dihitung ulang.

## Cara menjalankan

Lihat bagian "Cara menjalankan (XAMPP)" di `README.md` root. Singkatnya: letakkan proyek di `htdocs`, nyalakan Apache dan MySQL, impor `database/resepkita.sql` lewat phpMyAdmin, lalu buka `http://localhost/<nama folder>/backend/`.
