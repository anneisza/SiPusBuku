# SiPusBuku — Sistem Informasi Perpustakaan

Aplikasi web manajemen perpustakaan berbasis PHP + MySQL, cocok untuk kebutuhan testing STQA.

---

## 📋 Fitur

- 🔐 **Login & Logout** — autentikasi user
- 📚 **Modul 1: Manajemen Buku** — CRUD data buku
- 👤 **Modul 2: Manajemen Anggota** — CRUD data anggota
- 📋 **Modul 3: Manajemen Peminjaman** — CRUD + proses pengembalian & denda
- 🏷️ **Modul 4: Manajemen Kategori** — CRUD kategori buku

---

## 🚀 Cara Setup (XAMPP)

### 1. Install XAMPP
Download di https://www.apachefriends.org/ lalu install dan jalankan **Apache** + **MySQL**.

### 2. Copy folder project
Salin folder `perpustakaan` ke dalam:
```
C:\xampp\htdocs\perpustakaan
```

### 3. Import Database
- Buka browser → http://localhost/phpmyadmin
- Klik **"New"** → buat database baru bernama `perpustakaan`
- Klik tab **"Import"** → pilih file `database.sql` dari folder ini
- Klik **"Go"**

### 4. Jalankan Aplikasi
Buka browser → http://localhost/perpustakaan

### 5. Login
| Field    | Value      |
|----------|------------|
| Username | `admin`    |
| Password | `admin123` |

---

## 🗂️ Struktur Folder

```
perpustakaan/
├── index.php               ← Halaman login
├── logout.php              ← Proses logout
├── dashboard.php           ← Dashboard utama
├── database.sql            ← File SQL database
├── includes/
│   ├── config.php          ← Koneksi database
│   ├── auth.php            ← Helper autentikasi
│   ├── header.php          ← Template header + sidebar
│   └── footer.php          ← Template footer
└── modules/
    ├── kategori/index.php  ← Modul 1: Kategori Buku
    ├── buku/index.php      ← Modul 2: Manajemen Buku
    ├── anggota/index.php   ← Modul 3: Manajemen Anggota
    └── peminjaman/index.php ← Modul 4: Peminjaman
```

---

## 🧪 Skenario Testing STQA

### Modul Login
- Login dengan kredensial valid ✅
- Login dengan password salah → error message
- Login dengan username kosong → validasi form
- Akses halaman tanpa login → redirect ke login

### Modul Kategori (CRUD)
- Tambah kategori baru
- Edit nama/deskripsi kategori
- Hapus kategori tanpa buku terkait
- Hapus kategori yang masih dipakai → error message

### Modul Buku (CRUD)
- Tambah buku dengan semua field
- Cari buku berdasarkan judul/pengarang
- Edit data buku
- Hapus buku yang tidak sedang dipinjam

### Modul Anggota (CRUD)
- Tambah anggota → nomor otomatis (A001, A002, ...)
- Ubah status aktif/nonaktif
- Hapus anggota yang masih meminjam → error message

### Modul Peminjaman (CRUD)
- Catat peminjaman baru → stok buku berkurang
- Filter: semua / dipinjam / dikembalikan / terlambat
- Proses pengembalian → stok buku bertambah
- Pengembalian terlambat → denda otomatis Rp 1.000/hari

---

## ⚙️ Konfigurasi Database

Edit file `includes/config.php` jika perlu mengubah:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');        // password MySQL kamu
define('DB_NAME', 'perpustakaan');
```
