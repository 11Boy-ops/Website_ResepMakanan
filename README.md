# ResepKita

Website Resep Makanan. UTS Pemrograman Web, D4 Manajemen Informatika, Universitas Negeri Surabaya.

- Kelompok: 10 (2025B), proposal "Website Resep Makanan (ResepKita)"
- Dosen: Ari Kurniawan, S.Kom., M.T.

Repository ini dikerjakan oleh **dua orang** dan berisi dua bagian:

| Bagian | Isi | Status |
|--------|-----|--------|
| **Frontend** | Halaman untuk pengunjung: beranda, katalog resep, form unggah resep | Selesai (lihat bagian Frontend) |
| **Backend / sesi admin** | Server, database, dan halaman admin | Belum ditambahkan (folder `backend/`) |

## Tim

| Nama | NIM | Peran | Lokasi di repository |
|------|-----|-------|----------------------|
| Wahyu Adi Pratama | 25091397067 | Frontend | `frontend/` |
| Achmad Mohammad Rivaldi | 25091397061 | Backend dan sesi admin | `backend/` |

## Struktur repository

```
Website_ResepMakanan/
├── frontend/         halaman pengunjung (HTML, CSS, JavaScript)
│   ├── index.html
│   ├── pages/
│   ├── css/
│   ├── js/
│   ├── data/
│   └── images/
├── backend/          [akan ditambahkan] server dan sesi admin
└── README.md         dokumen ini (dipakai bersama)
```

Aturan agar tidak bentrok: masing-masing hanya mengubah folder bagiannya sendiri (`frontend/` atau `backend/`). Perubahan di `README.md` dan di bagian orang lain didiskusikan dulu.

---

# Frontend

Dikerjakan oleh Wahyu Adi Pratama (NIM 25091397067). Seluruh file frontend berada di folder `frontend/`.

## Pembagian pekerjaan (item 2.d)

| Item | Bagian frontend |
|------|-----------------|
| 2.a | Layout utama `index.html` (header, hero pencarian, beranda resep pilihan, footer) |
| 2.b | Katalog resep: pencarian, filter, urutkan, detail resep, kalkulator porsi, favorit |
| 2.c | Form unggah resep dengan validasi jQuery |

Bagian backend dan sesi admin dikerjakan oleh [Nama teman] (lihat bagian Backend di bawah).

## Struktur file frontend

Path di bawah relatif terhadap folder `frontend/`.

```
index.html                layout utama (2.a)
pages/katalog.html        halaman konten (2.b), dimuat dengan Ajax
pages/unggah.html         halaman form (2.c), dimuat dengan Ajax
css/style.css             gaya dan responsive (media query)
js/config.js              konfigurasi, aturan validasi, dan state bersama
js/utils.js               fungsi bantu (escape HTML, format angka, pemecah takaran)
js/storage.js             penyimpanan localStorage: favorit dan resep buatan pengguna
js/recipe-modal.js        modal detail resep dan kalkulator porsi
js/catalog.js             kartu resep, pencarian, dan filter (2.b)
js/upload-form.js         baris dinamis, validasi jQuery, dan simpan resep (2.c)
js/main.js                titik masuk: navigasi hash dan pemuatan halaman Ajax (2.a)
data/recipes.json         data contoh resep
images/                   logo dan gambar resep (SVG)
```

Teknologi: HTML, CSS, dan JavaScript dengan jQuery.

## Fitur frontend

- Responsive: grid fleksibel, gambar fleksibel, media query, dan menu hamburger di layar kecil.
- Ajax: menu memuat `pages/katalog.html` dan `pages/unggah.html` ke dalam `index.html` memakai `$.load()`. Data resep diambil dengan `$.getJSON()`. URL memakai hash (`#katalog`, `#unggah`) sehingga bisa di-bookmark.
- Katalog: pencarian judul atau bahan (kolom cari di hero), filter kategori, waktu masak, dan kesulitan, urut rating atau tercepat. Klik kartu membuka detail dengan kalkulator porsi yang mengubah takaran bahan otomatis, serta tombol favorit.
- Form unggah: validasi jQuery untuk judul, kategori, kesulitan, deskripsi, porsi, waktu, tipe dan ukuran foto, bahan dan takaran, serta langkah. Setelah lolos, resep disimpan di localStorage browser dan langsung tampil di Katalog Resep dengan rating "Baru".
- Takaran bahan yang diketik pengguna (mis. `2 sdm`, `1 1/2 gelas`) dipecah menjadi angka dan satuan sehingga ikut berubah saat porsi diubah. Takaran tanpa angka (`secukupnya`) atau berupa rentang (`2-3 siung`) ditampilkan apa adanya.

## Penyimpanan lokal

Untuk saat ini frontend berjalan sendiri tanpa backend:

- Resep bawaan dibaca dari `data/recipes.json`. Resep yang diunggah dan daftar favorit disimpan di localStorage (kunci `resepkita_user_recipes` dan `resepkita_favorites`).
- Data hanya ada di browser dan perangkat yang dipakai. Menghapus data situs atau memakai mode privat menghapus resep yang pernah diunggah.
- Foto diperkecil (sisi terpanjang 800 piksel, JPEG) sebelum disimpan karena batas localStorage sekitar 5 MB. Jika penyimpanan penuh, form menampilkan pesan dan isian tidak dihapus.

Setelah backend selesai, bagian ini dapat diganti dengan pemanggilan API. Rencana integrasinya dicatat di bagian Backend.

## Cara menjalankan frontend

Ajax tidak bisa jalan jika `index.html` dibuka langsung (`file://`). Pakai server statis apa saja, misalnya:

1. Ekstensi **Live Server** di VS Code (buka folder repository, klik kanan `frontend/index.html`, Open with Live Server), atau
2. Ekstrak atau pindahkan folder proyek ini ke dalam direktori htdocs pada instalasi XAMPP (biasanya terletak di C:\xampp\htdocs\). Nyalakan modul Apache melalui XAMPP Control Panel, lalu buka peramban (browser) dan akses http://localhost/nama_folder_proyek/frontend/ (sesuaikan dengan nama folder Anda), atau
3. Hosting statis seperti GitHub Pages. Frontend saat ini tidak butuh PHP sehingga semua fiturnya, termasuk form unggah, berjalan di hosting statis. Karena `index.html` ada di dalam `frontend/`, arahkan hosting ke folder tersebut (atau buka alamat berakhiran `/frontend/`).

## Konvensi penulisan JavaScript (frontend)

- Satu file satu tanggung jawab, dimuat berurutan di `index.html` (config, utils, storage, modul fitur, main).
- Tiap modul dibungkus IIFE dengan `'use strict'` dan menerima namespace `window.ResepKita` sebagai `app`.
- Konfigurasi, aturan validasi, dan state bersama dikumpulkan di `config.js`, bukan ditulis ulang di tiap modul.
- Nama fungsi dan variabel deskriptif (`getVisibleRecipes`, `validateMinLength`), fungsi kecil dengan satu tugas.
- Komentar pembuka di setiap file dan pemisah bagian `/* ---------- ... ---------- */`.
- Event pada halaman yang dimuat lewat Ajax memakai delegasi `$(document).on(...)`.
- Setiap modul hanya membuka fungsi yang dipakai modul lain lewat `app.namaModul = { ... }`.

---

# Backend dan sesi admin

Dikerjakan oleh Achmad Mohammad Rivaldi (NIM 25091397061). Folder ada di `backend/`, dan bagian di bawah diisi oleh pemilik backend.

| Item | Bagian (modul admin) |
|------|---------------------------|
| 2.a | Layout utama `index.html`: login admin simulasi (satu kartu di tengah), sidebar, topbar, dashboard (kartu statistik, komposisi status, resep terbaru) |
| 2.b | Moderasi resep: cari, filter status, setujui, tolak dengan alasan, hapus, detail resep |
| 2.c | Form kelola kategori resep dengan validasi jQuery, plus daftar kategori (ubah dan hapus) |

Wireframe dasar mengikuti proposal kelompok. Konten, fitur, dan tampilan (palet biru tua-teal, font Public Sans, sidebar, komponen kotak) dibuat sendiri dan berbeda dari modul pengguna.

## Struktur file

```
index.html              layout utama (2.a): login, sidebar, dashboard
pages/moderasi.html     konten moderasi (2.b), dimuat dengan Ajax
pages/kategori.html     form kategori (2.c), dimuat dengan Ajax
css/admin.css           semua gaya dan media query (tanpa framework CSS)
js/config.js            konfigurasi, aturan validasi, state bersama
js/utils.js             escape HTML, format tanggal, modal, toast
js/store.js             data awal dari JSON + penyimpanan localStorage
js/auth.js              validasi dan login simulasi
js/dashboard.js         kartu statistik dan resep terbaru
js/moderasi.js          fitur 2.b
js/kategori.js          fitur 2.c
js/main.js              navigasi hash dan pemuatan halaman Ajax
data/resep-masuk.json   data contoh resep dan kategori
images/                 logo (SVG)
```

Teknologi: HTML, CSS, JavaScript, jQuery 3.7.1 (CDN). Tanpa Bootstrap, tanpa backend dan database.

---

## Fitur backend

- **Login admin (simulasi):** validasi jQuery (wajib diisi, minimal 4 karakter untuk username dan 6 untuk kata sandi). Akun demo: `admin` / `admin123`. Sesi disimpan di sessionStorage dan hilang saat tab ditutup.
- **Responsive:** sidebar berubah menjadi menu geser dengan tombol Menu di layar sempit (media query 900px), tabel berubah menjadi daftar kartu di HP.
- **Ajax:** menu sidebar memuat `pages/moderasi.html` dan `pages/kategori.html` ke area konten dengan `$.load()` tanpa memuat ulang sidebar. Data awal dibaca dengan `$.getJSON()`. URL memakai hash (`#dashboard`, `#moderasi`, `#kategori`).
- **Moderasi (2.b):** cari judul atau pengunggah, filter status, tombol Setujui, Tolak (alasan wajib minimal 10 karakter), Hapus (dengan konfirmasi), dan Detail (bahan dan langkah). Setiap perubahan status langsung memperbarui kartu dashboard, bar komposisi, dan lencana "Menunggu" di sidebar. Ini fitur simulasinya.
- **Kategori (2.c):** validasi nama (wajib, 3-30 karakter, hanya huruf, tidak boleh duplikat tanpa membedakan huruf besar kecil), deskripsi (10-120 karakter), dan warna label (wajib pilih). Kategori yang masih dipakai resep tidak bisa dihapus.

## Penyimpanan lokal

Perubahan admin disimpan di localStorage (kunci `dapuradmin_state`), jadi hanya ada di browser yang dipakai. Tombol "Kembalikan data demo" di Dashboard menghapusnya dan memuat ulang data dari JSON.

## Cara menjalankan backend

Ajax tidak bisa jalan jika `index.html` dibuka langsung (`file://`). Pakai salah satu:

1. Ekstensi **Live Server** di VS Code (klik kanan `index.html`, Open with Live Server), atau
2. Dari folder ini jalankan `python -m http.server 8000`, lalu buka `http://localhost:8000`, atau
3. GitHub Pages (semua fitur tetap berjalan karena tidak butuh PHP).
