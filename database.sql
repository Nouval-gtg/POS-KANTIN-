-- ============================================================
--  Database: pos_kantin  (POS Inventaris Toko dan Kantin Digital)
--  Import lewat phpMyAdmin atau: mysql -u root < database.sql
-- ============================================================
CREATE DATABASE IF NOT EXISTS pos_kantin CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE pos_kantin;

DROP TABLE IF EXISTS detail_transaksi;
DROP TABLE IF EXISTS transaksi;
DROP TABLE IF EXISTS barang;
DROP TABLE IF EXISTS kategori;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id_user      INT(11) NOT NULL AUTO_INCREMENT,
  username     VARCHAR(50) NOT NULL UNIQUE,
  password     VARCHAR(255) NOT NULL,
  role         ENUM('admin','owner','kasir') NOT NULL,
  nama_lengkap VARCHAR(100) NOT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_user)
) ENGINE=InnoDB;

CREATE TABLE kategori (
  id_kategori   INT(11) NOT NULL AUTO_INCREMENT,
  nama_kategori VARCHAR(100) NOT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_kategori)
) ENGINE=InnoDB;

CREATE TABLE barang (
  id_barang   INT(11) NOT NULL AUTO_INCREMENT,
  id_kategori INT(11) NOT NULL,
  nama_barang VARCHAR(100) NOT NULL,
  harga       DECIMAL(10,2) NOT NULL,
  stok        INT(11) NOT NULL DEFAULT 0,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_barang),
  CONSTRAINT fk_barang_kategori FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE transaksi (
  id_transaksi INT(11) NOT NULL AUTO_INCREMENT,
  id_user      INT(11) NOT NULL,
  tanggal      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  total        DECIMAL(10,2) NOT NULL,
  bayar        DECIMAL(10,2) NOT NULL,
  kembalian    DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (id_transaksi),
  CONSTRAINT fk_transaksi_user FOREIGN KEY (id_user) REFERENCES users(id_user)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE detail_transaksi (
  id_detail    INT(11) NOT NULL AUTO_INCREMENT,
  id_transaksi INT(11) NOT NULL,
  id_barang    INT(11) NOT NULL,
  jumlah       INT(11) NOT NULL,
  harga        DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (id_detail),
  CONSTRAINT fk_detail_transaksi FOREIGN KEY (id_transaksi) REFERENCES transaksi(id_transaksi)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_detail_barang FOREIGN KEY (id_barang) REFERENCES barang(id_barang)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------- Data awal ----------
-- Password: andi=admin123 | budi=owner123 | siti=kasir123  (hash bcrypt)
INSERT INTO users (username, password, role, nama_lengkap) VALUES
('andi', '$2b$12$ilAK/BFaWkaiQ3X/AJ.H8ujy07OxXjofpLm2OISkgGqN053DyYu3W', 'admin', 'Andi'),
('budi', '$2b$12$BAr7Z1Wn1vGMw5Mn2KOFMuQ3zLbhMNJwev6jIjEVs2.x49iax3RIO', 'owner', 'Budi'),
('siti', '$2b$12$DdQGw19fYJKlwt/UChzgde/vfgjbzi/bTXWxA9OaxwvDpjTnzUAyq', 'kasir', 'Siti');

INSERT INTO kategori (nama_kategori) VALUES ('Makanan'), ('Minuman');

INSERT INTO barang (id_kategori, nama_barang, harga, stok) VALUES
(1, 'Indomie Goreng', 3000, 20),
(2, 'Teh Botol',      4000, 15),
(2, 'Aqua 600ml',     2000, 30),
(1, 'Roti Cokelat',   5000, 10),
(2, 'Es Teh Manis',   3000, 25),
(1, 'Keripik Singkong', 6000, 4);
