-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 07, 2026 at 07:20 AM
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
-- Database: `db_peminjaman_barang`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ajukan_peminjaman` (IN `p_id_user` INT, IN `p_id_barang` INT, IN `p_jumlah` INT, IN `p_tgl_pinjam` DATE, IN `p_tgl_kembali` DATE)   BEGIN
    DECLARE v_aktif INT DEFAULT 0;

    SELECT COUNT(*)
    INTO v_aktif
    FROM peminjaman
    WHERE id_user = p_id_user
      AND status IN ('menunggu', 'disetujui');

    IF v_aktif >= 3 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
        'Gagal! Maksimal 3 peminjaman aktif.';
    ELSE
        INSERT INTO peminjaman (
            id_user,
            id_barang,
            jumlah,
            tgl_pinjam,
            tgl_kembali,
            status
        ) VALUES (
            p_id_user,
            p_id_barang,
            p_jumlah,
            p_tgl_pinjam,
            p_tgl_kembali,
            'menunggu'
        );

        SELECT 'Peminjaman berhasil diajukan' AS pesan;
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_proses_pengembalian` (IN `p_id_peminjaman` INT, IN `p_tgl_dikembalikan` DATE)   BEGIN
    DECLARE v_status VARCHAR(20);
    DECLARE v_tgl_rencana DATE;
    DECLARE v_jumlah INT;
    DECLARE v_terlambat INT DEFAULT 0;
    DECLARE v_denda DECIMAL(12,2) DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT status, tgl_kembali, jumlah
    INTO v_status, v_tgl_rencana, v_jumlah
    FROM peminjaman
    WHERE id_peminjaman = p_id_peminjaman
    FOR UPDATE;

    IF v_status <> 'disetujui' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
        'Peminjaman belum disetujui atau sudah dikembalikan.';
    END IF;

    SET v_terlambat = GREATEST(
        DATEDIFF(p_tgl_dikembalikan, v_tgl_rencana),
        0
    );

    SET v_denda = fn_hitung_denda(
        v_tgl_rencana,
        p_tgl_dikembalikan,
        v_jumlah
    );

    INSERT INTO pengembalian (
        id_peminjaman,
        tgl_dikembalikan,
        terlambat,
        denda
    ) VALUES (
        p_id_peminjaman,
        p_tgl_dikembalikan,
        v_terlambat,
        v_denda
    );

    COMMIT;

    SELECT
        v_terlambat AS hari_terlambat,
        v_denda AS total_denda,
        'Pengembalian berhasil diproses' AS pesan;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_setujui_peminjaman` (IN `p_id_peminjaman` INT, IN `p_id_petugas` INT)   BEGIN
    DECLARE v_status VARCHAR(20);
    DECLARE v_id_barang INT;
    DECLARE v_jumlah INT;
    DECLARE v_stok INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT status, id_barang, jumlah
    INTO v_status, v_id_barang, v_jumlah
    FROM peminjaman
    WHERE id_peminjaman = p_id_peminjaman
    FOR UPDATE;

    IF v_status <> 'menunggu' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
        'Peminjaman tidak berstatus menunggu.';
    END IF;

    SELECT stok
    INTO v_stok
    FROM barang
    WHERE id_barang = v_id_barang
    FOR UPDATE;

    IF v_stok < v_jumlah THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
        'Stok barang tidak mencukupi.';
    END IF;

    UPDATE barang
    SET stok = stok - v_jumlah
    WHERE id_barang = v_id_barang;

    UPDATE peminjaman
    SET status = 'disetujui'
    WHERE id_peminjaman = p_id_peminjaman;

    COMMIT;

    SELECT 'Peminjaman berhasil disetujui' AS pesan;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_tolak_peminjaman` (IN `p_id_peminjaman` INT)   BEGIN
    UPDATE peminjaman
    SET status = 'ditolak'
    WHERE id_peminjaman = p_id_peminjaman
      AND status = 'menunggu';

    IF ROW_COUNT() = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
        'Peminjaman tidak ditemukan atau bukan menunggu.';
    END IF;

    SELECT 'Peminjaman berhasil ditolak' AS pesan;
END$$

--
-- Functions
--
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_hitung_denda` (`p_rencana` DATE, `p_kembali` DATE, `p_jumlah` INT) RETURNS DECIMAL(12,2) DETERMINISTIC BEGIN
    DECLARE v_terlambat INT DEFAULT 0;

    SET v_terlambat = GREATEST(
        DATEDIFF(p_kembali, p_rencana),
        0
    );

    RETURN v_terlambat * p_jumlah * 2000;
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_pinjam_aktif` (`p_id_user` INT) RETURNS INT(11) READS SQL DATA BEGIN
    DECLARE v_total INT DEFAULT 0;

    SELECT COUNT(*)
    INTO v_total
    FROM peminjaman
    WHERE id_user = p_id_user
      AND status IN ('menunggu', 'disetujui');

    RETURN v_total;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `barang`
--

CREATE TABLE `barang` (
  `id_barang` int(11) NOT NULL,
  `id_kategori` int(11) NOT NULL,
  `kode_barang` varchar(30) NOT NULL,
  `nama_barang` varchar(100) NOT NULL,
  `stok` int(11) NOT NULL DEFAULT 0,
  `kondisi` enum('Baik','Rusak','Perbaikan') DEFAULT 'Baik',
  `barcode` varchar(100) DEFAULT NULL
) ;

--
-- Dumping data for table `barang`
--

INSERT INTO `barang` (`id_barang`, `id_kategori`, `kode_barang`, `nama_barang`, `stok`, `kondisi`, `barcode`) VALUES
(1, 1, 'BRG-001', 'Laptop Praktik', 10, 'Baik', NULL),
(2, 1, 'BRG-002', 'Mouse USB', 15, 'Baik', NULL),
(3, 2, 'BRG-003', 'Router', 5, 'Baik', NULL),
(4, 2, 'BRG-004', 'Switch 8 Port', 6, 'Baik', NULL),
(5, 3, 'BRG-005', 'Crimping Tool', 6, 'Baik', NULL),
(6, 3, 'BRG-006', 'Multimeter Digital', 7, 'Baik', NULL),
(7, 4, 'BRG-007', 'LCD Proyektor', 4, 'Baik', NULL),
(8, 4, 'BRG-008', 'Layar Proyektor', 3, 'Baik', NULL),
(9, 1, 'BRG-009', 'Keyboard USB', 8, 'Baik', 'BC-BRG-009'),
(10, 2, '8995757000873', 'PC', 12, 'Baik', 'BC-BRG-0010'),
(11, 5, '8991389241585', 'kursi', 15, 'Baik', 'BC-8991389241585');

--
-- Triggers `barang`
--
DELIMITER $$
CREATE TRIGGER `trg_alat_bu_cek_stok` BEFORE UPDATE ON `barang` FOR EACH ROW BEGIN
    IF NEW.stok < 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Stok alat tidak boleh negatif';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_barang_bi_barcode` BEFORE INSERT ON `barang` FOR EACH ROW BEGIN
    IF NEW.barcode IS NULL OR NEW.barcode = '' THEN
        SET NEW.barcode = CONCAT('BC-', NEW.kode_barang);
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `id_kategori` int(11) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`) VALUES
(5, 'elektronik'),
(3, 'Elektronika'),
(2, 'Jaringan'),
(1, 'Komputer'),
(4, 'Presentasi');

-- --------------------------------------------------------

--
-- Table structure for table `log_aktivitas`
--

CREATE TABLE `log_aktivitas` (
  `id_log` int(11) NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `aktivitas` varchar(255) NOT NULL,
  `waktu` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `log_aktivitas`
--

INSERT INTO `log_aktivitas` (`id_log`, `id_user`, `aktivitas`, `waktu`) VALUES
(1, 4, 'Mengajukan peminjaman barang ID 3', '2026-12-07 02:36:28'),
(2, 4, 'Status peminjaman ID 1 berubah dari menunggu menjadi disetujui', '2026-12-07 02:36:47'),
(3, 4, 'Status peminjaman ID 1 berubah dari disetujui menjadi dikembalikan', '2026-12-07 02:37:05'),
(4, 3, 'Mengajukan peminjaman barang ID 8', '2026-12-07 02:37:32'),
(5, 3, 'Status peminjaman ID 2 berubah dari menunggu menjadi ditolak', '2026-12-07 02:37:54'),
(6, 4, 'Mengajukan peminjaman barang ID 3', '2026-12-07 02:46:28'),
(7, 3, 'Mengajukan peminjaman barang ID 5', '2026-12-07 02:55:30'),
(8, 3, 'Mengajukan peminjaman barang ID 6', '2026-12-07 02:55:38'),
(9, 3, 'Mengajukan peminjaman barang ID 7', '2026-12-07 02:55:44'),
(10, 1, 'Mengajukan peminjaman barang ID 9', '2026-12-07 04:21:19'),
(11, 1, 'Menambahkan barang baru: PC', '2026-12-07 04:25:38'),
(12, 1, 'Menambahkan pengguna baru: admin2', '2026-12-07 04:28:21'),
(13, 1, 'Mengubah data pengguna: admin', '2026-12-07 04:28:31'),
(14, 1, 'Menambahkan barang baru: kursi', '2026-12-07 04:45:16'),
(15, 1, 'Memperbarui data barang: PC', '2026-12-07 04:53:49'),
(16, 1, 'Status peminjaman ID 7 berubah dari menunggu menjadi disetujui', '2026-12-07 05:47:36'),
(17, 1, 'Menyetujui peminjaman barang: Keyboard USB', '2026-12-07 05:47:36'),
(18, 3, 'Status peminjaman ID 6 berubah dari menunggu menjadi disetujui', '2026-12-07 06:17:11'),
(19, 1, 'Menyetujui peminjaman barang: LCD Proyektor', '2026-12-07 06:17:11');

-- --------------------------------------------------------

--
-- Table structure for table `peminjaman`
--

CREATE TABLE `peminjaman` (
  `id_peminjaman` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_barang` int(11) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `tgl_pinjam` date NOT NULL,
  `tgl_kembali` date NOT NULL,
  `status` enum('menunggu','disetujui','ditolak','dikembalikan') DEFAULT 'menunggu'
) ;

--
-- Dumping data for table `peminjaman`
--

INSERT INTO `peminjaman` (`id_peminjaman`, `id_user`, `id_barang`, `jumlah`, `tgl_pinjam`, `tgl_kembali`, `status`) VALUES
(1, 4, 3, 2, '2026-12-07', '2026-12-09', 'dikembalikan'),
(2, 3, 8, 5, '2026-12-07', '2026-12-09', 'ditolak'),
(3, 4, 3, 2, '2026-12-07', '2026-12-09', 'menunggu'),
(4, 3, 5, 1, '2026-12-07', '2026-12-09', 'menunggu'),
(5, 3, 6, 1, '2026-12-07', '2026-12-09', 'menunggu'),
(6, 3, 7, 1, '2026-12-07', '2026-12-09', 'disetujui'),
(7, 1, 9, 2, '2026-11-11', '2026-11-13', 'disetujui');

--
-- Triggers `peminjaman`
--
DELIMITER $$
CREATE TRIGGER `trg_peminjaman_ai_log` AFTER INSERT ON `peminjaman` FOR EACH ROW BEGIN
    INSERT INTO log_aktivitas (
        id_user,
        aktivitas
    ) VALUES (
        NEW.id_user,
        CONCAT(
            'Mengajukan peminjaman barang ID ',
            NEW.id_barang
        )
    );
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_peminjaman_au_log` AFTER UPDATE ON `peminjaman` FOR EACH ROW BEGIN
    IF OLD.status <> NEW.status THEN
        INSERT INTO log_aktivitas (
            id_user,
            aktivitas
        ) VALUES (
            NEW.id_user,
            CONCAT(
                'Status peminjaman ID ',
                NEW.id_peminjaman,
                ' berubah dari ',
                OLD.status,
                ' menjadi ',
                NEW.status
            )
        );
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `pengembalian`
--

CREATE TABLE `pengembalian` (
  `id_pengembalian` int(11) NOT NULL,
  `id_peminjaman` int(11) NOT NULL,
  `tgl_dikembalikan` date NOT NULL,
  `terlambat` int(11) NOT NULL DEFAULT 0,
  `denda` decimal(12,2) NOT NULL DEFAULT 0.00
) ;

--
-- Dumping data for table `pengembalian`
--

INSERT INTO `pengembalian` (`id_pengembalian`, `id_peminjaman`, `tgl_dikembalikan`, `terlambat`, `denda`) VALUES
(1, 1, '2026-12-13', 4, 16000.00);

--
-- Triggers `pengembalian`
--
DELIMITER $$
CREATE TRIGGER `trg_pengembalian_ai` AFTER INSERT ON `pengembalian` FOR EACH ROW BEGIN
    DECLARE v_id_barang INT;
    DECLARE v_jumlah INT;

    SELECT id_barang, jumlah
    INTO v_id_barang, v_jumlah
    FROM peminjaman
    WHERE id_peminjaman = NEW.id_peminjaman;

    UPDATE barang
    SET stok = stok + v_jumlah
    WHERE id_barang = v_id_barang;

    UPDATE peminjaman
    SET status = 'dikembalikan'
    WHERE id_peminjaman = NEW.id_peminjaman;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','petugas','siswa') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `nama`, `username`, `password`, `role`) VALUES
(1, 'Administrator', 'admin', '$2y$10$aKWjRtqtF0Nz3.w7a601n.lr.LnNTqhdToJMrFSL2b5n2xtQtywEK', 'admin'),
(2, 'Petugas Sekolah', 'petugas1', '2dad904f71aa0dcf6ea1addaa084a5865ffe448e4d3f900668e1cc7e7b6153d7', 'petugas'),
(3, 'Siswa Pertama', 'siswa1', 'ca82d8a67832679fdc39c9156f087e31236b833ee7371eb3d6e081aeb90016c9', 'siswa'),
(4, 'Siswa Kedua', 'siswa2', '5d0352e4b6dd08af2e2700cb927e439d2a23a7d06666699f5fc2c70f4eca4b47', 'siswa'),
(6, 'Reva', 'admin2', '$2y$10$KCplkkkjaUXXPBM11tgGuudB6JHJzgsj37wvCpFEDPam41blp1jhi', 'admin');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_inventaris_barang`
-- (See below for the actual view)
--
CREATE TABLE `v_inventaris_barang` (
`id_barang` int(11)
,`kode_barang` varchar(30)
,`barcode` varchar(100)
,`nama_barang` varchar(100)
,`nama_kategori` varchar(100)
,`stok` int(11)
,`sedang_dipinjam` decimal(32,0)
,`total_aset` decimal(33,0)
);

-- --------------------------------------------------------

--
-- Structure for view `v_inventaris_barang`
--
DROP TABLE IF EXISTS `v_inventaris_barang`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_inventaris_barang`  AS SELECT `b`.`id_barang` AS `id_barang`, `b`.`kode_barang` AS `kode_barang`, `b`.`barcode` AS `barcode`, `b`.`nama_barang` AS `nama_barang`, `k`.`nama_kategori` AS `nama_kategori`, `b`.`stok` AS `stok`, coalesce(sum(case when `p`.`status` = 'disetujui' then `p`.`jumlah` else 0 end),0) AS `sedang_dipinjam`, `b`.`stok`+ coalesce(sum(case when `p`.`status` = 'disetujui' then `p`.`jumlah` else 0 end),0) AS `total_aset` FROM ((`barang` `b` join `kategori` `k` on(`b`.`id_kategori` = `k`.`id_kategori`)) left join `peminjaman` `p` on(`b`.`id_barang` = `p`.`id_barang`)) GROUP BY `b`.`id_barang`, `b`.`kode_barang`, `b`.`barcode`, `b`.`nama_barang`, `k`.`nama_kategori`, `b`.`stok` ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `barang`
--
ALTER TABLE `barang`
  ADD PRIMARY KEY (`id_barang`),
  ADD UNIQUE KEY `kode_barang` (`kode_barang`),
  ADD KEY `fk_barang_kategori` (`id_kategori`),
  ADD KEY `idx_barang_nama` (`nama_barang`);

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id_kategori`),
  ADD UNIQUE KEY `nama_kategori` (`nama_kategori`);

--
-- Indexes for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `fk_log_user` (`id_user`),
  ADD KEY `idx_log_waktu` (`waktu`);

--
-- Indexes for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`id_peminjaman`),
  ADD KEY `fk_peminjaman_user` (`id_user`),
  ADD KEY `fk_peminjaman_barang` (`id_barang`),
  ADD KEY `idx_peminjaman_status` (`status`);

--
-- Indexes for table `pengembalian`
--
ALTER TABLE `pengembalian`
  ADD PRIMARY KEY (`id_pengembalian`),
  ADD UNIQUE KEY `id_peminjaman` (`id_peminjaman`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `barang`
--
ALTER TABLE `barang`
  MODIFY `id_barang` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id_kategori` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  MODIFY `id_log` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `peminjaman`
--
ALTER TABLE `peminjaman`
  MODIFY `id_peminjaman` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pengembalian`
--
ALTER TABLE `pengembalian`
  MODIFY `id_pengembalian` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `barang`
--
ALTER TABLE `barang`
  ADD CONSTRAINT `fk_barang_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`) ON UPDATE CASCADE;

--
-- Constraints for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD CONSTRAINT `fk_log_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD CONSTRAINT `fk_peminjaman_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_peminjaman_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE;

--
-- Constraints for table `pengembalian`
--
ALTER TABLE `pengembalian`
  ADD CONSTRAINT `fk_pengembalian_peminjaman` FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman` (`id_peminjaman`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
