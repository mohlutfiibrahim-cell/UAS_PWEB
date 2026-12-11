SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS tabel_transaksi;
DROP TABLE IF EXISTS tabel_galon;
DROP TABLE IF EXISTS tabel_pelanggan;
DROP TABLE IF EXISTS tabel_users;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE tabel_users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    password      VARCHAR(255) NOT NULL,
    nama_lengkap  VARCHAR(100) NOT NULL,
    role          ENUM('admin','karyawan') NOT NULL DEFAULT 'karyawan',
    status_ready  TINYINT(1)   NOT NULL DEFAULT 0,
    login_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until   DATETIME NULL DEFAULT NULL,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tabel_pelanggan (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama        VARCHAR(100) NOT NULL,
    no_hp       VARCHAR(20)  NOT NULL,
    alamat      TEXT         NOT NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tabel_galon (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ukuran_liter     INT UNSIGNED NOT NULL UNIQUE,
    harga_per_galon  INT UNSIGNED NOT NULL,
    keterangan       VARCHAR(100) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tabel_transaksi (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_transaksi    VARCHAR(20)  NOT NULL,
    pelanggan_id      INT UNSIGNED NOT NULL,
    galon_id          INT UNSIGNED NOT NULL,
    jumlah_galon      INT UNSIGNED NOT NULL,
    tipe_pengambilan  ENUM('ambil_sendiri','delivery') NOT NULL DEFAULT 'ambil_sendiri',
    total_bayar       INT UNSIGNED NOT NULL,
    status            ENUM('antrian','diproses','selesai','siap_diantar','sudah_diantar') NOT NULL DEFAULT 'antrian',
    karyawan_id       INT UNSIGNED NULL,
    tanggal_masuk     DATE         NOT NULL,
    created_at        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_kode_harian (tanggal_masuk, kode_transaksi),
    FOREIGN KEY (pelanggan_id) REFERENCES tabel_pelanggan (id) ON DELETE RESTRICT,
    FOREIGN KEY (galon_id)     REFERENCES tabel_galon (id)     ON DELETE RESTRICT,
    FOREIGN KEY (karyawan_id)  REFERENCES tabel_users (id)     ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO tabel_galon (ukuran_liter, harga_per_galon, keterangan) VALUES
    (5,  2000, 'Galon kecil'),
    (10, 3000, 'Galon sedang'),
    (15, 4000, 'Galon besar'),
    (19, 5500, 'Galon standar depot');