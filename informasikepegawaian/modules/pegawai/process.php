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
        createPegawai();
        break;
    case 'update':
        updatePegawai();
        break;
    case 'delete':
        deletePegawai();
        break;
    default:
        header('Location: index.php');
        exit();
}

function createPegawai() {
    global $pdo;
    
    try {
        // Validasi input
        $nip = cleanInput($_POST['nip'] ?? '');
        $nama_lengkap = cleanInput($_POST['nama_lengkap'] ?? '');
        $email = cleanInput($_POST['email'] ?? '');
        $no_telepon = cleanInput($_POST['no_telepon'] ?? '');
        $id_jabatan = $_POST['id_jabatan'] ?? null;
        $id_golongan = $_POST['id_golongan'] ?? null;
        $tanggal_lahir = $_POST['tanggal_lahir'] ?? null;
        $tanggal_masuk = $_POST['tanggal_masuk'] ?? '';
        $alamat = cleanInput($_POST['alamat'] ?? '');
        
        // Validasi required fields
        if (empty($nip) || empty($nama_lengkap) || empty($tanggal_masuk)) {
            $_SESSION['error'] = "NIP, nama lengkap, dan tanggal masuk harus diisi!";
            header('Location: index.php');
            exit();
        }
        
        // Cek apakah NIP sudah ada
        $check_nip = selectOne("SELECT id_pegawai FROM pegawai WHERE nip = :nip", ['nip' => $nip]);
        if ($check_nip) {
            $_SESSION['error'] = "NIP sudah digunakan!";
            header('Location: index.php');
            exit();
        }
        
        // Cek apakah email sudah ada (jika diisi)
        if (!empty($email)) {
            $check_email = selectOne("SELECT id_pegawai FROM pegawai WHERE email = :email", ['email' => $email]);
            if ($check_email) {
                $_SESSION['error'] = "Email sudah digunakan!";
                header('Location: index.php');
                exit();
            }
        }
        
        // Handle upload foto
        $foto_path = null;
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
            $foto_path = uploadFoto($_FILES['foto']);
        }
        
        // Data untuk insert
        $pegawai_data = [
            'nip' => $nip,
            'nama_lengkap' => $nama_lengkap,
            'email' => $email ?: null,
            'no_telepon' => $no_telepon ?: null,
            'id_jabatan' => $id_jabatan ?: null,
            'id_golongan' => $id_golongan ?: null,
            'tanggal_lahir' => $tanggal_lahir ?: null,
            'tanggal_masuk' => $tanggal_masuk,
            'alamat' => $alamat ?: null,
            'foto' => $foto_path,
            'status_aktif' => 'Aktif',
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        // Insert data
        $pegawai_id = insert('pegawai', $pegawai_data);
        
        if ($pegawai_id) {
            // Log aktivitas
            logActivity('CREATE_PEGAWAI', "Menambah pegawai baru: $nama_lengkap ($nip)", $_SESSION['user_id']);
            
            $_SESSION['success'] = "Data pegawai berhasil ditambahkan!";
        } else {
            $_SESSION['error'] = "Gagal menambahkan data pegawai!";
        }
        
    } catch (Exception $e) {
        error_log("Create Pegawai Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem!";
    }
    
    header('Location: index.php');
    exit();
}

function updatePegawai() {
    global $pdo;
    
    try {
        $pegawai_id = $_POST['id_pegawai'] ?? '';
        
        if (empty($pegawai_id)) {
            $_SESSION['error'] = "ID pegawai tidak valid!";
            header('Location: index.php');
            exit();
        }
        
        // Validasi input
        $nip = cleanInput($_POST['nip'] ?? '');
        $nama_lengkap = cleanInput($_POST['nama_lengkap'] ?? '');
        $email = cleanInput($_POST['email'] ?? '');
        $no_telepon = cleanInput($_POST['no_telepon'] ?? '');
        $id_jabatan = $_POST['id_jabatan'] ?? null;
        $id_golongan = $_POST['id_golongan'] ?? null;
        $tanggal_lahir = $_POST['tanggal_lahir'] ?? null;
        $tanggal_masuk = $_POST['tanggal_masuk'] ?? '';
        $alamat = cleanInput($_POST['alamat'] ?? '');
        
        // Validasi required fields
        if (empty($nip) || empty($nama_lengkap) || empty($tanggal_masuk)) {
            $_SESSION['error'] = "NIP, nama lengkap, dan tanggal masuk harus diisi!";
            header('Location: index.php');
            exit();
        }
        
        // Cek apakah NIP sudah ada (kecuali untuk pegawai yang sama)
        $check_nip = selectOne("SELECT id_pegawai FROM pegawai WHERE nip = :nip AND id_pegawai != :id", 
                              ['nip' => $nip, 'id' => $pegawai_id]);
        if ($check_nip) {
            $_SESSION['error'] = "NIP sudah digunakan!";
            header('Location: index.php');
            exit();
        }
        
        // Cek apakah email sudah ada (jika diisi)
        if (!empty($email)) {
            $check_email = selectOne("SELECT id_pegawai FROM pegawai WHERE email = :email AND id_pegawai != :id", 
                                    ['email' => $email, 'id' => $pegawai_id]);
            if ($check_email) {
                $_SESSION['error'] = "Email sudah digunakan!";
                header('Location: index.php');
                exit();
            }
        }
        
        // Handle upload foto
        $foto_path = null;
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
            $foto_path = uploadFoto($_FILES['foto']);
        }
        
        // Data untuk update
        $pegawai_data = [
            'nip' => $nip,
            'nama_lengkap' => $nama_lengkap,
            'email' => $email ?: null,
            'no_telepon' => $no_telepon ?: null,
            'id_jabatan' => $id_jabatan ?: null,
            'id_golongan' => $id_golongan ?: null,
            'tanggal_lahir' => $tanggal_lahir ?: null,
            'tanggal_masuk' => $tanggal_masuk,
            'alamat' => $alamat ?: null,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        // Tambahkan foto jika ada
        if ($foto_path) {
            $pegawai_data['foto'] = $foto_path;
        }
        
        // Update data
        $success = update('pegawai', $pegawai_data, ['id_pegawai' => $pegawai_id]);
        
        if ($success) {
            // Log aktivitas
            logActivity('UPDATE_PEGAWAI', "Mengupdate data pegawai: $nama_lengkap ($nip)", $_SESSION['user_id']);
            
            $_SESSION['success'] = "Data pegawai berhasil diupdate!";
        } else {
            $_SESSION['error'] = "Gagal mengupdate data pegawai!";
        }
        
    } catch (Exception $e) {
        error_log("Update Pegawai Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem!";
    }
    
    header('Location: index.php');
    exit();
}

function deletePegawai() {
    global $pdo;
    
    try {
        $pegawai_id = $_GET['id'] ?? '';
        
        if (empty($pegawai_id)) {
            $_SESSION['error'] = "ID pegawai tidak valid!";
            header('Location: index.php');
            exit();
        }
        
        // Ambil data pegawai untuk log
        $pegawai = selectOne("SELECT nama_lengkap, nip FROM pegawai WHERE id_pegawai = :id", ['id' => $pegawai_id]);
        $nama_pegawai = $pegawai ? $pegawai['nama_lengkap'] : 'Unknown';
        $nip_pegawai = $pegawai ? $pegawai['nip'] : 'Unknown';
        
        if (!$pegawai) {
            $_SESSION['error'] = "Data pegawai tidak ditemukan!";
            header('Location: index.php');
            exit();
        }
        
        // Soft delete (ubah status menjadi tidak aktif)
        $success = update('pegawai', 
                         ['status_aktif' => 'Tidak Aktif', 'updated_at' => date('Y-m-d H:i:s')], 
                         ['id_pegawai' => $pegawai_id]);
        
        if ($success) {
            // Log aktivitas
            logActivity('DELETE_PEGAWAI', "Menghapus pegawai: $nama_pegawai ($nip_pegawai)", $_SESSION['user_id']);
            
            $_SESSION['success'] = "Data pegawai berhasil dihapus!";
        } else {
            $_SESSION['error'] = "Gagal menghapus data pegawai!";
        }
        
    } catch (Exception $e) {
        error_log("Delete Pegawai Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem!";
    }
    
    header('Location: index.php');
    exit();
}

function uploadFoto($file) {
    $upload_dir = '../../uploads/pegawai/';
    
    // Buat direktori jika belum ada
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Validasi file
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    $max_size = 2 * 1024 * 1024; // 2MB
    
    if (!in_array($file['type'], $allowed_types)) {
        throw new Exception("Format file tidak didukung. Gunakan JPG, PNG, atau GIF.");
    }
    
    if ($file['size'] > $max_size) {
        throw new Exception("Ukuran file terlalu besar. Maksimal 2MB.");
    }
    
    // Generate nama file unik
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'pegawai_' . time() . '_' . rand(1000, 9999) . '.' . $extension;
    $filepath = $upload_dir . $filename;
    
    // Upload file
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return 'uploads/pegawai/' . $filename;
    } else {
        throw new Exception("Gagal mengupload file.");
    }
}
?>
