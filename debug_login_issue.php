<?php
/**
 * File untuk debug masalah login
 */

echo "<h1>Debug Masalah Login</h1>";

// Test 1: Cek apakah file login ada
echo "<h2>1. Cek File Login</h2>";
if (file_exists('modules/auth/login.php')) {
    echo "<p style='color: green;'>✓ File login.php ada</p>";
} else {
    echo "<p style='color: red;'>✗ File login.php tidak ada</p>";
}

// Test 2: Cek apakah file index_admin ada
echo "<h2>2. Cek File Index Admin</h2>";
if (file_exists('index_admin.php')) {
    echo "<p style='color: green;'>✓ File index_admin.php ada</p>";
} else {
    echo "<p style='color: red;'>✗ File index_admin.php tidak ada</p>";
}

// Test 3: Cek apakah file database ada
echo "<h2>3. Cek File Database</h2>";
if (file_exists('config/database.php')) {
    echo "<p style='color: green;'>✓ File database.php ada</p>";
} else {
    echo "<p style='color: red;'>✗ File database.php tidak ada</p>";
}

// Test 4: Cek koneksi database
echo "<h2>4. Cek Koneksi Database</h2>";
try {
    require_once 'config/database.php';
    if (testConnection()) {
        echo "<p style='color: green;'>✓ Koneksi database berhasil</p>";
    } else {
        echo "<p style='color: red;'>✗ Koneksi database gagal</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error koneksi: " . $e->getMessage() . "</p>";
}

// Test 5: Cek user admin
echo "<h2>5. Cek User Admin</h2>";
try {
    $admin = selectOne("SELECT * FROM users WHERE username = 'admin'");
    if ($admin) {
        echo "<p style='color: green;'>✓ User admin ditemukan</p>";
        echo "<p>Username: " . $admin['username'] . "</p>";
        echo "<p>Status: " . $admin['status'] . "</p>";
        
        if (password_verify('admin123', $admin['password'])) {
            echo "<p style='color: green;'>✓ Password admin123 benar</p>";
        } else {
            echo "<p style='color: red;'>✗ Password admin123 salah</p>";
        }
    } else {
        echo "<p style='color: red;'>✗ User admin tidak ditemukan</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error cek user: " . $e->getMessage() . "</p>";
}

// Test 6: Cek session
echo "<h2>6. Cek Session</h2>";
session_start();
if (isset($_SESSION['user_id'])) {
    echo "<p style='color: green;'>✓ User sudah login (ID: " . $_SESSION['user_id'] . ")</p>";
    echo "<p>Username: " . ($_SESSION['username'] ?? 'N/A') . "</p>";
    echo "<p>Role: " . ($_SESSION['role'] ?? 'N/A') . "</p>";
} else {
    echo "<p style='color: orange;'>⚠ User belum login</p>";
}

// Test 7: Cek redirect
echo "<h2>7. Test Redirect</h2>";
echo "<p>URL Login: <a href='modules/auth/login.php' target='_blank'>modules/auth/login.php</a></p>";
echo "<p>URL Admin: <a href='index_admin.php' target='_blank'>index_admin.php</a></p>";

// Test 8: Cek error log
echo "<h2>8. Cek Error Log</h2>";
$error_log = ini_get('error_log');
if ($error_log && file_exists($error_log)) {
    echo "<p>Error log: " . $error_log . "</p>";
    $log_content = file_get_contents($error_log);
    $recent_errors = array_slice(explode("\n", $log_content), -10);
    echo "<pre>" . implode("\n", $recent_errors) . "</pre>";
} else {
    echo "<p>Error log tidak ditemukan atau tidak dikonfigurasi</p>";
}

echo "<hr>";
echo "<p><a href='test_login.php'>Test Login</a> | ";
echo "<a href='modules/auth/login.php'>Halaman Login</a> | ";
echo "<a href='dashboard_public.php'>Dashboard Publik</a></p>";
?>

