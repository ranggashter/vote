-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 03, 2026 at 07:41 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `evoting_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`) VALUES
(1, 'admin', '$2y$10$X1v/HPTxvdCiPBohpj8OTeIL0OeVDneb5cPZHz5urY.s92WAXaYfe');

-- --------------------------------------------------------

--
-- Table structure for table `candidates`
--

CREATE TABLE `candidates` (
  `id` int(11) NOT NULL,
  `nomor_urut` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `nama_wakil_ketua` varchar(100) DEFAULT NULL,
  `kelas` varchar(30) NOT NULL,
  `kelas_wakil_ketua` varchar(30) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `visi` text NOT NULL,
  `misi` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `candidates`
--

INSERT INTO `candidates` (`id`, `nomor_urut`, `nama`, `nama_wakil_ketua`, `kelas`, `kelas_wakil_ketua`, `foto`, `visi`, `misi`) VALUES
(1, 1, 'Ahmad Fauzan', NULL, 'XII RPL 1', NULL, NULL, 'Menjadikan organisasi yang aktif, kreatif, dan berprestasi.', 'Mengadakan pelatihan rutin; memperbanyak kegiatan ekstrakurikuler; membuka ruang aspirasi siswa.'),
(2, 2, 'Budi Santoso', NULL, 'XII RPL 2', NULL, NULL, 'Mewujudkan organisasi yang transparan dan demokratis.', 'Membuat laporan keuangan terbuka; mengadakan forum diskusi bulanan; memperkuat solidaritas antar kelas.'),
(3, 3, 'Citra Lestari', NULL, 'XII TKJ 1', NULL, NULL, 'Membangun organisasi yang inklusif dan berdaya saing.', 'Mengadakan lomba antar jurusan; membuat program mentoring; mempererat kerja sama dengan alumni.'),
(4, 4, 'anajya', NULL, 'XII RPL 1', NULL, NULL, 'kontol', 'prjoh');

-- --------------------------------------------------------

--
-- Table structure for table `candidate_photos`
--

CREATE TABLE `candidate_photos` (
  `id` int(11) NOT NULL,
  `candidate_id` int(11) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `candidate_photos`
--

INSERT INTO `candidate_photos` (`id`, `candidate_id`, `file_name`, `created_at`) VALUES
(1, 4, 'kandidat_1796259897_37b1c934.png', '2026-12-03 03:01:09'),
(4, 2, 'kandidat_1f19602b5a2c4b872e9049818cf7c6e0.png', '2026-12-03 03:18:55'),
(6, 2, 'kandidat_232a3bc287c1da52e01541d0eeddcc5d.jpg', '2026-12-03 03:19:19'),
(7, 2, 'kandidat_fe9bf8be58a14c19a703a4084e3e34f0.jpg', '2026-12-03 03:30:46'),
(8, 2, 'kandidat_2e3fd8d5bf88031b042defea6c2a4c1a.jpg', '2026-12-03 03:30:46'),
(9, 2, 'kandidat_223f2008974c0a1f869604bec5908c32.jpg', '2026-12-03 03:30:46'),
(10, 2, 'kandidat_32b23ed9b9548ac0b985a5d14c470872.jpg', '2026-12-03 03:30:46'),
(11, 2, 'kandidat_c8fe5c6bcc1d143722d7891f803f112a.jpg', '2026-12-03 03:30:46'),
(12, 1, 'kandidat_b9e590eb238ca11736a2715637a5790d.png', '2026-12-03 04:14:57');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `status_pemilihan` enum('dibuka','ditutup') NOT NULL DEFAULT 'dibuka'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `status_pemilihan`) VALUES
(1, 'dibuka');

-- --------------------------------------------------------

--
-- Table structure for table `voters`
--

CREATE TABLE `voters` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `kelas` varchar(30) NOT NULL,
  `token` varchar(50) NOT NULL,
  `rfid_uid` varchar(100) DEFAULT NULL,
  `status_memilih` tinyint(4) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `voters`
--

INSERT INTO `voters` (`id`, `nama`, `kelas`, `token`, `rfid_uid`, `status_memilih`) VALUES
(10, 'pemilih', 'xii rpl 1', 'EV522D', NULL, 1),
(11, 'sudah milih', 'xii rpl 1', 'EV664P', NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `votes`
--

CREATE TABLE `votes` (
  `id` int(11) NOT NULL,
  `voter_id` int(11) NOT NULL,
  `candidate_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `votes`
--

INSERT INTO `votes` (`id`, `voter_id`, `candidate_id`, `created_at`) VALUES
(6, 10, 1, '2026-12-03 13:37:21');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `candidates`
--
ALTER TABLE `candidates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nomor_urut` (`nomor_urut`);

--
-- Indexes for table `candidate_photos`
--
ALTER TABLE `candidate_photos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_candidate_photos_candidate_id` (`candidate_id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `voters`
--
ALTER TABLE `voters`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`),
  ADD UNIQUE KEY `rfid_uid` (`rfid_uid`);

--
-- Indexes for table `votes`
--
ALTER TABLE `votes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `voter_id` (`voter_id`),
  ADD KEY `fk_votes_candidate` (`candidate_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `candidates`
--
ALTER TABLE `candidates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `candidate_photos`
--
ALTER TABLE `candidate_photos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `voters`
--
ALTER TABLE `voters`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `votes`
--
ALTER TABLE `votes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `candidate_photos`
--
ALTER TABLE `candidate_photos`
  ADD CONSTRAINT `fk_candidate_photos_candidate` FOREIGN KEY (`candidate_id`) REFERENCES `candidates` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `votes`
--
ALTER TABLE `votes`
  ADD CONSTRAINT `fk_votes_candidate` FOREIGN KEY (`candidate_id`) REFERENCES `candidates` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_votes_voter` FOREIGN KEY (`voter_id`) REFERENCES `voters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
