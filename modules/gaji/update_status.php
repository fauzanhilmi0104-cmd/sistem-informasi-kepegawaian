<?php
require_once '../../config/database.php';

// File untuk mengupdate status gaji
// Dapat dipanggil dari admin panel atau cron job

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $id_gaji = $_POST['id_gaji'] ?? '';
    
    if ($action == 'update_status' && $id_gaji) {
        $new_status = $_POST['status_pembayaran'] ?? '';
        
        if (in_array($new_status, ['Belum Lunas', 'Lunas'])) {
            try {
                $result = update('gaji', 
                    [
                        'status_pembayaran' => $new_status,
                        'updated_at' => date('Y-m-d H:i:s')
                    ], 
                    "id_gaji = :id_gaji", 
                    ['id_gaji' => $id_gaji]
                );
                
                if ($result) {
                    echo json_encode(['success' => true, 'message' => 'Status gaji berhasil diupdate!']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Gagal mengupdate status gaji!']);
                }
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Status tidak valid!']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Parameter tidak valid!']);
    }
} else {
    // Auto-update status gaji yang sudah lewat 1 bulan
    try {
        $sql = "UPDATE gaji 
                SET status_pembayaran = 'Lunas', updated_at = NOW() 
                WHERE status_pembayaran = 'Belum Lunas' 
                AND DATEDIFF(NOW(), tanggal_gaji) > 30";
        
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute();
        $affected_rows = $stmt->rowCount();
        
        if ($affected_rows > 0) {
            echo "Auto-updated $affected_rows gaji yang sudah lewat 1 bulan menjadi 'Lunas'.\n";
        } else {
            echo "Tidak ada gaji yang perlu diupdate.\n";
        }
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage() . "\n";
    }
}
?>

