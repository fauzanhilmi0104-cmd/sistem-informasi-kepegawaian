<?php
/**
 * File sederhana untuk membuat admin dengan password yang pasti benar
 */

require_once 'config/database.php';

echo "<h1>Membuat Admin Sederhana</h1>";

try {
    // Hapus semua user admin yang ada
    $pdo->exec("DELETE FROM users WHERE username = 'admin'");
    echo "<p>✓ User admin lama dihapus</p>";
    
    // Buat user admin baru dengan password sederhana
    $password = 'admin123';
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    $sql = "INSERT INTO users (username, password, nama_lengkap, email, role, status, created_at) 
            VALUES ('admin', ?, 'Administrator', 'admin@smp.com', 'Admin', 'Aktif', NOW())";
    
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute([$hashed_password]);
    
    if ($result) {
        echo "<p style='color: green; font-size: 18px;'>✓ ADMIN BERHASIL DIBUAT!</p>";
        echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; margin: 10px 0; border-radius: 5px;'>";
        echo "<h3>Kredensial Login:</h3>";
        echo "<p><strong>Username:</strong> admin</p>";
        echo "<p><strong>Password:</strong> admin123</p>";
        echo "<p><strong>Role:</strong> Admin</p>";
        echo "</div>";
        
        // Test password
        $test_user = selectOne("SELECT * FROM users WHERE username = 'admin'");
        if ($test_user && password_verify('admin123', $test_user['password'])) {
            echo "<p style='color: green;'>✓ Password test berhasil!</p>";
        } else {
            echo "<p style='color: red;'>✗ Password test gagal!</p>";
        }
        
        echo "<p><a href='modules/auth/login.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; font-size: 16px;'>LOGIN SEKARANG</a></p>";
        
    } else {
        echo "<p style='color: red;'>✗ Gagal membuat admin!</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='test_connection.php'>Test Koneksi</a> | <a href='debug_login.php'>Debug Login</a></p>";
?>
