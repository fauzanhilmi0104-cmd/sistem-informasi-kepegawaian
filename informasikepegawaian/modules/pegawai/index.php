<?php
session_start();

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../modules/auth/login.php');
    exit();
}

require_once '../../config/database.php';

$page_title = 'Data Pegawai';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Search
$search = isset($_GET['search']) ? cleanInput($_GET['search']) : '';

// Query untuk data pegawai
$where_clause = "WHERE p.status_aktif = 'Aktif'";
$params = [];

if (!empty($search)) {
    $where_clause .= " AND (p.nama_lengkap LIKE :search OR p.nip LIKE :search OR j.nama_jabatan LIKE :search)";
    $params['search'] = "%$search%";
}

$query_count = "SELECT COUNT(*) as total FROM pegawai p 
               LEFT JOIN jabatan j ON p.id_jabatan = j.id_jabatan 
               LEFT JOIN golongan g ON p.id_golongan = g.id_golongan 
               $where_clause";

$count_result = selectOne($query_count, $params);
$total_records = $count_result ? $count_result['total'] : 0;
$total_pages = ceil($total_records / $limit);

$query_pegawai = "SELECT p.*, j.nama_jabatan, g.nama_golongan 
                  FROM pegawai p 
                  LEFT JOIN jabatan j ON p.id_jabatan = j.id_jabatan 
                  LEFT JOIN golongan g ON p.id_golongan = g.id_golongan 
                  $where_clause 
                  ORDER BY p.created_at DESC 
                  LIMIT $limit OFFSET $offset";

$pegawai_list = select($query_pegawai, $params);

// Ambil data jabatan dan golongan untuk dropdown
$jabatan_list = select("SELECT * FROM jabatan ORDER BY nama_jabatan");
$golongan_list = select("SELECT * FROM golongan ORDER BY nama_golongan");

include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-users me-2"></i>Data Pegawai</h2>
    <button class="btn btn-primary btn-custom" data-bs-toggle="modal" data-bs-target="#tambahPegawaiModal">
        <i class="fas fa-plus me-2"></i>Tambah Pegawai
    </button>
</div>

<!-- Search Form -->
<div class="card card-custom mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-8">
                <div class="input-group">
                    <span class="input-group-text">
                        <i class="fas fa-search"></i>
                    </span>
                    <input type="text" class="form-control form-control-custom" name="search" 
                           placeholder="Cari berdasarkan nama, NIP, atau jabatan..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-outline-primary btn-custom me-2">
                    <i class="fas fa-search me-1"></i>Cari
                </button>
                <a href="index.php" class="btn btn-outline-secondary btn-custom">
                    <i class="fas fa-refresh me-1"></i>Reset
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Data Pegawai Table -->
<div class="card card-custom">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">
            <i class="fas fa-list me-2"></i>Daftar Pegawai
            <span class="badge bg-light text-dark ms-2"><?php echo $total_records; ?> data</span>
        </h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 data-table">
                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>NIP</th>
                        <th>Nama Lengkap</th>
                        <th>Jabatan</th>
                        <th>Golongan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($pegawai_list)): ?>
                        <?php $no = $offset + 1; ?>
                        <?php foreach ($pegawai_list as $pegawai): ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><?php echo htmlspecialchars($pegawai['nip']); ?></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="avatar-sm bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3">
                                        <?php echo strtoupper(substr($pegawai['nama_lengkap'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <strong><?php echo htmlspecialchars($pegawai['nama_lengkap']); ?></strong>
                                        <br>
                                        <small class="text-muted"><?php echo htmlspecialchars($pegawai['email'] ?? '-'); ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($pegawai['nama_jabatan'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($pegawai['nama_golongan'] ?? '-'); ?></td>
                            <td>
                                <span class="badge bg-success"><?php echo $pegawai['status_aktif']; ?></span>
                            </td>
                            <td>
                                <div class="btn-group" role="group">
                                    <button class="btn btn-sm btn-outline-info" onclick="viewPegawai(<?php echo $pegawai['id_pegawai']; ?>)" title="Lihat Detail">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-warning" onclick="editPegawai(<?php echo $pegawai['id_pegawai']; ?>)" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="deletePegawai(<?php echo $pegawai['id_pegawai']; ?>)" title="Hapus">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-4">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <p class="text-muted">Tidak ada data pegawai ditemukan</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="card-footer">
        <nav aria-label="Page navigation">
            <ul class="pagination justify-content-center mb-0">
                <?php if ($page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>">Previous</a>
                </li>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                </li>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>">Next</a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<!-- Modal Tambah Pegawai -->
<div class="modal fade" id="tambahPegawaiModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-user-plus me-2"></i>Tambah Pegawai Baru
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formTambahPegawai" method="POST" action="process.php" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="action" value="create">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="nip" class="form-label">NIP <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-custom" id="nip" name="nip" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="nama_lengkap" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-custom" id="nama_lengkap" name="nama_lengkap" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control form-control-custom" id="email" name="email">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="no_telepon" class="form-label">No. Telepon</label>
                            <input type="text" class="form-control form-control-custom" id="no_telepon" name="no_telepon">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="id_jabatan" class="form-label">Jabatan</label>
                            <select class="form-select form-control-custom" id="id_jabatan" name="id_jabatan">
                                <option value="">Pilih Jabatan</option>
                                <?php foreach ($jabatan_list as $jabatan): ?>
                                <option value="<?php echo $jabatan['id_jabatan']; ?>">
                                    <?php echo htmlspecialchars($jabatan['nama_jabatan']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="id_golongan" class="form-label">Golongan</label>
                            <select class="form-select form-control-custom" id="id_golongan" name="id_golongan">
                                <option value="">Pilih Golongan</option>
                                <?php foreach ($golongan_list as $golongan): ?>
                                <option value="<?php echo $golongan['id_golongan']; ?>">
                                    <?php echo htmlspecialchars($golongan['nama_golongan']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="tanggal_lahir" class="form-label">Tanggal Lahir</label>
                            <input type="date" class="form-control form-control-custom" id="tanggal_lahir" name="tanggal_lahir">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="tanggal_masuk" class="form-label">Tanggal Masuk <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-custom" id="tanggal_masuk" name="tanggal_masuk" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="alamat" class="form-label">Alamat</label>
                        <textarea class="form-control form-control-custom" id="alamat" name="alamat" rows="3"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="foto" class="form-label">Foto</label>
                        <input type="file" class="form-control form-control-custom" id="foto" name="foto" accept="image/*">
                        <div class="form-text">Format: JPG, PNG, GIF. Maksimal 2MB</div>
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

<style>
.avatar-sm {
    width: 40px;
    height: 40px;
    font-size: 16px;
    font-weight: bold;
}
</style>

<script>
function viewPegawai(id) {
    // Implementasi view pegawai
    alert('View pegawai ID: ' + id);
}

function editPegawai(id) {
    // Implementasi edit pegawai
    alert('Edit pegawai ID: ' + id);
}

function deletePegawai(id) {
    if (confirmDelete('Apakah Anda yakin ingin menghapus data pegawai ini?')) {
        // Implementasi delete pegawai
        window.location.href = 'process.php?action=delete&id=' + id;
    }
}
</script>

<?php include '../../includes/footer.php'; ?>
