<?php
include('config/db.php');
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

$uid = (int)$_SESSION['user_id'];

// Auto-create reviews table if needed
$conn->query("CREATE TABLE IF NOT EXISTS reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  booking_id INT NOT NULL,
  rating TINYINT NOT NULL,
  route_rating TINYINT DEFAULT NULL,
  driver_rating TINYINT DEFAULT NULL,
  comfort_rating TINYINT DEFAULT NULL,
  review_text TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_booking_review (booking_id)
)");

$booking_id = safe_int($_GET['booking'] ?? 0, 1);

// IDOR: validate ownership via prepared statement
$stmt = $conn->prepare("
  SELECT bk.*, r.origin, r.destination, r.departure_time, b.bus_name
  FROM bookings bk
  JOIN routes r ON bk.route_id = r.id
  JOIN buses b  ON r.bus_id    = b.id
  WHERE bk.id = ? AND bk.user_id = ? AND bk.status = 'confirmed'
  LIMIT 1
");
$stmt->bind_param('ii', $booking_id, $uid);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$booking) {
    security_log_event($conn, 'idor_attempt', $uid, "review booking_id=$booking_id");
    header("Location: my_bookings.php"); exit;
}

// A trip can be reviewed once the bus has left
if (departs_at($booking['travel_date'], $booking['departure_time']) > time()) {
    header("Location: confirmation.php?booking=$booking_id"); exit;
}

// Check if already reviewed
$stmt2 = $conn->prepare("SELECT id FROM reviews WHERE booking_id = ? LIMIT 1");
$stmt2->bind_param('i', $booking_id);
$stmt2->execute();
$stmt2->store_result();
$existing  = $stmt2->num_rows > 0;
$stmt2->close();

$submitted = $existing;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$existing) {
    csrf_verify();

    // Rate limit: max 10 reviews per IP per hour (prevent spam)
    if (!rate_limit_check($conn, 'review', 10, 3600)) {
        $submitted = false; // just show form again
    } else {
        $rating         = safe_int($_POST['rating']         ?? 3, 1, 5);
        $route_rating   = safe_int($_POST['route_rating']   ?? 3, 1, 5);
        $driver_rating  = safe_int($_POST['driver_rating']  ?? 3, 1, 5);
        $comfort_rating = safe_int($_POST['comfort_rating'] ?? 3, 1, 5);
        $text           = safe_str($_POST['review_text']    ?? '', 500);

        $stmt3 = $conn->prepare("INSERT INTO reviews (user_id, booking_id, rating, route_rating, driver_rating, comfort_rating, review_text) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt3->bind_param('iiiiiss', $uid, $booking_id, $rating, $route_rating, $driver_rating, $comfort_rating, $text);
        $stmt3->execute();
        $stmt3->close();

        rate_limit_record($conn, 'review');
        security_log_event($conn, 'review_submitted', $uid, "booking=$booking_id rating=$rating");
        $submitted = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Rate Your Trip — SwiftRide</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet">
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'DM Sans',sans-serif;min-height:100vh;background:linear-gradient(135deg,#0f172a 0%,#1e1b4b 50%,#0f172a 100%);display:flex;align-items:center;justify-content:center;padding:24px;position:relative;overflow-x:hidden}

    /* Dot grid */
    body::before{content:'';position:fixed;inset:0;background-image:radial-gradient(rgba(255,255,255,0.03) 1px,transparent 1px);background-size:28px 28px;pointer-events:none}

    /* Glow blobs */
    body::after{content:'';position:fixed;width:600px;height:600px;top:-200px;right:-200px;border-radius:50%;background:radial-gradient(circle,rgba(99,102,241,0.12) 0%,transparent 70%);pointer-events:none}

    .card{
      background:rgba(255,255,255,0.05);
      backdrop-filter:blur(24px);
      border:1px solid rgba(255,255,255,0.10);
      border-radius:24px;
      padding:52px;
      width:100%; max-width:580px;
      box-shadow:0 40px 80px rgba(0,0,0,0.5);
      position:relative; z-index:1;
      animation:cardIn 0.5s cubic-bezier(.22,.68,0,1.2) both;
    }
    @keyframes cardIn{from{opacity:0;transform:translateY(32px) scale(.97)}to{opacity:1;transform:none}}

    /* Success state */
    .success-state{text-align:center;padding:20px 0}
    .success-icon{
      width:88px;height:88px;border-radius:50%;
      background:rgba(16,185,129,0.12);
      border:2px solid rgba(16,185,129,0.3);
      display:flex;align-items:center;justify-content:center;
      font-size:40px;margin:0 auto 24px;
      animation:popIn 0.5s cubic-bezier(.22,.68,0,1.4) 0.2s both;
    }
    @keyframes popIn{from{opacity:0;transform:scale(0.5)}to{opacity:1;transform:scale(1)}}
    .success-title{font-family:'Poppins',sans-serif;font-size:28px;font-weight:800;color:#fff;margin-bottom:10px}
    .success-sub{font-size:15px;color:rgba(255,255,255,0.5);margin-bottom:32px;line-height:1.6}
    .success-actions{display:flex;gap:12px;justify-content:center;flex-wrap:wrap}

    /* Header */
    .trip-badge{
      display:inline-flex;align-items:center;gap:8px;
      padding:6px 14px;border-radius:50px;
      background:rgba(99,102,241,0.15);border:1px solid rgba(99,102,241,0.3);
      font-size:12px;font-weight:700;color:#a78bfa;
      letter-spacing:1px;text-transform:uppercase;
      margin-bottom:20px;
    }
    .page-title{font-family:'Poppins',sans-serif;font-size:26px;font-weight:800;color:#fff;margin-bottom:6px}
    .page-sub{font-size:14px;color:rgba(255,255,255,0.45);margin-bottom:32px;line-height:1.6}

    /* Trip summary strip */
    .trip-strip{
      background:rgba(255,255,255,0.04);
      border:1px solid rgba(255,255,255,0.08);
      border-radius:12px;padding:16px 20px;
      display:flex;align-items:center;justify-content:space-between;
      margin-bottom:32px;flex-wrap:wrap;gap:12px;
    }
    .trip-route{font-family:'Poppins',sans-serif;font-size:15px;font-weight:700;color:#fff}
    .trip-meta{font-size:12px;color:rgba(255,255,255,0.4);margin-top:3px}
    .trip-bus{font-size:12px;color:rgba(255,255,255,0.35)}

    /* STAR RATING */
    .rating-section{margin-bottom:28px}
    .rating-label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:rgba(255,255,255,0.45);margin-bottom:12px}

    .star-group{display:flex;gap:6px;direction:rtl;justify-content:center}
    .star-group.sub-stars{justify-content:flex-start;direction:rtl}

    .star-group input{display:none}
    .star-group label{
      font-size:40px;cursor:pointer;color:rgba(255,255,255,0.15);
      transition:color 0.15s,transform 0.15s;
      display:inline-block;
    }
    .star-group.sub-stars label{font-size:26px}
    .star-group label:hover,
    .star-group label:hover ~ label,
    .star-group input:checked ~ label{
      color:#fbbf24;
    }
    .star-group label:hover{transform:scale(1.2)}

    /* Sub ratings grid */
    .sub-ratings{
      display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;
      margin-bottom:28px;
    }
    .sub-rating-item{
      background:rgba(255,255,255,0.04);
      border:1px solid rgba(255,255,255,0.07);
      border-radius:12px;padding:16px;
      text-align:center;
    }
    .sub-rating-icon{font-size:22px;margin-bottom:6px}
    .sub-rating-name{font-size:11px;color:rgba(255,255,255,0.5);font-weight:600;letter-spacing:.5px;margin-bottom:10px}

    /* Textarea */
    .field-group{margin-bottom:24px}
    .field-lbl{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:rgba(255,255,255,0.45);margin-bottom:8px;display:block}
    .field-ta{
      width:100%;padding:14px 16px;min-height:110px;resize:vertical;
      background:rgba(255,255,255,0.06);
      border:1px solid rgba(255,255,255,0.12);
      border-radius:12px;font-size:14px;color:#e2e8f0;
      font-family:'DM Sans',sans-serif;outline:none;
      transition:border-color 0.2s;line-height:1.6;
    }
    .field-ta:focus{border-color:rgba(99,102,241,0.6);box-shadow:0 0 0 3px rgba(99,102,241,0.1)}
    .field-ta::placeholder{color:rgba(255,255,255,0.2)}
    .char-count{font-size:11px;color:rgba(255,255,255,0.25);text-align:right;margin-top:4px}

    /* Submit */
    .btn-submit{
      width:100%;padding:15px 24px;
      border-radius:12px;border:none;
      background:linear-gradient(135deg,#6366f1,#4f46e5);
      color:#fff;font-family:'Poppins',sans-serif;
      font-size:15px;font-weight:700;cursor:pointer;
      position:relative;overflow:hidden;
      box-shadow:0 8px 24px rgba(99,102,241,0.4);
      transition:all 0.3s cubic-bezier(.4,0,.2,1);
      letter-spacing:0.3px;
    }
    .btn-submit::before{content:'';position:absolute;top:0;left:-100%;width:100%;height:100%;background:linear-gradient(90deg,transparent,rgba(255,255,255,0.12),transparent);transition:left 0.5s}
    .btn-submit:hover{transform:translateY(-2px);box-shadow:0 12px 32px rgba(99,102,241,0.5)}
    .btn-submit:hover::before{left:100%}

    .btn-skip{
      width:100%;padding:12px;border-radius:12px;
      border:1px solid rgba(255,255,255,0.12);
      background:transparent;color:rgba(255,255,255,0.4);
      font-size:13px;font-weight:500;cursor:pointer;
      font-family:'DM Sans',sans-serif;
      transition:all 0.2s;margin-top:10px;text-decoration:none;
      display:block;text-align:center;
    }
    .btn-skip:hover{border-color:rgba(255,255,255,0.25);color:rgba(255,255,255,0.65)}

    .btn-action{
      padding:13px 28px;border-radius:12px;
      font-family:'Poppins',sans-serif;font-size:14px;font-weight:600;
      text-decoration:none;cursor:pointer;border:none;
      transition:all 0.2s;display:inline-flex;align-items:center;gap:8px;
    }
    .btn-home{background:linear-gradient(135deg,#6366f1,#4f46e5);color:#fff;box-shadow:0 6px 20px rgba(99,102,241,0.35)}
    .btn-home:hover{transform:translateY(-2px)}
    .btn-bookings{background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.15);color:rgba(255,255,255,0.75)}
    .btn-bookings:hover{background:rgba(255,255,255,0.12);color:#fff}

    .divider{height:1px;background:rgba(255,255,255,0.07);margin:24px 0}
  </style>
</head>
<body>

<div class="card">

  <?php if ($submitted): ?>
  <!-- ══ SUCCESS STATE ══ -->
  <div class="success-state">
    <div class="success-icon">*</div>
    <div class="success-title">Asante Sana!</div>
    <p class="success-sub">
      Thank you for sharing your experience. Your feedback helps us make<br>
      SwiftRide better for every Kenyan traveller.
    </p>
    <div class="success-actions">
      <a href="index.php" class="btn-action btn-home">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        Back to Home
      </a>
      <a href="my_bookings.php" class="btn-action btn-bookings">My Bookings</a>
    </div>
  </div>

  <?php else: ?>
  <!-- ══ REVIEW FORM ══ -->
  <div class="trip-badge">&rarr; Trip Feedback</div>
  <div class="page-title">How was your journey?</div>
  <p class="page-sub">Your honest review helps other Kenyan travellers choose wisely. Takes 30 seconds.</p>

  <!-- Trip summary strip -->
  <div class="trip-strip">
    <div>
      <div class="trip-route"><?= e($booking['origin']) ?> → <?= e($booking['destination']) ?></div>
      <div class="trip-meta"><?= date('d M Y', strtotime($booking['travel_date'])) ?> · Seat <?= $booking['seat_number'] ?></div>
    </div>
    <div class="trip-bus">SwiftRide <?= e($booking['bus_name']) ?></div>
  </div>

  <form method="POST">
    <?= csrf_field() ?>

    <!-- Overall Rating -->
    <div class="rating-section">
      <div class="rating-label" style="text-align:center;">Overall Trip Rating *</div>
      <div class="star-group">
        <input type="radio" id="s5" name="rating" value="5" required>
        <label for="s5" title="Excellent">&#9733;</label>
        <input type="radio" id="s4" name="rating" value="4">
        <label for="s4" title="Good">&#9733;</label>
        <input type="radio" id="s3" name="rating" value="3">
        <label for="s3" title="Average">&#9733;</label>
        <input type="radio" id="s2" name="rating" value="2">
        <label for="s2" title="Poor">&#9733;</label>
        <input type="radio" id="s1" name="rating" value="1">
        <label for="s1" title="Terrible">&#9733;</label>
      </div>
    </div>

    <div class="divider"></div>

    <!-- Sub-category ratings -->
    <div style="margin-bottom:24px">
      <div class="rating-label">Rate each aspect</div>
      <div class="sub-ratings">
        <!-- Route / Punctuality -->
        <div class="sub-rating-item">
          <div class="sub-rating-icon">️</div>
          <div class="sub-rating-name">Route</div>
          <div class="star-group sub-stars">
            <input type="radio" id="rr5" name="route_rating" value="5">
            <label for="rr5">&#9733;</label>
            <input type="radio" id="rr4" name="route_rating" value="4">
            <label for="rr4">&#9733;</label>
            <input type="radio" id="rr3" name="route_rating" value="3" checked>
            <label for="rr3">&#9733;</label>
            <input type="radio" id="rr2" name="route_rating" value="2">
            <label for="rr2">&#9733;</label>
            <input type="radio" id="rr1" name="route_rating" value="1">
            <label for="rr1">&#9733;</label>
          </div>
        </div>
        <!-- Driver -->
        <div class="sub-rating-item">
          <div class="sub-rating-icon">Driver‍&rarr;️</div>
          <div class="sub-rating-name">Driver</div>
          <div class="star-group sub-stars">
            <input type="radio" id="dr5" name="driver_rating" value="5">
            <label for="dr5">&#9733;</label>
            <input type="radio" id="dr4" name="driver_rating" value="4">
            <label for="dr4">&#9733;</label>
            <input type="radio" id="dr3" name="driver_rating" value="3" checked>
            <label for="dr3">&#9733;</label>
            <input type="radio" id="dr2" name="driver_rating" value="2">
            <label for="dr2">&#9733;</label>
            <input type="radio" id="dr1" name="driver_rating" value="1">
            <label for="dr1">&#9733;</label>
          </div>
        </div>
        <!-- Comfort -->
        <div class="sub-rating-item">
          <div class="sub-rating-icon">Seat</div>
          <div class="sub-rating-name">Comfort</div>
          <div class="star-group sub-stars">
            <input type="radio" id="cr5" name="comfort_rating" value="5">
            <label for="cr5">&#9733;</label>
            <input type="radio" id="cr4" name="comfort_rating" value="4">
            <label for="cr4">&#9733;</label>
            <input type="radio" id="cr3" name="comfort_rating" value="3" checked>
            <label for="cr3">&#9733;</label>
            <input type="radio" id="cr2" name="comfort_rating" value="2">
            <label for="cr2">&#9733;</label>
            <input type="radio" id="cr1" name="comfort_rating" value="1">
            <label for="cr1">&#9733;</label>
          </div>
        </div>
      </div>
    </div>

    <div class="divider"></div>

    <!-- Text review -->
    <div class="field-group">
      <label class="field-lbl">Tell us more (optional)</label>
      <textarea class="field-ta" name="review_text" maxlength="500"
        placeholder="How was the punctuality? Was the bus clean? Would you recommend this route? Any suggestions for us?"
        oninput="document.getElementById('cc').textContent=this.value.length+'/500'"></textarea>
      <div class="char-count" id="cc">0/500</div>
    </div>

    <button type="submit" class="btn-submit">Submit Review *</button>
  </form>

  <a href="index.php" class="btn-skip">Skip for now →</a>
  <?php endif; ?>
</div>

</body>
</html>
