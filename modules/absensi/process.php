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
        createAbsensi();
        break;
    case 'update':
        updateAbsensi();
        break;
    case 'delete':
        deleteAbsensi();
        break;
    default:
        header('Location: index.php');
        exit();
}

function createAbsensi() {
    global $pdo;
    
    try {
        // Validasi input
        $id_pegawai = $_POST['id_pegawai'] ?? '';
        $tanggal = $_POST['tanggal'] ?? '';
        $jam_masuk = $_POST['jam_masuk'] ?? null;
        $jam_keluar = $_POST['jam_keluar'] ?? null;
        $status_kehadiran = $_POST['status_kehadiran'] ?? '';
        $keterangan = cleanInput($_POST['keterangan'] ?? '');
        
        // Validasi required fields
        if (empty($id_pegawai) || empty($tanggal) || empty($status_kehadiran)) {
            $_SESSION['error'] = "Pegawai, tanggal, dan status kehadiran harus diisi!";
            header('Location: index.php');
            exit();
        }
        
        // Cek apakah sudah ada absensi untuk pegawai di tanggal tersebut
        $check_absensi = selectOne("SELECT id_absensi FROM absensi WHERE id_pegawai = :id_pegawai AND tanggal = :tanggal", 
                                  ['id_pegawai' => $id_pegawai, 'tanggal' => $tanggal]);
        if ($check_absensi) {
            $_SESSION['error'] = "Pegawai sudah memiliki data absensi untuk tanggal tersebut!";
            header('Location: index.php');
            exit();
        }
        
        // Validasi jam masuk dan keluar
        if ($jam_masuk && $jam_keluar && strtotime($jam_keluar) <= strtotime($jam_masuk)) {
            $_SESSION['error'] = "Jam keluar harus lebih besar dari jam masuk!";
            header('Location: index.php');
            exit();
        }
        
        // Data untuk insert
        $absensi_data = [
            'id_pegawai' => $id_pegawai,
            'tanggal' => $tanggal,
            'jam_masuk' => $jam_masuk ?: null,
            'jam_keluar' => $jam_keluar ?: null,
            'status_kehadiran' => $status_kehadiran,
            'keterangan' => $keterangan ?: null,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        // Insert data
        $absensi_id = insert('absensi', $absensi_data);
        
        if ($absensi_id) {
            // Log aktivitas
            $pegawai = selectOne("SELECT nama_lengkap FROM pegawai WHERE id_pegawai = :id", ['id' => $id_pegawai]);
            $nama_pegawai = $pegawai ? $pegawai['nama_lengkap'] : 'Unknown';
            logActivity('CREATE_ABSENSI', "Menambah data absensi: $nama_pegawai - $tanggal", $_SESSION['user_id']);
            
            $_SESSION['success'] = "Data absensi berhasil ditambahkan!";
        } else {
            $_SESSION['error'] = "Gagal menambahkan data absensi!";
        }
        
    } catch (Exception $e) {
        error_log("Create Absensi Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem!";
    }
    
    header('Location: index.php');
    exit();
}

function updateAbsensi() {
    global $pdo;
    
    try {
        $absensi_id = $_POST['id_absensi'] ?? '';
        
        if (empty($absensi_id)) {
            $_SESSION['error'] = "ID absensi tidak valid!";
            header('Location: index.php');
            exit();
        }
        
        // Validasi input
        $id_pegawai = $_POST['id_pegawai'] ?? '';
        $tanggal = $_POST['tanggal'] ?? '';
        $jam_masuk = $_POST['jam_masuk'] ?? null;
        $jam_keluar = $_POST['jam_keluar'] ?? null;
        $status_kehadiran = $_POST['status_kehadiran'] ?? '';
        $keterangan = cleanInput($_POST['keterangan'] ?? '');
        
        // Validasi required fields
        if (empty($id_pegawai) || empty($tanggal) || empty($status_kehadiran)) {
            $_SESSION['error'] = "Pegawai, tanggal, dan status kehadiran harus diisi!";
            header('Location: index.php');
            exit();
        }
        
        // Cek apakah sudah ada absensi untuk pegawai di tanggal tersebut (kecuali untuk absensi yang sama)
        $check_absensi = selectOne("SELECT id_absensi FROM absensi WHERE id_pegawai = :id_pegawai AND tanggal = :tanggal AND id_absensi != :id", 
                                  ['id_pegawai' => $id_pegawai, 'tanggal' => $tanggal, 'id' => $absensi_id]);
        if ($check_absensi) {
            $_SESSION['error'] = "Pegawai sudah memiliki data absensi untuk tanggal tersebut!";
            header('Location: index.php');
            exit();
        }
        
        // Validasi jam masuk dan keluar
        if ($jam_masuk && $jam_keluar && strtotime($jam_keluar) <= strtotime($jam_masuk)) {
            $_SESSION['error'] = "Jam keluar harus lebih besar dari jam masuk!";
            header('Location: index.php');
            exit();
        }
        
        // Data untuk update
        $absensi_data = [
            'id_pegawai' => $id_pegawai,
            'tanggal' => $tanggal,
            'jam_masuk' => $jam_masuk ?: null,
            'jam_keluar' => $jam_keluar ?: null,
            'status_kehadiran' => $status_kehadiran,
            'keterangan' => $keterangan ?: null,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        // Update data
        $success = update('absensi', $absensi_data, ['id_absensi' => $absensi_id]);
        
        if ($success) {
            // Log aktivitas
            $pegawai = selectOne("SELECT nama_lengkap FROM pegawai WHERE id_pegawai = :id", ['id' => $id_pegawai]);
            $nama_pegawai = $pegawai ? $pegawai['nama_lengkap'] : 'Unknown';
            logActivity('UPDATE_ABSENSI', "Mengupdate data absensi: $nama_pegawai - $tanggal", $_SESSION['user_id']);
            
            $_SESSION['success'] = "Data absensi berhasil diupdate!";
        } else {
            $_SESSION['error'] = "Gagal mengupdate data absensi!";
        }
        
    } catch (Exception $e) {
        error_log("Update Absensi Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem!";
    }
    
    header('Location: index.php');
    exit();
}

function deleteAbsensi() {
    global $pdo;
    
    try {
        $absensi_id = $_GET['id'] ?? '';
        
        if (empty($absensi_id)) {
            $_SESSION['error'] = "ID absensi tidak valid!";
            header('Location: index.php');
            exit();
        }
        
        // Ambil data absensi untuk log
        $absensi = selectOne("SELECT a.*, p.nama_lengkap FROM absensi a 
                             JOIN pegawai p ON a.id_pegawai = p.id_pegawai 
                             WHERE a.id_absensi = :id", ['id' => $absensi_id]);
        
        if (!$absensi) {
            $_SESSION['error'] = "Data absensi tidak ditemukan!";
            header('Location: index.php');
            exit();
        }
        
        // Delete data
        $success = delete('absensi', ['id_absensi' => $absensi_id]);
        
        if ($success) {
            // Log aktivitas
            logActivity('DELETE_ABSENSI', "Menghapus data absensi: {$absensi['nama_lengkap']} - {$absensi['tanggal']}", $_SESSION['user_id']);
            
            $_SESSION['success'] = "Data absensi berhasil dihapus!";
        } else {
            $_SESSION['error'] = "Gagal menghapus data absensi!";
        }
        
    } catch (Exception $e) {
        error_log("Delete Absensi Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem!";
    }
    
    header('Location: index.php');
    exit();
}
?>
