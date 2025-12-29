-- Database Schema untuk Sistem Informasi Kepegawaian SMP
-- Jalankan script ini untuk membuat tabel-tabel yang diperlukan

-- Tabel Users (Admin/User)
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL UNIQUE,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(100) UNIQUE,
  `role` enum('Admin','User') DEFAULT 'User',
  `status` enum('Aktif','Tidak Aktif') DEFAULT 'Aktif',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Jabatan
CREATE TABLE IF NOT EXISTS `jabatan` (
  `id_jabatan` int(11) NOT NULL AUTO_INCREMENT,
  `nama_jabatan` varchar(100) NOT NULL,
  `deskripsi` text,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_jabatan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Golongan
CREATE TABLE IF NOT EXISTS `golongan` (
  `id_golongan` int(11) NOT NULL AUTO_INCREMENT,
  `nama_golongan` varchar(50) NOT NULL,
  `deskripsi` text,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_golongan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Pegawai
CREATE TABLE IF NOT EXISTS `pegawai` (
  `id_pegawai` int(11) NOT NULL AUTO_INCREMENT,
  `nip` varchar(20) NOT NULL UNIQUE,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(100) UNIQUE,
  `no_telepon` varchar(15),
  `id_jabatan` int(11),
  `id_golongan` int(11),
  `tanggal_lahir` date,
  `tanggal_masuk` date NOT NULL,
  `alamat` text,
  `foto` varchar(255),
  `status_aktif` enum('Aktif','Tidak Aktif') DEFAULT 'Aktif',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pegawai`),
  FOREIGN KEY (`id_jabatan`) REFERENCES `jabatan`(`id_jabatan`) ON DELETE SET NULL,
  FOREIGN KEY (`id_golongan`) REFERENCES `golongan`(`id_golongan`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Absensi
CREATE TABLE IF NOT EXISTS `absensi` (
  `id_absensi` int(11) NOT NULL AUTO_INCREMENT,
  `id_pegawai` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `jam_masuk` time,
  `jam_keluar` time,
  `status_kehadiran` enum('Hadir','Sakit','Izin','Alpha') NOT NULL,
  `keterangan` text,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_absensi`),
  FOREIGN KEY (`id_pegawai`) REFERENCES `pegawai`(`id_pegawai`) ON DELETE CASCADE,
  UNIQUE KEY `unique_absensi` (`id_pegawai`, `tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Cuti
CREATE TABLE IF NOT EXISTS `cuti` (
  `id_cuti` int(11) NOT NULL AUTO_INCREMENT,
  `id_pegawai` int(11) NOT NULL,
  `jenis_cuti` enum('Cuti Tahunan','Cuti Sakit','Cuti Melahirkan','Cuti Khusus','Cuti Besar') NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  `alasan` text NOT NULL,
  `alamat_cuti` text,
  `status_persetujuan` enum('Menunggu','Disetujui','Ditolak') DEFAULT 'Menunggu',
  `alasan_penolakan` text,
  `tanggal_persetujuan` timestamp NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_cuti`),
  FOREIGN KEY (`id_pegawai`) REFERENCES `pegawai`(`id_pegawai`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Gaji
CREATE TABLE IF NOT EXISTS `gaji` (
  `id_gaji` int(11) NOT NULL AUTO_INCREMENT,
  `id_pegawai` int(11) NOT NULL,
  `tanggal_gaji` date NOT NULL,
  `gaji_pokok` decimal(15,2) NOT NULL DEFAULT 0,
  `tunjangan_jabatan` decimal(15,2) DEFAULT 0,
  `tunjangan_keluarga` decimal(15,2) DEFAULT 0,
  `tunjangan_transport` decimal(15,2) DEFAULT 0,
  `bonus` decimal(15,2) DEFAULT 0,
  `potongan_absensi` decimal(15,2) DEFAULT 0,
  `potongan_cuti` decimal(15,2) DEFAULT 0,
  `potongan_lainnya` decimal(15,2) DEFAULT 0,
  `gaji_bersih` decimal(15,2) NOT NULL,
  `status_pembayaran` enum('Belum Lunas','Lunas') DEFAULT 'Belum Lunas',
  `keterangan` text,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_gaji`),
  FOREIGN KEY (`id_pegawai`) REFERENCES `pegawai`(`id_pegawai`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Log Activities (untuk audit trail)
CREATE TABLE IF NOT EXISTS `log_activities` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11),
  `action` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `ip_address` varchar(45),
  `user_agent` text,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert data default
-- Admin user (password: admin123)
-- Password hash untuk 'admin123'
INSERT INTO `users` (`username`, `password`, `nama_lengkap`, `email`, `role`, `status`) VALUES
('admin', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'Administrator', 'admin@smp.com', 'Admin', 'Aktif');

-- Data jabatan
INSERT INTO `jabatan` (`nama_jabatan`, `deskripsi`) VALUES
('Kepala Sekolah', 'Kepala Sekolah Menengah Pertama'),
('Wakil Kepala Sekolah', 'Wakil Kepala Sekolah'),
('Guru Mata Pelajaran', 'Guru yang mengajar mata pelajaran tertentu'),
('Guru Wali Kelas', 'Guru yang bertugas sebagai wali kelas'),
('Guru BK', 'Guru Bimbingan dan Konseling'),
('Staff Administrasi', 'Staff yang menangani administrasi sekolah'),
('Staff TU', 'Staff Tata Usaha'),
('Petugas Kebersihan', 'Petugas yang bertugas menjaga kebersihan sekolah'),
('Satpam', 'Petugas keamanan sekolah');

-- Data golongan
INSERT INTO `golongan` (`nama_golongan`, `deskripsi`) VALUES
('Golongan I', 'Golongan I (I/a, I/b, I/c, I/d)'),
('Golongan II', 'Golongan II (II/a, II/b, II/c, II/d)'),
('Golongan III', 'Golongan III (III/a, III/b, III/c, III/d)'),
('Golongan IV', 'Golongan IV (IV/a, IV/b, IV/c, IV/d)');

-- Sample data pegawai
INSERT INTO `pegawai` (`nip`, `nama_lengkap`, `email`, `no_telepon`, `id_jabatan`, `id_golongan`, `tanggal_lahir`, `tanggal_masuk`, `alamat`, `status_aktif`) VALUES
('196512011990031001', 'Dr. Ahmad Suryadi, M.Pd', 'ahmad.suryadi@smp.com', '081234567890', 1, 4, '1965-12-01', '1990-03-01', 'Jl. Pendidikan No. 1, Jakarta', 'Aktif'),
('197003151995032002', 'Dra. Siti Nurhaliza, M.Pd', 'siti.nurhaliza@smp.com', '081234567891', 2, 4, '1970-03-15', '1995-03-01', 'Jl. Guru No. 2, Jakarta', 'Aktif'),
('198205201999031003', 'Budi Santoso, S.Pd', 'budi.santoso@smp.com', '081234567892', 3, 3, '1982-05-20', '1999-03-01', 'Jl. Pelajar No. 3, Jakarta', 'Aktif'),
('198810102005032004', 'Sari Indah, S.Pd', 'sari.indah@smp.com', '081234567893', 3, 3, '1988-10-10', '2005-03-01', 'Jl. Siswa No. 4, Jakarta', 'Aktif'),
('199203152010031005', 'Rudi Hartono, S.Pd', 'rudi.hartono@smp.com', '081234567894', 3, 2, '1992-03-15', '2010-03-01', 'Jl. Belajar No. 5, Jakarta', 'Aktif');

-- Sample data absensi (hari ini)
INSERT INTO `absensi` (`id_pegawai`, `tanggal`, `jam_masuk`, `jam_keluar`, `status_kehadiran`, `keterangan`) VALUES
(1, CURDATE(), '07:30:00', '15:30:00', 'Hadir', ''),
(2, CURDATE(), '07:45:00', '15:45:00', 'Hadir', ''),
(3, CURDATE(), '08:00:00', '16:00:00', 'Hadir', ''),
(4, CURDATE(), NULL, NULL, 'Sakit', 'Sakit demam'),
(5, CURDATE(), '07:15:00', '15:15:00', 'Hadir', '');

-- Sample data cuti
INSERT INTO `cuti` (`id_pegawai`, `jenis_cuti`, `tanggal_mulai`, `tanggal_selesai`, `alasan`, `alamat_cuti`, `status_persetujuan`) VALUES
(3, 'Cuti Tahunan', '2024-12-01', '2024-12-07', 'Liburan keluarga', 'Bali', 'Menunggu'),
(4, 'Cuti Sakit', '2024-09-28', '2024-09-30', 'Sakit demam tinggi', 'Rumah', 'Disetujui');

-- Sample data gaji
INSERT INTO `gaji` (`id_pegawai`, `tanggal_gaji`, `gaji_pokok`, `tunjangan_jabatan`, `tunjangan_keluarga`, `tunjangan_transport`, `bonus`, `potongan_absensi`, `potongan_cuti`, `potongan_lainnya`, `gaji_bersih`, `status_pembayaran`, `keterangan`) VALUES
(1, '2024-09-01', 5000000, 2000000, 500000, 300000, 0, 0, 0, 0, 7800000, 'Lunas', 'Gaji September 2024'),
(2, '2024-09-01', 4500000, 1500000, 500000, 300000, 0, 0, 0, 0, 6800000, 'Lunas', 'Gaji September 2024'),
(3, '2024-09-01', 4000000, 1000000, 500000, 300000, 0, 0, 0, 0, 5800000, 'Lunas', 'Gaji September 2024'),
(4, '2024-09-01', 4000000, 1000000, 500000, 300000, 0, 0, 0, 0, 5800000, 'Lunas', 'Gaji September 2024'),
(5, '2024-09-01', 3500000, 500000, 500000, 300000, 0, 0, 0, 0, 4800000, 'Lunas', 'Gaji September 2024');
