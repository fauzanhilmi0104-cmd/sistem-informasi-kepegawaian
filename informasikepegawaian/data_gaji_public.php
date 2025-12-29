<?php
require_once 'config/database.php';

$page_title = 'Data Gaji - Sistem Kepegawaian SMP';

// Filter
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('Y-m');
$id_pegawai = isset($_GET['id_pegawai']) ? $_GET['id_pegawai'] : '';

// Query untuk data gaji
$where_clause = "WHERE DATE_FORMAT(g.tanggal_gaji, '%Y-%m') = :bulan";
$params = ['bulan' => $bulan];

if (!empty($id_pegawai)) {
    $where_clause .= " AND g.id_pegawai = :id_pegawai";
    $params['id_pegawai'] = $id_pegawai;
}

$query_gaji = "SELECT g.*, p.nama_lengkap, p.nip, j.nama_jabatan, gol.nama_golongan 
               FROM gaji g 
               JOIN pegawai p ON g.id_pegawai = p.id_pegawai 
               LEFT JOIN jabatan j ON p.id_jabatan = j.id_jabatan 
               LEFT JOIN golongan gol ON p.id_golongan = gol.id_golongan 
               $where_clause 
               ORDER BY g.tanggal_gaji DESC, p.nama_lengkap ASC";

$gaji_list = select($query_gaji, $params);

// Statistik gaji
$total_gaji_kotor = 0;
$total_potongan = 0;
$total_gaji_bersih = 0;

foreach ($gaji_list as $gaji) {
    $total_gaji_kotor += $gaji['gaji_pokok'] + $gaji['tunjangan_jabatan'] + $gaji['tunjangan_keluarga'] + $gaji['tunjangan_transport'] + $gaji['bonus'];
    $total_potongan += $gaji['potongan_absensi'] + $gaji['potongan_cuti'] + $gaji['potongan_lainnya'];
    $total_gaji_bersih += $gaji['gaji_bersih'];
}

// Ambil data pegawai untuk dropdown
$pegawai_list = select("SELECT id_pegawai, nama_lengkap, nip FROM pegawai WHERE status_aktif = 'Aktif' ORDER BY nama_lengkap");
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
                    <h1><i class="fas fa-money-bill-wave me-3"></i>Data Gaji SMP</h1>
                    <p class="mb-0">Monitoring Penggajian Pegawai Sekolah Menengah Pertama</p>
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
                        <a class="nav-link" href="data_absensi_public.php">
                            <i class="fas fa-calendar-check me-2"></i> Absensi
                        </a>
                        <a class="nav-link" href="data_cuti_public.php">
                            <i class="fas fa-calendar-times me-2"></i> Cuti
                        </a>
                        <a class="nav-link active" href="data_gaji_public.php">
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
                                    <label for="bulan" class="form-label">Bulan</label>
                                    <input type="month" class="form-control form-control-custom" id="bulan" name="bulan" 
                                           value="<?php echo $bulan; ?>">
                                </div>
                                <div class="col-md-4">
                                    <label for="id_pegawai" class="form-label">Pegawai</label>
                                    <select class="form-select form-control-custom" id="id_pegawai" name="id_pegawai">
                                        <option value="">Semua Pegawai</option>
                                        <?php foreach ($pegawai_list as $pegawai): ?>
                                        <option value="<?php echo $pegawai['id_pegawai']; ?>" 
                                                <?php echo $id_pegawai == $pegawai['id_pegawai'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($pegawai['nama_lengkap'] . ' (' . $pegawai['nip'] . ')'); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary me-2">
                                        <i class="fas fa-search me-1"></i>Filter
                                    </button>
                                    <a href="data_gaji_public.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-refresh me-1"></i>Reset
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Statistik Gaji -->
                    <div class="row mb-4">
                        <div class="col-xl-4 col-md-6 mb-3">
                            <div class="card stat-card border-left-primary h-100">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                                Total Gaji Kotor
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                <?php echo formatRupiah($total_gaji_kotor); ?>
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            <div class="stat-icon bg-primary text-white">
                                                <i class="fas fa-arrow-up"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-4 col-md-6 mb-3">
                            <div class="card stat-card border-left-danger h-100">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                                Total Potongan
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                <?php echo formatRupiah($total_potongan); ?>
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            <div class="stat-icon bg-danger text-white">
                                                <i class="fas fa-arrow-down"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-4 col-md-6 mb-3">
                            <div class="card stat-card border-left-success h-100">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                                Total Gaji Bersih
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                <?php echo formatRupiah($total_gaji_bersih); ?>
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            <div class="stat-icon bg-success text-white">
                                                <i class="fas fa-wallet"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Data Gaji Table -->
                    <div class="card card-custom">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">
                                <i class="fas fa-list me-2"></i>Daftar Gaji - <?php echo date('F Y', strtotime($bulan . '-01')); ?>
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
                                            <th>Gaji Pokok</th>
                                            <th>Tunjangan</th>
                                            <th>Potongan</th>
                                            <th>Gaji Bersih</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($gaji_list)): ?>
                                            <?php $no = 1; ?>
                                            <?php foreach ($gaji_list as $gaji): ?>
                                            <tr>
                                                <td><?php echo $no++; ?></td>
                                                <td><?php echo htmlspecialchars($gaji['nip']); ?></td>
                                                <td><?php echo htmlspecialchars($gaji['nama_lengkap']); ?></td>
                                                <td><?php echo htmlspecialchars($gaji['nama_jabatan'] ?? '-'); ?></td>
                                                <td><?php echo formatRupiah($gaji['gaji_pokok']); ?></td>
                                                <td>
                                                    <?php 
                                                    $total_tunjangan = $gaji['tunjangan_jabatan'] + $gaji['tunjangan_keluarga'] + $gaji['tunjangan_transport'] + $gaji['bonus'];
                                                    echo formatRupiah($total_tunjangan);
                                                    ?>
                                                </td>
                                                <td>
                                                    <?php 
                                                    $total_potongan = $gaji['potongan_absensi'] + $gaji['potongan_cuti'] + $gaji['potongan_lainnya'];
                                                    echo formatRupiah($total_potongan);
                                                    ?>
                                                </td>
                                                <td><strong><?php echo formatRupiah($gaji['gaji_bersih']); ?></strong></td>
                                                <td>
                                                    <?php
                                                    $status_class = $gaji['status_pembayaran'] == 'Lunas' ? 'success' : 'warning';
                                                    ?>
                                                    <span class="badge bg-<?php echo $status_class; ?>">
                                                        <?php echo $gaji['status_pembayaran']; ?>
                                                    </span>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="9" class="text-center py-4">
                                                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                                    <p class="text-muted">Tidak ada data gaji untuk periode ini</p>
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

