<?php
/**
 * File untuk debug masalah login
 * Akses file ini untuk mengecek dan memperbaiki masalah login
 */

require_once 'config/database.php';

echo "<h1>Debug Login System</h1>";

try {
    // Test koneksi database
    echo "<h2>1. Test Koneksi Database</h2>";
    if (testConnection()) {
        echo "<p style='color: green;'>✓ Koneksi database berhasil</p>";
    } else {
        echo "<p style='color: red;'>✗ Koneksi database gagal</p>";
        exit;
    }
    
    // Cek tabel users
    echo "<h2>2. Cek Tabel Users</h2>";
    $users_count = selectOne("SELECT COUNT(*) as total FROM users");
    echo "<p>Total users: " . $users_count['total'] . "</p>";
    
    if ($users_count['total'] == 0) {
        echo "<p style='color: red;'>✗ Tabel users kosong! Membuat user admin...</p>";
        
        // Buat user admin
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
            echo "<p style='color: green;'>✓ User admin berhasil dibuat</p>";
        } else {
            echo "<p style='color: red;'>✗ Gagal membuat user admin</p>";
        }
    }
    
    // Cek user admin
    echo "<h2>3. Cek User Admin</h2>";
    $admin = selectOne("SELECT * FROM users WHERE username = 'admin'");
    
    if ($admin) {
        echo "<p style='color: green;'>✓ User admin ditemukan</p>";
        echo "<p>ID: " . $admin['id'] . "</p>";
        echo "<p>Username: " . $admin['username'] . "</p>";
        echo "<p>Nama: " . $admin['nama_lengkap'] . "</p>";
        echo "<p>Role: " . $admin['role'] . "</p>";
        echo "<p>Status: " . $admin['status'] . "</p>";
        echo "<p>Password Hash: " . substr($admin['password'], 0, 20) . "...</p>";
        
        // Test password
        echo "<h2>4. Test Password</h2>";
        $test_passwords = ['admin123', 'admin', 'password', '123456'];
        
        foreach ($test_passwords as $test_pass) {
            if (password_verify($test_pass, $admin['password'])) {
                echo "<p style='color: green;'>✓ Password '$test_pass' BENAR!</p>";
                break;
            } else {
                echo "<p style='color: red;'>✗ Password '$test_pass' salah</p>";
            }
        }
        
        // Reset password jika semua test gagal
        if (!password_verify('admin123', $admin['password'])) {
            echo "<h2>5. Reset Password Admin</h2>";
            $new_password = password_hash('admin123', PASSWORD_DEFAULT);
            $success = update('users', 
                             ['password' => $new_password, 'updated_at' => date('Y-m-d H:i:s')], 
                             ['id' => $admin['id']]);
            
            if ($success) {
                echo "<p style='color: green;'>✓ Password admin berhasil direset ke 'admin123'</p>";
            } else {
                echo "<p style='color: red;'>✗ Gagal mereset password</p>";
            }
        }
        
    } else {
        echo "<p style='color: red;'>✗ User admin tidak ditemukan!</p>";
        
        // Buat user admin baru
        echo "<h2>5. Membuat User Admin Baru</h2>";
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
            echo "<p style='color: green;'>✓ User admin berhasil dibuat dengan ID: $admin_id</p>";
        } else {
            echo "<p style='color: red;'>✗ Gagal membuat user admin</p>";
        }
    }
    
    // Test login final
    echo "<h2>6. Test Login Final</h2>";
    $final_test = selectOne("SELECT * FROM users WHERE username = 'admin' AND status = 'Aktif'");
    if ($final_test && password_verify('admin123', $final_test['password'])) {
        echo "<p style='color: green; font-size: 18px; font-weight: bold;'>✓ LOGIN BERHASIL!</p>";
        echo "<p><strong>Username:</strong> admin</p>";
        echo "<p><strong>Password:</strong> admin123</p>";
        echo "<p><a href='modules/auth/login.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Coba Login Sekarang</a></p>";
    } else {
        echo "<p style='color: red; font-size: 18px; font-weight: bold;'>✗ LOGIN MASIH GAGAL!</p>";
        echo "<p>Silakan cek error log atau hubungi developer.</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
    echo "<p>Stack trace:</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

echo "<hr>";
echo "<p><a href='test_connection.php'>← Test Koneksi Database</a> | ";
echo "<a href='modules/auth/login.php'>← Halaman Login</a></p>";
?>
