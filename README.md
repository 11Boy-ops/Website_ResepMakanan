# ResepKita

Website Resep Makanan. UTS Pemrograman Web, D4 Manajemen Informatika 2025, Universitas Negeri Surabaya.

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
| [Nama teman] | [NIM teman] | Backend dan sesi admin | `backend/` (akan ditambahkan) |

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

## Penyimpanan lokal (kondisi saat ini)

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

Dikerjakan oleh [Nama teman] (NIM [NIM teman]). **Bagian ini belum ditambahkan.** Folder `backend/` akan dimasukkan ke repository ini, dan bagian di bawah diisi oleh pemilik backend.

Hal yang perlu dilengkapi:

- Teknologi yang dipakai (mis. PHP/MySQL atau Node.js)
- Struktur folder `backend/`
- Cara menjalankan (instalasi, konfigurasi database, file `.env`)
- Daftar endpoint API
- Fitur sesi admin (login, kelola resep, dan lainnya)
- Cara frontend terhubung ke backend

---

## Catatan

- Gambar resep berupa ilustrasi SVG buatan sendiri.
- Login belum ada di frontend. Login admin akan dibuat di sisi backend.
- Rujukan: Marcotte, E. (2010). Responsive web design. A List Apart.
