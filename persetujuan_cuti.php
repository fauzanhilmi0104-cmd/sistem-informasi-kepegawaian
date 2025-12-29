<?php
session_start();
require_once 'config/database.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: modules/auth/login.php');
    exit();
}

$page_title = 'Persetujuan Cuti - Admin Panel';

$success_message = '';
$error_message = '';

// Proses persetujuan/tolak cuti
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $id_cuti = $_POST['id_cuti'] ?? '';
    $action = $_POST['action'] ?? '';
    $catatan = cleanInput($_POST['catatan'] ?? '');
    
    if ($id_cuti && in_array($action, ['setujui', 'tolak'])) {
        try {
            $status = $action == 'setujui' ? 'Disetujui' : 'Ditolak';
            $updated_at = date('Y-m-d H:i:s');
            
            $update_data = [
                'status_persetujuan' => $status,
                'catatan_admin' => $catatan ?: null,
                'tanggal_persetujuan' => $updated_at,
                'updated_at' => $updated_at
            ];
            
            $result = update('cuti', $update_data, "id_cuti = :id_cuti", ['id_cuti' => $id_cuti]);
            
            if ($result) {
                // Log aktivitas
                logActivity('PERSETUJUAN_CUTI', "Cuti {$action} - ID: {$id_cuti}", $_SESSION['user_id']);
                
                $success_message = "Pengajuan cuti berhasil {$action}!";
            } else {
                $error_message = "Gagal memproses pengajuan cuti!";
            }
        } catch (Exception $e) {
            $error_message = "Terjadi kesalahan sistem!";
            error_log("Persetujuan Cuti Error: " . $e->getMessage());
        }
    }
}

// Ambil data cuti yang menunggu persetujuan
$cuti_pending = select("
    SELECT c.*, p.nama_lengkap, p.nip, p.jabatan 
    FROM cuti c 
    JOIN pegawai p ON c.id_pegawai = p.id_pegawai 
    WHERE c.status_persetujuan = 'Menunggu' 
    ORDER BY c.created_at DESC
");

// Ambil data cuti yang sudah diproses
$cuti_processed = select("
    SELECT c.*, p.nama_lengkap, p.nip, p.jabatan 
    FROM cuti c 
    JOIN pegawai p ON c.id_pegawai = p.id_pegawai 
    WHERE c.status_persetujuan IN ('Disetujui', 'Ditolak') 
    ORDER BY c.tanggal_persetujuan DESC 
    LIMIT 20
");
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
        .admin-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem 0;
            margin-bottom: 2rem;
        }
        .card-custom {
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border: none;
        }
        .status-badge {
            font-size: 0.8rem;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
        }
        .status-menunggu {
            background: #fff3cd;
            color: #856404;
        }
        .status-disetujui {
            background: #d4edda;
            color: #155724;
        }
        .status-ditolak {
            background: #f8d7da;
            color: #721c24;
        }
        .btn-action {
            padding: 0.3rem 0.8rem;
            font-size: 0.8rem;
            border-radius: 20px;
        }
        .table-custom {
            border-radius: 10px;
            overflow: hidden;
        }
        .table-custom th {
            background: #f8f9fa;
            border: none;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <!-- Admin Header -->
    <div class="admin-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1><i class="fas fa-clipboard-check me-3"></i>Persetujuan Cuti</h1>
                    <p class="mb-0">Kelola pengajuan cuti pegawai</p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="index_admin.php" class="btn btn-light me-2">
                        <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                    </a>
                    <a href="modules/auth/logout.php" class="btn btn-outline-light">
                        <i class="fas fa-sign-out-alt me-1"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <?php if ($success_message): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <?php echo $success_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <?php echo $error_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Cuti Menunggu Persetujuan -->
        <div class="card card-custom mb-4">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0">
                    <i class="fas fa-clock me-2"></i>Pengajuan Cuti Menunggu Persetujuan
                    <span class="badge bg-dark ms-2"><?php echo count($cuti_pending); ?></span>
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($cuti_pending)): ?>
                <div class="text-center py-4">
                    <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                    <h5>Tidak ada pengajuan cuti yang menunggu persetujuan</h5>
                    <p class="text-muted">Semua pengajuan cuti sudah diproses</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover table-custom">
                        <thead>
                            <tr>
                                <th>Pegawai</th>
                                <th>Jenis Cuti</th>
                                <th>Periode</th>
                                <th>Alasan</th>
                                <th>Tanggal Ajukan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cuti_pending as $cuti): ?>
                            <tr>
                                <td>
                                    <div>
                                        <strong><?php echo htmlspecialchars($cuti['nama_lengkap']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($cuti['nip']); ?></small><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($cuti['jabatan']); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-primary"><?php echo htmlspecialchars($cuti['jenis_cuti']); ?></span>
                                </td>
                                <td>
                                    <div>
                                        <strong><?php echo date('d/m/Y', strtotime($cuti['tanggal_mulai'])); ?></strong><br>
                                        <small class="text-muted">sampai</small><br>
                                        <strong><?php echo date('d/m/Y', strtotime($cuti['tanggal_selesai'])); ?></strong>
                                    </div>
                                </td>
                                <td>
                                    <div style="max-width: 200px;">
                                        <?php echo htmlspecialchars($cuti['alasan']); ?>
                                        <?php if ($cuti['alamat_cuti']): ?>
                                        <br><small class="text-muted"><strong>Alamat:</strong> <?php echo htmlspecialchars($cuti['alamat_cuti']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <?php echo date('d/m/Y H:i', strtotime($cuti['created_at'])); ?>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-success btn-action" 
                                                data-bs-toggle="modal" data-bs-target="#modalSetujui" 
                                                data-id="<?php echo $cuti['id_cuti']; ?>"
                                                data-nama="<?php echo htmlspecialchars($cuti['nama_lengkap']); ?>">
                                            <i class="fas fa-check me-1"></i>Setujui
                                        </button>
                                        <button type="button" class="btn btn-danger btn-action" 
                                                data-bs-toggle="modal" data-bs-target="#modalTolak" 
                                                data-id="<?php echo $cuti['id_cuti']; ?>"
                                                data-nama="<?php echo htmlspecialchars($cuti['nama_lengkap']); ?>">
                                            <i class="fas fa-times me-1"></i>Tolak
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Riwayat Persetujuan Cuti -->
        <div class="card card-custom">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0">
                    <i class="fas fa-history me-2"></i>Riwayat Persetujuan Cuti
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($cuti_processed)): ?>
                <div class="text-center py-4">
                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                    <h5>Belum ada riwayat persetujuan cuti</h5>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover table-custom">
                        <thead>
                            <tr>
                                <th>Pegawai</th>
                                <th>Jenis Cuti</th>
                                <th>Periode</th>
                                <th>Status</th>
                                <th>Tanggal Persetujuan</th>
                                <th>Catatan Admin</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cuti_processed as $cuti): ?>
                            <tr>
                                <td>
                                    <div>
                                        <strong><?php echo htmlspecialchars($cuti['nama_lengkap']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($cuti['nip']); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-primary"><?php echo htmlspecialchars($cuti['jenis_cuti']); ?></span>
                                </td>
                                <td>
                                    <div>
                                        <?php echo date('d/m/Y', strtotime($cuti['tanggal_mulai'])); ?><br>
                                        <small class="text-muted">sampai</small><br>
                                        <?php echo date('d/m/Y', strtotime($cuti['tanggal_selesai'])); ?>
                                    </div>
                                </td>
                                <td>
                                    <?php
                                    $status_class = '';
                                    switch ($cuti['status_persetujuan']) {
                                        case 'Disetujui':
                                            $status_class = 'status-disetujui';
                                            break;
                                        case 'Ditolak':
                                            $status_class = 'status-ditolak';
                                            break;
                                        default:
                                            $status_class = 'status-menunggu';
                                    }
                                    ?>
                                    <span class="badge status-badge <?php echo $status_class; ?>">
                                        <?php echo $cuti['status_persetujuan']; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php echo $cuti['tanggal_persetujuan'] ? date('d/m/Y H:i', strtotime($cuti['tanggal_persetujuan'])) : '-'; ?>
                                </td>
                                <td>
                                    <?php echo $cuti['catatan_admin'] ? htmlspecialchars($cuti['catatan_admin']) : '-'; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal Setujui -->
    <div class="modal fade" id="modalSetujui" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-check-circle me-2"></i>Setujui Pengajuan Cuti
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="setujui">
                        <input type="hidden" name="id_cuti" id="setujui_id_cuti">
                        <p>Apakah Anda yakin ingin menyetujui pengajuan cuti dari <strong id="setujui_nama"></strong>?</p>
                        <div class="mb-3">
                            <label for="catatan_setujui" class="form-label">Catatan (Opsional)</label>
                            <textarea class="form-control" id="catatan_setujui" name="catatan" rows="3" 
                                      placeholder="Berikan catatan untuk pegawai..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-check me-2"></i>Setujui
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Tolak -->
    <div class="modal fade" id="modalTolak" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-times-circle me-2"></i>Tolak Pengajuan Cuti
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="tolak">
                        <input type="hidden" name="id_cuti" id="tolak_id_cuti">
                        <p>Apakah Anda yakin ingin menolak pengajuan cuti dari <strong id="tolak_nama"></strong>?</p>
                        <div class="mb-3">
                            <label for="catatan_tolak" class="form-label">Alasan Penolakan <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="catatan_tolak" name="catatan" rows="3" required 
                                      placeholder="Berikan alasan penolakan..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-times me-2"></i>Tolak
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        // Modal Setujui
        document.getElementById('modalSetujui').addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const idCuti = button.getAttribute('data-id');
            const nama = button.getAttribute('data-nama');
            
            document.getElementById('setujui_id_cuti').value = idCuti;
            document.getElementById('setujui_nama').textContent = nama;
        });

        // Modal Tolak
        document.getElementById('modalTolak').addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const idCuti = button.getAttribute('data-id');
            const nama = button.getAttribute('data-nama');
            
            document.getElementById('tolak_id_cuti').value = idCuti;
            document.getElementById('tolak_nama').textContent = nama;
        });
    </script>
</body>
</html>

