<?php
session_start();

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../modules/auth/login.php');
    exit();
}

require_once '../../config/database.php';

$page_title = 'Laporan';

// Filter
$jenis_laporan = isset($_GET['jenis_laporan']) ? $_GET['jenis_laporan'] : '';
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('Y-m');
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-chart-bar me-2"></i>Laporan</h2>
</div>

<!-- Filter Laporan -->
<div class="card card-custom mb-4">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-filter me-2"></i>Filter Laporan
        </h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label for="jenis_laporan" class="form-label">Jenis Laporan</label>
                <select class="form-select form-control-custom" id="jenis_laporan" name="jenis_laporan" required>
                    <option value="">Pilih Jenis Laporan</option>
                    <option value="pegawai" <?php echo $jenis_laporan == 'pegawai' ? 'selected' : ''; ?>>Laporan Data Pegawai</option>
                    <option value="absensi" <?php echo $jenis_laporan == 'absensi' ? 'selected' : ''; ?>>Laporan Absensi</option>
                    <option value="cuti" <?php echo $jenis_laporan == 'cuti' ? 'selected' : ''; ?>>Laporan Cuti</option>
                    <option value="gaji" <?php echo $jenis_laporan == 'gaji' ? 'selected' : ''; ?>>Laporan Gaji</option>
                </select>
            </div>
            <div class="col-md-4">
                <label for="bulan" class="form-label">Bulan</label>
                <input type="month" class="form-control form-control-custom" id="bulan" name="bulan" 
                       value="<?php echo $bulan; ?>">
            </div>
            <div class="col-md-4">
                <label for="tahun" class="form-label">Tahun</label>
                <select class="form-select form-control-custom" id="tahun" name="tahun">
                    <?php for ($i = date('Y'); $i >= 2020; $i--): ?>
                    <option value="<?php echo $i; ?>" <?php echo $tahun == $i ? 'selected' : ''; ?>>
                        <?php echo $i; ?>
                    </option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary btn-custom me-2">
                    <i class="fas fa-search me-1"></i>Generate Laporan
                </button>
                <a href="index.php" class="btn btn-outline-secondary btn-custom">
                    <i class="fas fa-refresh me-1"></i>Reset
                </a>
            </div>
        </form>
    </div>
</div>

<?php if (!empty($jenis_laporan)): ?>
    <?php
    // Generate laporan berdasarkan jenis
    switch ($jenis_laporan) {
        case 'pegawai':
            include 'laporan_pegawai.php';
            break;
        case 'absensi':
            include 'laporan_absensi.php';
            break;
        case 'cuti':
            include 'laporan_cuti.php';
            break;
        case 'gaji':
            include 'laporan_gaji.php';
            break;
    }
    ?>
<?php else: ?>
<!-- Dashboard Laporan -->
<div class="row">
    <div class="col-lg-3 col-md-6 mb-4">
        <div class="card card-custom h-100">
            <div class="card-body text-center">
                <div class="stat-icon bg-primary text-white mx-auto mb-3">
                    <i class="fas fa-users"></i>
                </div>
                <h5 class="card-title">Laporan Pegawai</h5>
                <p class="card-text">Laporan data pegawai, jabatan, dan golongan</p>
                <a href="?jenis_laporan=pegawai" class="btn btn-outline-primary btn-custom">
                    <i class="fas fa-eye me-1"></i>Lihat Laporan
                </a>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6 mb-4">
        <div class="card card-custom h-100">
            <div class="card-body text-center">
                <div class="stat-icon bg-success text-white mx-auto mb-3">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <h5 class="card-title">Laporan Absensi</h5>
                <p class="card-text">Laporan kehadiran dan absensi pegawai</p>
                <a href="?jenis_laporan=absensi" class="btn btn-outline-success btn-custom">
                    <i class="fas fa-eye me-1"></i>Lihat Laporan
                </a>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6 mb-4">
        <div class="card card-custom h-100">
            <div class="card-body text-center">
                <div class="stat-icon bg-warning text-white mx-auto mb-3">
                    <i class="fas fa-calendar-times"></i>
                </div>
                <h5 class="card-title">Laporan Cuti</h5>
                <p class="card-text">Laporan pengajuan dan persetujuan cuti</p>
                <a href="?jenis_laporan=cuti" class="btn btn-outline-warning btn-custom">
                    <i class="fas fa-eye me-1"></i>Lihat Laporan
                </a>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-md-6 mb-4">
        <div class="card card-custom h-100">
            <div class="card-body text-center">
                <div class="stat-icon bg-info text-white mx-auto mb-3">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <h5 class="card-title">Laporan Gaji</h5>
                <p class="card-text">Laporan penggajian dan slip gaji pegawai</p>
                <a href="?jenis_laporan=gaji" class="btn btn-outline-info btn-custom">
                    <i class="fas fa-eye me-1"></i>Lihat Laporan
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Statistik Umum -->
<div class="row">
    <div class="col-12">
        <div class="card card-custom">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-pie me-2"></i>Statistik Umum
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 text-center mb-3">
                        <div class="border rounded p-3">
                            <h3 class="text-primary"><?php echo countRecords('pegawai', ['status_aktif' => 'Aktif']); ?></h3>
                            <p class="mb-0">Total Pegawai Aktif</p>
                        </div>
                    </div>
                    <div class="col-md-3 text-center mb-3">
                        <div class="border rounded p-3">
                            <h3 class="text-success"><?php echo countRecords('absensi', ['tanggal' => date('Y-m-d'), 'status_kehadiran' => 'Hadir']); ?></h3>
                            <p class="mb-0">Hadir Hari Ini</p>
                        </div>
                    </div>
                    <div class="col-md-3 text-center mb-3">
                        <div class="border rounded p-3">
                            <h3 class="text-warning"><?php echo countRecords('cuti', ['status_persetujuan' => 'Menunggu']); ?></h3>
                            <p class="mb-0">Cuti Menunggu</p>
                        </div>
                    </div>
                    <div class="col-md-3 text-center mb-3">
                        <div class="border rounded p-3">
                            <h3 class="text-info"><?php echo countRecords('gaji', ['status_pembayaran' => 'Lunas']); ?></h3>
                            <p class="mb-0">Gaji Lunas</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include '../../includes/footer.php'; ?>
