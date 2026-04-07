<?php include('config/db.php'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>About Us — SwiftRide</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&family=DM+Sans:wght@300;400;500&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    html{scroll-behavior:smooth}
    body{font-family:'DM Sans',sans-serif;background:#0a0f1e;color:#e2e8f0;overflow-x:hidden}

    /* Grid bg */
    body::before{content:'';position:fixed;inset:0;background-image:radial-gradient(rgba(255,255,255,0.03) 1px,transparent 1px);background-size:28px 28px;pointer-events:none;z-index:0}

    /* Kenya stripe */
    .ke-bar{position:fixed;top:0;left:0;right:0;height:3px;display:flex;z-index:1000}
    .ke-bar span{flex:1}
    .ke-bar .k{background:#000}.ke-bar .r{background:#bb0000}.ke-bar .g{background:#006600}

    /* Navbar */
    .nav{position:fixed;top:3px;left:0;right:0;z-index:500;height:68px;background:rgba(10,15,30,0.88);backdrop-filter:blur(20px);border-bottom:1px solid rgba(255,255,255,0.07);display:flex;align-items:center;padding:0 64px;gap:40px}
    .nav-logo{display:flex;align-items:center;gap:10px;text-decoration:none}
    .nav-logo-icon{width:38px;height:38px;border-radius:10px;background:linear-gradient(135deg,#3b82f6,#6366f1);display:flex;align-items:center;justify-content:center;font-size:19px}
    .nav-logo-text{font-family:'Poppins',sans-serif;font-size:19px;font-weight:800;color:#fff}
    .nav-logo-text span{color:#60a5fa}
    .nav-links{flex:1;display:flex;gap:28px}
    .nav-links a{color:rgba(255,255,255,0.5);text-decoration:none;font-size:14px;transition:color 0.2s}
    .nav-links a:hover{color:#fff}
    .nav-cta{padding:9px 20px;border-radius:8px;background:linear-gradient(135deg,#3b82f6,#6366f1);color:#fff;font-size:13px;font-weight:600;text-decoration:none;transition:all 0.2s;white-space:nowrap}
    .nav-cta:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(59,130,246,0.4)}

    /* Sections */
    .container{max-width:1140px;margin:0 auto;padding:0 48px;position:relative;z-index:1}

    /* Hero */
    .hero{padding:140px 0 80px;text-align:center;position:relative}
    .hero-glow{position:absolute;top:50px;left:50%;transform:translateX(-50%);width:800px;height:400px;background:radial-gradient(ellipse,rgba(59,130,246,0.10) 0%,transparent 70%);pointer-events:none}
    .hero-kicker{font-family:'JetBrains Mono',monospace;font-size:11px;font-weight:600;letter-spacing:2.5px;text-transform:uppercase;color:#60a5fa;margin-bottom:16px;display:flex;align-items:center;justify-content:center;gap:8px}
    .hero-kicker::before,.hero-kicker::after{content:'';flex:1;max-width:60px;height:1px;background:rgba(59,130,246,0.4)}
    .hero-h1{font-family:'Poppins',sans-serif;font-size:clamp(40px,5vw,68px);font-weight:900;color:#fff;line-height:1.05;letter-spacing:-2px;margin-bottom:20px}
    .hero-h1 em{background:linear-gradient(135deg,#60a5fa,#a78bfa);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;font-style:normal}
    .hero-sub{font-size:18px;color:rgba(255,255,255,0.45);max-width:600px;margin:0 auto;line-height:1.7;font-weight:300}

    /* Section wrapper */
    .section{padding:88px 0}
    .sec-kicker{font-family:'JetBrains Mono',monospace;font-size:11px;font-weight:600;letter-spacing:2.5px;text-transform:uppercase;color:#60a5fa;margin-bottom:12px}
    .sec-h2{font-family:'Poppins',sans-serif;font-size:36px;font-weight:800;color:#fff;line-height:1.15;letter-spacing:-0.5px;margin-bottom:14px}
    .sec-body{font-size:16px;color:rgba(255,255,255,0.5);line-height:1.85;margin-bottom:16px}
    .sec-body strong{color:rgba(255,255,255,0.85);font-weight:600}

    /* Divider */
    .divider{height:1px;background:linear-gradient(to right,transparent,rgba(255,255,255,0.08),transparent);margin:0}

    /* Story section — offset grid */
    .story-grid{display:grid;grid-template-columns:1fr 1fr;gap:80px;align-items:center}
    .story-img-wrap{border-radius:20px;overflow:hidden;position:relative}
    .story-img-wrap img{width:100%;height:400px;object-fit:cover;filter:brightness(0.8)}
    .story-img-overlay{position:absolute;inset:0;background:linear-gradient(135deg,rgba(8,13,24,0.4),transparent)}
    .story-img-badge{position:absolute;bottom:20px;left:20px;background:rgba(0,0,0,0.6);backdrop-filter:blur(10px);border:1px solid rgba(255,255,255,0.15);border-radius:10px;padding:10px 16px;font-size:13px;font-weight:600;color:#fff}

    /* Mission cards */
    .mission-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;margin-top:40px}
    .mission-card{background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.08);border-radius:16px;padding:28px;transition:all 0.25s;position:relative;overflow:hidden}
    .mission-card::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:linear-gradient(90deg,var(--clr),transparent)}
    .mission-card:hover{background:rgba(255,255,255,0.07);transform:translateY(-4px)}
    .mc-icon{font-size:28px;margin-bottom:16px}
    .mc-title{font-family:'Poppins',sans-serif;font-size:17px;font-weight:700;color:#fff;margin-bottom:8px}
    .mc-desc{font-size:14px;color:rgba(255,255,255,0.45);line-height:1.7}

    /* Stats */
    .stats-band{background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.07);border-radius:20px;padding:48px;display:grid;grid-template-columns:repeat(4,1fr);gap:32px;text-align:center}
    .stat-val{font-family:'Poppins',sans-serif;font-size:42px;font-weight:900;color:#fff;line-height:1;background:linear-gradient(135deg,#60a5fa,#a78bfa);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text}
    .stat-lbl{font-size:13px;color:rgba(255,255,255,0.4);margin-top:6px;letter-spacing:0.3px}

    /* Team */
    .team-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:24px;margin-top:40px}
    .team-card{background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.08);border-radius:16px;padding:32px;text-align:center;transition:all 0.25s}
    .team-card:hover{background:rgba(255,255,255,0.07);transform:translateY(-4px)}
    .team-avatar{width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,#3b82f6,#6366f1);display:flex;align-items:center;justify-content:center;font-size:26px;font-weight:800;color:#fff;margin:0 auto 16px;font-family:'Poppins',sans-serif}
    .team-name{font-family:'Poppins',sans-serif;font-size:16px;font-weight:700;color:#fff;margin-bottom:4px}
    .team-role{font-size:12px;font-family:'JetBrains Mono',monospace;color:#60a5fa;letter-spacing:0.5px;margin-bottom:10px}
    .team-bio{font-size:13px;color:rgba(255,255,255,0.4);line-height:1.6}

    /* Values */
    .values-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:16px;margin-top:40px}
    .value-item{display:flex;gap:16px;padding:20px;background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.07);border-radius:12px;transition:all 0.2s}
    .value-item:hover{background:rgba(255,255,255,0.06);border-color:rgba(255,255,255,0.12)}
    .value-icon{width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0}
    .value-title{font-family:'Poppins',sans-serif;font-size:15px;font-weight:700;color:#fff;margin-bottom:4px}
    .value-desc{font-size:13px;color:rgba(255,255,255,0.4);line-height:1.6}

    /* CTA */
    .cta-section{background:linear-gradient(135deg,rgba(37,99,235,0.15) 0%,rgba(99,102,241,0.10) 100%);border:1px solid rgba(59,130,246,0.2);border-radius:24px;padding:64px;text-align:center;position:relative;overflow:hidden}
    .cta-glow{position:absolute;top:-80px;left:50%;transform:translateX(-50%);width:500px;height:300px;background:radial-gradient(ellipse,rgba(59,130,246,0.15) 0%,transparent 70%);pointer-events:none}
    .cta-h2{font-family:'Poppins',sans-serif;font-size:36px;font-weight:800;color:#fff;margin-bottom:12px;position:relative}
    .cta-sub{font-size:16px;color:rgba(255,255,255,0.45);margin-bottom:32px;position:relative}
    .cta-btn{padding:15px 36px;border-radius:12px;background:linear-gradient(135deg,#2563eb,#4f46e5);color:#fff;text-decoration:none;font-family:'Poppins',sans-serif;font-size:16px;font-weight:700;display:inline-flex;align-items:center;gap:10px;box-shadow:0 8px 28px rgba(37,99,235,0.4);transition:all 0.25s;position:relative}
    .cta-btn:hover{transform:translateY(-2px);box-shadow:0 14px 36px rgba(37,99,235,0.5)}

    /* Footer */
    .page-footer{background:#060910;padding:32px 0;border-top:1px solid rgba(255,255,255,0.06)}
    .footer-inner{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px}
    .footer-copy{font-size:12px;font-family:'JetBrains Mono',monospace;color:rgba(255,255,255,0.25)}
    .footer-links{display:flex;gap:20px}
    .footer-links a{font-size:13px;color:rgba(255,255,255,0.35);text-decoration:none;transition:color 0.2s}
    .footer-links a:hover{color:#fff}

    @media(max-width:768px){
      .container{padding:0 24px}
      .story-grid,.mission-grid,.stats-band,.team-grid,.values-grid{grid-template-columns:1fr}
      .nav-links{display:none}
    }
  </style>
</head>
<body>
<div class="ke-bar"><span class="k"></span><span class="r"></span><span class="g"></span></div>

<!-- NAVBAR -->
<nav class="nav">
  <a href="index.php" class="nav-logo">
    <div class="nav-logo-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="width:18px;height:18px"><rect x="1" y="3" width="22" height="13" rx="2"/><path d="M5 19h14M3 16l2 3M19 16l2 3"/></svg></div>
    <span class="nav-logo-text">Safiri<span>Kenya</span></span>
  </a>
  <div class="nav-links">
    <a href="index.php">Home</a>
    <a href="search.php">Routes</a>
    <a href="about.php" style="color:#60a5fa">About Us</a>
    <a href="my_bookings.php">My Bookings</a>
  </div>
  <?php if(isset($_SESSION['user_id'])): ?>
  <a href="logout.php" class="nav-cta">Logout</a>
  <?php else: ?>
  <a href="register.php" class="nav-cta">Get Started →</a>
  <?php endif; ?>
</nav>

<!-- HERO -->
<div class="hero">
  <div class="hero-glow"></div>
  <div class="container">
    <div class="hero-kicker">About SwiftRide</div>
    <h1 class="hero-h1">Connecting Kenya,<br>One <em>Journey</em> at a Time</h1>
    <p class="hero-sub">We're building the future of bus travel in Kenya — where booking a ticket is as easy as sending an M-Pesa.</p>
  </div>
</div>

<div class="divider"></div>

<!-- OUR STORY -->
<section class="section">
  <div class="container">
    <div class="story-grid">
      <div>
        <div class="sec-kicker">Our Story</div>
        <h2 class="sec-h2">Born from a Bus Queue in Nairobi</h2>
        <p class="sec-body">It started on a rainy Tuesday at the Nairobi CBD bus terminus. Our founders — a team of Computer Science students from the <strong>University of Embu</strong> — watched hundreds of commuters queue for hours, clutching crumpled paper tickets, unsure which bus would depart first or whether their preferred seat was still available.</p>
        <p class="sec-body">That experience sparked a simple question: <strong>Why can't booking a bus ticket be as simple as ordering food online?</strong> Kenya's roads connect 47 counties and millions of people travel every day — yet the ticketing system had barely changed in decades.</p>
        <p class="sec-body">SwiftRide was built to change that. Developed under <strong>TechCentric Group</strong> as a University of Embu final year project, our platform brings together real-time seat availability, M-Pesa payments, and digital e-tickets to make Kenyan bus travel modern, reliable, and dignified.</p>
      </div>
      <div class="story-img-wrap">
        <img src="https://images.unsplash.com/photo-1580060839134-75a5edca2e99?w=800https://images.unsplash.com/photo-1611348586804-61bf6c080437?w=800&q=85q=85" alt="Nairobi City">
        <div class="story-img-overlay"></div>
        <div class="story-img-badge"> Nairobi, Kenya · 2024</div>
      </div>
    </div>
  </div>
</section>

<div class="divider"></div>

<!-- STATS -->
<section class="section">
  <div class="container">
    <div class="stats-band">
      <div><div class="stat-val">40+</div><div class="stat-lbl">Routes Nationwide</div></div>
      <div><div class="stat-val">47</div><div class="stat-lbl">Counties Connected</div></div>
      <div><div class="stat-val">500+</div><div class="stat-lbl">Daily Passengers</div></div>
      <div><div class="stat-val">100%</div><div class="stat-lbl">M-Pesa Secure</div></div>
    </div>
  </div>
</section>

<div class="divider"></div>

<!-- MISSION & VISION -->
<section class="section">
  <div class="container">
    <div style="max-width:680px;margin-bottom:48px">
      <div class="sec-kicker">Mission & Vision</div>
      <h2 class="sec-h2">Why We Do What We Do</h2>
      <p class="sec-body">Our mission is to <strong>digitise bus travel for every Kenyan</strong> — from the Nairobi business traveller to the student heading home to Western Kenya, from the Mombasa family to the farmer in the highlands.</p>
    </div>
    <div class="mission-grid">
      <div class="mission-card" style="--clr:#3b82f6">
        <div class="mc-icon"></div>
        <div class="mc-title">Our Mission</div>
        <div class="mc-desc">To make bus travel across Kenya seamless, transparent, and accessible through smart digital technology that every Kenyan can use.</div>
      </div>
      <div class="mission-card" style="--clr:#10b981">
        <div class="mc-icon"></div>
        <div class="mc-title">Our Vision</div>
        <div class="mc-desc">A Kenya where every traveller can book, pay, and travel without queuing — connecting communities from the coast to the highlands.</div>
      </div>
      <div class="mission-card" style="--clr:#f59e0b">
        <div class="mc-icon"></div>
        <div class="mc-title">Our Promise</div>
        <div class="mc-desc">We will always put the Kenyan traveller first — honest pricing, real-time information, reliable M-Pesa payments, and instant e-tickets.</div>
      </div>
    </div>
  </div>
</section>

<div class="divider"></div>

<!-- CORE VALUES -->
<section class="section">
  <div class="container">
    <div class="sec-kicker">Core Values</div>
    <h2 class="sec-h2">What We Stand For</h2>
    <div class="values-grid">
      <div class="value-item">
        <div class="value-icon" style="background:rgba(59,130,246,0.12)"></div>
        <div><div class="value-title">Trustworthiness</div><div class="value-desc">Every payment, every ticket, every seat is guaranteed. We don't oversell, we don't hide fees.</div></div>
      </div>
      <div class="value-item">
        <div class="value-icon" style="background:rgba(16,185,129,0.12)"></div>
        <div><div class="value-title">Accessibility</div><div class="value-desc">Built for all Kenyans — works on any device, any network, with M-Pesa as the primary payment method.</div></div>
      </div>
      <div class="value-item">
        <div class="value-icon" style="background:rgba(245,158,11,0.12)"></div>
        <div><div class="value-title">Speed & Reliability</div><div class="value-desc">From search to e-ticket in under 3 minutes. Real-time seat maps. Instant M-Pesa confirmation.</div></div>
      </div>
      <div class="value-item">
        <div class="value-icon" style="background:rgba(139,92,246,0.12)"></div>
        <div><div class="value-title">Safety First</div><div class="value-desc">We only list NTSA-compliant buses. Your data is encrypted. Your journey is protected.</div></div>
      </div>
      <div class="value-item">
        <div class="value-icon" style="background:rgba(20,184,166,0.12)"></div>
        <div><div class="value-title">Innovation</div><div class="value-desc">We build for tomorrow's Kenya — continuously improving based on traveller feedback and emerging technology.</div></div>
      </div>
      <div class="value-item">
        <div class="value-icon" style="background:rgba(239,68,68,0.12)">️</div>
        <div><div class="value-title">Community</div><div class="value-desc">Built by Kenyans for Kenyans. We give back by creating digital infrastructure that strengthens public transport.</div></div>
      </div>
    </div>
  </div>
</section>

<div class="divider"></div>

<!-- TEAM -->
<section class="section">
  <div class="container">
    <div class="sec-kicker">The Team</div>
    <h2 class="sec-h2">Built by TechCentric Group</h2>
    <p class="sec-body" style="max-width:600px">Final Year Computer Science students at the <strong>University of Embu</strong>, passionate about solving real problems for real Kenyans.</p>
    <div class="team-grid">
      <div class="team-card">
        <div class="team-avatar">TC</div>
        <div class="team-name">TechCentric Group</div>
        <div class="team-role">Lead Development Team</div>
        <div class="team-bio">Full-stack development, system architecture, database design, and UI/UX engineering for the SwiftRide platform.</div>
      </div>
      <div class="team-card">
        <div class="team-avatar" style="background:linear-gradient(135deg,#10b981,#059669)">UE</div>
        <div class="team-name">University of Embu</div>
        <div class="team-role">Academic Institution</div>
        <div class="team-bio">Department of Computer Science — providing the academic framework and resources for this final year project.</div>
      </div>
      <div class="team-card">
        <div class="team-avatar" style="background:linear-gradient(135deg,#f59e0b,#d97706)"></div>
        <div class="team-name">Kenyan Travellers</div>
        <div class="team-role">Our Inspiration</div>
        <div class="team-bio">The millions of Kenyans who travel every day — their challenges, needs, and feedback drive every decision we make.</div>
      </div>
    </div>
  </div>
</section>

<div class="divider"></div>

<!-- CTA -->
<section class="section">
  <div class="container">
    <div class="cta-section">
      <div class="cta-glow"></div>
      <h2 class="cta-h2">Ready to Travel Smarter?</h2>
      <p class="cta-sub">Join thousands of Kenyan travellers who book their bus tickets with SwiftRide every day.</p>
      <a href="register.php" class="cta-btn">
        Get Started Free
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
      </a>
    </div>
  </div>
</section>

<!-- FOOTER -->
<footer class="page-footer">
  <div class="container">
    <div class="footer-inner">
      <div class="footer-copy">© 2026 SwiftRide — by TechCentric Group, University of Embu &nbsp;·&nbsp; v1.0</div>
      <div class="footer-links">
        <a href="index.php">Home</a>
        <a href="search.php">Search Buses</a>
        <a href="login.php">Login</a>
        <a href="register.php">Register</a>
      </div>
    </div>
  </div>
</footer>

</body>
</html>
