<?php
// Database configuration for XAMPP localhost
// Project: SwiftRide - Online Bus Reservation System
// University of Embu | TechCentric Group | 2026

// Connection details come from config/local.php (written by setup.php), then from the
// server's environment, then from the XAMPP defaults
$local    = is_file(__DIR__ . '/local.php') ? require __DIR__ . '/local.php' : [];
$host     = $local['host']     ?? (getenv('DB_HOST')     ?: "localhost");
$user     = $local['user']     ?? (getenv('DB_USER')     ?: "root");
$password = $local['password'] ?? (getenv('DB_PASSWORD') ?: "");
$database = $local['name']     ?? (getenv('DB_NAME')     ?: "bus_system");

// Travel dates and departure times are Kenyan time
date_default_timezone_set('Africa/Nairobi');

// Start session before any output
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.gc_maxlifetime', '7200');
    ini_set('session.name', 'SAFIRI_SID');
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ini_set('session.cookie_secure', '1');
    session_start();
}

// Rotate session ID every 30 minutes to prevent session fixation
if (!empty($_SESSION['_created']) && time() - $_SESSION['_created'] > 1800) {
    session_regenerate_id(true);
    $_SESSION['_created'] = time();
} elseif (empty($_SESSION['_created'])) {
    $_SESSION['_created'] = time();
}

// Connect to MySQL using object-oriented mysqli
mysqli_report(MYSQLI_REPORT_OFF);

$conn = @new mysqli($host, $user, $password, $database);

if (!$conn || $conn->connect_error) {
    $dbError = $conn && $conn->connect_error ? $conn->connect_error : 'Unable to connect to MySQL server.';
    die("
    <div style='font-family:Arial,sans-serif;max-width:550px;margin:80px auto;padding:30px;
                background:#fff;border-radius:10px;border-left:4px solid #dc2626;
                box-shadow:0 4px 20px rgba(0,0,0,.1)'>
        <h2 style='color:#dc2626;margin-bottom:10px'>Database Connection Failed</h2>
        <p style='color:#374151'>Make sure XAMPP MySQL is running and you have imported <strong>bus_system.sql</strong> into phpMyAdmin.</p>
        <p style='color:#6b7280;font-size:13px;margin-top:8px'>Error: " . htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8') . "</p>
    </div>");
}

// Set character encoding to UTF-8
$conn->set_charset('utf8mb4');
$conn->query("SET time_zone = '+03:00'");

// Load security functions
require_once __DIR__ . '/security.php';

// Load email functions
require_once __DIR__ . '/mailer.php';

// Load booking rules
require_once __DIR__ . '/booking.php';
upgrade_bookings_table($conn);

// Sign out a passenger whose account was blocked or deleted
if (isset($_SESSION['user_id'])) {
    $row = $conn->query("SELECT blocked FROM users WHERE id = " . (int)$_SESSION['user_id'])->fetch_assoc();
    if (!$row || (int)$row['blocked'] === 1) {
        unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_email']);
    }
}

// Close the public site while maintenance mode is on. Admins can still look at it.
$is_admin_page = basename(dirname($_SERVER['SCRIPT_NAME'] ?? '')) === 'admin';
if (!$is_admin_page && empty($_SESSION['admin_id']) && setting($conn, 'maintenance_mode', '0') === '1') {
    show_maintenance_page($conn);
}
