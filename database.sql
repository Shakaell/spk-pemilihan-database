-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: sql307.infinityfree.com
-- Waktu pembuatan: 14 Des 2026 pada 06.26
-- Versi server: 11.8.10-MariaDB
-- Versi PHP: 8.4.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Basis data: `if0_43687322_spk`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `alternatif`
--

CREATE TABLE `alternatif` (
  `id` int(11) NOT NULL,
  `kode` varchar(10) NOT NULL,
  `nama` varchar(80) NOT NULL,
  `jenis` varchar(40) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `alternatif`
--

INSERT INTO `alternatif` (`id`, `kode`, `nama`, `jenis`) VALUES
(1, 'A1', 'MySQL', 'RDBMS'),
(2, 'A2', 'PostgreSQL', 'ORDBMS'),
(3, 'A3', 'SQLite', 'Embedded RDBMS'),
(4, 'A4', 'MariaDB', 'RDBMS'),
(5, 'A5', 'SQL Server Express', 'RDBMS'),
(6, 'A6', 'MongoDB', 'NoSQL');

-- --------------------------------------------------------

--
-- Struktur dari tabel `kriteria`
--

CREATE TABLE `kriteria` (
  `id` int(11) NOT NULL,
  `kode` varchar(10) NOT NULL,
  `nama` varchar(80) NOT NULL,
  `jenis` enum('benefit','cost') NOT NULL,
  `satuan` varchar(30) NOT NULL,
  `bobot` decimal(5,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `kriteria`
--

INSERT INTO `kriteria` (`id`, `kode`, `nama`, `jenis`, `satuan`, `bobot`) VALUES
(1, 'C1', 'Kemudahan Penggunaan', 'benefit', 'skor 1-5', 0.25),
(2, 'C2', 'Kesesuaian Materi', 'benefit', 'skor 1-5', 0.25),
(3, 'C3', 'Dokumentasi dan Komunitas', 'benefit', 'skor 1-5', 0.15),
(4, 'C4', 'Fitur Pembelajaran', 'benefit', 'skor 1-5', 0.20),
(5, 'C5', 'Penggunaan RAM', 'cost', 'MB', 0.10),
(6, 'C6', 'Waktu Instalasi', 'cost', 'menit', 0.05);

-- --------------------------------------------------------

--
-- Struktur dari tabel `nilai`
--

CREATE TABLE `nilai` (
  `alternatif_id` int(11) NOT NULL,
  `kriteria_id` int(11) NOT NULL,
  `nilai` decimal(10,4) NOT NULL DEFAULT 0.0000
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `nilai`
--

INSERT INTO `nilai` (`alternatif_id`, `kriteria_id`, `nilai`) VALUES
(1, 1, 3.2564),
(1, 2, 3.8718),
(1, 3, 4.0641),
(1, 4, 3.8974),
(1, 5, 287.5000),
(1, 6, 12.4359),
(2, 1, 3.1795),
(2, 2, 3.6795),
(2, 3, 3.8462),
(2, 4, 3.7564),
(2, 5, 290.3846),
(2, 6, 14.3718),
(3, 1, 3.2692),
(3, 2, 3.5641),
(3, 3, 3.9231),
(3, 4, 3.7308),
(3, 5, 283.0128),
(3, 6, 12.4103),
(4, 1, 3.4103),
(4, 2, 3.6026),
(4, 3, 3.8077),
(4, 4, 3.7179),
(4, 5, 308.3333),
(4, 6, 13.0000),
(5, 1, 3.3077),
(5, 2, 3.6410),
(5, 3, 3.8974),
(5, 4, 3.6410),
(5, 5, 316.6667),
(5, 6, 13.3974),
(6, 1, 3.1667),
(6, 2, 3.4231),
(6, 3, 3.9231),
(6, 4, 3.5256),
(6, 5, 298.7179),
(6, 6, 14.2821);

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(40) NOT NULL,
  `nama` varchar(80) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `dibuat` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `username`, `nama`, `password_hash`, `dibuat`) VALUES
(1, 'admin', 'Administrator', '$2y$12$gVVqHCLHDIGYgkX1N5.k8OaaydUDDCKmUYT73Mg1ESy0pFlE3ycpK', '2026-12-14 11:06:04');

--
-- Indeks untuk tabel yang dibuang
--

--
-- Indeks untuk tabel `alternatif`
--
ALTER TABLE `alternatif`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode` (`kode`);

--
-- Indeks untuk tabel `kriteria`
--
ALTER TABLE `kriteria`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode` (`kode`);

--
-- Indeks untuk tabel `nilai`
--
ALTER TABLE `nilai`
  ADD PRIMARY KEY (`alternatif_id`,`kriteria_id`),
  ADD KEY `kriteria_id` (`kriteria_id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `alternatif`
--
ALTER TABLE `alternatif`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `kriteria`
--
ALTER TABLE `kriteria`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `nilai`
--
ALTER TABLE `nilai`
  ADD CONSTRAINT `nilai_ibfk_1` FOREIGN KEY (`alternatif_id`) REFERENCES `alternatif` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `nilai_ibfk_2` FOREIGN KEY (`kriteria_id`) REFERENCES `kriteria` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
