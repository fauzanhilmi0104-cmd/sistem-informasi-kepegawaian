<?php
session_start();

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: modules/auth/login.php');
    exit();
}

// Include file koneksi database
require_once 'config/database.php';

// Ambil data statistik
try {
    // Total Pegawai
    $query_total_pegawai = "SELECT COUNT(*) as total FROM pegawai WHERE status_aktif = 'Aktif'";
    $stmt = $pdo->prepare($query_total_pegawai);
    $stmt->execute();
    $total_pegawai = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Pegawai Hadir Hari Ini
    $query_hadir_hari_ini = "SELECT COUNT(DISTINCT id_pegawai) as hadir 
                           FROM absensi 
                           WHERE tanggal = CURDATE() AND status_kehadiran = 'Hadir'";
    $stmt = $pdo->prepare($query_hadir_hari_ini);
    $stmt->execute();
    $hadir_hari_ini = $stmt->fetch(PDO::FETCH_ASSOC)['hadir'];

    // Pegawai Cuti Hari Ini
    $query_cuti_hari_ini = "SELECT COUNT(*) as cuti 
                          FROM cuti 
                          WHERE CURDATE() BETWEEN tanggal_mulai AND tanggal_selesai 
                          AND status_persetujuan = 'Disetujui'";
    $stmt = $pdo->prepare($query_cuti_hari_ini);
    $stmt->execute();
    $cuti_hari_ini = $stmt->fetch(PDO::FETCH_ASSOC)['cuti'];

    // Pengajuan Cuti Menunggu
    $query_cuti_menunggu = "SELECT COUNT(*) as menunggu 
                          FROM cuti 
                          WHERE status_persetujuan = 'Menunggu'";
    $stmt = $pdo->prepare($query_cuti_menunggu);
    $stmt->execute();
    $cuti_menunggu = $stmt->fetch(PDO::FETCH_ASSOC)['menunggu'];

    // Data pegawai terbaru untuk tabel
    $query_pegawai_terbaru = "SELECT p.nama_lengkap, j.nama_jabatan, g.nama_golongan, p.created_at
                            FROM pegawai p 
                            LEFT JOIN jabatan j ON p.id_jabatan = j.id_jabatan
                            LEFT JOIN golongan g ON p.id_golongan = g.id_golongan
                            WHERE p.status_aktif = 'Aktif'
                            ORDER BY p.created_at DESC 
                            LIMIT 5";
    $stmt = $pdo->prepare($query_pegawai_terbaru);
    $stmt->execute();
    $pegawai_terbaru = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Data absensi hari ini
    $query_absensi_hari_ini = "SELECT p.nama_lengkap, a.jam_masuk, a.jam_keluar, a.status_kehadiran
                             FROM absensi a
                             JOIN pegawai p ON a.id_pegawai = p.id_pegawai
                             WHERE a.tanggal = CURDATE()
                             ORDER BY a.jam_masuk DESC
                             LIMIT 10";
    $stmt = $pdo->prepare($query_absensi_hari_ini);
    $stmt->execute();
    $absensi_hari_ini = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error_message = "Error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistem Kepegawaian SMP</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #2c3e50 0%, #34495e 100%);
            color: white;
        }
        .sidebar .nav-link {
            color: #bdc3c7;
            padding: 12px 20px;
            border-radius: 8px;
            margin: 2px 10px;
            transition: all 0.3s;
        }
        .sidebar .nav-link:hover {
            background: rgba(255,255,255,0.1);
            color: white;
        }
        .sidebar .nav-link.active {
            background: #3498db;
            color: white;
        }
        .stat-card {
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        .navbar-brand {
            font-weight: bold;
            color: #2c3e50 !important;
        }
        .content-wrapper {
            background: #f8f9fa;
            min-height: 100vh;
        }
        .table-responsive {
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 px-0 sidebar">
                <div class="p-3">
                    <h5 class="text-white mb-4">
                        <i class="fas fa-school"></i> SIMPEG SMP
                    </h5>
                    <nav class="nav flex-column">
                        <a class="nav-link active" href="index.php">
                            <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                        </a>
                        <a class="nav-link" href="modules/pegawai/index.php">
                            <i class="fas fa-users me-2"></i> Data Pegawai
                        </a>
                        <a class="nav-link" href="modules/absensi/index.php">
                            <i class="fas fa-calendar-check me-2"></i> Absensi
                        </a>
                        <a class="nav-link" href="modules/cuti/index.php">
                            <i class="fas fa-calendar-times me-2"></i> Cuti
                        </a>
                        <a class="nav-link" href="modules/gaji/index.php">
                            <i class="fas fa-money-bill-wave me-2"></i> Gaji
                        </a>
                        <a class="nav-link" href="modules/laporan/index.php">
                            <i class="fas fa-chart-bar me-2"></i> Laporan
                        </a>
                        <a class="nav-link" href="persetujuan_cuti.php">
                            <i class="fas fa-clipboard-check me-2"></i> Persetujuan Cuti
                        </a>
                        <hr class="text-light">
                        <a class="nav-link" href="modules/auth/logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i> Logout
                        </a>
                    </nav>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 content-wrapper">
                <!-- Top Navbar -->
                <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom">
                    <div class="container-fluid">
                        <span class="navbar-brand">Dashboard Kepegawaian</span>
                        <div class="navbar-nav ms-auto">
                            <span class="navbar-text">
                                <i class="fas fa-user-circle me-2"></i>
                                Selamat datang, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>
                            </span>
                        </div>
                    </div>
                </nav>

                <!-- Dashboard Content -->
                <div class="container-fluid p-4">
                    <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger" role="alert">
                        <?php echo $error_message; ?>
                    </div>
                    <?php endif; ?>

                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card stat-card border-left-primary h-100">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                                Total Pegawai
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                <?php echo $total_pegawai ?? 0; ?>
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            <div class="stat-icon bg-primary text-white">
                                                <i class="fas fa-users"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card stat-card border-left-success h-100">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                                Hadir Hari Ini
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                <?php echo $hadir_hari_ini ?? 0; ?>
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            <div class="stat-icon bg-success text-white">
                                                <i class="fas fa-calendar-check"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card stat-card border-left-info h-100">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                                Cuti Hari Ini
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                <?php echo $cuti_hari_ini ?? 0; ?>
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            <div class="stat-icon bg-info text-white">
                                                <i class="fas fa-calendar-times"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card stat-card border-left-warning h-100">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                                Cuti Menunggu
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                <?php echo $cuti_menunggu ?? 0; ?>
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            <div class="stat-icon bg-warning text-white">
                                                <i class="fas fa-clock"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Data Tables -->
                    <div class="row">
                        <!-- Pegawai Terbaru -->
                        <div class="col-lg-6 mb-4">
                            <div class="card shadow">
                                <div class="card-header bg-primary text-white">
                                    <h6 class="m-0 font-weight-bold">
                                        <i class="fas fa-user-plus me-2"></i>Pegawai Terbaru
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Nama</th>
                                                    <th>Jabatan</th>
                                                    <th>Golongan</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (!empty($pegawai_terbaru)): ?>
                                                    <?php foreach ($pegawai_terbaru as $pegawai): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($pegawai['nama_lengkap']); ?></td>
                                                        <td><?php echo htmlspecialchars($pegawai['nama_jabatan'] ?? '-'); ?></td>
                                                        <td><?php echo htmlspecialchars($pegawai['nama_golongan'] ?? '-'); ?></td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <tr>
                                                        <td colspan="3" class="text-center">Belum ada data</td>
                                                    </tr>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Absensi Hari Ini -->
                        <div class="col-lg-6 mb-4">
                            <div class="card shadow">
                                <div class="card-header bg-success text-white">
                                    <h6 class="m-0 font-weight-bold">
                                        <i class="fas fa-clock me-2"></i>Absensi Hari Ini
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Nama</th>
                                                    <th>Masuk</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (!empty($absensi_hari_ini)): ?>
                                                    <?php foreach ($absensi_hari_ini as $absensi): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($absensi['nama_lengkap']); ?></td>
                                                        <td><?php echo $absensi['jam_masuk'] ?? '-'; ?></td>
                                                        <td>
                                                            <span class="badge bg-<?php 
                                                                echo $absensi['status_kehadiran'] == 'Hadir' ? 'success' : 
                                                                    ($absensi['status_kehadiran'] == 'Sakit' || $absensi['status_kehadiran'] == 'Izin' ? 'warning' : 'danger'); 
                                                            ?>">
                                                                <?php echo $absensi['status_kehadiran']; ?>
                                                            </span>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <tr>
                                                        <td colspan="3" class="text-center">Belum ada absensi hari ini</td>
                                                    </tr>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto refresh setiap 5 menit
        setTimeout(function(){
            location.reload();
        }, 300000);
    </script>
</body>
</html>