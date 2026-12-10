# Project UAS Pemrograman WEB

**Sistem Informasi - E 2025**  
**Kelompok 3**

- Glen Harf (05301425097)
- Mohamad Lutfi Ibrahim (05301425111)
- Jesyka Fadilah Mahmud (05301425101)
- Rivaldi A. Sangaji (05301425113)

Web App sistem informasi depot air minum isi ulang untuk usaha **RO GALON**.

## Spesifikasi Web

| Komponen | Keterangan |
| :--- | :--- |
| Bahasa Pemrograman | PHP Native (tanpa framework), HTML5, CSS3 (100% Tanpa JavaScript) |
| Basis Data | MySQL / MariaDB (`db_ro_galon`) dengan 4 tabel berelasi (`tabel_users`, `tabel_pelanggan`, `tabel_galon`, `tabel_transaksi`) |
| Hak Akses (Role) | 2 Hak Akses: **Admin** dan **Karyawan** (serta akses publik pelanggan tanpa login) |
| Fitur CRUD | CRUD lengkap (Tambah, Tampil, Ubah, Hapus) pada Data Master & Transaksi Isi Ulang, Grafik Garis SVG Mingguan, Monitoring Antrian 3 Kolom, Cetak Laporan Hasil Penjualan PDF A4, dan Cetak Struk Karyawan |
| Keamanan | Password Hashing (`password_hash` / `password_verify`), Anti SQL Injection (PDO Prepared Statements), Anti XSS (`htmlspecialchars` & CSP), CSRF Token (`csrf_token`), Session Regenerate ID, dan Validasi Input Server-Side |
| Antarmuka | Gaya Minimalis modern (CSS murni, tanpa Bootstrap & tanpa JavaScript) |
