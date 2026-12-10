# RO GALON - Sistem Informasi Depot Air Minum Isi Ulang

Aplikasi web pengelolaan pemesanan dan operasional depot air minum isi ulang **RO GALON** menggunakan **PHP Native (PDO)** dan **MySQL/MariaDB**, **100% Tanpa JavaScript**, dengan tampilan bergaya **Portal SIAKAD** lebar penuh.

---

## Struktur File Ringkas (`21` File)

```text
ro-galoon/
├── config/
│   └── database.php          # Koneksi PDO ke db_ro_galon
├── includes/
│   ├── auth.php              # Session, CSP tanpa JS, pembatasan role, & CSRF
│   ├── functions.php         # Helper query q(), escape XSS e(), kode harian RG-001
│   ├── header.php            # Topbar & Sidebar Portal SIAKAD per role
│   └── footer.php            # Footer halaman
├── assets/css/
│   └── style.css             # Tema Portal SIAKAD lebar penuh & mode cetak PDF
├── public/                   # Halaman Pelanggan (Tanpa Login)
│   ├── index.php             # Beranda, ringkasan antrian, & daftar harga
│   ├── pesan.php             # Form pemesanan 1 halaman (Gratis Ongkir)
│   └── monitoring.php        # Papan antrian 3 kolom & pencarian kode RG-001
├── auth/
│   ├── login.php             # Login Admin & Karyawan
│   └── logout.php            # Logout via POST + CSRF
├── admin/                    # Halaman Khusus Admin
│   ├── dashboard.php         # Ringkasan + Grafik Garis SVG + Users
│   ├── users_form.php        # Tambah / Edit User & Karyawan
│   ├── transaksi.php         # Riwayat Transaksi + Tab Kelola Galon
│   ├── transaksi_form.php    # Tambah / Edit Transaksi
│   ├── galon_form.php        # Tambah / Edit Ukuran & Harga Galon
│   └── cetak_transaksi.php   # Cetak laporan hasil penjualan PDF (Ctrl + P)
├── karyawan/
│   ├── dashboard.php         # Toggle Siap Antar + 1 tabel tugas gabungan
│   └── cetak_struk.php       # Cetak struk antrian & pelanggan sebelum pengantaran
├── index.php                 # Pengarah utama ke public/index.php
├── setup.php                 # Pendaftaran akun Admin pertama
└── database.sql              # Skema 4 tabel berelasi + 4 ukuran galon
```

---

## Cara Menjalankan di XAMPP

1. Aktifkan **Apache** dan **MySQL** di **XAMPP Control Panel**.
2. Buka `http://localhost/phpmyadmin`, pilih tab **Import**, lalu import file `database.sql`.
3. Buka `http://localhost/ro-galoon/setup.php` untuk mendaftarkan **akun Admin pertama**.
4. Akses portal pelanggan di `http://localhost/ro-galoon/` atau login staf di `http://localhost/ro-galoon/auth/login.php`.
