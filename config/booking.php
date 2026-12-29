<?php
/*
 * booking.php
 * Rules shared by the search, seat, booking, payment and ticket pages.
 */

const HOLD_MINUTES = 30;       // an unpaid booking keeps its seat this long
const BOOK_AHEAD_DAYS = 60;    // how far ahead a trip can be booked

// Escapes a value for HTML. Text saved by older versions is already escaped, so it is not escaped twice.
function e($val) {
    return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8', false);
}

// Cleans text before saving. It is escaped later, when shown.
function plain_text($val, $maxlen = 100) {
    return mb_substr(trim(strip_tags((string)$val)), 0, $maxlen);
}

// Reads a value from Admin > Settings
function setting($conn, $key, $default = '') {
    static $all = null;
    if ($all === null) {
        $all = [];
        $res = $conn->query("SELECT setting_key, setting_value FROM system_settings");
        while ($res && $row = $res->fetch_assoc()) $all[$row['setting_key']] = $row['setting_value'];
    }
    return isset($all[$key]) && $all[$key] !== '' ? $all[$key] : $default;
}

// Adds the travel date and discount columns to a database made by an older version
function upgrade_bookings_table($conn) {
    $res = $conn->query("SHOW COLUMNS FROM bookings LIKE 'travel_date'");
    if (!$res || $res->num_rows > 0) return;
    $added = $conn->query("ALTER TABLE bookings
        ADD COLUMN base_price DECIMAL(10,2) DEFAULT NULL,
        ADD COLUMN booking_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
        ADD COLUMN discount DECIMAL(10,2) NOT NULL DEFAULT 0,
        ADD COLUMN promo_code VARCHAR(20) DEFAULT NULL,
        ADD COLUMN travel_date DATE DEFAULT NULL,
        ADD INDEX idx_trip (route_id, travel_date, status)");
    if (!$added) return;
    // Older versions showed the booking day as the travel day and ran every route daily
    $conn->query("UPDATE bookings SET travel_date = DATE(booking_date), base_price = total_price WHERE travel_date IS NULL");
    $conn->query("UPDATE routes SET travel_date = NULL");
    foreach (['routes' => ['origin', 'destination'], 'buses' => ['bus_name', 'bus_number']] as $table => $cols) {
        foreach ($cols as $c) {
            $conn->query("UPDATE $table SET $c = REPLACE(REPLACE(REPLACE($c, '&#039;', '\''), '&quot;', '\"'), '&amp;', '&')");
        }
    }
}

// Returns a valid Y-m-d date, or today
function read_date($val) {
    $d = is_string($val) ? DateTime::createFromFormat('!Y-m-d', $val) : false;
    return $d && $d->format('Y-m-d') === $val ? $val : date('Y-m-d');
}

function last_booking_date() {
    return date('Y-m-d', strtotime('+' . BOOK_AHEAD_DAYS . ' days'));
}

function departs_at($date, $time) {
    return strtotime("$date $time");
}

// Says why a trip cannot be booked on a date, or returns '' if it can
function trip_problem($route, $date) {
    if (!empty($route['travel_date']) && $route['travel_date'] !== $date) {
        return 'This bus only runs on ' . date('d M Y', strtotime($route['travel_date'])) . '.';
    }
    if ($date > last_booking_date()) return 'You can book up to ' . BOOK_AHEAD_DAYS . ' days ahead.';
    if (departs_at($date, $route['departure_time']) <= time()) return 'This bus has already left. Please choose another date.';
    return '';
}

// Frees seats held by bookings that were never paid
function release_unpaid_seats($conn) {
    $conn->query("UPDATE bookings SET status = 'cancelled'
        WHERE status = 'pending' AND booking_date < DATE_SUB(NOW(), INTERVAL " . HOLD_MINUTES . " MINUTE)");
}

// Seat numbers already taken on one trip
function taken_seats($conn, $route_id, $date, $ignore_booking = 0) {
    $stmt = $conn->prepare("SELECT seat_number FROM bookings WHERE route_id = ? AND travel_date = ? AND status != 'cancelled' AND id != ?");
    $stmt->bind_param('isi', $route_id, $date, $ignore_booking);
    $stmt->execute();
    $seats = array_map('intval', array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'seat_number'));
    $stmt->close();
    return $seats;
}

// Checks a promo code for one passenger. Returns [row, ''] or [null, reason].
function find_promo($conn, $code, $user_id) {
    $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)$code));
    $stmt = $conn->prepare("SELECT * FROM promo_codes WHERE code = ? LIMIT 1");
    $stmt->bind_param('s', $code);
    $stmt->execute();
    $promo = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$promo || !$promo['active']) return [null, 'That promo code is not valid.'];
    if ($promo['valid_until'] && $promo['valid_until'] < date('Y-m-d')) return [null, 'That promo code has expired.'];
    if ((int)$promo['used_count'] >= (int)$promo['max_uses']) return [null, 'That promo code has been used up.'];
    $stmt = $conn->prepare("SELECT 1 FROM bookings b JOIN payments p ON p.booking_id = b.id WHERE b.user_id = ? AND b.promo_code = ? LIMIT 1");
    $stmt->bind_param('is', $user_id, $code);
    $stmt->execute();
    $used = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    return $used ? [null, 'You have already used that promo code.'] : [$promo, ''];
}

// The discount comes off the fare, not the booking fee, in whole shillings
function promo_discount($promo, $fare) {
    $off = $promo['discount_type'] === 'percent' ? $fare * $promo['discount_value'] / 100 : $promo['discount_value'];
    return min($fare, round($off));
}

function ticket_code($booking_id, $user_id) {
    return 'SK' . strtoupper(substr(md5($booking_id . $user_id), 0, 8));
}

// Says why a passenger can no longer change a booking, or returns ''
function change_problem($conn, $booking) {
    if ($booking['status'] === 'cancelled') return 'This booking is already cancelled.';
    if ($booking['status'] === 'pending') return '';
    $hours = max(0, (int)setting($conn, 'cancellation_hrs', '2'));
    if (departs_at($booking['travel_date'], $booking['departure_time']) - time() < $hours * 3600) {
        return "Bookings can be changed or cancelled up to $hours hour(s) before departure.";
    }
    return '';
}

// Shown to passengers while Admin > Settings > Maintenance is on
function show_maintenance_page($conn) {
    http_response_code(503);
    header('Retry-After: 3600');
    $name = e(setting($conn, 'site_name', 'SwiftRide'));
    $mail = e(setting($conn, 'contact_email', ''));
    die("<!DOCTYPE html><html lang='en'><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1'><title>$name</title><link rel='stylesheet' href='css/style.css'></head>
<body><div class='container' style='max-width:560px'><div class='card text-center' style='padding:48px 24px'><h1 style='font-size:26px;color:var(--primary)'>$name is being updated</h1><p style='margin-top:12px;color:var(--muted)'>Please try again soon." . ($mail ? " Need help now? Write to $mail." : '') . "</p></div></div></body></html>");
}
