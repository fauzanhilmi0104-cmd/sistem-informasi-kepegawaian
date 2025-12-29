<?php
require_once 'config/database.php';

$page_title = 'Data Absensi - Sistem Kepegawaian SMP';

// Filter tanggal
$tanggal = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('Y-m');

// Query untuk data absensi
$where_clause = "WHERE DATE(a.tanggal) = :tanggal";
$params = ['tanggal' => $tanggal];

$query_absensi = "SELECT a.*, p.nama_lengkap, p.nip, j.nama_jabatan 
                  FROM absensi a 
                  JOIN pegawai p ON a.id_pegawai = p.id_pegawai 
                  LEFT JOIN jabatan j ON p.id_jabatan = j.id_jabatan 
                  $where_clause 
                  ORDER BY a.jam_masuk DESC";

$absensi_list = select($query_absensi, $params);

// Statistik absensi hari ini
$total_hadir = countRecords('absensi', ['tanggal' => $tanggal, 'status_kehadiran' => 'Hadir']);
$total_sakit = countRecords('absensi', ['tanggal' => $tanggal, 'status_kehadiran' => 'Sakit']);
$total_izin = countRecords('absensi', ['tanggal' => $tanggal, 'status_kehadiran' => 'Izin']);
$total_alpha = countRecords('absensi', ['tanggal' => $tanggal, 'status_kehadiran' => 'Alpha']);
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
        .card-custom {
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border: none;
        }
        .form-control-custom {
            border-radius: 8px;
            border: 2px solid #e9ecef;
            transition: all 0.3s;
        }
        .form-control-custom:focus {
            border-color: #3498db;
            box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25);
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
    </style>
</head>
<body>
    <!-- Public Header -->
    <div class="public-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1><i class="fas fa-calendar-check me-3"></i>Data Absensi SMP</h1>
                    <p class="mb-0">Monitoring Kehadiran Pegawai Sekolah Menengah Pertama</p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="dashboard_public.php" class="btn btn-light me-2">
                        <i class="fas fa-home me-1"></i>Dashboard
                    </a>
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
                        <a class="nav-link" href="dashboard_public.php">
                            <i class="fas fa-tachometer-alt me-2"></i> Overview
                        </a>
                        <a class="nav-link" href="data_pegawai_public.php">
                            <i class="fas fa-users me-2"></i> Data Pegawai
                        </a>
                        <a class="nav-link active" href="data_absensi_public.php">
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
            <div class="col-md-9 col-lg-10">
                <div class="container-fluid p-4">
                    <!-- Filter Form -->
                    <div class="card card-custom mb-4">
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-4">
                                    <label for="tanggal" class="form-label">Tanggal</label>
                                    <input type="date" class="form-control form-control-custom" id="tanggal" name="tanggal" 
                                           value="<?php echo $tanggal; ?>">
                                </div>
                                <div class="col-md-4">
                                    <label for="bulan" class="form-label">Bulan</label>
                                    <input type="month" class="form-control form-control-custom" id="bulan" name="bulan" 
                                           value="<?php echo $bulan; ?>">
                                </div>
                                <div class="col-md-4 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary me-2">
                                        <i class="fas fa-search me-1"></i>Filter
                                    </button>
                                    <a href="data_absensi_public.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-refresh me-1"></i>Reset
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Statistik Absensi -->
                    <div class="row mb-4">
                        <div class="col-xl-3 col-md-6 mb-3">
                            <div class="card stat-card border-left-success h-100">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                                Hadir
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                <?php echo $total_hadir; ?>
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            <div class="stat-icon bg-success text-white">
                                                <i class="fas fa-check"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-3">
                            <div class="card stat-card border-left-warning h-100">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                                Sakit
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                <?php echo $total_sakit; ?>
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            <div class="stat-icon bg-warning text-white">
                                                <i class="fas fa-thermometer-half"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-3">
                            <div class="card stat-card border-left-info h-100">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                                Izin
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                <?php echo $total_izin; ?>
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

                        <div class="col-xl-3 col-md-6 mb-3">
                            <div class="card stat-card border-left-danger h-100">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                                Alpha
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                <?php echo $total_alpha; ?>
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            <div class="stat-icon bg-danger text-white">
                                                <i class="fas fa-times"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Data Absensi Table -->
                    <div class="card card-custom">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">
                                <i class="fas fa-list me-2"></i>Daftar Absensi - <?php echo formatTanggalIndonesia($tanggal); ?>
                            </h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>No</th>
                                            <th>NIP</th>
                                            <th>Nama Pegawai</th>
                                            <th>Jabatan</th>
                                            <th>Jam Masuk</th>
                                            <th>Jam Keluar</th>
                                            <th>Status</th>
                                            <th>Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($absensi_list)): ?>
                                            <?php $no = 1; ?>
                                            <?php foreach ($absensi_list as $absensi): ?>
                                            <tr>
                                                <td><?php echo $no++; ?></td>
                                                <td><?php echo htmlspecialchars($absensi['nip']); ?></td>
                                                <td><?php echo htmlspecialchars($absensi['nama_lengkap']); ?></td>
                                                <td><?php echo htmlspecialchars($absensi['nama_jabatan'] ?? '-'); ?></td>
                                                <td><?php echo $absensi['jam_masuk'] ? date('H:i', strtotime($absensi['jam_masuk'])) : '-'; ?></td>
                                                <td><?php echo $absensi['jam_keluar'] ? date('H:i', strtotime($absensi['jam_keluar'])) : '-'; ?></td>
                                                <td>
                                                    <?php
                                                    $status_class = '';
                                                    switch ($absensi['status_kehadiran']) {
                                                        case 'Hadir':
                                                            $status_class = 'success';
                                                            break;
                                                        case 'Sakit':
                                                            $status_class = 'warning';
                                                            break;
                                                        case 'Izin':
                                                            $status_class = 'info';
                                                            break;
                                                        case 'Alpha':
                                                            $status_class = 'danger';
                                                            break;
                                                    }
                                                    ?>
                                                    <span class="badge bg-<?php echo $status_class; ?>">
                                                        <?php echo $absensi['status_kehadiran']; ?>
                                                    </span>
                                                </td>
                                                <td><?php echo htmlspecialchars($absensi['keterangan'] ?? '-'); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="8" class="text-center py-4">
                                                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                                    <p class="text-muted">Tidak ada data absensi untuk tanggal ini</p>
                                                </td>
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

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>

