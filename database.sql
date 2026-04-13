-- Database: perpustakaan
CREATE DATABASE IF NOT EXISTS perpustakaan CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE perpustakaan;

-- Tabel users (untuk login)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default admin user (password: admin123)
INSERT INTO users (username, password, nama_lengkap) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator');

-- Tabel kategori buku
CREATE TABLE IF NOT EXISTS kategori (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO kategori (nama_kategori, deskripsi) VALUES
('Fiksi', 'Buku-buku fiksi dan novel'),
('Non-Fiksi', 'Buku ilmu pengetahuan dan referensi'),
('Teknologi', 'Buku pemrograman dan teknologi'),
('Sejarah', 'Buku sejarah dan biografi');

-- Tabel buku
CREATE TABLE IF NOT EXISTS buku (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(200) NOT NULL,
    pengarang VARCHAR(100) NOT NULL,
    penerbit VARCHAR(100),
    tahun_terbit YEAR,
    isbn VARCHAR(20),
    stok INT DEFAULT 0,
    kategori_id INT,
    deskripsi TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE SET NULL
);

INSERT INTO buku (judul, pengarang, penerbit, tahun_terbit, isbn, stok, kategori_id, deskripsi) VALUES
('Laskar Pelangi', 'Andrea Hirata', 'Bentang Pustaka', 2005, '9789793062792', 5, 1, 'Novel inspiratif dari Belitung'),
('Bumi Manusia', 'Pramoedya Ananta Toer', 'Hasta Mitra', 1980, '9789799731234', 3, 1, 'Tetralogi Buru karya Pramoedya'),
('Pemrograman Web dengan PHP', 'Budi Raharjo', 'Informatika', 2015, '9786022194521', 8, 3, 'Panduan lengkap PHP untuk web'),
('Sapiens', 'Yuval Noah Harari', 'KPG', 2017, '9786024245632', 4, 2, 'Sejarah singkat umat manusia');

-- Tabel anggota
CREATE TABLE IF NOT EXISTS anggota (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nomor_anggota VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    telepon VARCHAR(20),
    alamat TEXT,
    tanggal_daftar DATE DEFAULT (CURRENT_DATE),
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO anggota (nomor_anggota, nama, email, telepon, alamat, status) VALUES
('A001', 'Budi Santoso', 'budi@email.com', '081234567890', 'Jl. Mawar No. 10, Yogyakarta', 'aktif'),
('A002', 'Siti Rahayu', 'siti@email.com', '082345678901', 'Jl. Melati No. 5, Yogyakarta', 'aktif'),
('A003', 'Ahmad Fauzi', 'ahmad@email.com', '083456789012', 'Jl. Kenanga No. 8, Yogyakarta', 'aktif');

-- Tabel peminjaman
CREATE TABLE IF NOT EXISTS peminjaman (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_pinjam VARCHAR(20) NOT NULL UNIQUE,
    anggota_id INT NOT NULL,
    buku_id INT NOT NULL,
    tanggal_pinjam DATE NOT NULL,
    tanggal_kembali DATE NOT NULL,
    tanggal_kembali_aktual DATE,
    status ENUM('dipinjam', 'dikembalikan', 'terlambat') DEFAULT 'dipinjam',
    denda DECIMAL(10,2) DEFAULT 0,
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (anggota_id) REFERENCES anggota(id) ON DELETE CASCADE,
    FOREIGN KEY (buku_id) REFERENCES buku(id) ON DELETE CASCADE
);

INSERT INTO peminjaman (kode_pinjam, anggota_id, buku_id, tanggal_pinjam, tanggal_kembali, status) VALUES
('P001', 1, 1, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'dipinjam'),
('P002', 2, 3, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'dipinjam');
