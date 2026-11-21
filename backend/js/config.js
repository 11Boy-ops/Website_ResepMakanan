/** Konfigurasi dan state bersama Dapur Admin. Modul lain memakai window.DapurAdmin. */
window.DapurAdmin = {
  config: {
    apiBase: 'api/',                         // folder backend/api/ (PHP)
    siteUrl: '../frontend/index.html',
    pagesPath: 'pages/',
    defaultPage: 'dashboard',
    titles: { dashboard: 'Dashboard', moderasi: 'Moderasi Resep', kategori: 'Kelola Kategori', pengguna: 'Kelola Pengguna', ulasan: 'Kelola Ulasan' },
    rules: { userMin: 4, passMin: 6, rejectMin: 10, catNameMin: 3, catNameMax: 30, catDescMin: 10, catDescMax: 120 },
    // Kategori tidak menyimpan warna di database (sesuai ERD), jadi titik warna dibuat dari id kategori.
    colors: ['#0E7C7B', '#2F6DB5', '#7A4FB5', '#C0392B', '#B7791F', '#5B6B7A']
  },
  user: null   // admin yang sedang login
};
