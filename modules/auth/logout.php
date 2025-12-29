<?php
session_start();

// Log aktivitas logout
if (isset($_SESSION['user_id'])) {
    require_once '../../config/database.php';
    logActivity('LOGOUT', 'User berhasil logout', $_SESSION['user_id']);
}

// Hapus semua data session
session_unset();
session_destroy();

// Redirect ke dashboard publik
header('Location: ../../dashboard_public.php');
exit();
?>

