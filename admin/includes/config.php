<?php
/**
 * NIMANTRA STUDIO - Admin Database Configuration
 * Koneksi Database Laragon MySQL (phpMyAdmin)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Jakarta');

if (!defined('DB_HOST')) define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
if (!defined('DB_PORT')) define('DB_PORT', getenv('DB_PORT') ?: '3306');
if (!defined('DB_NAME')) define('DB_NAME', getenv('DB_NAME') ?: 'db_nimantra');
if (!defined('DB_USER')) define('DB_USER', getenv('DB_USER') ?: 'root');
if (!defined('DB_PASS')) define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

if (!function_exists('getDB')) {
    function getDB() {
        static $pdo = null;
        if ($pdo === null) {
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            try {
                $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                die("Koneksi Database Gagal: " . $e->getMessage() . "<br>Pastikan MySQL di Laragon aktif dan database `db_nimantra` sudah diimport via phpMyAdmin.");
            }
        }
        return $pdo;
    }
}

// Wajib login sebagai admin untuk mengakses Dashboard Admin
if (empty($_SESSION['admin_user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../masuk.html?role=admin&auth_required=1');
    exit;
}
