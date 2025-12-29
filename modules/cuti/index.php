<?php
session_start();

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../modules/auth/login.php');
    exit();
}

require_once '../../config/database.php';

$page_title = 'Data Cuti';

// Filter
$status = isset($_GET['status']) ? $_GET['status'] : '';
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('Y-m');

// Query untuk data cuti
$where_clause = "WHERE 1=1";
$params = [];

if (!empty($status)) {
    $where_clause .= " AND c.status_persetujuan = :status";
    $params['status'] = $status;
}

if (!empty($bulan)) {
    $where_clause .= " AND DATE_FORMAT(c.tanggal_mulai, '%Y-%m') = :bulan";
    $params['bulan'] = $bulan;
}

$query_cuti = "SELECT c.*, p.nama_lengkap, p.nip, j.nama_jabatan 
               FROM cuti c 
               JOIN pegawai p ON c.id_pegawai = p.id_pegawai 
               LEFT JOIN jabatan j ON p.id_jabatan = j.id_jabatan 
               $where_clause 
               ORDER BY c.created_at DESC";

$cuti_list = select($query_cuti, $params);

// Statistik cuti
$total_menunggu = countRecords('cuti', ['status_persetujuan' => 'Menunggu']);
$total_disetujui = countRecords('cuti', ['status_persetujuan' => 'Disetujui']);
$total_ditolak = countRecords('cuti', ['status_persetujuan' => 'Ditolak']);

// Ambil data pegawai untuk dropdown
$pegawai_list = select("SELECT id_pegawai, nama_lengkap, nip FROM pegawai WHERE status_aktif = 'Aktif' ORDER BY nama_lengkap");

include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-calendar-times me-2"></i>Data Cuti</h2>
    <button class="btn btn-primary btn-custom" data-bs-toggle="modal" data-bs-target="#tambahCutiModal">
        <i class="fas fa-plus me-2"></i>Ajukan Cuti
    </button>
</div>

<!-- Filter Form -->
<div class="card card-custom mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label for="status" class="form-label">Status</label>
                <select class="form-select form-control-custom" id="status" name="status">
                    <option value="">Semua Status</option>
                    <option value="Menunggu" <?php echo $status == 'Menunggu' ? 'selected' : ''; ?>>Menunggu</option>
                    <option value="Disetujui" <?php echo $status == 'Disetujui' ? 'selected' : ''; ?>>Disetujui</option>
                    <option value="Ditolak" <?php echo $status == 'Ditolak' ? 'selected' : ''; ?>>Ditolak</option>
                </select>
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

<!-- Statistik Cuti -->
<div class="row mb-4">
    <div class="col-xl-4 col-md-6 mb-3">
        <div class="card stat-card border-left-warning h-100">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                            Menunggu Persetujuan
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo $total_menunggu; ?>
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

    <div class="col-xl-4 col-md-6 mb-3">
        <div class="card stat-card border-left-success h-100">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                            Disetujui
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo $total_disetujui; ?>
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

    <div class="col-xl-4 col-md-6 mb-3">
        <div class="card stat-card border-left-danger h-100">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                            Ditolak
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo $total_ditolak; ?>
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

<!-- Data Cuti Table -->
<div class="card card-custom">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">
            <i class="fas fa-list me-2"></i>Daftar Pengajuan Cuti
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
                        <th>Tanggal Mulai</th>
                        <th>Tanggal Selesai</th>
                        <th>Durasi</th>
                        <th>Alasan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($cuti_list)): ?>
                        <?php $no = 1; ?>
                        <?php foreach ($cuti_list as $cuti): ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><?php echo htmlspecialchars($cuti['nip']); ?></td>
                            <td><?php echo htmlspecialchars($cuti['nama_lengkap']); ?></td>
                            <td><?php echo htmlspecialchars($cuti['nama_jabatan'] ?? '-'); ?></td>
                            <td><?php echo formatTanggalIndonesia($cuti['tanggal_mulai']); ?></td>
                            <td><?php echo formatTanggalIndonesia($cuti['tanggal_selesai']); ?></td>
                            <td>
                                <?php
                                $start = new DateTime($cuti['tanggal_mulai']);
                                $end = new DateTime($cuti['tanggal_selesai']);
                                $duration = $start->diff($end)->days + 1;
                                echo $duration . ' hari';
                                ?>
                            </td>
                            <td><?php echo htmlspecialchars($cuti['alasan']); ?></td>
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
                            <td>
                                <div class="btn-group" role="group">
                                    <button class="btn btn-sm btn-outline-info" onclick="viewCuti(<?php echo $cuti['id_cuti']; ?>)" title="Lihat Detail">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <?php if ($cuti['status_persetujuan'] == 'Menunggu'): ?>
                                    <button class="btn btn-sm btn-outline-success" onclick="approveCuti(<?php echo $cuti['id_cuti']; ?>)" title="Setujui">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="rejectCuti(<?php echo $cuti['id_cuti']; ?>)" title="Tolak">
                                        <i class="fas fa-times"></i>
                                    </button>
                                    <?php endif; ?>
                                    <button class="btn btn-sm btn-outline-warning" onclick="editCuti(<?php echo $cuti['id_cuti']; ?>)" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteCuti(<?php echo $cuti['id_cuti']; ?>)" title="Hapus">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="text-center py-4">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <p class="text-muted">Tidak ada data cuti ditemukan</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah Cuti -->
<div class="modal fade" id="tambahCutiModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-calendar-plus me-2"></i>Ajukan Cuti
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formTambahCuti" method="POST" action="process.php">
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
                            <label for="jenis_cuti" class="form-label">Jenis Cuti <span class="text-danger">*</span></label>
                            <select class="form-select form-control-custom" id="jenis_cuti" name="jenis_cuti" required>
                                <option value="">Pilih Jenis Cuti</option>
                                <option value="Cuti Tahunan">Cuti Tahunan</option>
                                <option value="Cuti Sakit">Cuti Sakit</option>
                                <option value="Cuti Melahirkan">Cuti Melahirkan</option>
                                <option value="Cuti Khusus">Cuti Khusus</option>
                                <option value="Cuti Besar">Cuti Besar</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="tanggal_mulai" class="form-label">Tanggal Mulai <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-custom" id="tanggal_mulai" name="tanggal_mulai" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="tanggal_selesai" class="form-label">Tanggal Selesai <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-custom" id="tanggal_selesai" name="tanggal_selesai" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="alasan" class="form-label">Alasan Cuti <span class="text-danger">*</span></label>
                        <textarea class="form-control form-control-custom" id="alasan" name="alasan" rows="3" required 
                                  placeholder="Jelaskan alasan pengajuan cuti..."></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="alamat_cuti" class="form-label">Alamat Selama Cuti</label>
                        <textarea class="form-control form-control-custom" id="alamat_cuti" name="alamat_cuti" rows="2" 
                                  placeholder="Alamat tempat tinggal selama cuti..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane me-2"></i>Ajukan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function viewCuti(id) {
    // Implementasi view cuti
    alert('View cuti ID: ' + id);
}

function editCuti(id) {
    // Implementasi edit cuti
    alert('Edit cuti ID: ' + id);
}

function approveCuti(id) {
    if (confirm('Apakah Anda yakin ingin menyetujui pengajuan cuti ini?')) {
        window.location.href = 'process.php?action=approve&id=' + id;
    }
}

function rejectCuti(id) {
    const reason = prompt('Alasan penolakan:');
    if (reason !== null && reason.trim() !== '') {
        window.location.href = 'process.php?action=reject&id=' + id + '&reason=' + encodeURIComponent(reason);
    }
}

function deleteCuti(id) {
    if (confirmDelete('Apakah Anda yakin ingin menghapus data cuti ini?')) {
        window.location.href = 'process.php?action=delete&id=' + id;
    }
}

// Validasi tanggal
document.getElementById('tanggal_mulai').addEventListener('change', function() {
    const tanggalSelesai = document.getElementById('tanggal_selesai');
    tanggalSelesai.min = this.value;
});

document.getElementById('tanggal_selesai').addEventListener('change', function() {
    const tanggalMulai = document.getElementById('tanggal_mulai');
    if (this.value < tanggalMulai.value) {
        alert('Tanggal selesai tidak boleh lebih kecil dari tanggal mulai!');
        this.value = '';
    }
});
</script>

<?php include '../../includes/footer.php'; ?>
