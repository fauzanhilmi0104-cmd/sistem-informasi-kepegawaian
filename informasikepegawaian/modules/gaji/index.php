<?php
session_start();

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../modules/auth/login.php');
    exit();
}

require_once '../../config/database.php';

$page_title = 'Data Gaji';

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

include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-money-bill-wave me-2"></i>Data Gaji</h2>
    <button class="btn btn-primary btn-custom" data-bs-toggle="modal" data-bs-target="#tambahGajiModal">
        <i class="fas fa-plus me-2"></i>Hitung Gaji
    </button>
</div>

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
            <table class="table table-hover mb-0 data-table">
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
                        <th>Aksi</th>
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
                            <td>
                                <div class="btn-group" role="group">
                                    <button class="btn btn-sm btn-outline-info" onclick="viewGaji(<?php echo $gaji['id_gaji']; ?>)" title="Lihat Detail">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-primary" onclick="printSlipGaji(<?php echo $gaji['id_gaji']; ?>)" title="Cetak Slip">
                                        <i class="fas fa-print"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-warning" onclick="editGaji(<?php echo $gaji['id_gaji']; ?>)" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <?php if ($gaji['status_pembayaran'] == 'Belum Lunas'): ?>
                                    <button class="btn btn-sm btn-outline-success" onclick="updateStatusGaji(<?php echo $gaji['id_gaji']; ?>, 'Lunas')" title="Mark as Lunas">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <?php else: ?>
                                    <button class="btn btn-sm btn-outline-secondary" onclick="updateStatusGaji(<?php echo $gaji['id_gaji']; ?>, 'Belum Lunas')" title="Mark as Belum Lunas">
                                        <i class="fas fa-times"></i>
                                    </button>
                                    <?php endif; ?>
                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteGaji(<?php echo $gaji['id_gaji']; ?>)" title="Hapus">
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
                                <p class="text-muted">Tidak ada data gaji untuk periode ini</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah Gaji -->
<div class="modal fade" id="tambahGajiModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-calculator me-2"></i>Hitung Gaji Pegawai
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formTambahGaji" method="POST" action="process.php">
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
                            <label for="tanggal_gaji" class="form-label">Tanggal Gaji <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-custom" id="tanggal_gaji" name="tanggal_gaji" 
                                   value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="gaji_pokok" class="form-label">Gaji Pokok <span class="text-danger">*</span></label>
                            <input type="number" class="form-control form-control-custom" id="gaji_pokok" name="gaji_pokok" 
                                   min="0" step="1000" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="tunjangan_jabatan" class="form-label">Tunjangan Jabatan</label>
                            <input type="number" class="form-control form-control-custom" id="tunjangan_jabatan" name="tunjangan_jabatan" 
                                   min="0" step="1000" value="0">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="tunjangan_keluarga" class="form-label">Tunjangan Keluarga</label>
                            <input type="number" class="form-control form-control-custom" id="tunjangan_keluarga" name="tunjangan_keluarga" 
                                   min="0" step="1000" value="0">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="tunjangan_transport" class="form-label">Tunjangan Transport</label>
                            <input type="number" class="form-control form-control-custom" id="tunjangan_transport" name="tunjangan_transport" 
                                   min="0" step="1000" value="0">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="bonus" class="form-label">Bonus</label>
                            <input type="number" class="form-control form-control-custom" id="bonus" name="bonus" 
                                   min="0" step="1000" value="0">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="potongan_absensi" class="form-label">Potongan Absensi</label>
                            <input type="number" class="form-control form-control-custom" id="potongan_absensi" name="potongan_absensi" 
                                   min="0" step="1000" value="0">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="potongan_cuti" class="form-label">Potongan Cuti</label>
                            <input type="number" class="form-control form-control-custom" id="potongan_cuti" name="potongan_cuti" 
                                   min="0" step="1000" value="0">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="potongan_lainnya" class="form-label">Potongan Lainnya</label>
                            <input type="number" class="form-control form-control-custom" id="potongan_lainnya" name="potongan_lainnya" 
                                   min="0" step="1000" value="0">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="keterangan" class="form-label">Keterangan</label>
                        <textarea class="form-control form-control-custom" id="keterangan" name="keterangan" rows="2" 
                                  placeholder="Keterangan tambahan..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-calculator me-2"></i>Hitung & Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function viewGaji(id) {
    // Implementasi view gaji
    alert('View gaji ID: ' + id);
}

function editGaji(id) {
    // Implementasi edit gaji
    alert('Edit gaji ID: ' + id);
}

function printSlipGaji(id) {
    window.open('slip_gaji.php?id=' + id, '_blank');
}

function deleteGaji(id) {
    if (confirmDelete('Apakah Anda yakin ingin menghapus data gaji ini?')) {
        window.location.href = 'process.php?action=delete&id=' + id;
    }
}

function updateStatusGaji(id, status) {
    const statusText = status === 'Lunas' ? 'Lunas' : 'Belum Lunas';
    if (confirm(`Apakah Anda yakin ingin mengubah status gaji menjadi "${statusText}"?`)) {
        // Kirim AJAX request
        const formData = new FormData();
        formData.append('action', 'update_status');
        formData.append('id_gaji', id);
        formData.append('status_pembayaran', status);
        
        fetch('update_status.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                location.reload(); // Reload halaman untuk update tampilan
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Terjadi kesalahan saat mengupdate status gaji!');
        });
    }
}

// Auto calculate gaji bersih
function calculateGajiBersih() {
    const gajiPokok = parseFloat(document.getElementById('gaji_pokok').value) || 0;
    const tunjanganJabatan = parseFloat(document.getElementById('tunjangan_jabatan').value) || 0;
    const tunjanganKeluarga = parseFloat(document.getElementById('tunjangan_keluarga').value) || 0;
    const tunjanganTransport = parseFloat(document.getElementById('tunjangan_transport').value) || 0;
    const bonus = parseFloat(document.getElementById('bonus').value) || 0;
    const potonganAbsensi = parseFloat(document.getElementById('potongan_absensi').value) || 0;
    const potonganCuti = parseFloat(document.getElementById('potongan_cuti').value) || 0;
    const potonganLainnya = parseFloat(document.getElementById('potongan_lainnya').value) || 0;
    
    const totalPendapatan = gajiPokok + tunjanganJabatan + tunjanganKeluarga + tunjanganTransport + bonus;
    const totalPotongan = potonganAbsensi + potonganCuti + potonganLainnya;
    const gajiBersih = totalPendapatan - totalPotongan;
    
    // Tampilkan preview (opsional)
    console.log('Gaji Bersih: Rp ' + gajiBersih.toLocaleString('id-ID'));
}

// Event listeners untuk auto calculate
document.addEventListener('DOMContentLoaded', function() {
    const inputs = ['gaji_pokok', 'tunjangan_jabatan', 'tunjangan_keluarga', 'tunjangan_transport', 'bonus', 'potongan_absensi', 'potongan_cuti', 'potongan_lainnya'];
    inputs.forEach(function(inputId) {
        document.getElementById(inputId).addEventListener('input', calculateGajiBersih);
    });
});
</script>

<?php include '../../includes/footer.php'; ?>
