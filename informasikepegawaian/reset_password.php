<?php
/**
 * File untuk reset password admin
 * Akses file ini untuk mengatur ulang password admin
 */

require_once 'config/database.php';

echo "<h1>Reset Password Admin</h1>";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $new_password = $_POST['password'] ?? '';
    
    if (empty($new_password)) {
        echo "<p style='color: red;'>Password tidak boleh kosong!</p>";
    } else {
        try {
            // Hash password baru
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update password admin
            $success = update('users', 
                             ['password' => $hashed_password, 'updated_at' => date('Y-m-d H:i:s')], 
                             ['username' => 'admin']);
            
            if ($success) {
                echo "<p style='color: green;'>✓ Password admin berhasil direset!</p>";
                echo "<p><strong>Username:</strong> admin</p>";
                echo "<p><strong>Password baru:</strong> " . htmlspecialchars($new_password) . "</p>";
            } else {
                echo "<p style='color: red;'>✗ Gagal mereset password!</p>";
            }
        } catch (Exception $e) {
            echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
        }
    }
}

// Cek apakah user admin ada
$admin = selectOne("SELECT * FROM users WHERE username = 'admin'");
if (!$admin) {
    echo "<p style='color: red;'>✗ User admin tidak ditemukan! Silakan jalankan create_admin_user.php terlebih dahulu.</p>";
    echo "<p><a href='create_admin_user.php'>Buat User Admin</a></p>";
} else {
    echo "<h2>Form Reset Password</h2>";
    echo "<form method='POST'>";
    echo "<div style='margin-bottom: 10px;'>";
    echo "<label>Password Baru:</label><br>";
    echo "<input type='password' name='password' required style='padding: 5px; width: 200px;'>";
    echo "</div>";
    echo "<button type='submit' style='padding: 5px 10px; background: #007bff; color: white; border: none; border-radius: 3px;'>Reset Password</button>";
    echo "</form>";
}

echo "<hr>";
echo "<p><a href='modules/auth/login.php'>← Kembali ke Halaman Login</a></p>";
?>
