<?php include('config/db.php'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SwiftRide — Kenya's Premier Bus Booking Platform</title>

  <!-- Fonts: Poppins (headings) + JetBrains Mono (tech/data) + DM Sans (body) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500;600;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">

  <style>
  
  :root {
    /* Colors */
    --primary:      #3B82F6;
    --primary-dark: #1D4ED8;
    --secondary:    #6366F1;
    --bg:           #F5F7FA;
    --surface:      #FFFFFF;
    --text:         #0F172A;
    --text-2:       #64748B;
    --border:       #E2E8F0;
    /* Kenya flag accents */
    --ke-red:       #BB0000;
    --ke-green:     #006600;
    --ke-black:     #000000;

    /* 8px spacing scale */
    --s-xs:  8px;
    --s-sm:  16px;
    --s-md:  24px;
    --s-lg:  32px;
    --s-xl:  48px;
    --s-2xl: 64px;
    --s-3xl: 80px;

    /* Typography */
    --f-h1:  48px;
    --f-h2:  32px;
    --f-h3:  24px;
    --f-lg:  18px;
    --f-md:  16px;
    --f-sm:  14px;
    --f-btn: 16px;

    /* Radius */
    --r-sm:  8px;
    --r-md:  12px;
    --r-lg:  16px;
    --r-xl:  20px;
    --r-pill:50px;

    /* Shadow */
    --shadow-card: 0 4px 12px rgba(0,0,0,0.08);
    --shadow-hover: 0 12px 32px rgba(0,0,0,0.14);
    --shadow-btn:  0 4px 16px rgba(59,130,246,0.35);
  }

  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  html { scroll-behavior: smooth; }

  body {
    font-family: 'DM Sans', sans-serif;
    background: var(--bg);
    color: var(--text);
    overflow-x: hidden;
    font-size: var(--f-md);
    line-height: 24px;
  }

  /* ── Utility container ── */
  .container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 var(--s-3xl);
  }

  .mono { font-family: 'JetBrains Mono', monospace; }

  
  .kenya-stripe {
    display: flex;
    height: 4px;
    position: fixed;
    top: 0; left: 0; right: 0;
    z-index: 1000;
  }
  .kenya-stripe span { flex: 1; }
  .kenya-stripe .s1 { background: var(--ke-black); }
  .kenya-stripe .s2 { background: var(--ke-red); }
  .kenya-stripe .s3 { background: var(--ke-green); }

  
  .navbar {
    position: fixed;
    top: 4px; left: 0; right: 0;
    z-index: 500;
    height: 72px;
    background: rgba(255,255,255,0.96);
    backdrop-filter: blur(24px) saturate(1.8);
    -webkit-backdrop-filter: blur(24px) saturate(1.8);
    border-bottom: 1px solid rgba(0,0,0,0.07);
    display: flex; align-items: center;
    padding: 0 var(--s-3xl);
    gap: var(--s-3xl);
    box-shadow: 0 1px 0 rgba(0,0,0,0.04), 0 8px 32px rgba(0,0,0,0.06);
  }

  /* ── Brand: pill-style logo ── */
  .nav-brand {
    display: flex; align-items: center; gap: 10px;
    font-family: 'Poppins', sans-serif;
    font-size: 20px; font-weight: 800;
    color: var(--text); text-decoration: none;
    flex-shrink: 0;
    padding: 6px 14px 6px 6px;
    border-radius: 50px;
    border: 1.5px solid transparent;
    transition: all 0.25s cubic-bezier(.4,0,.2,1);
  }
  .nav-brand:hover {
    border-color: rgba(59,130,246,0.18);
    background: rgba(59,130,246,0.05);
  }

  .nav-brand-mark {
    width: 42px; height: 42px; border-radius: 14px;
    background:
      linear-gradient(180deg, rgba(255,255,255,0.75), rgba(255,255,255,0.08)),
      linear-gradient(135deg, var(--primary), var(--secondary));
    box-shadow: 0 10px 24px rgba(59,130,246,0.28);
    position: relative;
    flex-shrink: 0;
    transition: transform 0.25s, box-shadow 0.25s;
  }
  .nav-brand-mark::before,
  .nav-brand-mark::after {
    content: '';
    position: absolute;
    background: rgba(255,255,255,0.95);
    border-radius: 999px;
  }
  .nav-brand-mark::before {
    width: 22px; height: 6px;
    left: 10px; top: 12px;
    transform: rotate(-18deg);
  }
  .nav-brand-mark::after {
    width: 16px; height: 6px;
    left: 14px; top: 23px;
    transform: rotate(-18deg);
    opacity: 0.92;
  }
  .nav-brand:hover .nav-brand-mark {
    transform: translateY(-1px) scale(1.04);
    box-shadow: 0 14px 28px rgba(59,130,246,0.34);
  }

  .nav-brand span { color: var(--primary); }

  /* ── Nav links ── */
  .nav-links {
    display: flex; align-items: center;
    gap: 4px; flex: 1;
  }

  .nav-links a {
    font-size: 13.5px; font-weight: 500;
    color: var(--text-2); text-decoration: none;
    padding: 7px 14px; border-radius: 8px;
    transition: all 0.18s ease;
    position: relative;
  }
  .nav-links a:hover {
    color: var(--primary);
    background: rgba(59,130,246,0.07);
  }
  .nav-links a.active {
    color: var(--primary);
    background: rgba(59,130,246,0.09);
    font-weight: 600;
  }

  .nav-actions { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }

  /* ── Login button: outlined with sweep fill effect ── */
  .btn-nav-login {
    display: inline-flex; align-items: center; gap: 7px;
    padding: 8px 18px; border-radius: 8px;
    border: 1.5px solid #e2e8f0;
    background: #fff; color: #334155;
    font-size: 13.5px; font-weight: 600;
    cursor: pointer; text-decoration: none;
    font-family: 'DM Sans', sans-serif;
    transition: all 0.22s cubic-bezier(.4,0,.2,1);
    position: relative; overflow: hidden;
    z-index: 0;
  }
  .btn-nav-login::before {
    content: ''; position: absolute;
    inset: 0; z-index: -1;
    background: linear-gradient(135deg, #f0f7ff, #e8f0fe);
    transform: translateY(100%);
    transition: transform 0.22s cubic-bezier(.4,0,.2,1);
  }
  .btn-nav-login:hover {
    border-color: #93c5fd;
    color: var(--primary);
    box-shadow: 0 0 0 3px rgba(59,130,246,0.08);
  }
  .btn-nav-login:hover::before { transform: translateY(0); }
  .btn-nav-login:active { transform: scale(0.97); }

  /* ── Sign-up button: filled with shimmer effect ── */
  .btn-nav-signup {
    display: inline-flex; align-items: center; gap: 7px;
    padding: 9px 20px; border-radius: 8px;
    background: linear-gradient(135deg, #2563eb, #4f46e5);
    color: #fff;
    font-size: 13.5px; font-weight: 700;
    cursor: pointer; text-decoration: none;
    border: none;
    font-family: 'Poppins', sans-serif;
    transition: all 0.25s cubic-bezier(.4,0,.2,1);
    box-shadow: 0 4px 14px rgba(37,99,235,0.35), 0 1px 0 rgba(255,255,255,0.15) inset;
    position: relative; overflow: hidden;
    letter-spacing: 0.2px;
  }
  /* Shimmer sweep on hover */
  .btn-nav-signup::after {
    content: '';
    position: absolute; top: 0; left: -120%; width: 60%; height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.22), transparent);
    transform: skewX(-15deg);
    transition: left 0.55s ease;
  }
  .btn-nav-signup:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 22px rgba(37,99,235,0.48), 0 1px 0 rgba(255,255,255,0.15) inset;
  }
  .btn-nav-signup:hover::after { left: 160%; }
  .btn-nav-signup:active { transform: translateY(0) scale(0.97); box-shadow: 0 2px 8px rgba(37,99,235,0.3); }

  
  .hero {
    position: relative;
    min-height: 100vh;
    padding-top: 76px; /* navbar + stripe */
    overflow: hidden;
    display: flex; align-items: center;
  }

  /* Kenyan heritage image mosaic background */
  .hero-bg {
    position: absolute; inset: 0; z-index: 0;
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    grid-template-rows: repeat(3, 1fr);
    gap: 0;
    opacity: 0.22;
    filter: saturate(1.2);
  }

  .hero-bg-img {
    width: 100%; height: 100%;
    object-fit: cover;
    transition: opacity 0.6s;
  }

  /* Dark overlay gradient */
  .hero-overlay {
    position: absolute; inset: 0; z-index: 1;
    background: linear-gradient(
      105deg,
      rgba(15,23,42,0.97) 0%,
      rgba(15,23,42,0.88) 45%,
      rgba(15,23,42,0.55) 100%
    );
  }

  /* Bottom fade to bg color */
  .hero-fade {
    position: absolute; bottom: 0; left: 0; right: 0; height: 120px; z-index: 2;
    background: linear-gradient(to bottom, transparent, var(--bg));
  }

  .hero-content {
    position: relative; z-index: 3;
    width: 100%;
    max-width: 1200px;
    margin: 0 auto;
    padding: var(--s-3xl);
    display: grid;
    grid-template-columns: 1fr 460px;
    gap: var(--s-2xl);
    align-items: center;
  }

  .hero-eyebrow {
    display: inline-flex; align-items: center; gap: var(--s-xs);
    padding: 6px 14px; border-radius: var(--r-pill);
    background: rgba(59,130,246,0.15);
    border: 1px solid rgba(59,130,246,0.3);
    font-family: 'JetBrains Mono', monospace;
    font-size: 11px; font-weight: 600;
    color: #93c5fd; letter-spacing: 1px;
    text-transform: uppercase;
    margin-bottom: var(--s-md);
  }

  .hero-eyebrow .live-dot {
    width: 7px; height: 7px; border-radius: 50%;
    background: #22c55e;
    box-shadow: 0 0 8px #22c55e;
    animation: blink 1.8s ease-in-out infinite;
  }

  @keyframes blink { 0%,100%{opacity:1} 50%{opacity:.3} }

  .hero-h1 {
    font-family: 'Poppins', sans-serif;
    font-size: clamp(38px, 4.5vw, var(--f-h1));
    font-weight: 800; line-height: 1.1;
    color: #fff; margin-bottom: var(--s-sm);
    letter-spacing: -1px;
  }

  .hero-h1 .gradient-text {
    background: linear-gradient(135deg, #60a5fa, #a78bfa);
    -webkit-background-clip: text; -webkit-text-fill-color: transparent;
    background-clip: text;
  }

  .hero-sub {
    font-size: var(--f-lg); line-height: 28px;
    color: rgba(255,255,255,0.5);
    max-width: 480px; margin-bottom: var(--s-lg);
    font-weight: 300;
  }

  .hero-btns {
    display: flex; gap: var(--s-sm); align-items: center;
    flex-wrap: wrap; margin-bottom: var(--s-2xl);
  }

  .btn-hero {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 15px 28px; border-radius: var(--r-md);
    font-size: var(--f-btn); font-weight: 600;
    font-family: 'DM Sans', sans-serif;
    text-decoration: none; cursor: pointer; border: none;
    transition: all 0.22s;
  }

  .btn-hero-fill {
    background: var(--primary);
    color: #fff;
    box-shadow: 0 6px 24px rgba(59,130,246,0.45);
  }
  .btn-hero-fill:hover { background: var(--primary-dark); transform: translateY(-2px); box-shadow: 0 12px 32px rgba(59,130,246,0.5); }

  .btn-hero-ghost {
    background: rgba(255,255,255,0.08);
    border: 1.5px solid rgba(255,255,255,0.15);
    color: rgba(255,255,255,0.8);
  }
  .btn-hero-ghost:hover { background: rgba(255,255,255,0.14); color: #fff; }

  /* Stats row */
  .hero-stats {
    display: flex; gap: var(--s-lg); flex-wrap: wrap;
  }

  .hero-stat {
    border-left: 2px solid rgba(59,130,246,0.5);
    padding-left: var(--s-sm);
  }

  .hero-stat-num {
    font-family: 'JetBrains Mono', monospace;
    font-size: 28px; font-weight: 700; color: #fff;
    line-height: 1;
  }

  .hero-stat-label { font-size: 12px; color: rgba(255,255,255,0.4); margin-top: 4px; }

  /* ── Search widget card ── */
  .search-card {
    background: rgba(255,255,255,0.07);
    border: 1px solid rgba(255,255,255,0.12);
    border-radius: var(--r-xl);
    padding: var(--s-md);
    backdrop-filter: blur(24px);
    box-shadow: 0 24px 64px rgba(0,0,0,0.3);
  }

  .search-card-head {
    display: flex; align-items: center; justify-content: space-between;
    margin-bottom: var(--s-sm);
  }

  .search-card-title {
    font-family: 'Poppins', sans-serif;
    font-size: 16px; font-weight: 700; color: #fff;
  }

  .search-card-badge {
    font-family: 'JetBrains Mono', monospace;
    font-size: 10px; color: #22c55e; letter-spacing: 1px;
    background: rgba(34,197,94,0.12);
    border: 1px solid rgba(34,197,94,0.25);
    padding: 3px 8px; border-radius: var(--r-pill);
  }

  .sf-group { margin-bottom: var(--s-sm); }
  .sf-label {
    display: block; font-size: 10px; font-weight: 700;
    text-transform: uppercase; letter-spacing: 1px;
    color: rgba(255,255,255,0.35); margin-bottom: 7px;
    font-family: 'JetBrains Mono', monospace;
  }

  .sf-input, .sf-select {
    width: 100%; height: 48px;
    padding: 0 var(--s-sm);
    background: rgba(255,255,255,0.07);
    border: 1px solid rgba(255,255,255,0.12);
    border-radius: var(--r-sm);
    font-size: var(--f-sm);
    font-family: 'DM Sans', sans-serif;
    color: #e2e8f0; outline: none;
    transition: border-color 0.2s;
    appearance: none;
  }

  .sf-select:focus, .sf-input:focus { border-color: rgba(59,130,246,0.6); background: rgba(255,255,255,0.10); }
  .sf-select option { background: #1e293b; color: #e2e8f0; }

  .sf-btn {
    width: 100%; height: 52px;
    background: linear-gradient(135deg, var(--primary), var(--primary-dark));
    color: #fff; border: none; border-radius: var(--r-md);
    font-size: var(--f-btn); font-weight: 600;
    font-family: 'Poppins', sans-serif;
    cursor: pointer; margin-top: var(--s-xs);
    transition: all 0.2s;
    box-shadow: var(--shadow-btn);
    letter-spacing: 0.3px;
  }
  .sf-btn:hover { transform: translateY(-1px); box-shadow: 0 8px 28px rgba(59,130,246,0.5); }

  .quick-routes {
    display: flex; gap: 6px; flex-wrap: wrap; margin-top: var(--s-sm);
  }

  .qr-pill {
    padding: 4px 10px;
    border: 1px solid rgba(255,255,255,0.10);
    border-radius: var(--r-pill);
    font-size: 11px; font-family: 'JetBrains Mono', monospace;
    color: rgba(255,255,255,0.4); cursor: pointer;
    transition: all 0.2s;
  }
  .qr-pill:hover { border-color: rgba(59,130,246,0.4); color: #93c5fd; background: rgba(59,130,246,0.08); }

  
  .heritage-strip {
    background: var(--text);
    padding: var(--s-md) 0;
    overflow: hidden;
    position: relative;
  }

  .heritage-strip-label {
    text-align: center;
    font-family: 'JetBrains Mono', monospace;
    font-size: 10px; letter-spacing: 3px;
    color: rgba(255,255,255,0.3); text-transform: uppercase;
    margin-bottom: var(--s-sm);
  }

  .heritage-images-scroll {
    display: flex; gap: var(--s-sm);
    animation: scrollImg 40s linear infinite;
    width: max-content;
  }

  @keyframes scrollImg {
    from { transform: translateX(0); }
    to   { transform: translateX(-50%); }
  }

  .heritage-images-scroll:hover { animation-play-state: paused; }

  .heritage-img-item {
    width: 220px; height: 130px;
    border-radius: var(--r-sm);
    overflow: hidden; flex-shrink: 0;
    position: relative;
  }

  .heritage-img-item img {
    width: 100%; height: 100%;
    object-fit: cover;
    transition: transform 0.4s;
    filter: brightness(0.85) saturate(1.1);
  }

  .heritage-img-item:hover img { transform: scale(1.05); filter: brightness(1); }

  .heritage-img-caption {
    position: absolute; bottom: 0; left: 0; right: 0;
    background: linear-gradient(to top, rgba(0,0,0,0.7), transparent);
    padding: 8px 10px 6px;
    font-size: 10px; font-family: 'JetBrains Mono', monospace;
    color: rgba(255,255,255,0.7); letter-spacing: 0.5px;
  }

  
  .section {
    padding: var(--s-3xl) 0;
  }

  .section-kicker {
    font-family: 'JetBrains Mono', monospace;
    font-size: 11px; font-weight: 700;
    text-transform: uppercase; letter-spacing: 2.5px;
    color: var(--primary);
    margin-bottom: var(--s-xs);
    display: flex; align-items: center; gap: var(--s-xs);
  }

  .section-kicker::before {
    content: ''; display: inline-block;
    width: 20px; height: 2px; background: var(--primary);
  }

  .section-h2 {
    font-family: 'Poppins', sans-serif;
    font-size: var(--f-h2); font-weight: 700;
    line-height: 40px; color: var(--text);
    margin-bottom: var(--s-xs);
    letter-spacing: -0.5px;
  }

  .section-sub {
    font-size: var(--f-md); color: var(--text-2);
    line-height: 24px; margin-bottom: var(--s-2xl);
  }

  .section-head-row {
    display: flex; align-items: flex-end;
    justify-content: space-between; margin-bottom: var(--s-2xl);
    flex-wrap: wrap; gap: var(--s-sm);
  }

  
  .routes-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: var(--s-md);
  }

  .route-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--r-md);
    padding: var(--s-md);
    min-height: 140px;
    display: flex; flex-direction: column;
    justify-content: space-between;
    text-decoration: none; color: inherit;
    transition: all 0.25s;
    box-shadow: var(--shadow-card);
    position: relative; overflow: hidden;
  }

  .route-card::before {
    content: '';
    position: absolute; left: 0; top: 0; bottom: 0;
    width: 3px;
    background: linear-gradient(to bottom, var(--primary), var(--secondary));
    opacity: 0; transition: opacity 0.25s;
  }

  .route-card:hover {
    box-shadow: var(--shadow-hover);
    transform: translateY(-4px);
    border-color: rgba(59,130,246,0.3);
  }
  .route-card:hover::before { opacity: 1; }

  .route-card-header {
    display: flex; justify-content: space-between;
    align-items: flex-start;
  }

  .route-from-to {
    font-family: 'Poppins', sans-serif;
    font-size: 16px; font-weight: 700; color: var(--text);
    display: flex; align-items: center; gap: 8px;
  }

  .route-arrow-icon {
    width: 28px; height: 28px;
    background: rgba(59,130,246,0.08);
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 12px; color: var(--primary);
  }

  .route-price-tag {
    font-family: 'JetBrains Mono', monospace;
    font-size: 18px; font-weight: 700; color: var(--primary);
    line-height: 1;
  }

  .route-price-label { font-size: 10px; color: var(--text-2); margin-top: 2px; }

  .route-meta {
    display: flex; gap: var(--s-sm); flex-wrap: wrap;
    margin-top: var(--s-sm);
  }

  .route-tag {
    display: inline-flex; align-items: center; gap: 4px;
    font-size: 12px; color: var(--text-2);
    background: var(--bg);
    padding: 3px 8px; border-radius: var(--r-pill);
    border: 1px solid var(--border);
  }

  
  .why-section { background: var(--text); color: #fff; }

  .features-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: var(--s-lg);
  }

  .feature-card {
    padding: var(--s-lg);
    border: 1px solid rgba(255,255,255,0.07);
    border-radius: var(--r-lg);
    background: rgba(255,255,255,0.04);
    transition: all 0.25s;
  }

  .feature-card:hover {
    background: rgba(255,255,255,0.07);
    border-color: rgba(59,130,246,0.3);
    transform: translateY(-3px);
  }

  .feature-icon {
    width: 48px; height: 48px;
    border-radius: var(--r-sm);
    display: flex; align-items: center; justify-content: center;
    margin-bottom: var(--s-sm);
  }
  .feature-icon svg { width: 22px; height: 22px; }

  .feature-icon.blue   { background: rgba(59,130,246,0.15); color: #93c5fd; }
  .feature-icon.green  { background: rgba(34,197,94,0.15);  color: #86efac; }
  .feature-icon.purple { background: rgba(139,92,246,0.15); color: #c4b5fd; }
  .feature-icon.red    { background: rgba(239,68,68,0.15);  color: #fca5a5; }
  .feature-icon.amber  { background: rgba(245,158,11,0.15); color: #fcd34d; }
  .feature-icon.teal   { background: rgba(20,184,166,0.15); color: #5eead4; }

  .feature-kicker {
    display: inline-flex; align-items: center;
    font-size: 11px; letter-spacing: 1.4px;
    text-transform: uppercase;
    color: rgba(255,255,255,0.5);
    margin-bottom: 10px;
    font-family: 'JetBrains Mono', monospace;
  }

  .feature-title {
    font-family: 'Poppins', sans-serif;
    font-size: var(--f-lg); font-weight: 600; color: #fff;
    margin-bottom: var(--s-xs); line-height: 1.3;
  }

  .feature-desc { font-size: var(--f-sm); color: rgba(255,255,255,0.45); line-height: 22px; }

  .feature-meta {
    display: inline-flex; align-items: center;
    margin-top: 14px;
    padding: 5px 10px;
    border-radius: 999px;
    font-size: 11px;
    color: rgba(255,255,255,0.7);
    background: rgba(255,255,255,0.07);
    border: 1px solid rgba(255,255,255,0.08);
    font-family: 'JetBrains Mono', monospace;
  }

  .trust-strip {
    margin-top: var(--s-2xl);
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: var(--s-sm);
  }

  .trust-card {
    padding: 18px;
    border-radius: var(--r-md);
    background: rgba(255,255,255,0.04);
    border: 1px solid rgba(255,255,255,0.08);
  }

  .trust-card-num {
    font-family: 'JetBrains Mono', monospace;
    font-size: 22px;
    color: #fff;
    font-weight: 700;
    margin-bottom: 6px;
  }

  .trust-card-label {
    font-size: 12px;
    color: rgba(255,255,255,0.48);
    line-height: 18px;
  }

  
  .steps-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: var(--s-2xl);
    position: relative;
  }

  .steps-grid::before {
    content: '';
    position: absolute; top: 36px; left: 60px; right: 60px; height: 2px;
    background: linear-gradient(to right, var(--primary), var(--secondary));
    opacity: 0.2;
    pointer-events: none;
  }

  .step-card { text-align: center; }

  .step-kicker {
    font-family: 'JetBrains Mono', monospace;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 1.6px;
    color: var(--primary);
    margin-bottom: 8px;
  }

  .step-num-circle {
    width: 56px; height: 56px; border-radius: 50%;
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    color: #fff;
    font-family: 'JetBrains Mono', monospace;
    font-size: 20px; font-weight: 700;
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto var(--s-sm);
    box-shadow: 0 6px 20px rgba(59,130,246,0.35);
  }

  .step-icon { margin-bottom: var(--s-xs); display: flex; align-items: center; justify-content: center; }
  .step-icon svg { width: 28px; height: 28px; color: var(--primary); }

  .step-title {
    font-family: 'Poppins', sans-serif;
    font-size: var(--f-lg); font-weight: 600;
    color: var(--text); margin-bottom: var(--s-xs);
  }

  .step-desc { font-size: var(--f-sm); color: var(--text-2); line-height: 22px; }

  
  .cities-section { background: var(--bg); }

  .cities-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: var(--s-sm);
  }

  .city-card {
    position: relative; border-radius: var(--r-md);
    overflow: hidden; height: 200px;
    cursor: pointer; text-decoration: none;
    display: block;
  }

  .city-card.large { grid-column: span 2; height: 260px; }

  .city-card img {
    width: 100%; height: 100%;
    object-fit: cover;
    transition: transform 0.45s;
    filter: brightness(0.75);
  }

  .city-card:hover img { transform: scale(1.06); filter: brightness(0.9); }

  .city-card-overlay {
    position: absolute; inset: 0;
    background: linear-gradient(to top, rgba(0,0,0,0.75) 0%, transparent 60%);
    display: flex; flex-direction: column;
    justify-content: flex-end;
    padding: var(--s-sm);
  }

  .city-name {
    font-family: 'Poppins', sans-serif;
    font-size: 18px; font-weight: 700; color: #fff;
    line-height: 1;
  }

  .city-meta {
    font-family: 'JetBrains Mono', monospace;
    font-size: 11px; color: rgba(255,255,255,0.6);
    margin-top: 4px;
  }

  .city-badge {
    position: absolute; top: var(--s-xs); right: var(--s-xs);
    background: rgba(255,255,255,0.15);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(255,255,255,0.2);
    border-radius: var(--r-pill);
    padding: 3px 10px;
    font-size: 10px; font-family: 'JetBrains Mono', monospace;
    color: #fff; letter-spacing: 0.5px;
  }

  
  .testimonials-section { background: #F8FAFF; }

  .testimonials-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: var(--s-md);
  }

  .testimonial-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--r-md);
    padding: var(--s-md);
    box-shadow: var(--shadow-card);
    transition: all 0.25s;
  }

  .testimonial-card:hover {
    box-shadow: var(--shadow-hover);
    transform: translateY(-3px);
  }

  .stars { color: #FBBF24; font-size: 14px; margin-bottom: var(--s-sm); }

  .testimonial-text {
    font-size: var(--f-sm); line-height: 22px;
    color: var(--text-2); margin-bottom: var(--s-sm);
    font-style: italic;
  }

  .testimonial-author {
    display: flex; align-items: center; gap: var(--s-xs);
  }

  .author-avatar {
    width: 40px; height: 40px; border-radius: 50%;
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    display: flex; align-items: center; justify-content: center;
    font-family: 'Poppins', sans-serif;
    font-size: 15px; font-weight: 700; color: #fff;
    flex-shrink: 0;
  }

  .author-name {
    font-family: 'Poppins', sans-serif;
    font-size: var(--f-sm); font-weight: 600; color: var(--text);
  }

  .author-meta { font-size: 12px; color: var(--text-2); margin-top: 1px; }

  
  .app-section {
    padding: 0 0 var(--s-3xl);
  }

  .app-showcase {
    background: linear-gradient(135deg, #ffffff 0%, #eef4ff 100%);
    border: 1px solid #dbe7ff;
    border-radius: 28px;
    padding: var(--s-2xl);
    display: grid;
    grid-template-columns: 1.1fr 0.9fr;
    gap: var(--s-xl);
    box-shadow: 0 24px 64px rgba(15,23,42,0.08);
  }

  .app-copy-title {
    font-family: 'Poppins', sans-serif;
    font-size: 30px;
    line-height: 1.15;
    margin-bottom: 12px;
    color: var(--text);
  }

  .app-copy-sub {
    color: var(--text-2);
    max-width: 520px;
    margin-bottom: var(--s-lg);
  }

  .app-points {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
  }

  .app-point {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    padding: 16px;
  }

  .app-point-title {
    font-family: 'Poppins', sans-serif;
    font-size: 15px;
    font-weight: 600;
    margin-bottom: 6px;
    color: var(--text);
  }

  .app-point-copy {
    font-size: 13px;
    color: var(--text-2);
    line-height: 20px;
  }

  .phone-shell {
    justify-self: end;
    width: 100%;
    max-width: 360px;
    border-radius: 30px;
    padding: 14px;
    background: linear-gradient(160deg, #0f172a, #1e293b);
    box-shadow: 0 30px 60px rgba(15,23,42,0.24);
  }

  .phone-screen {
    border-radius: 24px;
    overflow: hidden;
    background: linear-gradient(180deg, #f8fbff, #eef4ff);
    min-height: 560px;
    padding: 18px;
  }

  .phone-topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 16px;
    font-size: 12px;
    color: #475569;
    font-family: 'JetBrains Mono', monospace;
  }

  .phone-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 18px;
    padding: 16px;
    margin-bottom: 14px;
    box-shadow: 0 10px 26px rgba(15,23,42,0.06);
  }

  .phone-badge {
    display: inline-flex;
    padding: 5px 10px;
    border-radius: 999px;
    background: #dbeafe;
    color: #1d4ed8;
    font-size: 11px;
    font-family: 'JetBrains Mono', monospace;
    margin-bottom: 12px;
  }

  .phone-route {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 12px;
  }

  .phone-route strong {
    display: block;
    font-family: 'Poppins', sans-serif;
    color: var(--text);
    font-size: 15px;
  }

  .phone-route span {
    font-size: 12px;
    color: var(--text-2);
  }

  .phone-seats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 8px;
    margin: 14px 0;
  }

  .phone-seat {
    height: 32px;
    border-radius: 10px;
    background: #e2e8f0;
  }

  .phone-seat.active { background: linear-gradient(135deg, #2563eb, #6366f1); }
  .phone-seat.blocked { background: #cbd5e1; }

  .phone-pay {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-top: 16px;
  }

  .phone-pay-btn {
    padding: 12px 16px;
    border-radius: 14px;
    background: linear-gradient(135deg, #16a34a, #22c55e);
    color: #fff;
    font-size: 13px;
    font-weight: 700;
    font-family: 'Poppins', sans-serif;
  }

  .promo-section { padding: 0 0 var(--s-3xl); }

  .promo-banner {
    background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 50%, #312e81 100%);
    border-radius: var(--r-xl);
    padding: var(--s-2xl) var(--s-3xl);
    min-height: 200px;
    display: flex; align-items: center; justify-content: space-between;
    position: relative; overflow: hidden;
    gap: var(--s-lg);
  }

  /* Kenya-flag stripe on promo */
  .promo-banner::before {
    content: '';
    position: absolute; left: 0; top: 0; bottom: 0; width: 5px;
    background: linear-gradient(to bottom, var(--ke-black) 33%, var(--ke-red) 33% 66%, var(--ke-green) 66%);
  }

  .promo-glow {
    position: absolute; right: -80px; top: -80px;
    width: 320px; height: 320px; border-radius: 50%;
    background: radial-gradient(circle, rgba(99,102,241,0.3) 0%, transparent 70%);
    pointer-events: none;
  }

  .promo-left { position: relative; z-index: 1; }

  .promo-kicker {
    font-family: 'JetBrains Mono', monospace;
    font-size: 11px; letter-spacing: 2px;
    color: #a5b4fc; text-transform: uppercase;
    margin-bottom: var(--s-xs);
  }

  .promo-title {
    font-family: 'Poppins', sans-serif;
    font-size: 28px; font-weight: 700; color: #fff;
    line-height: 36px; margin-bottom: var(--s-xs);
  }

  .promo-sub { font-size: var(--f-sm); color: rgba(255,255,255,0.5); }

  .promo-right {
    display: flex; align-items: center; gap: var(--s-sm);
    position: relative; z-index: 1; flex-shrink: 0;
  }

  .promo-code-box {
    background: rgba(255,255,255,0.08);
    border: 1px dashed rgba(255,255,255,0.25);
    border-radius: var(--r-sm);
    padding: var(--s-sm) var(--s-md);
    text-align: center;
  }

  .promo-code {
    font-family: 'JetBrains Mono', monospace;
    font-size: 22px; font-weight: 700; color: #fbbf24;
    letter-spacing: 4px;
  }

  .promo-code-label { font-size: 11px; color: rgba(255,255,255,0.4); margin-top: 4px; }

  .btn-promo {
    padding: 14px 28px; border-radius: var(--r-md);
    background: #fff; color: var(--text);
    font-family: 'Poppins', sans-serif;
    font-size: var(--f-btn); font-weight: 700;
    border: none; cursor: pointer; text-decoration: none;
    transition: all 0.2s; white-space: nowrap;
  }
  .btn-promo:hover { background: var(--primary); color: #fff; transform: translateY(-2px); }

  
  .newsletter-section { background: var(--bg); padding: var(--s-3xl) 0; }

  .newsletter-inner {
    max-width: 560px; margin: 0 auto; text-align: center;
  }

  .newsletter-title {
    font-family: 'Poppins', sans-serif;
    font-size: 28px; font-weight: 700; color: var(--text);
    margin-bottom: var(--s-xs);
  }

  .newsletter-sub { font-size: var(--f-sm); color: var(--text-2); margin-bottom: var(--s-lg); }

  .newsletter-form {
    display: flex; gap: var(--s-xs);
    background: var(--surface);
    border: 1.5px solid var(--border);
    border-radius: var(--r-md);
    padding: 6px 6px 6px var(--s-sm);
    box-shadow: var(--shadow-card);
  }

  .newsletter-input {
    flex: 1; border: none; outline: none;
    font-size: var(--f-sm); color: var(--text);
    font-family: 'DM Sans', sans-serif;
    background: transparent;
  }

  .newsletter-input::placeholder { color: var(--text-2); }

  .btn-newsletter {
    padding: 11px 20px; border-radius: var(--r-sm);
    background: var(--primary); color: #fff;
    font-size: var(--f-sm); font-weight: 600;
    font-family: 'Poppins', sans-serif;
    border: none; cursor: pointer;
    transition: background 0.2s;
  }

  .btn-newsletter:hover { background: var(--primary-dark); }

  .newsletter-note { font-size: 12px; color: var(--text-2); margin-top: var(--s-sm); }

  
  .site-footer {
    background: var(--text);
    color: rgba(255,255,255,0.6);
    padding: var(--s-2xl) 0 var(--s-md);
  }

  .footer-grid {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr 1fr;
    gap: var(--s-2xl);
    padding-bottom: var(--s-2xl);
    border-bottom: 1px solid rgba(255,255,255,0.07);
    margin-bottom: var(--s-md);
  }

  .footer-brand-name {
    font-family: 'Poppins', sans-serif;
    font-size: 22px; font-weight: 800; color: #fff;
    margin-bottom: var(--s-xs);
  }

  .footer-brand-name span { color: #60a5fa; }

  .footer-tagline { font-size: var(--f-sm); line-height: 22px; margin-bottom: var(--s-sm); }

  .footer-badges { display: flex; gap: var(--s-xs); flex-wrap: wrap; }

  .footer-badge {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 4px 10px; border-radius: var(--r-pill);
    background: rgba(255,255,255,0.07);
    border: 1px solid rgba(255,255,255,0.10);
    font-size: 11px; font-family: 'JetBrains Mono', monospace;
    color: rgba(255,255,255,0.5);
  }

  .footer-col-title {
    font-family: 'Poppins', sans-serif;
    font-size: var(--f-sm); font-weight: 700;
    color: #fff; margin-bottom: var(--s-sm);
    text-transform: uppercase; letter-spacing: 1px;
  }

  .footer-links { display: flex; flex-direction: column; gap: 10px; }

  .footer-links a {
    font-size: var(--f-sm); color: rgba(255,255,255,0.45);
    text-decoration: none; transition: color 0.2s;
  }

  .footer-links a:hover { color: #fff; }

  .footer-bottom {
    display: flex; align-items: center; justify-content: space-between;
    font-size: 12px; font-family: 'JetBrains Mono', monospace;
    flex-wrap: wrap; gap: var(--s-sm);
  }

  .kenya-flag-inline {
    display: inline-flex; gap: 3px; align-items: center;
  }

  .kf { width: 8px; height: 8px; border-radius: 1px; }
  .kf-k { background: #000; }
  .kf-r { background: #BB0000; }
  .kf-g { background: #006600; }

  /* Divider */
  .divider { height: 1px; background: var(--border); margin: var(--s-md) 0; }

  
  @media (max-width: 1024px) {
    .hero-content       { grid-template-columns: 1fr; }
    .search-card        { max-width: 500px; }
    .routes-grid        { grid-template-columns: 1fr 1fr; }
    .features-grid      { grid-template-columns: 1fr 1fr; }
    .steps-grid         { grid-template-columns: 1fr 1fr; gap: var(--s-lg); }
    .steps-grid::before { display: none; }
    .cities-grid        { grid-template-columns: 1fr 1fr; }
    .city-card.large    { grid-column: span 2; }
    .testimonials-grid  { grid-template-columns: 1fr; max-width: 480px; margin: 0 auto; }
    .footer-grid        { grid-template-columns: 1fr 1fr; }
    .promo-banner       { flex-direction: column; text-align: center; }
    .trust-strip        { grid-template-columns: 1fr 1fr; }
    .app-showcase       { grid-template-columns: 1fr; }
    .phone-shell        { justify-self: start; }
  }

  @media (max-width: 768px) {
    .container          { padding: 0 var(--s-sm); }
    .navbar             { padding: 0 var(--s-sm); }
    .hero-content       { padding: var(--s-md); }
    .routes-grid        { grid-template-columns: 1fr; }
    .features-grid      { grid-template-columns: 1fr; }
    .steps-grid         { grid-template-columns: 1fr; }
    .cities-grid        { grid-template-columns: 1fr; }
    .city-card.large    { grid-column: span 1; }
    .footer-grid        { grid-template-columns: 1fr; gap: var(--s-lg); }
    .nav-links          { display: none; }
    .trust-strip        { grid-template-columns: 1fr; }
    .app-points         { grid-template-columns: 1fr; }
  }

  
  .reveal {
    opacity: 0; transform: translateY(28px);
    transition: opacity 0.55s ease, transform 0.55s ease;
  }
  .reveal.visible { opacity: 1; transform: none; }
  .reveal-delay-1 { transition-delay: 0.1s; }
  .reveal-delay-2 { transition-delay: 0.2s; }
  .reveal-delay-3 { transition-delay: 0.3s; }
  .reveal-delay-4 { transition-delay: 0.4s; }
  </style>
</head>
<body>

<!-- Kenya flag stripe -->
<div class="kenya-stripe"><span class="s1"></span><span class="s2"></span><span class="s3"></span></div>

<!-- ═══════════════════════════════════════ NAVBAR ════ -->
<nav class="navbar">
  <a class="nav-brand" href="index.php">
    <div class="nav-brand-mark" aria-hidden="true"></div>
    SwiftRide
  </a>

  <div class="nav-links">
    <a href="#routes">Popular Routes</a>
    <a href="#features">Why Us</a>
    <a href="#how">How It Works</a>
    <a href="#cities">Destinations</a>
    <a href="about.php">About Us</a>
    <a href="my_bookings.php">My Bookings</a>
  </div>

  <div class="nav-actions">
    <?php if (isset($_SESSION['user_id'])): ?>
      <span style="font-size:13px;color:var(--text-2)">Hi, <?= htmlspecialchars($_SESSION['user_name']) ?></span>
      <a href="logout.php" class="btn-outline">Logout</a>
    <?php else: ?>
      <a href="login.php" class="btn-nav-login">Login</a>
      <a href="register.php" class="btn-nav-signup">Sign up free</a>
    <?php endif; ?>
  </div>
</nav>

<!-- ═══════════════════════════════════════ HERO ════ -->
<section class="hero">
  <!-- Kenyan Heritage Image Mosaic Background — 12 verified photos -->
  <div class="hero-bg">
    <img class="hero-bg-img" src="https://images.unsplash.com/photo-1516026672322-bc52d61a55d5?w=600&q=80" alt="Mount Kenya">
    <img class="hero-bg-img" src="https://images.unsplash.com/photo-1489392191049-fc10c97e64b6?w=600&q=80" alt="Maasai Mara">
    <img class="hero-bg-img" src="https://images.unsplash.com/photo-1547471080-7cc2caa01a7e?w=600&q=80" alt="Kenyan Highway">
    <img class="hero-bg-img" src="https://images.unsplash.com/photo-1614102073832-030967418971?w=600&q=80" alt="Mombasa Coast">
    <img class="hero-bg-img" src="https://images.unsplash.com/photo-1580060839134-75a5edca2e99?w=600&q=80" alt="Nairobi CBD">
    <img class="hero-bg-img" src="https://images.unsplash.com/photo-1474511320723-9a56873867b5?w=600&q=80" alt="Kenya Wildlife">
    <img class="hero-bg-img" src="https://images.unsplash.com/photo-1508739773434-c26b3d09e071?w=600&q=80" alt="Kenya Road">
    <img class="hero-bg-img" src="https://images.unsplash.com/photo-1501854140801-50d01698950b?w=600&q=80" alt="Kenyan Lake">
    <img class="hero-bg-img" src="https://images.unsplash.com/photo-1518509562904-e7ef99cdcae1?w=600&q=80" alt="Savannah Sunset">
    <img class="hero-bg-img" src="https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=600&q=80" alt="Rift Valley">
    <img class="hero-bg-img" src="https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=600&q=80" alt="Kenya Mountains">
    <img class="hero-bg-img" src="https://images.unsplash.com/photo-1559128010-7c1ad6e1b6a5?w=600&q=80" alt="Kenyan Coast">
  </div>

  <div class="hero-overlay"></div>
  <div class="hero-fade"></div>

  <div class="hero-content">
    <!-- Left: copy + stats -->
    <div>
      <div class="hero-eyebrow">
        <span class="live-dot"></span>
        Kenya's #1 Bus Booking Platform
      </div>

      <h1 class="hero-h1">
        Your Journey<br>
        Across <span class="gradient-text">Beautiful Kenya</span><br>
        Starts Here
      </h1>

      <p class="hero-sub">
        Book bus tickets from Nairobi to Mombasa, Kisumu, Embu and 40+ routes.
        Choose your seat, pay via M-Pesa. Instant e-ticket, zero queues.
      </p>

      <div class="hero-btns">
        <a href="search.php" class="btn-hero btn-hero-fill">Search buses now</a>
        <a href="register.php" class="btn-hero btn-hero-ghost">Create free account</a>
      </div>

      <div class="hero-stats">
        <div class="hero-stat">
          <div class="hero-stat-num mono">40+</div>
          <div class="hero-stat-label">Routes Covered</div>
        </div>
        <div class="hero-stat">
          <div class="hero-stat-num mono">500+</div>
          <div class="hero-stat-label">Daily Passengers</div>
        </div>
        <div class="hero-stat">
          <div class="hero-stat-num mono">100%</div>
          <div class="hero-stat-label">M-Pesa Secure</div>
        </div>
        <div class="hero-stat">
          <div class="hero-stat-num mono">47</div>
          <div class="hero-stat-label">Counties Served</div>
        </div>
      </div>
    </div>

    <!-- Right: search widget -->
    <div>
      <div class="search-card">
        <div class="search-card-head">
          <span class="search-card-title">Find Your Bus</span>
          <span class="search-card-badge">LIVE AVAILABILITY</span>
        </div>

        <form action="search.php" method="GET">
          <div class="sf-group">
            <label class="sf-label">From</label>
            <select class="sf-select" name="origin" required>
              <option value="">Select origin city...</option>
              <?php
              $o = mysqli_query($conn,"SELECT DISTINCT origin FROM routes ORDER BY origin");
              while($r = mysqli_fetch_assoc($o)): ?>
              <option value="<?= $r['origin'] ?>"><?= $r['origin'] ?></option>
              <?php endwhile; ?>
            </select>
          </div>

          <div class="sf-group">
            <label class="sf-label">To</label>
            <select class="sf-select" name="destination" required>
              <option value="">Select destination city...</option>
              <?php
              $d = mysqli_query($conn,"SELECT DISTINCT destination FROM routes ORDER BY destination");
              while($r = mysqli_fetch_assoc($d)): ?>
              <option value="<?= $r['destination'] ?>"><?= $r['destination'] ?></option>
              <?php endwhile; ?>
            </select>
          </div>

          <div class="sf-group">
            <label class="sf-label">Travel Date</label>
            <input class="sf-input" type="date" name="date"
              value="<?= date('Y-m-d') ?>"
              min="<?= date('Y-m-d') ?>" required>
          </div>

          <button type="submit" class="sf-btn">Search Available Buses →</button>
        </form>

        <div class="quick-routes">
          <span class="qr-pill">NBI → MSA</span>
          <span class="qr-pill">NBI → KSM</span>
          <span class="qr-pill">NBI → EMB</span>
          <span class="qr-pill">NBI → NKR</span>
          <span class="qr-pill">MSA → NBI</span>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ═══ KENYAN HERITAGE IMAGE SCROLLING STRIP ═══ -->
<div class="heritage-strip">
  <div class="heritage-strip-label">Kenya's Most Beautiful Destinations</div>
  <div style="overflow:hidden">
    <div class="heritage-images-scroll">
      <?php
      $heritage = [
        // Nairobi
        ['url'=>'https://images.unsplash.com/photo-1580060839134-75a5edca2e99?w=400&q=80','label'=>'Nairobi CBD'],
        ['url'=>'https://images.unsplash.com/photo-1477959858617-67f85cf4f1df?w=400&q=80','label'=>'Nairobi Skyline'],
        // Mombasa & Coast
        ['url'=>'https://images.unsplash.com/photo-1614102073832-030967418971?w=400&q=80','label'=>'Mombasa Harbour'],
        ['url'=>'https://images.unsplash.com/photo-1559128010-7c1ad6e1b6a5?w=400&q=80','label'=>'Diani Beach'],
        ['url'=>'https://images.unsplash.com/photo-1544551763-46a013bb70d5?w=400&q=80','label'=>'Kenya Coast'],
        // Mount Kenya & Highlands
        ['url'=>'https://images.unsplash.com/photo-1516026672322-bc52d61a55d5?w=400&q=80','label'=>'Mount Kenya'],
        ['url'=>'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=400&q=80','label'=>'Aberdare Ranges'],
        ['url'=>'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=400&q=80','label'=>'Rift Valley'],
        // Wildlife & Safaris
        ['url'=>'https://images.unsplash.com/photo-1489392191049-fc10c97e64b6?w=400&q=80','label'=>'Maasai Mara'],
        ['url'=>'https://images.unsplash.com/photo-1474511320723-9a56873867b5?w=400&q=80','label'=>'Elephant Amboseli'],
        ['url'=>'https://images.unsplash.com/photo-1518509562904-e7ef99cdcae1?w=400&q=80','label'=>'Safari Sunset'],
        ['url'=>'https://images.unsplash.com/photo-1547471080-7cc2caa01a7e?w=400&q=80','label'=>'Kenya Wildlife'],
        // Roads & Transport
        ['url'=>'https://images.unsplash.com/photo-1508739773434-c26b3d09e071?w=400&q=80','label'=>'Kenyan Highway'],
        ['url'=>'https://images.unsplash.com/photo-1449824913935-59a10b8d2000?w=400&q=80','label'=>'City Roads'],
        // Lakes & Water
        ['url'=>'https://images.unsplash.com/photo-1501854140801-50d01698950b?w=400&q=80','label'=>'Kisumu Lakeside'],
        ['url'=>'https://images.unsplash.com/photo-1432405972618-c60b0225b8f9?w=400&q=80','label'=>'Lake Nakuru'],
        // Landscapes
        ['url'=>'https://images.unsplash.com/photo-1448375240586-882707db888b?w=400&q=80','label'=>'Kenya Plains'],
        ['url'=>'https://images.unsplash.com/photo-1426604966848-d7adac402bff?w=400&q=80','label'=>'Green Hills'],
        ['url'=>'https://images.unsplash.com/photo-1531366936337-7c912a4589a7?w=400&q=80','label'=>'Kenyan Landscape'],
        ['url'=>'https://images.unsplash.com/photo-1504893524553-b855bce32c67?w=400&q=80','label'=>'River Valley'],
        // Culture & People
        ['url'=>'https://images.unsplash.com/photo-1547981609-4b6bfe67ca0b?w=400&q=80','label'=>'Maasai Culture'],
        ['url'=>'https://images.unsplash.com/photo-1523805009345-7448845a9e53?w=400&q=80','label'=>'Lamu Old Town'],
        // Kisumu & West
        ['url'=>'https://images.unsplash.com/photo-1502086223501-7ea6ecd79368?w=400&q=80','label'=>'Kisumu Sunset'],
        // Eldoret
        ['url'=>'https://images.unsplash.com/photo-1519817914152-22d216bb9170?w=400&q=80','label'=>'Eldoret Town'],
        // Embu & Mt Kenya region
        ['url'=>'https://images.unsplash.com/photo-1534430480872-3498386e7856?w=400&q=80','label'=>'Embu County'],
// Duplicate for seamless scroll
        ['url'=>'https://images.unsplash.com/photo-1580060839134-75a5edca2e99?w=400&q=80','label'=>'Nairobi CBD'],
        ['url'=>'https://images.unsplash.com/photo-1614102073832-030967418971?w=400&q=80','label'=>'Mombasa Harbour'],
        ['url'=>'https://images.unsplash.com/photo-1516026672322-bc52d61a55d5?w=400&q=80','label'=>'Mount Kenya'],
        ['url'=>'https://images.unsplash.com/photo-1489392191049-fc10c97e64b6?w=400&q=80','label'=>'Maasai Mara'],
        ['url'=>'https://images.unsplash.com/photo-1474511320723-9a56873867b5?w=400&q=80','label'=>'Elephant Amboseli'],
        ['url'=>'https://images.unsplash.com/photo-1501854140801-50d01698950b?w=400&q=80','label'=>'Kisumu Lakeside'],
        ['url'=>'https://images.unsplash.com/photo-1508739773434-c26b3d09e071?w=400&q=80','label'=>'Kenyan Highway'],
        ['url'=>'https://images.unsplash.com/photo-1518509562904-e7ef99cdcae1?w=400&q=80','label'=>'Safari Sunset'],
        ['url'=>'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=400&q=80','label'=>'Rift Valley'],
        ['url'=>'https://images.unsplash.com/photo-1559128010-7c1ad6e1b6a5?w=400&q=80','label'=>'Diani Beach'],
        ['url'=>'https://images.unsplash.com/photo-1547471080-7cc2caa01a7e?w=400&q=80','label'=>'Kenya Wildlife'],
        ['url'=>'https://images.unsplash.com/photo-1432405972618-c60b0225b8f9?w=400&q=80','label'=>'Lake Nakuru'],
        ['url'=>'https://images.unsplash.com/photo-1547981609-4b6bfe67ca0b?w=400&q=80','label'=>'Maasai Culture'],
        ['url'=>'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=400&q=80','label'=>'Aberdare Ranges'],
        ['url'=>'https://images.unsplash.com/photo-1477959858617-67f85cf4f1df?w=400&q=80','label'=>'Nairobi Skyline'],
        ['url'=>'https://images.unsplash.com/photo-1448375240586-882707db888b?w=400&q=80','label'=>'Kenya Plains'],
        ['url'=>'https://images.unsplash.com/photo-1531366936337-7c912a4589a7?w=400&q=80','label'=>'Kenyan Landscape'],
        ['url'=>'https://images.unsplash.com/photo-1504893524553-b855bce32c67?w=400&q=80','label'=>'River Valley'],
        ['url'=>'https://images.unsplash.com/photo-1523805009345-7448845a9e53?w=400&q=80','label'=>'Lamu Old Town'],
        ['url'=>'https://images.unsplash.com/photo-1426604966848-d7adac402bff?w=400&q=80','label'=>'Green Hills'],
        ['url'=>'https://images.unsplash.com/photo-1544551763-46a013bb70d5?w=400&q=80','label'=>'Kenya Coast'],
        ['url'=>'https://images.unsplash.com/photo-1449824913935-59a10b8d2000?w=400&q=80','label'=>'City Roads'],
        ['url'=>'https://images.unsplash.com/photo-1502086223501-7ea6ecd79368?w=400&q=80','label'=>'Kisumu Sunset'],
        ['url'=>'https://images.unsplash.com/photo-1519817914152-22d216bb9170?w=400&q=80','label'=>'Eldoret Town'],
        ['url'=>'https://images.unsplash.com/photo-1534430480872-3498386e7856?w=400&q=80','label'=>'Embu County'],
      ];
      foreach($heritage as $h): ?>
      <div class="heritage-img-item">
        <img src="<?= $h['url'] ?>" alt="<?= $h['label'] ?>" loading="lazy">
        <div class="heritage-img-caption"><?= $h['label'] ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- ═══ POPULAR ROUTES ═══ -->
<section id="routes" style="background:linear-gradient(135deg,#0a0f1e 0%,#0d1b2a 50%,#0f172a 100%);padding:var(--s-3xl) 0;position:relative;overflow:hidden;">
  <!-- Background decoration -->
  <div style="position:absolute;inset:0;background-image:radial-gradient(rgba(255,255,255,0.025) 1px,transparent 1px);background-size:32px 32px;pointer-events:none;"></div>
  <div style="position:absolute;top:-200px;right:-100px;width:500px;height:500px;background:radial-gradient(circle,rgba(59,130,246,0.08) 0%,transparent 70%);pointer-events:none;border-radius:50%;"></div>
  <div style="position:absolute;bottom:-100px;left:-50px;width:400px;height:400px;background:radial-gradient(circle,rgba(99,102,241,0.06) 0%,transparent 70%);pointer-events:none;border-radius:50%;"></div>

  <div class="container" style="position:relative;z-index:1;">
    <div class="section-head-row reveal">
      <div>
        <div class="section-kicker" style="color:#60a5fa;">Top Routes</div>
        <h2 class="section-h2" style="color:#fff;">Popular Destinations</h2>
        <p class="section-sub" style="color:rgba(255,255,255,0.45);">Most booked routes across Kenya — updated daily</p>
      </div>
      <a href="search.php" style="display:inline-flex;align-items:center;gap:8px;padding:11px 22px;border-radius:var(--r-sm);border:1.5px solid rgba(59,130,246,0.4);color:#93c5fd;text-decoration:none;font-size:14px;font-weight:600;transition:all 0.22s;background:rgba(59,130,246,0.08);" onmouseover="this.style.background='rgba(59,130,246,0.18)';this.style.borderColor='rgba(59,130,246,0.7)';" onmouseout="this.style.background='rgba(59,130,246,0.08)';this.style.borderColor='rgba(59,130,246,0.4)';">
        View all routes
      </a>
    </div>

    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;">
      <?php
      $routes = mysqli_query($conn,"SELECT r.*,b.bus_name,b.bus_type FROM routes r JOIN buses b ON r.bus_id=b.id LIMIT 6");
      $ri = 0;
      $route_imgs = [
        'Nairobi'    => 'https://images.unsplash.com/photo-1580060839134-75a5edca2e99?w=400&q=80',
        'Mombasa'    => 'https://images.unsplash.com/photo-1614102073832-030967418971?w=400&q=80',
        'Kisumu'     => 'https://images.unsplash.com/photo-1501854140801-50d01698950b?w=400&q=80',
        'Nakuru'     => 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=400&q=80',
        'Embu'       => 'https://images.unsplash.com/photo-1516026672322-bc52d61a55d5?w=400&q=80',
        'Eldoret'    => 'https://images.unsplash.com/photo-1508739773434-c26b3d09e071?w=400&q=80',
        'default'    => 'https://images.unsplash.com/photo-1547471080-7cc2caa01a7e?w=400&q=80',
      ];
      $bus_icons = ['Standard'=>'Standard','Executive'=>'Executive','VIP'=>'VIP','Luxury'=>'Luxury','Express'=>'Express'];
      while($route = mysqli_fetch_assoc($routes)):
        $dep = date('H:i',strtotime($route['departure_time']));
        $arr = date('H:i',strtotime($route['arrival_time']));
        $dep_h = (int)date('H',strtotime($route['departure_time']));
        $arr_h = (int)date('H',strtotime($route['arrival_time']));
        $dur = ($arr_h >= $dep_h) ? ($arr_h - $dep_h).'h' : (24 - $dep_h + $arr_h).'h';
        $img = $route_imgs[$route['origin']] ?? $route_imgs[$route['destination']] ?? $route_imgs['default'];
        $ri++;
      ?>
      <a href="search.php?origin=<?=urlencode($route['origin'])?>&destination=<?=urlencode($route['destination'])?>&date=<?=date('Y-m-d')?>"
         class="reveal reveal-delay-<?= min($ri,4) ?>"
         style="display:block;border-radius:16px;overflow:hidden;border:1px solid rgba(255,255,255,0.08);text-decoration:none;background:rgba(255,255,255,0.04);transition:all 0.28s cubic-bezier(.4,0,.2,1);position:relative;"
         onmouseover="this.style.transform='translateY(-6px)';this.style.borderColor='rgba(59,130,246,0.35)';this.style.background='rgba(59,130,246,0.08)';this.style.boxShadow='0 20px 48px rgba(0,0,0,0.5),0 0 0 1px rgba(59,130,246,0.2)'"
         onmouseout="this.style.transform='';this.style.borderColor='rgba(255,255,255,0.08)';this.style.background='rgba(255,255,255,0.04)';this.style.boxShadow=''">
        <!-- Image strip -->
        <div style="height:120px;overflow:hidden;position:relative;">
          <img src="<?=$img?>" alt="<?=$route['origin']?>" loading="lazy"
               style="width:100%;height:100%;object-fit:cover;filter:brightness(0.6) saturate(1.2);transition:transform 0.5s;">
          <div style="position:absolute;inset:0;background:linear-gradient(to bottom,transparent 40%,rgba(8,13,20,0.9) 100%);"></div>
          <!-- Bus type badge -->
          <div style="position:absolute;top:10px;right:10px;background:rgba(0,0,0,0.5);backdrop-filter:blur(8px);border:1px solid rgba(255,255,255,0.15);border-radius:20px;padding:3px 10px;font-size:10px;font-weight:700;color:#fff;letter-spacing:1px;"><?=$route['bus_type']?></div>
        </div>
        <!-- Card body -->
        <div style="padding:18px 20px 20px;">
          <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
            <div style="font-family:'Poppins',sans-serif;font-size:15px;font-weight:700;color:#fff;display:flex;align-items:center;gap:8px;">
              <?=$route['origin']?>
              <div style="width:28px;height:2px;background:linear-gradient(to right,#3b82f6,#6366f1);border-radius:1px;position:relative;">
                <div style="position:absolute;right:-4px;top:-3px;width:8px;height:8px;border-radius:50%;background:#6366f1;"></div>
              </div>
              <?=$route['destination']?>
            </div>
          </div>
          <div style="display:flex;align-items:center;justify-content:space-between;">
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
              <span style="display:inline-flex;align-items:center;gap:5px;font-size:11px;color:rgba(255,255,255,0.5);background:rgba(255,255,255,0.07);padding:4px 9px;border-radius:20px;border:1px solid rgba(255,255,255,0.08);">
                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                <?=$dep?> — <?=$arr?>
              </span>
              <span style="display:inline-flex;align-items:center;gap:5px;font-size:11px;color:rgba(255,255,255,0.5);background:rgba(255,255,255,0.07);padding:4px 9px;border-radius:20px;border:1px solid rgba(255,255,255,0.08);">
                <?=$dur?> · Direct
              </span>
            </div>
            <div style="text-align:right;flex-shrink:0;">
              <div style="font-family:'JetBrains Mono',monospace;font-size:18px;font-weight:800;color:#60a5fa;line-height:1;">KES <?=number_format($route['price'])?></div>
              <div style="font-size:10px;color:rgba(255,255,255,0.35);margin-top:2px;">per person</div>
            </div>
          </div>
        </div>
      </a>
      <?php endwhile; ?>
    </div>
  </div>
</section>

<!-- ═══ WHY CHOOSE US ═══ -->
<section class="section why-section" id="features">
  <div class="container">
    <div style="text-align:center;margin-bottom:var(--s-2xl)" class="reveal">
      <div class="section-kicker" style="justify-content:center">Why SwiftRide</div>
      <h2 class="section-h2" style="color:#fff">Designed for Every Kenyan Traveller</h2>
      <p class="section-sub" style="color:rgba(255,255,255,0.45);max-width:560px;margin:0 auto var(--s-2xl)">
        From Nairobi to the coast, from the highlands to the lake — we make your journey seamless.
      </p>
    </div>

      <div class="features-grid">
        <div class="feature-card reveal reveal-delay-1">
          <div class="feature-kicker">Payments</div>
          <div class="feature-title">Fast M-Pesa checkout</div>
          <div class="feature-desc">Complete bookings in seconds with a familiar mobile-money flow and faster payment confirmation for last-minute travel.</div>
          <div class="feature-meta">Less friction at checkout</div>
        </div>
        <div class="feature-card reveal reveal-delay-2">
          <div class="feature-kicker">Seats</div>
          <div class="feature-title">Modern seat selection</div>
          <div class="feature-desc">See available, reserved and premium seats clearly before you pay, just like the best airline and coach booking flows.</div>
          <div class="feature-meta">Window, aisle and front-row choice</div>
        </div>
        <div class="feature-card reveal reveal-delay-3">
          <div class="feature-kicker">Tickets</div>
          <div class="feature-title">Digital boarding experience</div>
          <div class="feature-desc">Instant e-tickets, booking history and confirmation details help travellers board faster without printing paperwork.</div>
          <div class="feature-meta">Always available on your account</div>
        </div>
        <div class="feature-card reveal reveal-delay-1">
          <div class="feature-kicker">Inventory</div>
          <div class="feature-title">Live availability updates</div>
          <div class="feature-desc">Seats update in real time so customers can trust what they see during search, checkout and payment.</div>
          <div class="feature-meta">Reduces double booking risk</div>
        </div>
        <div class="feature-card reveal reveal-delay-2">
          <div class="feature-kicker">Trust</div>
          <div class="feature-title">Operator quality standards</div>
          <div class="feature-desc">Highlight licensed buses, route reliability and transparent policies to compete with stronger transport marketplaces.</div>
          <div class="feature-meta">Safety and reliability first</div>
        </div>
        <div class="feature-card reveal reveal-delay-3">
          <div class="feature-kicker">Growth</div>
          <div class="feature-title">Promos, loyalty and repeat trips</div>
          <div class="feature-desc">Promotional codes, student offers and future loyalty rewards create reasons for travellers to come back again.</div>
          <div class="feature-meta">Built for retention</div>
        </div>
      </div>
    <div class="trust-strip reveal">
      <div class="trust-card">
        <div class="trust-card-num">4.8/5</div>
        <div class="trust-card-label">Average rider satisfaction target with better seat visibility and cleaner checkout UX.</div>
      </div>
      <div class="trust-card">
        <div class="trust-card-num">24/7</div>
        <div class="trust-card-label">Support-ready booking experience with self-service confirmations and recovery messaging.</div>
      </div>
      <div class="trust-card">
        <div class="trust-card-num">2 min</div>
        <div class="trust-card-label">Target booking time from search to payment for mobile-first customers.</div>
      </div>
      <div class="trust-card">
        <div class="trust-card-num">Mobile-first</div>
        <div class="trust-card-label">A cleaner interface that feels closer to current booking products on phones and tablets.</div>
      </div>
    </div>
  </div>
</section>

<!-- ═══ HOW IT WORKS ═══ -->
<section class="section" id="how" style="background:var(--surface)">
  <div class="container">
    <div style="text-align:center;margin-bottom:var(--s-2xl)" class="reveal">
      <div class="section-kicker" style="justify-content:center">Process</div>
      <h2 class="section-h2">Book in 4 Simple Steps</h2>
      <p class="section-sub" style="max-width:480px;margin:0 auto">
        From search to boarding in under 3 minutes.
      </p>
    </div>

    <div class="steps-grid">
      <div class="step-card reveal reveal-delay-1">
        <div class="step-kicker">Discover</div>
        <div class="step-num-circle">1</div>
        <div class="step-title">Compare routes clearly</div>
        <p class="step-desc">Search by route, date and time with cleaner results that help passengers compare operators faster.</p>
      </div>
      <div class="step-card reveal reveal-delay-2">
        <div class="step-kicker">Select</div>
        <div class="step-num-circle">2</div>
        <div class="step-title">Reserve the best seat</div>
        <p class="step-desc">Pick exact seats with a layout that makes premium, blocked and available spaces instantly obvious.</p>
      </div>
      <div class="step-card reveal reveal-delay-3">
        <div class="step-kicker">Pay</div>
        <div class="step-num-circle">3</div>
        <div class="step-title">Checkout with confidence</div>
        <p class="step-desc">Confirm via M-Pesa and move straight into a guided payment state with fewer drop-offs.</p>
      </div>
      <div class="step-card reveal reveal-delay-4">
        <div class="step-kicker">Manage</div>
        <div class="step-num-circle">4</div>
        <div class="step-title">Track and rebook trips</div>
        <p class="step-desc">Access confirmations, booking history and repeat-trip convenience from one customer account.</p>
      </div>
    </div>
  </div>
</section>

<!-- ═══ KENYAN CITIES / DESTINATIONS ═══ -->
<section class="section cities-section" id="cities">
  <div class="container">
    <div class="section-head-row reveal">
      <div>
        <div class="section-kicker">Destinations</div>
        <h2 class="section-h2">Explore Kenya's Finest Cities</h2>
        <p class="section-sub">Bus connections to every corner of the country</p>
      </div>
    </div>

    <div class="cities-grid">
      <a href="search.php?destination=Nairobi&date=<?=date('Y-m-d')?>" class="city-card large reveal">
        <img src="https://images.unsplash.com/photo-1580060839134-75a5edca2e99?w=800&q=85" alt="Nairobi" loading="lazy">
        <div class="city-card-overlay">
          <div class="city-name">Nairobi</div>
          <div class="city-meta">CAPITAL CITY · THE GREEN CITY IN THE SUN</div>
        </div>
        <div class="city-badge">MOST POPULAR</div>
      </a>

      <a href="search.php?destination=Mombasa&date=<?=date('Y-m-d')?>" class="city-card reveal reveal-delay-1">
        <img src="https://images.unsplash.com/photo-1614102073832-030967418971?w=600&q=85" alt="Mombasa" loading="lazy">
        <div class="city-card-overlay">
          <div class="city-name">Mombasa</div>
          <div class="city-meta">COAST · KES 1,200</div>
        </div>
      </a>

      <a href="search.php?destination=Kisumu&date=<?=date('Y-m-d')?>" class="city-card reveal reveal-delay-2">
        <img src="https://images.unsplash.com/photo-1501854140801-50d01698950b?w=600&q=85" alt="Kisumu — Lake Victoria" loading="lazy">
        <div class="city-card-overlay">
          <div class="city-name">Kisumu</div>
          <div class="city-meta">LAKE VICTORIA · KES 900</div>
        </div>
      </a>

      <a href="search.php?destination=Nakuru&date=<?=date('Y-m-d')?>" class="city-card reveal reveal-delay-1">
        <img src="https://images.unsplash.com/photo-1432405972618-c60b0225b8f9?w=600&q=85" alt="Nakuru" loading="lazy">
        <div class="city-card-overlay">
          <div class="city-name">Nakuru</div>
          <div class="city-meta">RIFT VALLEY · KES 500</div>
        </div>
      </a>

      <a href="search.php?destination=Embu&date=<?=date('Y-m-d')?>" class="city-card reveal reveal-delay-2">
        <img src="https://images.unsplash.com/photo-1516026672322-bc52d61a55d5?w=600&q=85" alt="Embu — Mt Kenya" loading="lazy">
        <div class="city-card-overlay">
          <div class="city-name">Embu</div>
          <div class="city-meta">MT KENYA REGION · KES 400</div>
        </div>
      </a>

      <a href="search.php?destination=Eldoret&date=<?=date('Y-m-d')?>" class="city-card reveal reveal-delay-3">
        <img src="https://images.unsplash.com/photo-1508739773434-c26b3d09e071?w=600&q=85" alt="Eldoret" loading="lazy">
        <div class="city-card-overlay">
          <div class="city-name">Eldoret</div>
          <div class="city-meta">NORTH RIFT · KES 700</div>
        </div>
      </a>
    </div>
  </div>
</section>

<!-- ═══ TESTIMONIALS ═══ -->
<section class="section testimonials-section">
  <div class="container">
    <div style="text-align:center;margin-bottom:var(--s-2xl)" class="reveal">
      <div class="section-kicker" style="justify-content:center">Testimonials</div>
      <h2 class="section-h2">What Kenyans Are Saying</h2>
    </div>

    <div class="testimonials-grid">
      <?php
      $testimonials = [
        ['name'=>'Amina Wanjiku','city'=>'Nairobi','init'=>'AW','color'=>'#3b82f6',
         'text'=>'Nilibuy tiketi ya Nairobi–Mombasa in 2 minutes! M-Pesa ilifanya iwe rahisi sana. Sitarudi tena kwa stendi.',
         'stars'=>5],
        ['name'=>'Brian Otieno','city'=>'Kisumu','init'=>'BO','color'=>'#10b981',
         'text'=>'The seat selection feature is brilliant. I always get window seat 5 on my Kisumu–Nairobi trips. Highly recommended!',
         'stars'=>5],
        ['name'=>'Grace Mwangi','city'=>'Embu','init'=>'GM','color'=>'#f59e0b',
         'text'=>'My University of Embu commute is now so easy. Book in the morning, show e-ticket at the stage. Simple and fast.',
         'stars'=>5],
      ];
      foreach($testimonials as $i => $t): ?>
      <div class="testimonial-card reveal reveal-delay-<?= $i+1 ?>">
        <div class="stars"><?= str_repeat('&#9733;', (int)$t['stars']) ?></div>
        <p class="testimonial-text">"<?= $t['text'] ?>"</p>
        <div class="testimonial-author">
          <div class="author-avatar" style="background:linear-gradient(135deg,<?=$t['color']?>,#6366f1)"><?= $t['init'] ?></div>
          <div>
            <div class="author-name"><?= $t['name'] ?></div>
            <div class="author-meta"><?= htmlspecialchars($t['city']) ?>, Kenya</div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ═══ MOBILE APP / COMPETITIVE FEATURES ═══ -->
<section class="app-section">
  <div class="container">
    <div class="app-showcase reveal">
      <div>
        <div class="section-kicker">Competitive Edge</div>
        <h2 class="app-copy-title">Features modern riders expect from a serious booking platform</h2>
        <p class="app-copy-sub">
          To compete with stronger reservation products, SwiftRide should feel less like a school project and more like a travel product: clearer seat maps, saved passenger details, trip reminders, easier rebooking and a stronger mobile-first experience.
        </p>

        <div class="app-points">
          <div class="app-point">
            <div class="app-point-title">Saved travellers & faster rebooking</div>
            <div class="app-point-copy">Let returning customers repeat past bookings in a few taps instead of entering the same details again.</div>
          </div>
          <div class="app-point">
            <div class="app-point-title">Boarding reminders</div>
            <div class="app-point-copy">Pre-trip SMS or email reminders reduce missed departures and improve customer confidence.</div>
          </div>
          <div class="app-point">
            <div class="app-point-title">Operator comparison</div>
            <div class="app-point-copy">Surface departure punctuality, amenities and bus class so passengers can choose more confidently.</div>
          </div>
          <div class="app-point">
            <div class="app-point-title">Refunds and self-service changes</div>
            <div class="app-point-copy">Flexible rescheduling and cancellation flows are now table stakes for travel booking systems.</div>
          </div>
        </div>
      </div>

      <div class="phone-shell">
        <div class="phone-screen">
          <div class="phone-topbar">
            <span>SwiftRide App</span>
            <span>Live trip</span>
          </div>

          <div class="phone-card">
            <div class="phone-badge">Upcoming Journey</div>
            <div class="phone-route">
              <div>
                <strong>Nairobi → Mombasa</strong>
                <span>Executive coach · 08:00 departure</span>
              </div>
              <strong style="font-family:'JetBrains Mono',monospace;color:#2563eb;">KES 1,200</strong>
            </div>
            <div style="font-size:13px;color:#64748b;line-height:20px;">Boarding pass ready, payment confirmed, notifications enabled.</div>
          </div>

          <div class="phone-card">
            <div style="font-family:'Poppins',sans-serif;font-weight:600;color:#0f172a;margin-bottom:8px;">Select your seat</div>
            <div style="font-size:13px;color:#64748b;">Cleaner visual seat map with premium and available states.</div>
            <div class="phone-seats">
              <div class="phone-seat blocked"></div>
              <div class="phone-seat"></div>
              <div class="phone-seat active"></div>
              <div class="phone-seat"></div>
              <div class="phone-seat"></div>
              <div class="phone-seat active"></div>
              <div class="phone-seat"></div>
              <div class="phone-seat blocked"></div>
              <div class="phone-seat"></div>
              <div class="phone-seat"></div>
              <div class="phone-seat active"></div>
              <div class="phone-seat"></div>
            </div>
            <div class="phone-pay">
              <div>
                <div style="font-size:12px;color:#64748b;">Selected seat</div>
                <div style="font-family:'JetBrains Mono',monospace;font-size:18px;color:#0f172a;">A3</div>
              </div>
              <div class="phone-pay-btn">Continue to pay</div>
            </div>
          </div>

          <div class="phone-card" style="margin-bottom:0;">
            <div style="font-family:'Poppins',sans-serif;font-weight:600;color:#0f172a;margin-bottom:8px;">Smart extras</div>
            <div style="display:grid;gap:8px;font-size:13px;color:#475569;">
              <div>• Save passenger details for next trip</div>
              <div>• Apply promo or student discount</div>
              <div>• Receive boarding reminders automatically</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ═══ PROMO BANNER ═══ -->
<section class="promo-section">
  <div class="container">
    <div class="promo-banner reveal">
      <div class="promo-glow"></div>
      <div class="promo-left">
        <div class="promo-kicker mono">Limited Time Offer</div>
        <div class="promo-title">First Booking?<br>Get 20% Off Your Ticket</div>
        <div class="promo-sub">Valid for new accounts only · Expires end of month</div>
      </div>
      <div class="promo-right">
        <div class="promo-code-box">
          <div class="promo-code mono">JAMBO20</div>
          <div class="promo-code-label">Use at checkout</div>
        </div>
        <a href="register.php" class="btn-promo">Claim Offer →</a>
      </div>
    </div>
  </div>
</section>

<!-- ═══ NEWSLETTER ═══ -->
<section class="newsletter-section">
  <div class="container">
    <div class="newsletter-inner reveal">
      <div class="section-kicker" style="justify-content:center;margin-bottom:var(--s-sm)">Newsletter</div>
      <div class="newsletter-title">Get Route Alerts & Travel Deals</div>
      <p class="newsletter-sub">Join 5,000+ Kenyan travellers. No spam — only the best deals on your favourite routes.</p>
      <form class="newsletter-form" onsubmit="event.preventDefault(); this.innerHTML='<span style=\'padding:12px;color:#10b981;font-weight:600\'>Subscribed! Thank you.</span>'">
        <input class="newsletter-input" type="email" placeholder="Enter your email address" required>
        <button type="submit" class="btn-newsletter">Subscribe</button>
      </form>
      <p class="newsletter-note">We respect your privacy. Unsubscribe anytime.</p>
    </div>
  </div>
</section>

<!-- ═══ FOOTER ═══ -->
<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <!-- Brand -->
      <div>
        <div class="footer-brand-name">SwiftRide</div>
        <p class="footer-tagline">
          Kenya's premier online bus booking platform. Connecting travellers across all 47 counties since 2024.
        </p>
        <div class="footer-badges">
          <span class="footer-badge">Proudly Kenyan</span>
          <span class="footer-badge mono">NTSA Certified</span>
          <span class="footer-badge">M-Pesa Ready</span>
        </div>
      </div>

      <!-- Quick Links -->
      <div>
        <div class="footer-col-title">Quick Links</div>
        <div class="footer-links">
          <a href="search.php">Search Buses</a>
          <a href="about.php">About Us</a>
          <a href="register.php">Create Account</a>
          <a href="login.php">Sign In</a>
          <a href="my_bookings.php">My Bookings</a>

        </div>
      </div>

      <!-- Top Routes -->
      <div>
        <div class="footer-col-title">Popular Routes</div>
        <div class="footer-links">
          <a href="search.php?origin=Nairobi&destination=Mombasa&date=<?=date('Y-m-d')?>">Nairobi → Mombasa</a>
          <a href="search.php?origin=Nairobi&destination=Kisumu&date=<?=date('Y-m-d')?>">Nairobi → Kisumu</a>
          <a href="search.php?origin=Nairobi&destination=Nakuru&date=<?=date('Y-m-d')?>">Nairobi → Nakuru</a>
          <a href="search.php?origin=Nairobi&destination=Embu&date=<?=date('Y-m-d')?>">Nairobi → Embu</a>
          <a href="search.php?origin=Mombasa&destination=Nairobi&date=<?=date('Y-m-d')?>">Mombasa → Nairobi</a>
        </div>
      </div>

      <!-- Support -->
      <div>
        <div class="footer-col-title">Support</div>
        <div class="footer-links">
          <a href="#">Help Centre</a>
          <a href="#">Contact Us</a>
          <a href="#">Terms & Conditions</a>
          <a href="#">Privacy Policy</a>
          <a href="#">Refund Policy</a>
        </div>
        <div style="margin-top:var(--s-sm);font-size:13px;color:rgba(255,255,255,0.35)">
          <div class="mono" style="font-size:11px">Tel: +254 700 123 456</div>
          <div class="mono" style="font-size:11px;margin-top:4px">Email: hello@SwiftRide.co.ke</div>
        </div>
      </div>
    </div>

    <div class="footer-bottom">
      <div>
        © 2026 SwiftRide &mdash; by TechCentric Group, University of Embu
        &nbsp;
        <span class="kenya-flag-inline">
          <span class="kf kf-k"></span>
          <span class="kf kf-r"></span>
          <span class="kf kf-g"></span>
        </span>
        
      </div>
      <div class="mono" style="font-size:11px;color:rgba(255,255,255,0.2)">
        v1.0 &nbsp;·&nbsp; PHP + MySQL + XAMPP &nbsp;·&nbsp; M-Pesa Integrated
      </div>
    </div>
  </div>
</footer>

<!-- ═══ SCROLL REVEAL SCRIPT ═══ -->
<script>
(function() {
  const els = document.querySelectorAll('.reveal');
  const io  = new IntersectionObserver((entries) => {
    entries.forEach(e => {
      if (e.isIntersecting) { e.target.classList.add('visible'); io.unobserve(e.target); }
    });
  }, { threshold: 0.12 });
  els.forEach(el => io.observe(el));
})();
</script>

</body>
</html>
