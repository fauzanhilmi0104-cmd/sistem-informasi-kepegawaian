<?php
require_once 'config/database.php';

$page_title = 'Data Pegawai - Sistem Kepegawaian SMP';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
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
                  ORDER BY p.nama_lengkap ASC 
                  LIMIT $limit OFFSET $offset";

$pegawai_list = select($query_pegawai, $params);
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
        .avatar-sm {
            width: 50px;
            height: 50px;
            font-size: 18px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <!-- Public Header -->
    <div class="public-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1><i class="fas fa-users me-3"></i>Data Pegawai SMP</h1>
                    <p class="mb-0">Daftar Lengkap Pegawai Sekolah Menengah Pertama</p>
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

    <div class="container">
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
                        <button type="submit" class="btn btn-primary me-2">
                            <i class="fas fa-search me-1"></i>Cari
                        </button>
                        <a href="data_pegawai_public.php" class="btn btn-outline-secondary">
                            <i class="fas fa-refresh me-1"></i>Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Data Pegawai -->
        <div class="card card-custom">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="fas fa-list me-2"></i>Daftar Pegawai
                    <span class="badge bg-light text-dark ms-2"><?php echo $total_records; ?> data</span>
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>NIP</th>
                                <th>Nama Lengkap</th>
                                <th>Jabatan</th>
                                <th>Golongan</th>
                                <th>Email</th>
                                <th>No. Telepon</th>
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
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($pegawai['nama_jabatan'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($pegawai['nama_golongan'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($pegawai['email'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($pegawai['no_telepon'] ?? '-'); ?></td>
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
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>

