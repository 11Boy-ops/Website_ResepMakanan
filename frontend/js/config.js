/**
 * Konfigurasi dan state bersama aplikasi ResepKita.
 * Semua modul JavaScript lain mengakses objek global window.ResepKita.
 */
window.ResepKita = {
  config: {
    // Frontend dan backend harus satu domain (mis. sama-sama di htdocs XAMPP) agar session login terbaca.
    apiBase: '../backend/api/',
    adminUrl: '../backend/index.html',
    pagesPath: 'pages/',
    featuredRecipeCount: 3,
    defaultPage: 'beranda',
    searchDelayMs: 300,

    // Judul hero untuk setiap halaman. Kunci = nama halaman di hash URL.
    pageTitles: {
      beranda: 'Resep Rumahan Favorit Keluarga',
      katalog: 'Katalog Resep',
      unggah: 'Bagikan Resepmu',
      saya: 'Resep Saya',
      favorit: 'Resep Favorit',
      profil: 'Profil Saya'
    },

    // Halaman yang wajib login. Pengunjung yang membukanya diminta masuk dulu.
    protectedPages: {
      unggah: 'Masuk dulu untuk mengunggah resepmu.',
      saya: 'Masuk untuk melihat resep yang pernah kamu unggah.',
      favorit: 'Masuk untuk melihat resep favoritmu.',
      profil: 'Masuk untuk mengelola profilmu.'
    },

    // Halaman yang tidak menampilkan kolom cari di hero
    pagesWithoutSearch: ['unggah', 'saya', 'profil'],

    // Aturan validasi form (diulang di server, lihat backend/api/recipe_lib.php)
    validation: {
      titleMinLength: 5,
      descriptionMinLength: 20,
      stepMinLength: 10,
      servings: { min: 1, max: 50 },
      cookTimeMinutes: { min: 1, max: 600 },
      photoMaxBytes: 2 * 1024 * 1024,
      photoAllowedTypes: ['image/jpeg', 'image/png', 'image/webp'],
      maxRowsPerList: 20,
      usernamePattern: /^[A-Za-z0-9_]{4,30}$/,
      emailPattern: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
      passwordMinLength: 6
    },

    // Batas porsi pada kalkulator di detail resep
    portionLimits: { min: 1, max: 50 }
  },

  // Pengguna yang sedang login ({id, full_name, username, email, role, photo}) atau null untuk pengunjung
  user: null,

  // Kategori dari database (diisi main.js) dan daftar resep katalog yang sedang tampil (diisi catalog.js)
  data: { categories: [], recipes: [] },

  // Pesan sekali tampil untuk halaman berikutnya (mis. setelah resep dikirim)
  flash: '',

  // Kondisi filter katalog saat ini
  filters: {
    keyword: '',
    categoryId: 0,      // 0 = semua kategori
    maxCookTime: 0,     // 0 = semua waktu
    difficulty: '',     // '' = semua tingkat
    sortBy: 'rating'    // 'rating' atau 'time'
  }
};
