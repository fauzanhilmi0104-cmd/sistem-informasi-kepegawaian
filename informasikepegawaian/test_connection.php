<?php
/**
 * File untuk test koneksi database
 * Akses file ini melalui browser untuk memastikan koneksi database berfungsi
 */

require_once 'config/database.php';

echo "<h1>Test Koneksi Database</h1>";

// Test koneksi
if (testConnection()) {
    echo "<p style='color: green;'>✓ Koneksi database berhasil!</p>";
    
    // Test query
    try {
        $result = selectOne("SELECT COUNT(*) as total FROM pegawai");
        echo "<p style='color: green;'>✓ Query test berhasil! Total pegawai: " . $result['total'] . "</p>";
        
        // Test tabel users
        $users = selectOne("SELECT COUNT(*) as total FROM users");
        echo "<p style='color: green;'>✓ Tabel users OK! Total users: " . $users['total'] . "</p>";
        
        // Test tabel jabatan
        $jabatan = selectOne("SELECT COUNT(*) as total FROM jabatan");
        echo "<p style='color: green;'>✓ Tabel jabatan OK! Total jabatan: " . $jabatan['total'] . "</p>";
        
        // Test tabel golongan
        $golongan = selectOne("SELECT COUNT(*) as total FROM golongan");
        echo "<p style='color: green;'>✓ Tabel golongan OK! Total golongan: " . $golongan['total'] . "</p>";
        
        echo "<h2>Status Sistem</h2>";
        echo "<p>✓ Database: " . DB_NAME . "</p>";
        echo "<p>✓ Host: " . DB_HOST . "</p>";
        echo "<p>✓ User: " . DB_USER . "</p>";
        echo "<p>✓ Charset: " . DB_CHARSET . "</p>";
        
        echo "<h2>Data Sample</h2>";
        $pegawai_list = select("SELECT p.nama_lengkap, p.nip, j.nama_jabatan, g.nama_golongan 
                               FROM pegawai p 
                               LEFT JOIN jabatan j ON p.id_jabatan = j.id_jabatan 
                               LEFT JOIN golongan g ON p.id_golongan = g.id_golongan 
                               LIMIT 5");
        
        if (!empty($pegawai_list)) {
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><th>NIP</th><th>Nama</th><th>Jabatan</th><th>Golongan</th></tr>";
            foreach ($pegawai_list as $pegawai) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($pegawai['nip']) . "</td>";
                echo "<td>" . htmlspecialchars($pegawai['nama_lengkap']) . "</td>";
                echo "<td>" . htmlspecialchars($pegawai['nama_jabatan'] ?? '-') . "</td>";
                echo "<td>" . htmlspecialchars($pegawai['nama_golongan'] ?? '-') . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p style='color: orange;'>⚠ Tidak ada data pegawai. Silakan import data sample dari database_schema.sql</p>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>✗ Error saat test query: " . $e->getMessage() . "</p>";
    }
    
} else {
    echo "<p style='color: red;'>✗ Koneksi database gagal!</p>";
    echo "<p>Periksa konfigurasi database di file config/databse.php</p>";
}

echo "<hr>";
echo "<p><a href='index.php'>← Kembali ke Dashboard</a></p>";
?>
