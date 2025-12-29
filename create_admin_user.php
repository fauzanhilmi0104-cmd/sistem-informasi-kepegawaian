<?php
/**
 * File untuk membuat user admin dengan password yang benar
 * Jalankan file ini sekali untuk membuat user admin
 */

require_once 'config/database.php';

echo "<h1>Membuat User Admin</h1>";

try {
    // Cek apakah user admin sudah ada
    $existing_admin = selectOne("SELECT id FROM users WHERE username = 'admin'");
    
    if ($existing_admin) {
        // Update password admin yang sudah ada
        $new_password = password_hash('admin123', PASSWORD_DEFAULT);
        $success = update('users', 
                         ['password' => $new_password, 'updated_at' => date('Y-m-d H:i:s')], 
                         ['username' => 'admin']);
        
        if ($success) {
            echo "<p style='color: green;'>✓ Password admin berhasil diupdate!</p>";
        } else {
            echo "<p style='color: red;'>✗ Gagal mengupdate password admin!</p>";
        }
    } else {
        // Buat user admin baru
        $admin_data = [
            'username' => 'admin',
            'password' => password_hash('admin123', PASSWORD_DEFAULT),
            'nama_lengkap' => 'Administrator',
            'email' => 'admin@smp.com',
            'role' => 'Admin',
            'status' => 'Aktif',
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        $admin_id = insert('users', $admin_data);
        
        if ($admin_id) {
            echo "<p style='color: green;'>✓ User admin berhasil dibuat!</p>";
        } else {
            echo "<p style='color: red;'>✗ Gagal membuat user admin!</p>";
        }
    }
    
    echo "<h2>Informasi Login:</h2>";
    echo "<p><strong>Username:</strong> admin</p>";
    echo "<p><strong>Password:</strong> admin123</p>";
    echo "<p><strong>Role:</strong> Admin</p>";
    
    // Test login
    echo "<h2>Test Login:</h2>";
    $test_user = selectOne("SELECT * FROM users WHERE username = 'admin'");
    if ($test_user && password_verify('admin123', $test_user['password'])) {
        echo "<p style='color: green;'>✓ Login test berhasil!</p>";
    } else {
        echo "<p style='color: red;'>✗ Login test gagal!</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='modules/auth/login.php'>← Kembali ke Halaman Login</a></p>";
?>
