# SPK Pemilihan Tools Database

Sistem Pendukung Keputusan (SPK) untuk memilih tools database (DBMS) yang paling sesuai untuk praktikum, menggunakan metode **Simple Additive Weighting (SAW)**.

Tugas Praktikum — Kelompok 1 Kelas C, Semester Ganjil 2026.

## Fitur

- **Kelola Data**: tambah, ubah, dan hapus alternatif DBMS serta kriteria penilaian
- **Impor dan Ekspor CSV**: unggah data secara massal atau unduh sebagai cadangan
- **Bobot Kriteria**: atur bobot dan sifat kriteria (Benefit atau Cost), total bobot harus 1,00
- **Penilaian Alternatif**: isi matriks keputusan dengan validasi otomatis
- **Hasil Perhitungan**: peringkat, matriks ternormalisasi, dan contoh perhitungan, dapat diunduh sebagai CSV atau Excel
- **Uji Sensitivitas**: simulasi kenaikan dan penurunan bobot untuk melihat kestabilan peringkat
- **Login**: halaman masuk dengan password ter-hash, perlindungan CSRF, dan pembatasan percobaan
- **Responsif**: tampilan menyesuaikan laptop dan HP

## Data

**Alternatif**

| Kode | DBMS | Jenis |
|------|------|-------|
| A1 | MySQL | RDBMS |
| A2 | PostgreSQL | ORDBMS |
| A3 | SQLite | Embedded RDBMS |
| A4 | MariaDB | RDBMS |
| A5 | SQL Server Express | RDBMS |
| A6 | MongoDB | NoSQL |

**Kriteria**

| Kode | Kriteria | Sifat | Bobot |
|------|----------|-------|-------|
| C1 | Kemudahan Penggunaan | Benefit | 0,25 |
| C2 | Kesesuaian Materi | Benefit | 0,25 |
| C3 | Dokumentasi dan Komunitas | Benefit | 0,15 |
| C4 | Fitur Pembelajaran | Benefit | 0,20 |
| C5 | Penggunaan RAM | Cost | 0,10 |
| C6 | Waktu Instalasi | Cost | 0,05 |

Nilai alternatif berasal dari rata-rata kuesioner 78 responden.

## Metode SAW

- Kriteria **Benefit**: `r = x / max(x)`
- Kriteria **Cost**: `r = min(x) / x`
- Nilai preferensi: `V = Σ (bobot × r)`

Alternatif dengan nilai **V tertinggi** menjadi rekomendasi.

## Teknologi

- PHP (PDO)
- MySQL / MariaDB
- HTML dan CSS (tanpa framework)

## Struktur File

```
├── index.php           # aplikasi utama (semua halaman)
├── login.php           # halaman masuk
├── logout.php          # keluar
├── config.example.php  # contoh konfigurasi database
├── database.sql        # struktur tabel dan data awal
└── README.md




## Akun Awal

| Username | Password |
|----------|----------|
| admin | admin123 |



## Keamanan

- File `config.php` berisi data akses database dan **tidak disertakan** di repositori ini.


## Anggota Kelompok

Vira Chairunnisa Y. Mahmud	532424049
Fahriansyah Sulistiyo Akasse	532424055
Nurhaliza Dalope	532424059
Andra Grinaldi Musa	532424066


## Demo

Website: [rankbase.site.je]
