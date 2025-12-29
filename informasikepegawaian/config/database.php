<?php
/**
 * File Konfigurasi Database untuk Sistem Kepegawaian SMP
 * 
 * File ini berisi konfigurasi koneksi database menggunakan PDO
 * dan fungsi-fungsi helper untuk database
 */

// Konfigurasi Database
define('DB_HOST', 'localhost');
define('DB_NAME', 'kepegawaian_smp');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Konfigurasi PDO
$dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET
];

try {
    // Membuat koneksi PDO
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
    // Set timezone
    $pdo->exec("SET time_zone = '+07:00'");
    
} catch (PDOException $e) {
    // Log error dan tampilkan pesan yang aman
    error_log("Database Connection Error: " . $e->getMessage());
    die("Koneksi database gagal. Silakan hubungi administrator.");
}

/**
 * Fungsi untuk menjalankan query SELECT
 * 
 * @param string $query SQL query
 * @param array $params Parameter untuk prepared statement
 * @return array Hasil query
 */
function select($query, $params = []) {
    global $pdo;
    try {
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Select Query Error: " . $e->getMessage());
        return [];
    }
}

/**
 * Fungsi untuk menjalankan query SELECT dengan hasil tunggal
 * 
 * @param string $query SQL query
 * @param array $params Parameter untuk prepared statement
 * @return array|false Hasil query atau false jika tidak ada
 */
function selectOne($query, $params = []) {
    global $pdo;
    try {
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("SelectOne Query Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Fungsi untuk INSERT data
 * 
 * @param string $table Nama tabel
 * @param array $data Data yang akan diinsert (key => value)
 * @return int|false ID yang baru diinsert atau false jika gagal
 */
function insert($table, $data) {
    global $pdo;
    try {
        $columns = implode(',', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        
        $query = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
        $stmt = $pdo->prepare($query);
        
        if ($stmt->execute($data)) {
            return $pdo->lastInsertId();
        }
        return false;
    } catch (PDOException $e) {
        error_log("Insert Query Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Fungsi untuk UPDATE data
 * 
 * @param string $table Nama tabel
 * @param array $data Data yang akan diupdate (key => value)
 * @param array $where Kondisi WHERE (key => value)
 * @return bool True jika berhasil, false jika gagal
 */
function update($table, $data, $where) {
    global $pdo;
    try {
        $setClause = [];
        foreach ($data as $key => $value) {
            $setClause[] = "{$key} = :{$key}";
        }
        $setClause = implode(', ', $setClause);
        
        $whereClause = [];
        foreach ($where as $key => $value) {
            $whereClause[] = "{$key} = :where_{$key}";
        }
        $whereClause = implode(' AND ', $whereClause);
        
        $query = "UPDATE {$table} SET {$setClause} WHERE {$whereClause}";
        $stmt = $pdo->prepare($query);
        
        // Gabungkan parameter data dan where
        $params = $data;
        foreach ($where as $key => $value) {
            $params["where_{$key}"] = $value;
        }
        
        return $stmt->execute($params);
    } catch (PDOException $e) {
        error_log("Update Query Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Fungsi untuk DELETE data
 * 
 * @param string $table Nama tabel
 * @param array $where Kondisi WHERE (key => value)
 * @return bool True jika berhasil, false jika gagal
 */
function delete($table, $where) {
    global $pdo;
    try {
        $whereClause = [];
        foreach ($where as $key => $value) {
            $whereClause[] = "{$key} = :{$key}";
        }
        $whereClause = implode(' AND ', $whereClause);
        
        $query = "DELETE FROM {$table} WHERE {$whereClause}";
        $stmt = $pdo->prepare($query);
        
        return $stmt->execute($where);
    } catch (PDOException $e) {
        error_log("Delete Query Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Fungsi untuk menghitung total record
 * 
 * @param string $table Nama tabel
 * @param array $where Kondisi WHERE (opsional)
 * @return int Jumlah record
 */
function countRecords($table, $where = []) {
    global $pdo;
    try {
        $query = "SELECT COUNT(*) as total FROM {$table}";
        $params = [];
        
        if (!empty($where)) {
            $whereClause = [];
            foreach ($where as $key => $value) {
                $whereClause[] = "{$key} = :{$key}";
            }
            $query .= " WHERE " . implode(' AND ', $whereClause);
            $params = $where;
        }
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $result = $stmt->fetch();
        
        return (int) $result['total'];
    } catch (PDOException $e) {
        error_log("Count Query Error: " . $e->getMessage());
        return 0;
    }
}

/**
 * Fungsi untuk escape string (mencegah XSS)
 * 
 * @param string $string String yang akan di-escape
 * @return string String yang sudah di-escape
 */
function escape($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Fungsi untuk validasi dan sanitasi input
 * 
 * @param mixed $data Data yang akan dibersihkan
 * @return mixed Data yang sudah dibersihkan
 */
function cleanInput($data) {
    if (is_array($data)) {
        return array_map('cleanInput', $data);
    }
    
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    
    return $data;
}

/**
 * Fungsi untuk mengecek koneksi database
 * 
 * @return bool True jika koneksi berhasil
 */
function testConnection() {
    global $pdo;
    try {
        $pdo->query('SELECT 1');
        return true;
    } catch (PDOException $e) {
        error_log("Connection Test Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Fungsi untuk begin transaction
 */
function beginTransaction() {
    global $pdo;
    return $pdo->beginTransaction();
}

/**
 * Fungsi untuk commit transaction
 */
function commit() {
    global $pdo;
    return $pdo->commit();
}

/**
 * Fungsi untuk rollback transaction
 */
function rollback() {
    global $pdo;
    return $pdo->rollBack();
}

/**
 * Fungsi untuk format tanggal Indonesia
 * 
 * @param string $date Tanggal dalam format Y-m-d
 * @return string Tanggal dalam format Indonesia
 */
function formatTanggalIndonesia($date) {
    if (!$date || $date == '0000-00-00') return '-';
    
    $bulan = [
        '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
        '04' => 'April', '05' => 'Mei', '06' => 'Juni',
        '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
        '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
    ];
    
    $pecah = explode('-', $date);
    return $pecah[2] . ' ' . $bulan[$pecah[1]] . ' ' . $pecah[0];
}

/**
 * Fungsi untuk format rupiah
 * 
 * @param int|float $angka Angka yang akan diformat
 * @return string Format rupiah
 */
function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

/**
 * Fungsi untuk generate ID unik
 * 
 * @param string $prefix Prefix untuk ID
 * @return string ID unik
 */
function generateUniqueId($prefix = '') {
    return $prefix . date('YmdHis') . rand(100, 999);
}

/**
 * Fungsi untuk log aktivitas
 * 
 * @param string $action Aksi yang dilakukan
 * @param string $description Deskripsi detail
 * @param int $user_id ID user yang melakukan aksi
 */
function logActivity($action, $description, $user_id = null) {
    if (!$user_id && isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
    }
    
    $ip_address = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
    
    $log_data = [
        'user_id' => $user_id,
        'action' => $action,
        'description' => $description,
        'ip_address' => $ip_address,
        'user_agent' => $user_agent,
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    // Uncomment jika sudah ada tabel log_activities
    // insert('log_activities', $log_data);
}

// Pesan koneksi berhasil (hanya untuk testing, hapus di production)
if (defined('DB_DEBUG') && DB_DEBUG === true) {
    echo "<!-- Database connection established successfully -->";
}

?>