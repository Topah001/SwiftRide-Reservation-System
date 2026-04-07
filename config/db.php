<?php
// Database configuration for XAMPP localhost
// Project: SwiftRide - Online Bus Reservation System
// University of Embu | TechCentric Group | 2026

$host     = "localhost";
$user     = "root";
$password = "";
$database = "bus_system";

// Start session before any output
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.gc_maxlifetime', '7200');
    ini_set('session.name', 'SAFIRI_SID');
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

// Load security functions
require_once __DIR__ . '/security.php';

// Load email functions  
require_once __DIR__ . '/mailer.php';
