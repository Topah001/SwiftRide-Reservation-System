<?php
/*
 * mailer.php
 * SwiftRide - Online Bus Reservation System
 * University of Embu | TechCentric Group
 *
 * Handles sending transactional emails via the Resend API.
 * Replace RE_API_KEY with your real key from https://resend.com
 * For testing without a key, emails are silently skipped.
 */

// Replace this with your actual Resend API key
define('RESEND_API_KEY', getenv('RESEND_API_KEY') ?: 're_xxxxxxxxx');
define('RESEND_FROM',    getenv('RESEND_FROM') ?: 'SwiftRide <onboarding@resend.dev>');
define('SITE_URL',       rtrim(getenv('SITE_URL') ?: 'http://localhost/bus-reservation-system', '/'));

function email_is_on() {
    return RESEND_API_KEY !== 're_xxxxxxxxx';
}


// Sends an email using the Resend REST API
function resend_send($to, $subject, $html) {
    if (RESEND_API_KEY === 're_xxxxxxxxx') {
        // No key configured - skip silently in development
        return ['success' => false, 'error' => 'API key not set'];
    }

    $payload = json_encode([
        'from'    => RESEND_FROM,
        'to'      => is_array($to) ? $to : [$to],
        'subject' => $subject,
        'html'    => $html,
    ]);

    $ch = curl_init('https://api.resend.com/emails');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . RESEND_API_KEY,
            'Content-Type: application/json',
        ],
    ]);

    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $data = json_decode($body, true);
    if ($code === 200 || $code === 201) {
        return ['success' => true, 'id' => $data['id'] ?? null];
    }
    return ['success' => false, 'error' => $data['message'] ?? "HTTP $code"];
}


// Shared HTML email template with SwiftRide branding
function email_wrap($content) {
    return "<!DOCTYPE html>
<html>
<head>
  <meta charset='UTF-8'>
  <style>
    body { margin:0; padding:0; background:#f0f4ff; font-family:Arial,sans-serif; }
    .wrap { max-width:600px; margin:32px auto; background:#ffffff; border-radius:12px; overflow:hidden; }
    .header { background:linear-gradient(135deg,#1e3a8a,#4f46e5); padding:28px 36px; }
    .header h1 { color:#fff; font-size:22px; margin:0; }
    .body { padding:36px; color:#374151; line-height:1.7; }
    .footer { background:#f8fafc; padding:20px 36px; font-size:12px; color:#9ca3af; }
    .btn { display:inline-block; padding:12px 28px; background:#2563eb; color:#fff; text-decoration:none; border-radius:8px; font-weight:bold; margin-top:16px; }
  </style>
</head>
<body>
  <div class='wrap'>
    <div class='header'><h1>SwiftRide</h1></div>
    <div class='body'>$content</div>
    <div class='footer'>© 2026 SwiftRide - by TechCentric Group, University of Embu</div>
  </div>
</body>
</html>";
}


// Sends a welcome email to a newly registered user
function email_send_welcome($to_email, $name) {
    $n = htmlspecialchars($name);
    $html = email_wrap("
        <h2>Welcome, $n!</h2>
        <p>Your SwiftRide account is now active. You can start booking bus tickets across Kenya.</p>
        <a href='" . SITE_URL . "/search.php' class='btn'>Search Buses</a>
        <p style='margin-top:16px;font-size:13px;color:#6b7280'>Use promo code <strong>JAMBO20</strong> for 20% off your first booking.</p>
    ");
    return resend_send($to_email, 'Welcome to SwiftRide', $html);
}


// Sends a booking confirmation email after payment
function email_send_booking_confirmation($to_email, $name, $origin, $destination, $departure, $bus_name, $bus_number, $seat, $ref, $amount, $mpesa_code, $travel_date) {
    $n   = htmlspecialchars($name);
    $org = htmlspecialchars($origin);
    $dst = htmlspecialchars($destination);
    $bus = htmlspecialchars($bus_name);

    $html = email_wrap("
        <h2>Booking Confirmed</h2>
        <p>Hi $n, your seat on the <strong>$org to $dst</strong> route has been reserved.</p>
        <table style='width:100%;border-collapse:collapse;margin:16px 0'>
            <tr><td style='padding:8px;border-bottom:1px solid #e5e7eb;color:#6b7280'>Reference</td><td style='padding:8px;border-bottom:1px solid #e5e7eb;font-family:monospace;color:#2563eb'>$ref</td></tr>
            <tr><td style='padding:8px;border-bottom:1px solid #e5e7eb;color:#6b7280'>Route</td><td style='padding:8px;border-bottom:1px solid #e5e7eb'>$org &rarr; $dst</td></tr>
            <tr><td style='padding:8px;border-bottom:1px solid #e5e7eb;color:#6b7280'>Travel date</td><td style='padding:8px;border-bottom:1px solid #e5e7eb'>$travel_date, $departure</td></tr>
            <tr><td style='padding:8px;border-bottom:1px solid #e5e7eb;color:#6b7280'>Bus</td><td style='padding:8px;border-bottom:1px solid #e5e7eb'>$bus ($bus_number)</td></tr>
            <tr><td style='padding:8px;border-bottom:1px solid #e5e7eb;color:#6b7280'>Seat</td><td style='padding:8px;border-bottom:1px solid #e5e7eb'>$seat</td></tr>
            <tr><td style='padding:8px;border-bottom:1px solid #e5e7eb;color:#6b7280'>Amount Paid</td><td style='padding:8px;border-bottom:1px solid #e5e7eb'>KES " . number_format($amount) . "</td></tr>
            <tr><td style='padding:8px;color:#6b7280'>M-Pesa Code</td><td style='padding:8px;font-family:monospace'>$mpesa_code</td></tr>
        </table>
        <a href='" . SITE_URL . "/my_bookings.php' class='btn'>View My Bookings</a>
    ");
    return resend_send($to_email, "Booking Confirmed - $org to $dst | SwiftRide", $html);
}


// Sends a password reset email with a time-limited token link
function email_send_password_reset($to_email, $name, $token) {
    $n    = htmlspecialchars($name);
    $link = SITE_URL . '/reset_password.php?token=' . urlencode($token);
    $html = email_wrap("
        <h2>Password Reset Request</h2>
        <p>Hi $n, we received a request to reset your password. Click the button below to continue.</p>
        <p>This link expires in 1 hour.</p>
        <a href='$link' class='btn'>Reset Password</a>
        <p style='margin-top:16px;font-size:13px;color:#6b7280'>If you did not request this, you can ignore this email.</p>
    ");
    return resend_send($to_email, 'Reset your SwiftRide password', $html);
}


// Sends a cancellation notification to the user
function email_send_cancellation($to_email, $name, $origin, $destination, $ref) {
    $n   = htmlspecialchars($name);
    $org = htmlspecialchars($origin);
    $dst = htmlspecialchars($destination);
    $html = email_wrap("
        <h2>Booking Cancelled</h2>
        <p>Hi $n, your booking for <strong>$org to $dst</strong> (Ref: <span style='font-family:monospace'>$ref</span>) has been cancelled.</p>
        <a href='" . SITE_URL . "/search.php' class='btn'>Book Another Trip</a>
    ");
    return resend_send($to_email, "Booking Cancelled - $org to $dst | SwiftRide", $html);
}
