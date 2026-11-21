-- =====================================================================
-- ResepKita - Skema basis data MySQL/MariaDB (mengikuti ERD & Tabel 3.1-3.8 proposal)
-- Cara pakai: phpMyAdmin > Import > pilih file ini  (atau: mysql -u root < resepkita.sql)
-- Akun demo (kata sandi di-hash dengan password_hash PHP):
--   admin / admin123   (role admin)
--   user  / user123    (role member)
-- =====================================================================
CREATE DATABASE IF NOT EXISTS resepkita CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE resepkita;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS reviews, favorites, recipe_steps, recipe_ingredients, recipes, categories, users, roles;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE roles (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  role_name VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE users (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  role_id    INT NOT NULL,
  full_name  VARCHAR(100) NOT NULL,
  username   VARCHAR(50)  NOT NULL UNIQUE,
  email      VARCHAR(100) NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,
  photo      VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE categories (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  category_name VARCHAR(50) NOT NULL UNIQUE,
  description   TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE recipes (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  user_id        INT NOT NULL,
  category_id    INT NOT NULL,
  title          VARCHAR(150) NOT NULL,
  description    TEXT NOT NULL,
  photo          VARCHAR(255) NULL,
  servings       INT NOT NULL,
  cook_time      INT NOT NULL,
  difficulty     VARCHAR(20) NOT NULL,
  status         VARCHAR(20) NOT NULL DEFAULT 'pending',   -- pending | disetujui | ditolak
  rejection_note TEXT NULL,
  approved_by    INT NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_recipes_user     FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE CASCADE,
  CONSTRAINT fk_recipes_category FOREIGN KEY (category_id) REFERENCES categories(id),
  CONSTRAINT fk_recipes_admin    FOREIGN KEY (approved_by) REFERENCES users(id)      ON DELETE SET NULL,
  INDEX idx_recipes_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE recipe_ingredients (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  recipe_id       INT NOT NULL,
  ingredient_name VARCHAR(100) NOT NULL,
  quantity        VARCHAR(50)  NOT NULL,
  CONSTRAINT fk_ingredients_recipe FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE recipe_steps (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  recipe_id   INT NOT NULL,
  step_number INT NOT NULL,
  instruction TEXT NOT NULL,
  CONSTRAINT fk_steps_recipe FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE favorites (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NOT NULL,
  recipe_id  INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_favorite (user_id, recipe_id),
  CONSTRAINT fk_fav_user   FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
  CONSTRAINT fk_fav_recipe FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE reviews (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NOT NULL,
  recipe_id  INT NOT NULL,
  rating     TINYINT NOT NULL,
  comment    TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_review (user_id, recipe_id),
  CONSTRAINT chk_rating CHECK (rating BETWEEN 1 AND 5),
  CONSTRAINT fk_rev_user   FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
  CONSTRAINT fk_rev_recipe FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Data awal
-- ---------------------------------------------------------------------
INSERT INTO roles (id, role_name) VALUES (1,'admin'),(2,'member');

INSERT INTO users (id, role_id, full_name, username, email, password, created_at) VALUES
(1,1,'Achmad Mohammad Rivaldi','admin','admin@resepkita.test','$2y$10$enJN7lYvG5JJqgQawSpQFuQleY.N/Cy2ZNbt/MHAFIjH/UMVinp26','2026-09-01 08:00:00'),
(2,2,'Pengguna Demo','user','user@resepkita.test','$2y$10$P3NGGL28rKKzZHTz1oc5kugJFR7OG/sI8Zg5oaAOkBAx9RFA.EpVi','2026-09-01 08:00:00'),
(3,2,'Siti Rahmawati','siti','siti@resepkita.test','$2y$10$P3NGGL28rKKzZHTz1oc5kugJFR7OG/sI8Zg5oaAOkBAx9RFA.EpVi','2026-09-01 08:00:00'),
(4,2,'Budi Santoso','budi','budi@resepkita.test','$2y$10$P3NGGL28rKKzZHTz1oc5kugJFR7OG/sI8Zg5oaAOkBAx9RFA.EpVi','2026-09-01 08:00:00'),
(5,2,'Dewi Lestari','dewi','dewi@resepkita.test','$2y$10$P3NGGL28rKKzZHTz1oc5kugJFR7OG/sI8Zg5oaAOkBAx9RFA.EpVi','2026-09-01 08:00:00'),
(6,2,'Rizky Pratama','rizky','rizky@resepkita.test','$2y$10$P3NGGL28rKKzZHTz1oc5kugJFR7OG/sI8Zg5oaAOkBAx9RFA.EpVi','2026-09-01 08:00:00'),
(7,2,'Nadia Putri','nadia','nadia@resepkita.test','$2y$10$P3NGGL28rKKzZHTz1oc5kugJFR7OG/sI8Zg5oaAOkBAx9RFA.EpVi','2026-09-01 08:00:00'),
(8,2,'Agus Hartono','agus','agus@resepkita.test','$2y$10$P3NGGL28rKKzZHTz1oc5kugJFR7OG/sI8Zg5oaAOkBAx9RFA.EpVi','2026-09-01 08:00:00'),
(9,2,'Lina Marlina','lina','lina@resepkita.test','$2y$10$P3NGGL28rKKzZHTz1oc5kugJFR7OG/sI8Zg5oaAOkBAx9RFA.EpVi','2026-09-01 08:00:00'),
(10,2,'Tamu Anonim','tamu','tamu@resepkita.test','$2y$10$P3NGGL28rKKzZHTz1oc5kugJFR7OG/sI8Zg5oaAOkBAx9RFA.EpVi','2026-09-01 08:00:00'),
(11,2,'Tim ResepKita','tim','tim@resepkita.test','$2y$10$P3NGGL28rKKzZHTz1oc5kugJFR7OG/sI8Zg5oaAOkBAx9RFA.EpVi','2026-09-01 08:00:00');

INSERT INTO categories (id, category_name, description) VALUES
(1,'Makanan Utama','Hidangan berat untuk makan siang dan makan malam.'),
(2,'Camilan','Jajanan ringan dan gorengan untuk teman santai.'),
(3,'Minuman','Minuman dingin dan hangat tradisional maupun modern.'),
(4,'Dessert','Kue dan makanan penutup bercita rasa manis.');

INSERT INTO recipes (id, user_id, category_id, title, description, photo, servings, cook_time, difficulty, status, rejection_note, approved_by, created_at) VALUES
(1,11,1,'Nasi Goreng Kampung','Nasi goreng sederhana beraroma terasi dan kecap, favorit sarapan keluarga.','nasi-goreng.svg',2,20,'mudah','disetujui',NULL,1,'2026-09-06 10:00:00'),
(2,11,1,'Ayam Goreng Kremes','Ayam empuk berbumbu kuning dengan kremesan renyah yang gurih.','ayam-kremes.svg',4,45,'sedang','disetujui',NULL,1,'2026-09-07 10:00:00'),
(3,11,1,'Soto Ayam Lamongan','Soto berkuah kuning bening dengan taburan koya yang khas.','soto-ayam.svg',4,60,'sedang','disetujui',NULL,1,'2026-09-08 10:00:00'),
(4,11,2,'Pisang Goreng Crispy','Pisang goreng berbalut tepung renyah, cocok untuk teman teh sore.','pisang-goreng.svg',4,25,'mudah','disetujui',NULL,1,'2026-09-09 10:00:00'),
(5,11,3,'Es Teh Lemon Segar','Teh dingin dengan perasan lemon, segar saat cuaca panas.','es-teh-lemon.svg',2,10,'mudah','disetujui',NULL,1,'2026-09-10 10:00:00'),
(6,11,4,'Bubur Sumsum Pandan','Bubur tepung beras lembut dengan siraman gula merah cair.','bubur-sumsum.svg',4,35,'sedang','disetujui',NULL,1,'2026-09-11 10:00:00'),
(7,3,1,'Rawon Daging Sapi','Sup hitam khas Jawa Timur dengan kluwak dan daging empuk.',NULL,4,90,'sedang','pending',NULL,NULL,'2026-10-26 09:00:00'),
(8,4,1,'Pepes Ikan Kembung','Ikan berbumbu kuning dibungkus daun pisang lalu dikukus.',NULL,4,60,'sedang','pending',NULL,NULL,'2026-10-26 09:00:00'),
(9,5,3,'Es Cendol Dawet','Minuman dingin dengan cendol hijau, santan, dan gula merah.',NULL,4,30,'mudah','pending',NULL,NULL,'2026-10-25 09:00:00'),
(10,6,2,'Klepon Isi Gula Merah','Bola ketan hijau berisi gula merah cair, digulung kelapa parut.',NULL,6,45,'sedang','disetujui',NULL,1,'2026-10-24 09:00:00'),
(11,7,3,'Wedang Jahe Serai','Minuman hangat jahe dan serai untuk malam yang dingin.',NULL,2,15,'mudah','disetujui',NULL,1,'2026-10-24 09:00:00'),
(12,8,4,'Bolu Kukus Mekar','Bolu kukus pelangi yang mekar sempurna dengan tekstur lembut.',NULL,8,40,'sulit','disetujui',NULL,1,'2026-10-23 09:00:00'),
(13,10,1,'Mi Instan Plus Plus','Mi instan dengan telur.',NULL,1,5,'mudah','ditolak','Resep terlalu singkat dan belum menjelaskan takaran bahan.',1,'2026-10-22 09:00:00'),
(14,9,2,'Tahu Isi Sayur','Tahu goreng berisi wortel dan tauge dengan kulit renyah.',NULL,5,35,'mudah','disetujui',NULL,1,'2026-10-21 09:00:00');

INSERT INTO recipe_ingredients (recipe_id, ingredient_name, quantity) VALUES
(1,'Nasi putih','300 gram'),
(1,'Bawang merah','4 siung'),
(1,'Telur','2 butir'),
(1,'Kecap manis','2 sdm'),
(2,'Ayam potong','500 gram'),
(2,'Bawang putih','5 siung'),
(2,'Kunyit bubuk','1 sdt'),
(2,'Tepung beras','4 sdm'),
(3,'Ayam','600 gram'),
(3,'Air','1500 ml'),
(3,'Bawang putih','6 siung'),
(3,'Daun jeruk','3 lembar'),
(4,'Pisang kepok','6 buah'),
(4,'Tepung terigu','100 gram'),
(4,'Tepung maizena','2 sdm'),
(4,'Air es','120 ml'),
(5,'Teh celup','2 kantong'),
(5,'Gula pasir','3 sdm'),
(5,'Lemon','1 buah'),
(5,'Air panas','400 ml'),
(6,'Tepung beras','60 gram'),
(6,'Santan','500 ml'),
(6,'Daun pandan','2 lembar'),
(6,'Gula merah','100 gram'),
(7,'Daging sapi sengkel','500 gram'),
(7,'Kluwak','5 butir'),
(7,'Bawang merah','6 siung'),
(7,'Serai','2 batang'),
(8,'Ikan kembung','4 ekor'),
(8,'Kemangi','1 ikat'),
(8,'Kunyit','2 cm'),
(8,'Daun pisang','secukupnya'),
(9,'Tepung beras','100 gram'),
(9,'Santan','400 ml'),
(9,'Gula merah','150 gram'),
(9,'Daun pandan','3 lembar'),
(10,'Tepung ketan','250 gram'),
(10,'Gula merah sisir','100 gram'),
(10,'Kelapa parut','150 gram'),
(10,'Pasta pandan','1 sdm'),
(11,'Jahe','5 cm'),
(11,'Serai','2 batang'),
(11,'Gula batu','3 sdm'),
(11,'Air','600 ml'),
(12,'Terigu','250 gram'),
(12,'Telur','3 butir'),
(12,'Gula pasir','200 gram'),
(12,'Sprite','200 ml'),
(12,'Pewarna makanan','secukupnya'),
(13,'Mi instan','1 bungkus'),
(13,'Telur','1 butir'),
(14,'Tahu pong','10 buah'),
(14,'Wortel','1 buah'),
(14,'Tauge','100 gram'),
(14,'Tepung terigu','5 sdm');

INSERT INTO recipe_steps (recipe_id, step_number, instruction) VALUES
(1,1,'Tumis bawang merah iris hingga harum.'),
(1,2,'Masukkan telur, orak-arik, lalu tambahkan nasi.'),
(1,3,'Bumbui kecap dan garam, aduk rata hingga matang.'),
(2,1,'Ungkep ayam dengan bumbu halus hingga air menyusut.'),
(2,2,'Larutkan tepung beras dengan sisa kaldu ungkepan.'),
(2,3,'Goreng ayam, lalu tuang adonan ke minyak hingga jadi kremesan.'),
(3,1,'Rebus ayam dengan daun jeruk hingga empuk, suwir dagingnya.'),
(3,2,'Tumis bumbu halus, masukkan ke dalam kaldu.'),
(3,3,'Sajikan suwiran ayam dengan kuah panas dan koya.'),
(4,1,'Campur terigu, maizena, dan air es hingga licin.'),
(4,2,'Celupkan pisang ke adonan.'),
(4,3,'Goreng dalam minyak panas sampai keemasan.'),
(5,1,'Seduh teh dengan air panas dan larutkan gula.'),
(5,2,'Dinginkan, lalu tambahkan perasan lemon.'),
(5,3,'Tuang ke gelas berisi es batu.'),
(6,1,'Masak santan, pandan, dan garam hingga mendidih.'),
(6,2,'Masukkan larutan tepung beras sambil diaduk hingga mengental.'),
(6,3,'Sajikan dengan kuah gula merah.'),
(7,1,'Rebus daging hingga empuk, sisihkan kaldunya.'),
(7,2,'Haluskan bumbu dan kluwak, tumis hingga harum.'),
(7,3,'Masukkan tumisan ke kaldu, masak 20 menit lagi.'),
(8,1,'Lumuri ikan dengan bumbu halus dan kemangi.'),
(8,2,'Bungkus daun pisang, semat lidi.'),
(8,3,'Kukus 40 menit lalu bakar sebentar.'),
(9,1,'Masak adonan cendol sambil diaduk, cetak ke air es.'),
(9,2,'Didihkan gula merah dengan pandan.'),
(9,3,'Sajikan cendol dengan santan, sirup, dan es.'),
(10,1,'Uleni tepung ketan dengan air pandan hingga kalis.'),
(10,2,'Isi gula merah, bulatkan.'),
(10,3,'Rebus hingga mengapung, gulung kelapa.'),
(11,1,'Memarkan jahe dan serai.'),
(11,2,'Rebus bersama air dan gula batu 10 menit.'),
(11,3,'Saring dan sajikan hangat.'),
(12,1,'Kocok telur dan gula hingga putih kental.'),
(12,2,'Masukkan terigu bergantian dengan sprite.'),
(12,3,'Bagi adonan, beri warna, kukus 20 menit tanpa dibuka.'),
(13,1,'Rebus mi.'),
(13,2,'Tambah telur.'),
(14,1,'Tumis wortel dan tauge dengan bumbu.'),
(14,2,'Isi tahu, celup adonan tepung.'),
(14,3,'Goreng hingga kuning keemasan.');

INSERT INTO favorites (user_id, recipe_id) VALUES (2,3),(2,10);

INSERT INTO reviews (user_id, recipe_id, rating, comment, created_at) VALUES
(3,1,5,'Gurih dan simpel, anak-anak suka.','2026-10-10 19:00:00'),
(4,1,5,'Pas buat sarapan.','2026-10-11 19:00:00'),
(5,1,5,NULL,'2026-10-12 19:00:00'),
(6,1,5,'Aroma terasinya mantap.','2026-10-13 19:00:00'),
(7,1,4,'Enak, saya tambah cabai.','2026-10-14 19:00:00'),
(3,2,5,'Kremesnya renyah banget.','2026-10-10 19:00:00'),
(4,2,5,NULL,'2026-10-11 19:00:00'),
(5,2,4,'Ungkepnya perlu waktu, tapi sepadan.','2026-10-12 19:00:00'),
(6,2,5,NULL,'2026-10-13 19:00:00'),
(7,2,4,NULL,'2026-10-14 19:00:00'),
(3,3,5,'Kuahnya segar, koya wajib.','2026-10-10 19:00:00'),
(4,3,5,NULL,'2026-10-11 19:00:00'),
(5,3,5,'Mirip soto warung langganan.','2026-10-12 19:00:00'),
(6,3,5,NULL,'2026-10-13 19:00:00'),
(7,3,4,NULL,'2026-10-14 19:00:00'),
(3,4,5,'Renyah sampai sore.','2026-10-10 19:00:00'),
(4,4,4,NULL,'2026-10-11 19:00:00'),
(5,4,5,NULL,'2026-10-12 19:00:00'),
(6,4,4,'Adonan jangan terlalu kental.','2026-10-13 19:00:00'),
(7,4,5,NULL,'2026-10-14 19:00:00'),
(3,5,5,'Segar!','2026-10-10 19:00:00'),
(4,5,4,NULL,'2026-10-11 19:00:00'),
(5,5,5,'Cocok buat siang hari.','2026-10-12 19:00:00'),
(6,5,4,NULL,'2026-10-13 19:00:00'),
(3,6,5,'Lembut, manisnya pas.','2026-10-10 19:00:00'),
(4,6,4,NULL,'2026-10-11 19:00:00'),
(5,6,5,NULL,'2026-10-12 19:00:00'),
(6,6,5,'Mengingatkan masakan nenek.','2026-10-13 19:00:00'),
(7,6,4,NULL,'2026-10-14 19:00:00'),
(3,10,5,'Gula merahnya meletus di mulut.','2026-10-10 19:00:00'),
(4,10,4,NULL,'2026-10-11 19:00:00'),
(3,11,4,'Hangat dan menenangkan.','2026-10-10 19:00:00'),
(4,12,5,'Mekarnya cantik.','2026-10-10 19:00:00'),
(3,14,4,NULL,'2026-10-10 19:00:00');
