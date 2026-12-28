CREATE DATABASE IF NOT EXISTS db_kantin
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_kantin;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin', 'kasir') NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE kategori (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_kategori VARCHAR(60) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE menu (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kategori_id INT NOT NULL,
  nama_menu VARCHAR(100) NOT NULL,
  harga INT NOT NULL,
  stok INT NOT NULL DEFAULT 0,
  satuan VARCHAR(30) NOT NULL DEFAULT 'porsi',
  status ENUM('tersedia', 'habis') NOT NULL DEFAULT 'tersedia',
  deskripsi VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_menu_kategori FOREIGN KEY (kategori_id)
    REFERENCES kategori(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE riwayat_stok (
  id INT AUTO_INCREMENT PRIMARY KEY,
  menu_id INT NOT NULL,
  user_id INT NOT NULL,
  jenis ENUM('masuk', 'keluar', 'penyesuaian', 'penjualan') NOT NULL,
  jumlah INT NOT NULL,
  stok_sebelum INT NOT NULL,
  stok_sesudah INT NOT NULL,
  keterangan VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_riwayat_menu FOREIGN KEY (menu_id)
    REFERENCES menu(id) ON DELETE CASCADE,
  CONSTRAINT fk_riwayat_user FOREIGN KEY (user_id)
    REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE transaksi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode_transaksi VARCHAR(30) NOT NULL UNIQUE,
  user_id INT NOT NULL,
  nama_pembeli VARCHAR(100) NOT NULL DEFAULT 'Umum',
  total_harga INT NOT NULL,
  jumlah_bayar INT NOT NULL,
  kembalian INT NOT NULL,
  metode_bayar ENUM('Tunai', 'QRIS') NOT NULL DEFAULT 'Tunai',
  tanggal DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_transaksi_user FOREIGN KEY (user_id)
    REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE detail_transaksi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  transaksi_id INT NOT NULL,
  menu_id INT NOT NULL,
  nama_menu_snapshot VARCHAR(100) NOT NULL,
  harga_satuan INT NOT NULL,
  qty INT NOT NULL,
  subtotal INT NOT NULL,
  CONSTRAINT fk_detail_transaksi FOREIGN KEY (transaksi_id)
    REFERENCES transaksi(id) ON DELETE CASCADE,
  CONSTRAINT fk_detail_menu FOREIGN KEY (menu_id)
    REFERENCES menu(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Data awal kategori
INSERT INTO kategori (nama_kategori) VALUES
('Makanan Berat'),
('Snack'),
('Minuman');

-- Data awal menu kantin
INSERT INTO menu (kategori_id, nama_menu, harga, stok, satuan, status, deskripsi) VALUES
(1, 'Nasi geprek', 15000, 25, 'porsi', 'tersedia', 'Nasi hangat dengan ayam geprek sambal bawang'),
(1, 'Nasi pecel', 8000, 25, 'porsi', 'tersedia', 'Nasi dengan sayuran dan bumbu pecel khas'),
(1, 'Soto', 5000, 30, 'mangkok', 'tersedia', 'Soto kuah gurih hangat'),
(1, 'Bakso', 10000, 20, 'mangkok', 'tersedia', 'Bakso kuah lengkap dengan mie'),
(1, 'Mie ayam', 10000, 20, 'mangkok', 'tersedia', 'Mie ayam gurih dengan pangsit'),
(2, 'Tempe goreng', 1000, 50, 'pcs', 'tersedia', 'Tempe goreng renyah hangat'),
(2, 'Tahu bakso', 2000, 5, 'pcs', 'tersedia', 'Tahu isi adonan bakso gurih'),
(2, 'Tahu bacem', 1000, 40, 'pcs', 'tersedia', 'Tahu bacem manis gurih'),
(3, 'Es teh', 5000, 50, 'gelas', 'tersedia', 'Es teh manis segar');
