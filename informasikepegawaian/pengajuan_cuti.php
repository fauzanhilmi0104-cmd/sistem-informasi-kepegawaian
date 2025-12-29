<?php
require_once 'config/database.php';

$page_title = 'Pengajuan Cuti - Sistem Kepegawaian SMP';

$success_message = '';
$error_message = '';

// Inisialisasi variabel form
$id_pegawai = $jenis_cuti = $tanggal_mulai = $tanggal_selesai = $alasan = $alamat_cuti = '';

// Ambil data pegawai untuk dropdown
$pegawai_list = select("SELECT id_pegawai, nama_lengkap, nip FROM pegawai WHERE status_aktif = 'Aktif' ORDER BY nama_lengkap");

if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_pegawai = $_POST['id_pegawai'] ?? '';
    $jenis_cuti = cleanInput($_POST['jenis_cuti'] ?? '');
    $tanggal_mulai = $_POST['tanggal_mulai'] ?? '';
    $tanggal_selesai = $_POST['tanggal_selesai'] ?? '';
    $alasan = cleanInput($_POST['alasan'] ?? '');
    $alamat_cuti = cleanInput($_POST['alamat_cuti'] ?? '');
    
    // Validasi input
    if (empty($id_pegawai) || empty($jenis_cuti) || empty($tanggal_mulai) || empty($tanggal_selesai) || empty($alasan)) {
        $error_message = "Semua field wajib harus diisi!";
    } elseif (strtotime($tanggal_selesai) < strtotime($tanggal_mulai)) {
        $error_message = "Tanggal selesai tidak boleh lebih kecil dari tanggal mulai!";
    } else {
        try {
            // Cek apakah ada cuti yang overlap
            $check_overlap = selectOne("SELECT id_cuti FROM cuti 
                                       WHERE id_pegawai = :id_pegawai 
                                       AND status_persetujuan IN ('Menunggu', 'Disetujui')
                                       AND (
                                           (tanggal_mulai <= :tanggal_mulai AND tanggal_selesai >= :tanggal_mulai) OR
                                           (tanggal_mulai <= :tanggal_selesai AND tanggal_selesai >= :tanggal_selesai) OR
                                           (tanggal_mulai >= :tanggal_mulai AND tanggal_selesai <= :tanggal_selesai)
                                       )", [
                'id_pegawai' => $id_pegawai,
                'tanggal_mulai' => $tanggal_mulai,
                'tanggal_selesai' => $tanggal_selesai
            ]);
            
            if ($check_overlap) {
                $error_message = "Pegawai sudah memiliki cuti yang overlap dengan periode yang diajukan!";
            } else {
                // Insert data cuti
                $cuti_data = [
                    'id_pegawai' => $id_pegawai,
                    'jenis_cuti' => $jenis_cuti,
                    'tanggal_mulai' => $tanggal_mulai,
                    'tanggal_selesai' => $tanggal_selesai,
                    'alasan' => $alasan,
                    'alamat_cuti' => $alamat_cuti ?: null,
                    'status_persetujuan' => 'Menunggu',
                    'created_at' => date('Y-m-d H:i:s')
                ];
                
                $cuti_id = insert('cuti', $cuti_data);
                
                if ($cuti_id) {
                    $success_message = "Pengajuan cuti berhasil diajukan! Silakan tunggu persetujuan dari admin.";
                    // Reset form
                    $id_pegawai = $jenis_cuti = $tanggal_mulai = $tanggal_selesai = $alasan = $alamat_cuti = '';
                } else {
                    $error_message = "Gagal mengajukan cuti!";
                }
            }
        } catch (Exception $e) {
            $error_message = "Terjadi kesalahan sistem!";
            error_log("Pengajuan Cuti Error: " . $e->getMessage());
        }
    }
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
                    <h1><i class="fas fa-calendar-plus me-3"></i>Pengajuan Cuti</h1>
                    <p class="mb-0">Ajukan cuti untuk pegawai Sekolah Menengah Pertama</p>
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
                        <a class="nav-link" href="data_gaji_public.php">
                            <i class="fas fa-money-bill-wave me-2"></i> Gaji
                        </a>
                        <a class="nav-link active" href="pengajuan_cuti.php">
                            <i class="fas fa-calendar-plus me-2"></i> Ajukan Cuti
                        </a>
                    </nav>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <div class="container-fluid p-4">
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

                    <!-- Form Pengajuan Cuti -->
                    <div class="card card-custom">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">
                                <i class="fas fa-calendar-plus me-2"></i>Form Pengajuan Cuti
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" id="formPengajuanCuti">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="id_pegawai" class="form-label">Pegawai <span class="text-danger">*</span></label>
                                        <select class="form-select form-control-custom" id="id_pegawai" name="id_pegawai" required>
                                            <option value="">Pilih Pegawai</option>
                                            <?php foreach ($pegawai_list as $pegawai): ?>
                                            <option value="<?php echo $pegawai['id_pegawai']; ?>" 
                                                    <?php echo $id_pegawai == $pegawai['id_pegawai'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($pegawai['nama_lengkap'] . ' (' . $pegawai['nip'] . ')'); ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="jenis_cuti" class="form-label">Jenis Cuti <span class="text-danger">*</span></label>
                                        <select class="form-select form-control-custom" id="jenis_cuti" name="jenis_cuti" required>
                                            <option value="">Pilih Jenis Cuti</option>
                                            <option value="Cuti Tahunan" <?php echo $jenis_cuti == 'Cuti Tahunan' ? 'selected' : ''; ?>>Cuti Tahunan</option>
                                            <option value="Cuti Sakit" <?php echo $jenis_cuti == 'Cuti Sakit' ? 'selected' : ''; ?>>Cuti Sakit</option>
                                            <option value="Cuti Melahirkan" <?php echo $jenis_cuti == 'Cuti Melahirkan' ? 'selected' : ''; ?>>Cuti Melahirkan</option>
                                            <option value="Cuti Khusus" <?php echo $jenis_cuti == 'Cuti Khusus' ? 'selected' : ''; ?>>Cuti Khusus</option>
                                            <option value="Cuti Besar" <?php echo $jenis_cuti == 'Cuti Besar' ? 'selected' : ''; ?>>Cuti Besar</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="tanggal_mulai" class="form-label">Tanggal Mulai <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control form-control-custom" id="tanggal_mulai" name="tanggal_mulai" 
                                               value="<?php echo $tanggal_mulai; ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="tanggal_selesai" class="form-label">Tanggal Selesai <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control form-control-custom" id="tanggal_selesai" name="tanggal_selesai" 
                                               value="<?php echo $tanggal_selesai; ?>" required>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="alasan" class="form-label">Alasan Cuti <span class="text-danger">*</span></label>
                                    <textarea class="form-control form-control-custom" id="alasan" name="alasan" rows="3" required 
                                              placeholder="Jelaskan alasan pengajuan cuti..."><?php echo htmlspecialchars($alasan); ?></textarea>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="alamat_cuti" class="form-label">Alamat Selama Cuti</label>
                                    <textarea class="form-control form-control-custom" id="alamat_cuti" name="alamat_cuti" rows="2" 
                                              placeholder="Alamat tempat tinggal selama cuti..."><?php echo htmlspecialchars($alamat_cuti); ?></textarea>
                                </div>
                                
                                <div class="text-end">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fas fa-paper-plane me-2"></i>Ajukan Cuti
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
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

        // Validasi form
        document.getElementById('formPengajuanCuti').addEventListener('submit', function(e) {
            const tanggalMulai = document.getElementById('tanggal_mulai').value;
            const tanggalSelesai = document.getElementById('tanggal_selesai').value;
            const today = new Date().toISOString().split('T')[0];
            
            if (tanggalMulai < today) {
                e.preventDefault();
                alert('Tanggal mulai tidak boleh lebih kecil dari hari ini!');
                return false;
            }
            
            if (tanggalSelesai < tanggalMulai) {
                e.preventDefault();
                alert('Tanggal selesai tidak boleh lebih kecil dari tanggal mulai!');
                return false;
            }
        });
    </script>
</body>
</html>
