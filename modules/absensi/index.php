<?php
session_start();

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../modules/auth/login.php');
    exit();
}

require_once '../../config/database.php';

$page_title = 'Data Absensi';

// Tanggal filter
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

// Ambil data pegawai untuk dropdown
$pegawai_list = select("SELECT id_pegawai, nama_lengkap, nip FROM pegawai WHERE status_aktif = 'Aktif' ORDER BY nama_lengkap");

include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-calendar-check me-2"></i>Data Absensi</h2>
    <button class="btn btn-primary btn-custom" data-bs-toggle="modal" data-bs-target="#tambahAbsensiModal">
        <i class="fas fa-plus me-2"></i>Tambah Absensi
    </button>
</div>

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
                <button type="submit" class="btn btn-outline-primary btn-custom me-2">
                    <i class="fas fa-search me-1"></i>Filter
                </button>
                <a href="index.php" class="btn btn-outline-secondary btn-custom">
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
            <table class="table table-hover mb-0 data-table">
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
                        <th>Aksi</th>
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
                            <td>
                                <div class="btn-group" role="group">
                                    <button class="btn btn-sm btn-outline-warning" onclick="editAbsensi(<?php echo $absensi['id_absensi']; ?>)" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteAbsensi(<?php echo $absensi['id_absensi']; ?>)" title="Hapus">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-4">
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

<!-- Modal Tambah Absensi -->
<div class="modal fade" id="tambahAbsensiModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-calendar-plus me-2"></i>Tambah Data Absensi
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formTambahAbsensi" method="POST" action="process.php">
                <div class="modal-body">
                    <input type="hidden" name="action" value="create">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="id_pegawai" class="form-label">Pegawai <span class="text-danger">*</span></label>
                            <select class="form-select form-control-custom" id="id_pegawai" name="id_pegawai" required>
                                <option value="">Pilih Pegawai</option>
                                <?php foreach ($pegawai_list as $pegawai): ?>
                                <option value="<?php echo $pegawai['id_pegawai']; ?>">
                                    <?php echo htmlspecialchars($pegawai['nama_lengkap'] . ' (' . $pegawai['nip'] . ')'); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="tanggal" class="form-label">Tanggal <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-custom" id="tanggal" name="tanggal" 
                                   value="<?php echo $tanggal; ?>" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="jam_masuk" class="form-label">Jam Masuk</label>
                            <input type="time" class="form-control form-control-custom" id="jam_masuk" name="jam_masuk">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="jam_keluar" class="form-label">Jam Keluar</label>
                            <input type="time" class="form-control form-control-custom" id="jam_keluar" name="jam_keluar">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="status_kehadiran" class="form-label">Status Kehadiran <span class="text-danger">*</span></label>
                            <select class="form-select form-control-custom" id="status_kehadiran" name="status_kehadiran" required>
                                <option value="">Pilih Status</option>
                                <option value="Hadir">Hadir</option>
                                <option value="Sakit">Sakit</option>
                                <option value="Izin">Izin</option>
                                <option value="Alpha">Alpha</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="keterangan" class="form-label">Keterangan</label>
                            <input type="text" class="form-control form-control-custom" id="keterangan" name="keterangan" 
                                   placeholder="Keterangan tambahan">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editAbsensi(id) {
    // Implementasi edit absensi
    alert('Edit absensi ID: ' + id);
}

function deleteAbsensi(id) {
    if (confirmDelete('Apakah Anda yakin ingin menghapus data absensi ini?')) {
        window.location.href = 'process.php?action=delete&id=' + id;
    }
}
</script>

<?php include '../../includes/footer.php'; ?>
