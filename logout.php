<?php
/**
 * NIMANTRA STUDIO - Logout Handler
 * Menghapus sesi login secara aman dan mengarahkan ke halaman masuk
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$role_param = strtolower(trim($_GET['role'] ?? ($_SESSION['role'] ?? '')));
if (!in_array($role_param, ['admin', 'editor', 'pengguna', 'user'], true)) {
    $role_param = '';
} elseif ($role_param === 'user') {
    $role_param = 'pengguna';
}

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

$query = 'logout=1';
if ($role_param !== '') {
    $query .= '&role=' . urlencode($role_param);
}

header('Location: masuk.html?' . $query);
exit;
