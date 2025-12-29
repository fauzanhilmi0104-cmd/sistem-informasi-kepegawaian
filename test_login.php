<?php
/**
 * File untuk test login admin
 * Akses file ini untuk memastikan login berfungsi
 */

require_once 'config/database.php';

echo "<h1>Test Login Admin</h1>";

try {
    // Cek koneksi database
    if (testConnection()) {
        echo "<p style='color: green;'>✓ Koneksi database berhasil</p>";
    } else {
        echo "<p style='color: red;'>✗ Koneksi database gagal</p>";
        exit;
    }
    
    // Cek tabel users
    $users_count = selectOne("SELECT COUNT(*) as total FROM users");
    echo "<p>Total users: " . $users_count['total'] . "</p>";
    
    if ($users_count['total'] == 0) {
        echo "<p style='color: red;'>✗ Tabel users kosong! Silakan jalankan simple_admin.php</p>";
        echo "<p><a href='simple_admin.php'>Buat User Admin</a></p>";
    } else {
        // Cek user admin
        $admin = selectOne("SELECT * FROM users WHERE username = 'admin'");
        
        if ($admin) {
            echo "<p style='color: green;'>✓ User admin ditemukan</p>";
            echo "<p>Username: " . $admin['username'] . "</p>";
            echo "<p>Nama: " . $admin['nama_lengkap'] . "</p>";
            echo "<p>Role: " . $admin['role'] . "</p>";
            echo "<p>Status: " . $admin['status'] . "</p>";
            
            // Test password
            if (password_verify('admin123', $admin['password'])) {
                echo "<p style='color: green;'>✓ Password 'admin123' BENAR!</p>";
                echo "<p style='color: green; font-size: 18px; font-weight: bold;'>LOGIN SEHARUSNYA BERFUNGSI!</p>";
            } else {
                echo "<p style='color: red;'>✗ Password 'admin123' salah</p>";
                echo "<p><a href='reset_password.php'>Reset Password</a></p>";
            }
        } else {
            echo "<p style='color: red;'>✗ User admin tidak ditemukan!</p>";
            echo "<p><a href='simple_admin.php'>Buat User Admin</a></p>";
        }
    }
    
    echo "<h2>Test Login Form</h2>";
    echo "<form method='POST' action='modules/auth/login.php' style='max-width: 400px;'>";
    echo "<div class='mb-3'>";
    echo "<label for='username' class='form-label'>Username</label>";
    echo "<input type='text' class='form-control' id='username' name='username' value='admin' required>";
    echo "</div>";
    echo "<div class='mb-3'>";
    echo "<label for='password' class='form-label'>Password</label>";
    echo "<input type='password' class='form-control' id='password' name='password' value='admin123' required>";
    echo "</div>";
    echo "<button type='submit' class='btn btn-primary'>Test Login</button>";
    echo "</form>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='modules/auth/login.php'>← Halaman Login</a> | ";
echo "<a href='dashboard_public.php'>← Dashboard Publik</a></p>";
?>

