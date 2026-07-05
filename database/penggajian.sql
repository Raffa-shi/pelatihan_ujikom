CREATE DATABASE IF NOT EXISTS db_penggajian;
USE db_penggajian;

CREATE TABLE IF NOT EXISTS jabatan (
    id_jabatan INT AUTO_INCREMENT PRIMARY KEY,
    nama_jabatan VARCHAR(50),
    gapok INT,
    tunjangan_makan INT
);

CREATE TABLE IF NOT EXISTS karyawan (
    id_karyawan INT AUTO_INCREMENT PRIMARY KEY,
    nik VARCHAR(20) UNIQUE,
    nama_karyawan VARCHAR(100),
    id_jabatan INT,
    tgl_masuk DATE,
    FOREIGN KEY (id_jabatan)
        REFERENCES jabatan(id_jabatan)
);

CREATE TABLE IF NOT EXISTS pinjaman (
    id_pinjaman INT AUTO_INCREMENT PRIMARY KEY,
    id_karyawan INT,
    jumlah_pinjaman INT,
    tenor INT,
    cicilan_per_bulan INT,
    status ENUM('Aktif','Lunas'),
    tgl_pinjaman DATE,
    FOREIGN KEY (id_karyawan)
        REFERENCES karyawan(id_karyawan)
);

CREATE TABLE IF NOT EXISTS penggajian (
    id_penggajian INT AUTO_INCREMENT PRIMARY KEY,
    id_karyawan INT,
    bulan_tahun VARCHAR(20),
    potongan_pinjaman INT,
    gaji_bersih INT,
    FOREIGN KEY (id_karyawan)
        REFERENCES karyawan(id_karyawan)
);

CREATE TABLE IF NOT EXISTS users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE,
    password VARCHAR(255)
);

-- Insert default admin user if not exists
INSERT INTO users (username, password) 
SELECT 'admin', '$2y$12$E5G3Bik1VjLMtPvS/aOgTOYduCbrBsEy1t31PJGrf6n/MerFZd6v.' 
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'admin');