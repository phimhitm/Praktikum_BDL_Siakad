CREATE DATABASE IF NOT EXISTS akademik;
USE akademik;

CREATE TABLE prodi (
    kode_prodi CHAR(3) PRIMARY KEY,
    nama_prodi VARCHAR(50) NOT NULL,
    fakultas VARCHAR(50)
);

CREATE TABLE dosen (
    nidn CHAR(10) PRIMARY KEY,
    nama_dosen VARCHAR(60) NOT NULL,
    email VARCHAR(60),
    gaji DECIMAL(12,2),
    kode_prodi CHAR(3) NOT NULL,
    CONSTRAINT fk_dosen_prodi FOREIGN KEY (kode_prodi) REFERENCES prodi (kode_prodi)
);

CREATE TABLE mahasiswa (
    nim CHAR(9) PRIMARY KEY,
    nama VARCHAR(60) NOT NULL,
    jenis_kelamin ENUM('L', 'P'),
    tgl_lahir DATE,
    alamat VARCHAR(100),
    no_hp VARCHAR(15),
    ipk DECIMAL(3,2) DEFAULT 0.00,
    angkatan YEAR NOT NULL,
    kode_prodi CHAR(3) NOT NULL,
    dosen_wali CHAR(10),
    status ENUM('Aktif', 'Cuti', 'Lulus', 'DO') DEFAULT 'Aktif',
    CONSTRAINT fk_mhs_prodi FOREIGN KEY (kode_prodi) REFERENCES prodi (kode_prodi),
    CONSTRAINT fk_mhs_wali FOREIGN KEY (dosen_wali) REFERENCES dosen (nidn)
);

CREATE TABLE matakuliah (
    kode_mk CHAR(7) PRIMARY KEY,
    nama_mk VARCHAR(60) NOT NULL,
    sks TINYINT NOT NULL,
    semester TINYINT NOT NULL,
    kode_prodi CHAR(3) NOT NULL,
    nidn_pengampu CHAR(10),
    CONSTRAINT fk_mk_prodi FOREIGN KEY (kode_prodi) REFERENCES prodi (kode_prodi),
    CONSTRAINT fk_mk_dosen_pengampu FOREIGN KEY (nidn_pengampu) REFERENCES dosen (nidn)
);

CREATE TABLE krs (
    id_krs INT AUTO_INCREMENT PRIMARY KEY,
    nim CHAR(9) NOT NULL,
    kode_mk CHAR(7) NOT NULL,
    nidn CHAR(10) NOT NULL,
    tahun_ajaran CHAR(9) NOT NULL,
    semester ENUM('Ganjil', 'Genap') NOT NULL,
    nilai_angka DECIMAL(5,2),
    UNIQUE (nim, kode_mk, tahun_ajaran, semester),
    CONSTRAINT fk_krs_mhs FOREIGN KEY (nim) REFERENCES mahasiswa (nim),
    CONSTRAINT fk_krs_mk FOREIGN KEY (kode_mk) REFERENCES matakuliah (kode_mk),
    CONSTRAINT fk_krs_dosen FOREIGN KEY (nidn) REFERENCES dosen (nidn)
);

-- Data Awal
INSERT INTO prodi VALUES
('TIF', 'Teknik Informatika', 'Teknik'),
('SIF', 'Sistem Informasi', 'Teknik');

INSERT INTO dosen VALUES
('0711018501', 'Dr. Budi Santoso', 'budi@kampus.ac.id', 12500000, 'TIF'),
('0712028802', 'Siti Rahmawati, M.Kom.', 'siti@kampus.ac.id', 9800000, 'TIF'),
('0713039003', 'Agus Wijaya, M.T.', 'agus@kampus.ac.id', 9500000, 'SIF');

INSERT INTO mahasiswa VALUES
('230411001', 'Andi Pratama', 'L', '2005-03-12', 'Jl. Mawar 5 Surabaya', '081234567801', 3.45, 2023, 'TIF', '0711018501', 'Aktif'),
('230411002', 'Bunga Lestari', 'P', '2005-07-21', 'Jl. Melati 10 Sidoarjo', '081234567802', 3.80, 2023, 'TIF', '0711018501', 'Aktif'),
('230411003', 'Candra Kurniawan', 'L', '2004-11-02', 'Jl. Kenanga 3 Gresik', '081234567803', 2.95, 2023, 'TIF', '0712028802', 'Cuti'),
('230412001', 'Dewi Anggraini', 'P', '2005-01-30', 'Jl. Anggrek 8 Surabaya', '081234567804', 3.60, 2023, 'SIF', '0713039003', 'Aktif'),
('240411001', 'Eko Saputra', 'L', '2006-05-17', 'Jl. Dahlia 2 Malang', '081234567805', 3.10, 2024, 'TIF', '0712028802', 'Aktif'),
('240412001', 'Fitri Handayani', 'P', '2006-09-09', 'Jl. Teratai 7 Surabaya', '081234567806', 3.25, 2024, 'SIF', '0713039003', 'Aktif');

INSERT INTO matakuliah VALUES
('TIF1101', 'Basis Data', 3, 3, 'TIF', '0711018501'),
('TIF1102', 'Pemrograman Web', 3, 3, 'TIF', '0712028802'),
('TIF1103', 'Struktur Data', 4, 2, 'TIF', '0712028802'),
('SIF1101', 'Analisis Sistem', 3, 3, 'SIF', '0713039003');

INSERT INTO krs (nim, kode_mk, nidn, tahun_ajaran, semester, nilai_angka) VALUES
('230411001', 'TIF1101', '0711018501', '2025/2026', 'Ganjil', 88),
('230411001', 'TIF1102', '0712028802', '2025/2026', 'Ganjil', 76),
('230411002', 'TIF1101', '0711018501', '2025/2026', 'Ganjil', 92),
('230411002', 'TIF1102', '0712028802', '2025/2026', 'Ganjil', 81),
('230411003', 'TIF1101', '0711018501', '2024/2025', 'Genap', 58),
('240411001', 'TIF1103', '0712028802', '2025/2026', 'Ganjil', 67),
('230412001', 'SIF1101', '0713039003', '2025/2026', 'Ganjil', 84),
('240412001', 'SIF1101', '0713039003', '2025/2026', 'Ganjil', 73),
('240411001', 'TIF1101', '0711018501', '2025/2026', 'Ganjil', NULL);
