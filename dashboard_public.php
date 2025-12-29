<?php
require_once 'config/database.php';

$page_title = 'Dashboard Publik - Sistem Kepegawaian SMP';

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
                            LIMIT 10";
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

    // Data cuti terbaru
    $query_cuti_terbaru = "SELECT c.*, p.nama_lengkap, p.nip
                          FROM cuti c
                          JOIN pegawai p ON c.id_pegawai = p.id_pegawai
                          ORDER BY c.created_at DESC
                          LIMIT 10";
    $stmt = $pdo->prepare($query_cuti_terbaru);
    $stmt->execute();
    $cuti_terbaru = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Data gaji terbaru
    $query_gaji_terbaru = "SELECT g.*, p.nama_lengkap, p.nip
                          FROM gaji g
                          JOIN pegawai p ON g.id_pegawai = p.id_pegawai
                          ORDER BY g.tanggal_gaji DESC
                          LIMIT 10";
    $stmt = $pdo->prepare($query_gaji_terbaru);
    $stmt->execute();
    $gaji_terbaru = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error_message = "Error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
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
        .public-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        .login-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 25px;
            padding: 10px 25px;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
        }
        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
    </style>
</head>
<body>
    <!-- Public Header -->
    <div class="public-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1><i class="fas fa-school me-3"></i>Sistem Informasi Kepegawaian SMP</h1>
                    <p class="mb-0">Dashboard Publik - Transparansi Data Kepegawaian</p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="modules/auth/login.php" class="login-btn">
                        <i class="fas fa-sign-in-alt me-2"></i>Login Admin
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 px-0 sidebar">
                <div class="p-3">
                    <h5 class="text-white mb-4">
                        <i class="fas fa-chart-bar"></i> Menu
                    </h5>
                    <nav class="nav flex-column">
                        <a class="nav-link active" href="#overview">
                            <i class="fas fa-tachometer-alt me-2"></i> Overview
                        </a>
                        <a class="nav-link" href="data_pegawai_public.php">
                            <i class="fas fa-users me-2"></i> Data Pegawai
                        </a>
                        <a class="nav-link" href="data_absensi_public.php">
                            <i class="fas fa-calendar-check me-2"></i> Absensi
                        </a>
                        <a class="nav-link" href="data_cuti_public.php">
                            <i class="fas fa-calendar-times me-2"></i> Cuti
                        </a>
                        <a class="nav-link" href="data_gaji_public.php">
                            <i class="fas fa-money-bill-wave me-2"></i> Gaji
                        </a>
                        <a class="nav-link" href="pengajuan_cuti.php">
                            <i class="fas fa-calendar-plus me-2"></i> Ajukan Cuti
                        </a>
                    </nav>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 content-wrapper">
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

                    <!-- Data Cuti dan Gaji -->
                    <div class="row">
                        <!-- Cuti Terbaru -->
                        <div class="col-lg-6 mb-4">
                            <div class="card shadow">
                                <div class="card-header bg-warning text-white">
                                    <h6 class="m-0 font-weight-bold">
                                        <i class="fas fa-calendar-times me-2"></i>Pengajuan Cuti Terbaru
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Nama</th>
                                                    <th>Jenis</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (!empty($cuti_terbaru)): ?>
                                                    <?php foreach ($cuti_terbaru as $cuti): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($cuti['nama_lengkap']); ?></td>
                                                        <td><?php echo htmlspecialchars($cuti['jenis_cuti']); ?></td>
                                                        <td>
                                                            <?php
                                                            $status_class = '';
                                                            switch ($cuti['status_persetujuan']) {
                                                                case 'Menunggu':
                                                                    $status_class = 'warning';
                                                                    break;
                                                                case 'Disetujui':
                                                                    $status_class = 'success';
                                                                    break;
                                                                case 'Ditolak':
                                                                    $status_class = 'danger';
                                                                    break;
                                                            }
                                                            ?>
                                                            <span class="badge bg-<?php echo $status_class; ?>">
                                                                <?php echo $cuti['status_persetujuan']; ?>
                                                            </span>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <tr>
                                                        <td colspan="3" class="text-center">Belum ada data cuti</td>
                                                    </tr>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Gaji Terbaru -->
                        <div class="col-lg-6 mb-4">
                            <div class="card shadow">
                                <div class="card-header bg-info text-white">
                                    <h6 class="m-0 font-weight-bold">
                                        <i class="fas fa-money-bill-wave me-2"></i>Gaji Terbaru
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Nama</th>
                                                    <th>Tanggal</th>
                                                    <th>Gaji Bersih</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (!empty($gaji_terbaru)): ?>
                                                    <?php foreach ($gaji_terbaru as $gaji): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($gaji['nama_lengkap']); ?></td>
                                                        <td><?php echo date('d/m/Y', strtotime($gaji['tanggal_gaji'])); ?></td>
                                                        <td><?php echo formatRupiah($gaji['gaji_bersih']); ?></td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <tr>
                                                        <td colspan="3" class="text-center">Belum ada data gaji</td>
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
