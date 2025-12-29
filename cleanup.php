<?php
/**
 * File untuk membersihkan file-file helper yang tidak diperlukan lagi
 * Jalankan file ini setelah sistem berjalan dengan baik
 */

echo "<h1>Cleanup Helper Files</h1>";

$files_to_remove = [
    'create_admin_user.php',
    'reset_password.php', 
    'debug_login.php',
    'simple_admin.php',
    'test_connection.php'
];

echo "<h2>File yang akan dihapus:</h2>";
echo "<ul>";
foreach ($files_to_remove as $file) {
    if (file_exists($file)) {
        echo "<li>$file ✓</li>";
    } else {
        echo "<li>$file (tidak ada)</li>";
    }
}
echo "</ul>";

if (isset($_GET['confirm']) && $_GET['confirm'] == 'yes') {
    echo "<h2>Menghapus file...</h2>";
    
    foreach ($files_to_remove as $file) {
        if (file_exists($file)) {
            if (unlink($file)) {
                echo "<p style='color: green;'>✓ $file berhasil dihapus</p>";
            } else {
                echo "<p style='color: red;'>✗ Gagal menghapus $file</p>";
            }
        }
    }
    
    echo "<p style='color: green; font-weight: bold;'>Cleanup selesai!</p>";
    echo "<p><a href='index.php'>← Kembali ke Dashboard</a></p>";
    
} else {
    echo "<p><strong>Peringatan:</strong> File-file ini digunakan untuk setup dan debugging. Hapus hanya jika sistem sudah berjalan dengan baik.</p>";
    echo "<p><a href='?confirm=yes' style='background: #dc3545; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>HAPUS FILE HELPER</a></p>";
    echo "<p><a href='index.php' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-left: 10px;'>Batal</a></p>";
}
?>


