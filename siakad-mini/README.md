# SiAkad Mini - Sistem Informasi Akademik

Aplikasi web skala kecil berbasis **PHP Native + MySQL (PDO) + HTML/CSS/JavaScript Native** untuk Sistem Informasi Akademik menggunakan skema database `akademik`.

## Kontributor

* [Rizky Mardianto] 099 – Pengerjaan Halaman Dashboard
* [Rifky Bintang Adi Seventnovan] 100 – Pengerjaan Halaman Statistik & KRS
* [Michel Brady Girsang] 107 – Pengerjaan Halaman Master & Tampilan
* [Mokhammad Fahim Imanudin] 110 – Pengerjaan Halaman Akademik

## Cara Instalasi & Menjalankan

1. **Jalankan Web Server & Database**
   - Buka **XAMPP** atau **Laragon**, lalu jalankan layanan **Apache** dan **MySQL**.

2. **Impor Basis Data**
   - Buka **phpMyAdmin** (`http://localhost/phpmyadmin`).
   - Impor atau jalankan skrip `database/01_schema_dan_data.sql` terlebih dahulu untuk membuat database `akademik`, tabel inti (`prodi`, `dosen`, `mahasiswa`, `matakuliah`, `krs`), serta data awal.
   - Jalankan skrip `database/02_tambahan.sql` untuk membuat view pendukung (`v_mahasiswa_publik` dan `v_krs_lengkap`).

3. **Salin Folder Proyek**
   - Ekstrak dan letakkan folder `siakad-mini` ke dalam direktori root web server Anda (misalnya `C:\xampp\htdocs\siakad-mini` atau `C:\xampp1\htdocs\siakad-mini`).
   - Sesuaikan kredensial database di `config/koneksi.php` bila perlu (bawaan: user `root`, password kosong).

4. **Akses Aplikasi**
   - Buka browser dan kunjungi `http://localhost/siakad-mini`.

## Daftar Fitur

- **Dashboard (`?page=dashboard`)**: Ringkasan jumlah data akademik dan grafik jumlah mahasiswa per program studi.
- **Master Data (`?page=master`)**: CRUD Mahasiswa dengan pencarian dan filter, daftar Mata Kuliah & Pengampu, serta Beban Mengajar Dosen minimal 2 kelas KRS.
- **KRS & Nilai (`?page=krs`)**: Pengisian KRS dengan transaksi (validasi duplikat MK semester sama & batas maksimal 24 SKS), input nilai, perhitungan Total SKS, dan Rata-rata Tertimbang SKS.
- **Statistik MK (`?page=statistik`)**: Ringkasan nilai tertinggi, terendah, jumlah peserta, MK tanpa peserta ditampilkan abu-abu, jumlah tidak lulus < 55, grafik rata-rata semua semester, dan filter peserta per MK & angkatan.
