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
        createGaji();
        break;
    case 'update':
        updateGaji();
        break;
    case 'delete':
        deleteGaji();
        break;
    default:
        header('Location: index.php');
        exit();
}

function createGaji() {
    global $pdo;
    
    try {
        // Validasi input
        $id_pegawai = $_POST['id_pegawai'] ?? '';
        $tanggal_gaji = $_POST['tanggal_gaji'] ?? '';
        $gaji_pokok = $_POST['gaji_pokok'] ?? 0;
        $tunjangan_jabatan = $_POST['tunjangan_jabatan'] ?? 0;
        $tunjangan_keluarga = $_POST['tunjangan_keluarga'] ?? 0;
        $tunjangan_transport = $_POST['tunjangan_transport'] ?? 0;
        $bonus = $_POST['bonus'] ?? 0;
        $potongan_absensi = $_POST['potongan_absensi'] ?? 0;
        $potongan_cuti = $_POST['potongan_cuti'] ?? 0;
        $potongan_lainnya = $_POST['potongan_lainnya'] ?? 0;
        $keterangan = cleanInput($_POST['keterangan'] ?? '');
        
        // Validasi required fields
        if (empty($id_pegawai) || empty($tanggal_gaji) || empty($gaji_pokok)) {
            $_SESSION['error'] = "Pegawai, tanggal gaji, dan gaji pokok harus diisi!";
            header('Location: index.php');
            exit();
        }
        
        // Cek apakah sudah ada gaji untuk pegawai di bulan tersebut
        $bulan_gaji = date('Y-m', strtotime($tanggal_gaji));
        $check_gaji = selectOne("SELECT id_gaji FROM gaji 
                                WHERE id_pegawai = :id_pegawai 
                                AND DATE_FORMAT(tanggal_gaji, '%Y-%m') = :bulan", 
                               ['id_pegawai' => $id_pegawai, 'bulan' => $bulan_gaji]);
        if ($check_gaji) {
            $_SESSION['error'] = "Pegawai sudah memiliki data gaji untuk bulan tersebut!";
            header('Location: index.php');
            exit();
        }
        
        // Hitung gaji bersih
        $total_pendapatan = $gaji_pokok + $tunjangan_jabatan + $tunjangan_keluarga + $tunjangan_transport + $bonus;
        $total_potongan = $potongan_absensi + $potongan_cuti + $potongan_lainnya;
        $gaji_bersih = $total_pendapatan - $total_potongan;
        
        // Data untuk insert
        $gaji_data = [
            'id_pegawai' => $id_pegawai,
            'tanggal_gaji' => $tanggal_gaji,
            'gaji_pokok' => $gaji_pokok,
            'tunjangan_jabatan' => $tunjangan_jabatan,
            'tunjangan_keluarga' => $tunjangan_keluarga,
            'tunjangan_transport' => $tunjangan_transport,
            'bonus' => $bonus,
            'potongan_absensi' => $potongan_absensi,
            'potongan_cuti' => $potongan_cuti,
            'potongan_lainnya' => $potongan_lainnya,
            'gaji_bersih' => $gaji_bersih,
            'status_pembayaran' => 'Belum Lunas',
            'keterangan' => $keterangan ?: null,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        // Insert data
        $gaji_id = insert('gaji', $gaji_data);
        
        if ($gaji_id) {
            // Log aktivitas
            $pegawai = selectOne("SELECT nama_lengkap FROM pegawai WHERE id_pegawai = :id", ['id' => $id_pegawai]);
            $nama_pegawai = $pegawai ? $pegawai['nama_lengkap'] : 'Unknown';
            logActivity('CREATE_GAJI', "Menghitung gaji: $nama_pegawai - " . formatRupiah($gaji_bersih), $_SESSION['user_id']);
            
            $_SESSION['success'] = "Data gaji berhasil dihitung dan disimpan!";
        } else {
            $_SESSION['error'] = "Gagal menyimpan data gaji!";
        }
        
    } catch (Exception $e) {
        error_log("Create Gaji Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem!";
    }
    
    header('Location: index.php');
    exit();
}

function updateGaji() {
    global $pdo;
    
    try {
        $gaji_id = $_POST['id_gaji'] ?? '';
        
        if (empty($gaji_id)) {
            $_SESSION['error'] = "ID gaji tidak valid!";
            header('Location: index.php');
            exit();
        }
        
        // Validasi input
        $id_pegawai = $_POST['id_pegawai'] ?? '';
        $tanggal_gaji = $_POST['tanggal_gaji'] ?? '';
        $gaji_pokok = $_POST['gaji_pokok'] ?? 0;
        $tunjangan_jabatan = $_POST['tunjangan_jabatan'] ?? 0;
        $tunjangan_keluarga = $_POST['tunjangan_keluarga'] ?? 0;
        $tunjangan_transport = $_POST['tunjangan_transport'] ?? 0;
        $bonus = $_POST['bonus'] ?? 0;
        $potongan_absensi = $_POST['potongan_absensi'] ?? 0;
        $potongan_cuti = $_POST['potongan_cuti'] ?? 0;
        $potongan_lainnya = $_POST['potongan_lainnya'] ?? 0;
        $keterangan = cleanInput($_POST['keterangan'] ?? '');
        
        // Validasi required fields
        if (empty($id_pegawai) || empty($tanggal_gaji) || empty($gaji_pokok)) {
            $_SESSION['error'] = "Pegawai, tanggal gaji, dan gaji pokok harus diisi!";
            header('Location: index.php');
            exit();
        }
        
        // Hitung gaji bersih
        $total_pendapatan = $gaji_pokok + $tunjangan_jabatan + $tunjangan_keluarga + $tunjangan_transport + $bonus;
        $total_potongan = $potongan_absensi + $potongan_cuti + $potongan_lainnya;
        $gaji_bersih = $total_pendapatan - $total_potongan;
        
        // Data untuk update
        $gaji_data = [
            'id_pegawai' => $id_pegawai,
            'tanggal_gaji' => $tanggal_gaji,
            'gaji_pokok' => $gaji_pokok,
            'tunjangan_jabatan' => $tunjangan_jabatan,
            'tunjangan_keluarga' => $tunjangan_keluarga,
            'tunjangan_transport' => $tunjangan_transport,
            'bonus' => $bonus,
            'potongan_absensi' => $potongan_absensi,
            'potongan_cuti' => $potongan_cuti,
            'potongan_lainnya' => $potongan_lainnya,
            'gaji_bersih' => $gaji_bersih,
            'keterangan' => $keterangan ?: null,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        // Update data
        $success = update('gaji', $gaji_data, ['id_gaji' => $gaji_id]);
        
        if ($success) {
            // Log aktivitas
            $pegawai = selectOne("SELECT nama_lengkap FROM pegawai WHERE id_pegawai = :id", ['id' => $id_pegawai]);
            $nama_pegawai = $pegawai ? $pegawai['nama_lengkap'] : 'Unknown';
            logActivity('UPDATE_GAJI', "Mengupdate gaji: $nama_pegawai - " . formatRupiah($gaji_bersih), $_SESSION['user_id']);
            
            $_SESSION['success'] = "Data gaji berhasil diupdate!";
        } else {
            $_SESSION['error'] = "Gagal mengupdate data gaji!";
        }
        
    } catch (Exception $e) {
        error_log("Update Gaji Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem!";
    }
    
    header('Location: index.php');
    exit();
}

function deleteGaji() {
    global $pdo;
    
    try {
        $gaji_id = $_GET['id'] ?? '';
        
        if (empty($gaji_id)) {
            $_SESSION['error'] = "ID gaji tidak valid!";
            header('Location: index.php');
            exit();
        }
        
        // Ambil data gaji untuk log
        $gaji = selectOne("SELECT g.*, p.nama_lengkap FROM gaji g 
                          JOIN pegawai p ON g.id_pegawai = p.id_pegawai 
                          WHERE g.id_gaji = :id", ['id' => $gaji_id]);
        
        if (!$gaji) {
            $_SESSION['error'] = "Data gaji tidak ditemukan!";
            header('Location: index.php');
            exit();
        }
        
        // Delete data
        $success = delete('gaji', ['id_gaji' => $gaji_id]);
        
        if ($success) {
            // Log aktivitas
            logActivity('DELETE_GAJI', "Menghapus gaji: {$gaji['nama_lengkap']} - " . formatRupiah($gaji['gaji_bersih']), $_SESSION['user_id']);
            
            $_SESSION['success'] = "Data gaji berhasil dihapus!";
        } else {
            $_SESSION['error'] = "Gagal menghapus data gaji!";
        }
        
    } catch (Exception $e) {
        error_log("Delete Gaji Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem!";
    }
    
    header('Location: index.php');
    exit();
}
?>
