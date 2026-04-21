-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Apr 21, 2026 at 02:15 PM
-- Server version: 8.0.30
-- PHP Version: 8.2.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_bondowoso`
--

-- --------------------------------------------------------

--
-- Table structure for table `kecamatan`
--

CREATE TABLE `kecamatan` (
  `id` int NOT NULL,
  `nama_kecamatan` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `kecamatan`
--

INSERT INTO `kecamatan` (`id`, `nama_kecamatan`) VALUES
(1, 'MAESAN'),
(2, 'TAMANAN'),
(3, 'TLOGOSARI'),
(4, 'SUKOSARI'),
(5, 'PUJER'),
(6, 'GRUJUGAN'),
(7, 'CURAHDAMI'),
(8, 'TENGGARANG'),
(9, 'WONOSARI'),
(10, 'TAPEN'),
(11, 'BONDOWOSO'),
(12, 'WRINGIN'),
(13, 'TEGALAMPEL'),
(14, 'KLABANG'),
(15, 'CERMEE'),
(16, 'PRAJEKAN'),
(17, 'PAKEM'),
(18, 'SUMBERWRINGIN'),
(19, 'SEMPOL'),
(20, 'BINAKAL'),
(21, 'TAMAN KROCOK'),
(22, 'JAMBESARI DARUS SHOLAH'),
(23, 'BOTOLINGGO');

-- --------------------------------------------------------

--
-- Table structure for table `kelurahan`
--

CREATE TABLE `kelurahan` (
  `id` int NOT NULL,
  `kecamatan_id` int DEFAULT NULL,
  `nama_kelurahan` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `kelurahan`
--

INSERT INTO `kelurahan` (`id`, `kecamatan_id`, `nama_kelurahan`) VALUES
(1, 1, 'SUCOLOR'),
(2, 1, 'PUJER BARU'),
(3, 1, 'TANAHWULAN'),
(4, 1, 'MAESAN'),
(5, 1, 'GAMBANGAN'),
(6, 1, 'SUGER LOR'),
(7, 1, 'SUMBER PAKEM'),
(8, 1, 'SUMBERSARI'),
(9, 1, 'SUMBER ANYAR'),
(10, 1, 'PENANGGUNGAN'),
(11, 1, 'PAKUNIRAN'),
(12, 1, 'GUNUNG SARI'),
(13, 2, 'SUKOSARI'),
(14, 2, 'KARANG MELOK'),
(15, 2, 'MENGEN'),
(16, 2, 'KEMIRIAN'),
(17, 2, 'TAMANAN'),
(18, 2, 'WONOSUKO'),
(19, 2, 'KALIANYAR'),
(20, 2, 'SUMBER KEMUNING'),
(21, 2, 'SUMBER ANOM'),
(22, 3, 'KEMBANG'),
(23, 3, 'GUNOSARI'),
(24, 3, 'TROTOSARI'),
(25, 3, 'JEBUNG KIDUL'),
(26, 3, 'SULEK'),
(27, 3, 'TLOGOSARI'),
(28, 3, 'PAKISAN'),
(29, 3, 'PATEMON'),
(30, 3, 'JEBUNG LOR'),
(31, 3, 'BRAMBANG DARUS SALAM'),
(32, 4, 'SUKOSARI LOR'),
(33, 4, 'NOGOSARI'),
(34, 4, 'PECALONGAN'),
(35, 4, 'KERANG'),
(36, 5, 'ALASSUMUR'),
(37, 5, 'KEJAYAN'),
(38, 5, 'MANGLI'),
(39, 5, 'MASKUNING KULON'),
(40, 5, 'MASKUNING WETAN'),
(41, 5, 'MENGOK'),
(42, 5, 'PADASAN'),
(43, 5, 'RANDUCANGKRING'),
(44, 5, 'SUKOKERTO'),
(45, 5, 'SUKOWONO'),
(46, 5, 'SUKODONO'),
(47, 5, 'ALASSUMUR'),
(48, 5, 'KEJAYAN'),
(49, 5, 'MANGLI'),
(50, 5, 'MASKUNING KULON'),
(51, 5, 'MASKUNING WETAN'),
(52, 5, 'MENGOK'),
(53, 5, 'PADASAN'),
(54, 5, 'RANDUCANGKRING'),
(55, 5, 'SUKOKERTO'),
(56, 5, 'SUKOWONO'),
(57, 5, 'SUKODONO'),
(58, 6, 'TEGAL MIJIN'),
(59, 6, 'PEKAUMAN'),
(60, 6, 'SUMBER PANDAN'),
(61, 6, 'WANISODO'),
(62, 6, 'KABUARAN'),
(63, 6, 'WONOSARI'),
(64, 6, 'DADAPAN'),
(65, 6, 'DAWUHAN'),
(66, 6, 'TAMAN'),
(67, 6, 'KEJAWAN'),
(68, 6, 'GRUJUGAN KIDUL'),
(69, 7, 'CURAHDAMI'),
(70, 7, 'JETIS'),
(71, 7, 'PAKUWESI'),
(72, 7, 'KUPANG'),
(73, 7, 'PETUNG'),
(74, 7, 'PENAMBANGAN'),
(75, 7, 'CURAHPOH'),
(76, 7, 'PONCOGATI'),
(77, 7, 'SUMBER SUKO'),
(78, 7, 'SELOLEMBU'),
(79, 7, 'LOCARE'),
(80, 7, 'SUMBER SALAK'),
(81, 8, 'TENGGARANG'),
(82, 8, 'KESEMEK'),
(83, 8, 'LOJAJAR'),
(84, 8, 'PEKALANGAN'),
(85, 8, 'KAJAR'),
(86, 8, 'SUMBER SALAM'),
(87, 8, 'KONCER KIDUL'),
(88, 8, 'BATAAN'),
(89, 8, 'GEBANG'),
(90, 8, 'DAWUHAN'),
(91, 8, 'TANGSIL KULON'),
(92, 8, 'KONCER DARUL AMAN'),
(93, 9, 'LOMBOK KULON'),
(94, 9, 'LOMBOK WETAN'),
(95, 9, 'TUMPENG'),
(96, 9, 'JUMPONG'),
(97, 9, 'TANGSIL WETAN'),
(98, 9, 'PASAREJO'),
(99, 9, 'BENDOARUM'),
(100, 9, 'KAPURAN'),
(101, 9, 'SUMBERKALONG'),
(102, 9, 'TRAKTAKAN'),
(103, 9, 'WONOSARI'),
(104, 9, 'PELALANGAN'),
(105, 10, 'WONOKUSUMO'),
(106, 10, 'MANGLI WETAN'),
(107, 10, 'TAAL'),
(108, 10, 'MRAWAN'),
(109, 10, 'GUNUNG ANYAR'),
(110, 10, 'JURANG SAPI'),
(111, 10, 'CINDOGO'),
(112, 10, 'KALITAPEN'),
(113, 10, 'TAPEN'),
(114, 11, 'NANGKAAN'),
(115, 11, 'TAMANSARI'),
(116, 11, 'KADEMANGAN'),
(117, 11, 'DABASAH'),
(118, 11, 'BADEAN'),
(119, 11, 'KOTAKULON'),
(120, 11, 'BLINDUNGAN'),
(121, 11, 'PANCORAN'),
(122, 11, 'SUKOWIRYO'),
(123, 11, 'KEMBANG'),
(124, 11, 'PEJATEN'),
(125, 12, 'AMBULU'),
(126, 12, 'BUKOR'),
(127, 12, 'SUMBERMALANG'),
(128, 12, 'JAMBEWUNGU'),
(129, 12, 'GUBRIH'),
(130, 12, 'AMPELAN'),
(131, 12, 'JATITAMBAN'),
(132, 12, 'BANYUWULU'),
(133, 12, 'JATI SARI'),
(134, 12, 'GLINGSERAN'),
(135, 12, 'BANYUPUTIH'),
(136, 12, 'WRINGIN'),
(137, 12, 'SUMBER CANTING'),
(138, 13, 'SEKARPUTIH'),
(139, 13, 'KLABANG'),
(140, 13, 'MANDIRO'),
(141, 13, 'TANGGULANGIN'),
(142, 13, 'KARANGANYAR'),
(143, 13, 'TEGALAMPEL'),
(144, 13, 'KLABANG AGUNG'),
(145, 13, 'PURNAMA'),
(146, 14, 'KARANG ANYAR'),
(147, 14, 'BLIMBING'),
(148, 14, 'KARANG SENGON'),
(149, 14, 'WONOKERTO'),
(150, 14, 'KLABANG'),
(151, 14, 'KLAMPOKAN'),
(152, 14, 'SUMBER SUKO'),
(153, 14, 'BESUK'),
(154, 14, 'PANDAK'),
(155, 14, 'LEPRAK'),
(156, 14, 'WONOBOYO'),
(157, 15, 'SOLOR'),
(158, 15, 'KLADI'),
(159, 15, 'BERCAK'),
(160, 15, 'SULING WETAN'),
(161, 15, 'SULING KULON'),
(162, 15, 'CERMEE'),
(163, 15, 'RAMBAN WETAN'),
(164, 15, 'GRUJUGAN'),
(165, 15, 'RAMBAN KULON'),
(166, 15, 'BAJURAN'),
(167, 15, 'JIREK MAS'),
(168, 15, 'BATU SALANG'),
(169, 15, 'BATU AMPAR'),
(170, 15, 'PALALANGAN'),
(171, 15, 'BERCAK ASRI'),
(172, 16, 'BANDILAN'),
(173, 16, 'SEMPOL'),
(174, 16, 'TARUM'),
(175, 16, 'PRAJEKAN LOR'),
(176, 16, 'PRAJEKAN KIDUL'),
(177, 16, 'CANGKRING'),
(178, 16, 'WALIDONO'),
(179, 17, 'ANDUNGSARI'),
(180, 17, 'ARDISAENG'),
(181, 17, 'KUPANG'),
(182, 17, 'GADINGSARI'),
(183, 17, 'PAKEM'),
(184, 17, 'SUMBERDUMPYONG'),
(185, 17, 'PATEMON'),
(186, 17, 'PETUNG'),
(187, 18, 'REJO AGUNG'),
(188, 18, 'SUMBERWRINGIN'),
(189, 18, 'TEGAL JATI'),
(190, 18, 'SUKOREJO'),
(191, 18, 'SUKO SARI'),
(192, 18, 'SUMBER GADING'),
(193, 19, 'SEMPOL'),
(194, 19, 'KALISAT'),
(195, 19, 'JAMPIT'),
(196, 19, 'KALI GEDANG'),
(197, 19, 'SUMBER REJO'),
(198, 19, 'KALIANYAR'),
(199, 20, 'GADINGSARI'),
(200, 20, 'SUMBER WARU'),
(201, 20, 'KEMBANGAN'),
(202, 20, 'BARATAN'),
(203, 20, 'BINAKAL'),
(204, 20, 'JERUKSOKSOK'),
(205, 20, 'SUMBERTENGAH'),
(206, 20, 'BENDELAN'),
(207, 21, 'TAMAN'),
(208, 21, 'GENTONG'),
(209, 21, 'KEMUNINGAN'),
(210, 21, 'TREBUNGAN'),
(211, 21, 'SUMBER KOKAP'),
(212, 21, 'PAGUAN'),
(213, 21, 'KRETEK'),
(214, 22, 'JAMBESARI'),
(215, 22, 'JAMBE ANOM'),
(216, 22, 'PUCANGANOM'),
(217, 22, 'SUMBERJERUK'),
(218, 22, 'TEGALPASIR'),
(219, 22, 'GRUJUGAN LOR'),
(220, 22, 'PEJAGAN'),
(221, 22, 'PENGARANG'),
(222, 22, 'SUMBER ANYAR'),
(223, 23, 'PENANG'),
(224, 23, 'GAYAM'),
(225, 23, 'KLEKEHAN'),
(226, 23, 'LUMUTAN'),
(227, 23, 'BOTOLINGGO'),
(228, 23, 'LANAS'),
(229, 23, 'SUMBER CANTING'),
(230, 23, 'GAYAM LOR');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `kecamatan`
--
ALTER TABLE `kecamatan`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `kelurahan`
--
ALTER TABLE `kelurahan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `kecamatan_id` (`kecamatan_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `kecamatan`
--
ALTER TABLE `kecamatan`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `kelurahan`
--
ALTER TABLE `kelurahan`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=231;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `kelurahan`
--
ALTER TABLE `kelurahan`
  ADD CONSTRAINT `kelurahan_ibfk_1` FOREIGN KEY (`kecamatan_id`) REFERENCES `kecamatan` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
