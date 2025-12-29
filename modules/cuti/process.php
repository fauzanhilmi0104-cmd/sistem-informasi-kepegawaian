<?php
session_start();

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../modules/auth/login.php');
    exit();
}

require_once '../../config/database.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'create':
        createCuti();
        break;
    case 'update':
        updateCuti();
        break;
    case 'approve':
        approveCuti();
        break;
    case 'reject':
        rejectCuti();
        break;
    case 'delete':
        deleteCuti();
        break;
    default:
        header('Location: index.php');
        exit();
}

function createCuti() {
    global $pdo;
    
    try {
        // Validasi input
        $id_pegawai = $_POST['id_pegawai'] ?? '';
        $jenis_cuti = cleanInput($_POST['jenis_cuti'] ?? '');
        $tanggal_mulai = $_POST['tanggal_mulai'] ?? '';
        $tanggal_selesai = $_POST['tanggal_selesai'] ?? '';
        $alasan = cleanInput($_POST['alasan'] ?? '');
        $alamat_cuti = cleanInput($_POST['alamat_cuti'] ?? '');
        
        // Validasi required fields
        if (empty($id_pegawai) || empty($jenis_cuti) || empty($tanggal_mulai) || empty($tanggal_selesai) || empty($alasan)) {
            $_SESSION['error'] = "Semua field wajib harus diisi!";
            header('Location: index.php');
            exit();
        }
        
        // Validasi tanggal
        if (strtotime($tanggal_selesai) < strtotime($tanggal_mulai)) {
            $_SESSION['error'] = "Tanggal selesai tidak boleh lebih kecil dari tanggal mulai!";
            header('Location: index.php');
            exit();
        }
        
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
            $_SESSION['error'] = "Pegawai sudah memiliki cuti yang overlap dengan periode yang diajukan!";
            header('Location: index.php');
            exit();
        }
        
        // Data untuk insert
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
        
        // Insert data
        $cuti_id = insert('cuti', $cuti_data);
        
        if ($cuti_id) {
            // Log aktivitas
            $pegawai = selectOne("SELECT nama_lengkap FROM pegawai WHERE id_pegawai = :id", ['id' => $id_pegawai]);
            $nama_pegawai = $pegawai ? $pegawai['nama_lengkap'] : 'Unknown';
            logActivity('CREATE_CUTI', "Mengajukan cuti: $nama_pegawai - $jenis_cuti", $_SESSION['user_id']);
            
            $_SESSION['success'] = "Pengajuan cuti berhasil diajukan!";
        } else {
            $_SESSION['error'] = "Gagal mengajukan cuti!";
        }
        
    } catch (Exception $e) {
        error_log("Create Cuti Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem!";
    }
    
    header('Location: index.php');
    exit();
}

function updateCuti() {
    global $pdo;
    
    try {
        $cuti_id = $_POST['id_cuti'] ?? '';
        
        if (empty($cuti_id)) {
            $_SESSION['error'] = "ID cuti tidak valid!";
            header('Location: index.php');
            exit();
        }
        
        // Validasi input
        $id_pegawai = $_POST['id_pegawai'] ?? '';
        $jenis_cuti = cleanInput($_POST['jenis_cuti'] ?? '');
        $tanggal_mulai = $_POST['tanggal_mulai'] ?? '';
        $tanggal_selesai = $_POST['tanggal_selesai'] ?? '';
        $alasan = cleanInput($_POST['alasan'] ?? '');
        $alamat_cuti = cleanInput($_POST['alamat_cuti'] ?? '');
        
        // Validasi required fields
        if (empty($id_pegawai) || empty($jenis_cuti) || empty($tanggal_mulai) || empty($tanggal_selesai) || empty($alasan)) {
            $_SESSION['error'] = "Semua field wajib harus diisi!";
            header('Location: index.php');
            exit();
        }
        
        // Validasi tanggal
        if (strtotime($tanggal_selesai) < strtotime($tanggal_mulai)) {
            $_SESSION['error'] = "Tanggal selesai tidak boleh lebih kecil dari tanggal mulai!";
            header('Location: index.php');
            exit();
        }
        
        // Data untuk update
        $cuti_data = [
            'id_pegawai' => $id_pegawai,
            'jenis_cuti' => $jenis_cuti,
            'tanggal_mulai' => $tanggal_mulai,
            'tanggal_selesai' => $tanggal_selesai,
            'alasan' => $alasan,
            'alamat_cuti' => $alamat_cuti ?: null,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        // Update data
        $success = update('cuti', $cuti_data, ['id_cuti' => $cuti_id]);
        
        if ($success) {
            // Log aktivitas
            $pegawai = selectOne("SELECT nama_lengkap FROM pegawai WHERE id_pegawai = :id", ['id' => $id_pegawai]);
            $nama_pegawai = $pegawai ? $pegawai['nama_lengkap'] : 'Unknown';
            logActivity('UPDATE_CUTI', "Mengupdate pengajuan cuti: $nama_pegawai - $jenis_cuti", $_SESSION['user_id']);
            
            $_SESSION['success'] = "Data cuti berhasil diupdate!";
        } else {
            $_SESSION['error'] = "Gagal mengupdate data cuti!";
        }
        
    } catch (Exception $e) {
        error_log("Update Cuti Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem!";
    }
    
    header('Location: index.php');
    exit();
}

function approveCuti() {
    global $pdo;
    
    try {
        $cuti_id = $_GET['id'] ?? '';
        
        if (empty($cuti_id)) {
            $_SESSION['error'] = "ID cuti tidak valid!";
            header('Location: index.php');
            exit();
        }
        
        // Update status menjadi disetujui
        $success = update('cuti', 
                         ['status_persetujuan' => 'Disetujui', 
                          'tanggal_persetujuan' => date('Y-m-d H:i:s'),
                          'updated_at' => date('Y-m-d H:i:s')], 
                         ['id_cuti' => $cuti_id]);
        
        if ($success) {
            // Log aktivitas
            $cuti = selectOne("SELECT c.*, p.nama_lengkap FROM cuti c 
                              JOIN pegawai p ON c.id_pegawai = p.id_pegawai 
                              WHERE c.id_cuti = :id", ['id' => $cuti_id]);
            logActivity('APPROVE_CUTI', "Menyetujui cuti: {$cuti['nama_lengkap']} - {$cuti['jenis_cuti']}", $_SESSION['user_id']);
            
            $_SESSION['success'] = "Pengajuan cuti berhasil disetujui!";
        } else {
            $_SESSION['error'] = "Gagal menyetujui pengajuan cuti!";
        }
        
    } catch (Exception $e) {
        error_log("Approve Cuti Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem!";
    }
    
    header('Location: index.php');
    exit();
}

function rejectCuti() {
    global $pdo;
    
    try {
        $cuti_id = $_GET['id'] ?? '';
        $reason = cleanInput($_GET['reason'] ?? '');
        
        if (empty($cuti_id)) {
            $_SESSION['error'] = "ID cuti tidak valid!";
            header('Location: index.php');
            exit();
        }
        
        // Update status menjadi ditolak
        $success = update('cuti', 
                         ['status_persetujuan' => 'Ditolak', 
                          'alasan_penolakan' => $reason,
                          'tanggal_persetujuan' => date('Y-m-d H:i:s'),
                          'updated_at' => date('Y-m-d H:i:s')], 
                         ['id_cuti' => $cuti_id]);
        
        if ($success) {
            // Log aktivitas
            $cuti = selectOne("SELECT c.*, p.nama_lengkap FROM cuti c 
                              JOIN pegawai p ON c.id_pegawai = p.id_pegawai 
                              WHERE c.id_cuti = :id", ['id' => $cuti_id]);
            logActivity('REJECT_CUTI', "Menolak cuti: {$cuti['nama_lengkap']} - {$cuti['jenis_cuti']}", $_SESSION['user_id']);
            
            $_SESSION['success'] = "Pengajuan cuti berhasil ditolak!";
        } else {
            $_SESSION['error'] = "Gagal menolak pengajuan cuti!";
        }
        
    } catch (Exception $e) {
        error_log("Reject Cuti Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem!";
    }
    
    header('Location: index.php');
    exit();
}

function deleteCuti() {
    global $pdo;
    
    try {
        $cuti_id = $_GET['id'] ?? '';
        
        if (empty($cuti_id)) {
            $_SESSION['error'] = "ID cuti tidak valid!";
            header('Location: index.php');
            exit();
        }
        
        // Ambil data cuti untuk log
        $cuti = selectOne("SELECT c.*, p.nama_lengkap FROM cuti c 
                          JOIN pegawai p ON c.id_pegawai = p.id_pegawai 
                          WHERE c.id_cuti = :id", ['id' => $cuti_id]);
        
        if (!$cuti) {
            $_SESSION['error'] = "Data cuti tidak ditemukan!";
            header('Location: index.php');
            exit();
        }
        
        // Delete data
        $success = delete('cuti', ['id_cuti' => $cuti_id]);
        
        if ($success) {
            // Log aktivitas
            logActivity('DELETE_CUTI', "Menghapus pengajuan cuti: {$cuti['nama_lengkap']} - {$cuti['jenis_cuti']}", $_SESSION['user_id']);
            
            $_SESSION['success'] = "Data cuti berhasil dihapus!";
        } else {
            $_SESSION['error'] = "Gagal menghapus data cuti!";
        }
        
    } catch (Exception $e) {
        error_log("Delete Cuti Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem!";
    }
    
    header('Location: index.php');
    exit();
}
?>
