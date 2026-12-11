USE akademik;

-- View keamanan: menyembunyikan data sensitif mahasiswa
CREATE OR REPLACE VIEW v_mahasiswa_publik AS
SELECT m.nim, m.nama, m.jenis_kelamin, m.angkatan, m.kode_prodi, p.nama_prodi, m.status, d.nama_dosen AS dosen_wali
FROM mahasiswa m
JOIN prodi p ON m.kode_prodi = p.kode_prodi
LEFT JOIN dosen d ON m.dosen_wali = d.nidn;

-- View join + konversi nilai angka ke huruf dan bobot
CREATE OR REPLACE VIEW v_krs_lengkap AS
SELECT k.id_krs,
       m.nim, m.nama, m.angkatan, m.kode_prodi,
       mk.kode_mk, mk.nama_mk, mk.sks,
       d.nidn, d.nama_dosen,
       k.tahun_ajaran, k.semester,
       k.nilai_angka,
       CASE
           WHEN k.nilai_angka IS NULL THEN 'T'
           WHEN k.nilai_angka >= 80 THEN 'A'
           WHEN k.nilai_angka >= 70 THEN 'B'
           WHEN k.nilai_angka >= 55 THEN 'C'
           WHEN k.nilai_angka >= 40 THEN 'D'
           ELSE 'E'
       END AS nilai_huruf,
       CASE
           WHEN k.nilai_angka IS NULL THEN NULL
           WHEN k.nilai_angka >= 80 THEN 4.00
           WHEN k.nilai_angka >= 70 THEN 3.00
           WHEN k.nilai_angka >= 55 THEN 2.00
           WHEN k.nilai_angka >= 40 THEN 1.00
           ELSE 0.00
       END AS bobot
FROM krs k
JOIN mahasiswa m ON m.nim = k.nim
JOIN matakuliah mk ON mk.kode_mk = k.kode_mk
JOIN dosen d ON d.nidn = k.nidn;
