<?php
/*
 * security.php
 * SwiftRide - Online Bus Reservation System
 * University of Embu | TechCentric Group
 *
 * Contains helper functions for:
 * - CSRF token generation and verification
 * - Input sanitization
 * - Rate limiting (brute force protection)
 * - Password hashing and verification
 * - Session-based ownership checks (IDOR prevention)
 * - Security event logging
 * - HTTP security headers
 */


// -------------------------------------------------------
// SESSION HELPERS
// -------------------------------------------------------

function secure_session_start() {
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.gc_maxlifetime', '3600');
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            ini_set('session.cookie_secure', '1');
        }
        session_start();
    }

    if (empty($_SESSION['_created'])) {
        $_SESSION['_created'] = time();
    } elseif (time() - $_SESSION['_created'] > 1800) {
        session_regenerate_id(true);
        $_SESSION['_created'] = time();
    }
}


// -------------------------------------------------------
// CSRF PROTECTION
// -------------------------------------------------------

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Returns a hidden input field with the CSRF token
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

// Checks that the submitted CSRF token matches the session token
function csrf_verify() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
    $submitted = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrf_token(), $submitted)) {
        http_response_code(403);
        die('Security error: invalid form token. Please go back and try again.');
    }
}


// -------------------------------------------------------
// INPUT SANITIZATION
// -------------------------------------------------------

// Returns a safe integer, clamped between min and max
function safe_int($val, $min = 0, $max = PHP_INT_MAX) {
    $v = (int)$val;
    return max($min, min($max, $v));
}

// Returns a sanitized string (strips tags, trims whitespace, encodes HTML)
function safe_str($val, $maxlen = 500) {
    return htmlspecialchars(substr(trim(strip_tags((string)$val)), 0, $maxlen), ENT_QUOTES, 'UTF-8');
}

// Validates and returns a lowercase email address, or false if invalid
function safe_email($val) {
    $v = filter_var(trim((string)$val), FILTER_VALIDATE_EMAIL);
    return $v !== false ? mb_strtolower($v) : false;
}

// Escapes a value for use in a SQL LIKE clause
function escape_like($conn, $val) {
    $escaped = mysqli_real_escape_string($conn, $val);
    return str_replace(['%', '_', '\\'], ['\\%', '\\_', '\\\\'], $escaped);
}

// Gets a sanitized value from POST or GET
function input($conn, $key, $source = 'POST') {
    $raw = $source === 'GET' ? ($_GET[$key] ?? '') : ($_POST[$key] ?? '');
    return mysqli_real_escape_string($conn, trim(strip_tags((string)$raw)));
}


// -------------------------------------------------------
// RATE LIMITING
// -------------------------------------------------------

// Returns true if the request is within the allowed limit
function rate_limit_check($conn, $action, $max = 5, $window_sec = 300) {
    $conn->query("CREATE TABLE IF NOT EXISTS login_attempts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip_address VARCHAR(45) NOT NULL,
        email VARCHAR(255),
        attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_ip (ip_address),
        INDEX idx_time (attempt_time)
    )");

    $ip    = get_client_ip();
    $ip_e  = mysqli_real_escape_string($conn, $ip);
    $act   = mysqli_real_escape_string($conn, $action);
    $since = date('Y-m-d H:i:s', time() - $window_sec);

    $res = $conn->query("SELECT COUNT(*) c FROM login_attempts WHERE ip_address='$ip_e' AND email='$act' AND attempt_time > '$since'");
    return (int)$res->fetch_assoc()['c'] < $max;
}

// Records an attempt for a given action
function rate_limit_record($conn, $action, $email = '') {
    $ip  = mysqli_real_escape_string($conn, get_client_ip());
    $act = mysqli_real_escape_string($conn, $action);
    $conn->query("INSERT INTO login_attempts (ip_address, email) VALUES ('$ip','$act')");
    // Remove old records to keep the table small
    $conn->query("DELETE FROM login_attempts WHERE attempt_time < DATE_SUB(NOW(), INTERVAL 1 HOUR)");
}

// Returns how many seconds until the rate limit window expires
function rate_limit_wait($conn, $action, $window_sec = 300) {
    $ip    = mysqli_real_escape_string($conn, get_client_ip());
    $act   = mysqli_real_escape_string($conn, $action);
    $since = date('Y-m-d H:i:s', time() - $window_sec);
    $res   = $conn->query("SELECT MIN(attempt_time) oldest FROM login_attempts WHERE ip_address='$ip' AND email='$act' AND attempt_time > '$since'");
    $row   = $res->fetch_assoc();
    if (!$row['oldest']) return 0;
    return max(0, (strtotime($row['oldest']) + $window_sec) - time());
}


// -------------------------------------------------------
// IP DETECTION
// -------------------------------------------------------

function get_client_ip() {
    $keys = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];
    foreach ($keys as $k) {
        if (!empty($_SERVER[$k])) {
            $ip = trim(explode(',', $_SERVER[$k])[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
        }
    }
    return '0.0.0.0';
}


// -------------------------------------------------------
// OWNERSHIP / ACCESS CHECKS
// -------------------------------------------------------

// Verifies a booking belongs to the logged-in user
function assert_booking_owner($conn, $booking_id) {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php'); exit;
    }
    $uid = (int)$_SESSION['user_id'];
    $bid = safe_int($booking_id, 1);
    $row = $conn->query("SELECT * FROM bookings WHERE id=$bid AND user_id=$uid LIMIT 1")->fetch_assoc();
    if (!$row) {
        security_log_event($conn, 'idor_attempt', $uid, "booking_id=$bid");
        http_response_code(403);
        die('<h2 style="font-family:Arial,sans-serif;padding:40px">Access denied.</h2>');
    }
    return $row;
}

// Verifies the admin is authenticated
function assert_admin($conn) {
    if (empty($_SESSION['admin_id'])) {
        header('Location: login.php'); exit;
    }
    $aid = (int)$_SESSION['admin_id'];
    $row = $conn->query("SELECT id FROM admin WHERE id=$aid LIMIT 1")->fetch_assoc();
    if (!$row) {
        session_destroy();
        header('Location: login.php'); exit;
    }
}


// -------------------------------------------------------
// PASSWORD FUNCTIONS
// -------------------------------------------------------

// Hashes a password using bcrypt
function hash_password($plain) {
    return password_hash($plain, PASSWORD_DEFAULT, ['cost' => 12]);
}

// Verifies a password against its stored hash
// Also transparently upgrades legacy MD5 hashes to bcrypt on first use
function verify_password($conn, $plain, $stored_hash, $table, $user_id) {
    if (password_verify($plain, $stored_hash)) {
        if (password_needs_rehash($stored_hash, PASSWORD_DEFAULT, ['cost' => 12])) {
            $new = hash_password($plain);
            $new_e = mysqli_real_escape_string($conn, $new);
            $conn->query("UPDATE $table SET password='$new_e' WHERE id=$user_id");
        }
        return true;
    }
    // Legacy MD5 upgrade path
    if (strlen($stored_hash) === 32 && $stored_hash === md5($plain)) {
        $new  = hash_password($plain);
        $new_e = mysqli_real_escape_string($conn, $new);
        $conn->query("UPDATE $table SET password='$new_e' WHERE id=$user_id");
        return true;
    }
    return false;
}


// -------------------------------------------------------
// SECURITY LOGGING
// -------------------------------------------------------

function security_log_event($conn, $event, $user_id, $details = '') {
    $conn->query("CREATE TABLE IF NOT EXISTS security_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        event_type VARCHAR(50) NOT NULL,
        user_id INT DEFAULT NULL,
        ip_address VARCHAR(45),
        user_agent VARCHAR(255),
        details TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_event (event_type)
    )");

    $e   = mysqli_real_escape_string($conn, $event);
    $uid = $user_id !== null ? (int)$user_id : 'NULL';
    $ip  = mysqli_real_escape_string($conn, get_client_ip());
    $ua  = mysqli_real_escape_string($conn, substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255));
    $d   = mysqli_real_escape_string($conn, substr($details, 0, 1000));

    $conn->query("INSERT INTO security_log (event_type,user_id,ip_address,user_agent,details)
        VALUES ('$e',$uid,'$ip','$ua','$d')");
}


// -------------------------------------------------------
// HTTP SECURITY HEADERS
// -------------------------------------------------------

function send_security_headers() {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}
