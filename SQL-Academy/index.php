<?php
session_start();

// Capture session messages into variables to display later
$error_messages = isset($_SESSION['errors']) && is_array($_SESSION['errors']) ? $_SESSION['errors'] : [];
$success_message = isset($_SESSION['success']) ? $_SESSION['success'] : '';

// Clear messages after capturing
unset($_SESSION['errors'], $_SESSION['success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Web SQL Learning System</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;600;800;900&family=Rajdhani:wght@300;400;500;600&display=swap" rel="stylesheet">
  <style>
    /* ─── Reset & Root ─── */
    *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

    :root {
      --bg-deep:     #0a0f1e;
      --bg-navy:     #0f172a;
      --bg-mid:      #111827;
      --cyan:        #22d3ee;
      --cyan-dim:    #0e7490;
      --purple:      #a78bfa;
      --purple-dim:  #6d28d9;
      --glass-bg:    rgba(255,255,255,0.04);
      --glass-border:rgba(255,255,255,0.09);
      --text-bright: #f0f9ff;
      --text-mid:    #94a3b8;
      --text-dim:    #475569;
    }

    html, body {
      height: 100%;
      overflow: hidden;
      font-family: 'Rajdhani', sans-serif;
      background: var(--bg-deep);
      color: var(--text-bright);
    }

    /* ─── Animated Canvas Background ─── */
    #bg-canvas {
      position: fixed;
      inset: 0;
      z-index: 0;
      pointer-events: none;
    }

    /* ─── Grid Overlay ─── */
    .grid-overlay {
      position: fixed;
      inset: 0;
      z-index: 1;
      pointer-events: none;
      background-image:
        linear-gradient(rgba(34,211,238,0.03) 1px, transparent 1px),
        linear-gradient(90deg, rgba(34,211,238,0.03) 1px, transparent 1px);
      background-size: 60px 60px;
      mask-image: radial-gradient(ellipse 80% 80% at 50% 50%, black 40%, transparent 100%);
    }

    /* ─── Gradient Orbs ─── */
    .orb {
      position: fixed;
      border-radius: 50%;
      filter: blur(90px);
      z-index: 1;
      pointer-events: none;
      animation: orb-drift 12s ease-in-out infinite alternate;
    }
    .orb-1 {
      width: 500px; height: 500px;
      background: radial-gradient(circle, rgba(34,211,238,0.09) 0%, transparent 70%);
      top: -100px; left: -100px;
      animation-delay: 0s;
    }
    .orb-2 {
      width: 600px; height: 600px;
      background: radial-gradient(circle, rgba(167,139,250,0.08) 0%, transparent 70%);
      bottom: -150px; right: -150px;
      animation-delay: -5s;
    }
    .orb-3 {
      width: 300px; height: 300px;
      background: radial-gradient(circle, rgba(34,211,238,0.05) 0%, transparent 70%);
      top: 50%; right: 20%;
      animation-delay: -3s;
    }
    @keyframes orb-drift {
      0%   { transform: translate(0, 0) scale(1); }
      100% { transform: translate(30px, 40px) scale(1.08); }
    }

    /* ─── Main Layout ─── */
    .page-wrapper {
      position: relative;
      z-index: 10;
      height: 100vh;
      display: grid;
      grid-template-columns: 1fr 1px 1fr;
      align-items: center;
      padding: 0 4vw;
      gap: 0;
      opacity: 0;
      animation: page-fade-in 1.2s ease forwards 0.3s;
    }
    @keyframes page-fade-in {
      from { opacity: 0; transform: translateY(16px); }
      to   { opacity: 1; transform: translateY(0); }
    }

    /* ─── Divider ─── */
    .divider {
      width: 1px;
      height: 55vh;
      background: linear-gradient(
        to bottom,
        transparent 0%,
        rgba(34,211,238,0.25) 30%,
        rgba(167,139,250,0.25) 70%,
        transparent 100%
      );
      justify-self: center;
      position: relative;
    }
    .divider::after {
      content: '';
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      width: 8px; height: 8px;
      background: var(--cyan);
      border-radius: 50%;
      box-shadow: 0 0 12px var(--cyan), 0 0 24px rgba(34,211,238,0.4);
      animation: pulse-dot 2.4s ease-in-out infinite;
    }
    @keyframes pulse-dot {
      0%, 100% { opacity: 1; transform: translate(-50%,-50%) scale(1); }
      50%       { opacity: 0.5; transform: translate(-50%,-50%) scale(0.6); }
    }

    /* ─── LEFT PANEL ─── */
    .left-panel {
      padding: 0 3vw 0 1vw;
      display: flex;
      flex-direction: column;
      justify-content: center;
      gap: 20px;
    }

    .system-tag {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      font-family: 'Orbitron', monospace;
      font-size: 0.65rem;
      letter-spacing: 0.25em;
      text-transform: uppercase;
      color: var(--cyan);
      opacity: 0;
      animation: slide-up 0.8s ease forwards 0.6s;
    }
    .system-tag::before {
      content: '';
      width: 24px; height: 1px;
      background: var(--cyan);
      box-shadow: 0 0 6px var(--cyan);
    }
    .tag-badge {
      background: rgba(34,211,238,0.08);
      border: 1px solid rgba(34,211,238,0.2);
      padding: 3px 10px;
      border-radius: 20px;
      font-size: 0.6rem;
    }

    .hero-title {
      font-family: 'Orbitron', monospace;
      font-weight: 900;
      font-size: clamp(1.9rem, 3.2vw, 3.4rem);
      line-height: 1.1;
      letter-spacing: -0.01em;
      opacity: 0;
      animation: slide-up 0.9s ease forwards 0.75s;
    }
    .hero-title .word-web   { color: var(--text-bright); }
    .hero-title .word-sql   {
      background: linear-gradient(135deg, var(--cyan) 0%, var(--purple) 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      position: relative;
      display: inline-block;
    }
    .hero-title .word-sql::after {
      content: '';
      position: absolute;
      bottom: -3px; left: 0; right: 0;
      height: 2px;
      background: linear-gradient(90deg, var(--cyan), var(--purple));
      border-radius: 2px;
      box-shadow: 0 0 8px rgba(34,211,238,0.5);
    }
    .hero-title .word-learn { color: var(--text-bright); display: block; }
    .hero-title .word-sys   { color: var(--text-mid); font-weight: 400; font-size: 0.65em; letter-spacing: 0.12em; display: block; margin-top: 4px; }

    .hero-subtitle {
      font-size: clamp(0.95rem, 1.2vw, 1.1rem);
      font-weight: 400;
      color: var(--text-mid);
      line-height: 1.6;
      letter-spacing: 0.04em;
      max-width: 420px;
      opacity: 0;
      animation: slide-up 0.9s ease forwards 0.9s;
    }
    .hero-subtitle .hl-cyan   { color: var(--cyan); font-weight: 600; }
    .hero-subtitle .hl-purple { color: var(--purple); font-weight: 600; }

    .stat-row {
      display: flex;
      gap: 28px;
      margin-top: 4px;
      opacity: 0;
      animation: slide-up 0.9s ease forwards 1.05s;
    }
    .stat-item {
      display: flex;
      flex-direction: column;
      gap: 2px;
    }
    .stat-num {
      font-family: 'Orbitron', monospace;
      font-size: 1.2rem;
      font-weight: 700;
      color: var(--cyan);
    }
    .stat-label {
      font-size: 0.7rem;
      color: var(--text-dim);
      letter-spacing: 0.1em;
      text-transform: uppercase;
    }
    .stat-divider {
      width: 1px;
      height: 36px;
      background: var(--glass-border);
      align-self: center;
    }

    @keyframes slide-up {
      from { opacity: 0; transform: translateY(20px); }
      to   { opacity: 1; transform: translateY(0); }
    }

    /* ─── RIGHT PANEL ─── */
    .right-panel {
      padding: 0 1vw 0 3vw;
      display: flex;
      align-items: center;
      justify-content: center;
      opacity: 0;
      animation: slide-right 1s ease forwards 0.8s;
    }
    @keyframes slide-right {
      from { opacity: 0; transform: translateX(30px); }
      to   { opacity: 1; transform: translateX(0); }
    }

    /* ─── Glass Card ─── */
    .glass-card {
      position: relative;
      width: min(360px, 40vw);
      padding: 36px 32px 40px;
      background: var(--glass-bg);
      border: 1px solid var(--glass-border);
      border-radius: 20px;
      backdrop-filter: blur(20px);
      -webkit-backdrop-filter: blur(20px);
      overflow: hidden;
    }
    .glass-card::before {
      content: '';
      position: absolute;
      inset: 0;
      border-radius: 20px;
      padding: 1px;
      background: linear-gradient(135deg, rgba(34,211,238,0.2), rgba(167,139,250,0.1), transparent 60%);
      -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
      -webkit-mask-composite: xor;
      mask-composite: exclude;
      pointer-events: none;
    }

    /* Animated corner accents */
    .card-corner {
      position: absolute;
      width: 16px; height: 16px;
      pointer-events: none;
    }
    .card-corner::before, .card-corner::after {
      content: '';
      position: absolute;
      background: var(--cyan);
      box-shadow: 0 0 6px rgba(34,211,238,0.6);
    }
    .card-corner::before { width: 2px; height: 100%; }
    .card-corner::after  { width: 100%; height: 2px; }
    .card-corner.tl { top: 10px; left: 10px; }
    .card-corner.tr { top: 10px; right: 10px; transform: scaleX(-1); }
    .card-corner.bl { bottom: 10px; left: 10px; transform: scaleY(-1); }
    .card-corner.br { bottom: 10px; right: 10px; transform: scale(-1); }

    .card-header {
      display: flex;
      align-items: center;
      gap: 10px;
      margin-bottom: 6px;
    }
    .card-icon {
      width: 36px; height: 36px;
      background: linear-gradient(135deg, rgba(34,211,238,0.15), rgba(167,139,250,0.1));
      border: 1px solid rgba(34,211,238,0.2);
      border-radius: 10px;
      display: flex; align-items: center; justify-content: center;
      font-size: 1rem;
    }
    .card-label {
      font-family: 'Orbitron', monospace;
      font-size: 0.65rem;
      letter-spacing: 0.18em;
      color: var(--text-dim);
      text-transform: uppercase;
    }
    .card-title {
      font-family: 'Orbitron', monospace;
      font-size: 1.0rem;
      font-weight: 600;
      color: var(--text-bright);
      margin-bottom: 28px;
      letter-spacing: 0.04em;
    }

    /* ─── Button Layout (stacked, full width) ─── */
    .btn-container {
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    /* Base Button */
    .btn {
      position: relative;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      font-family: 'Orbitron', monospace;
      font-size: 0.7rem;
      font-weight: 600;
      letter-spacing: 0.12em;
      text-transform: uppercase;
      text-decoration: none;
      border: none;
      border-radius: 10px;
      cursor: pointer;
      transition: transform 0.2s ease, box-shadow 0.3s ease;
      overflow: hidden;
      padding: 14px 20px;
      white-space: nowrap;
      width: 100%;
    }
    .btn::after {
      content: '';
      position: absolute;
      inset: 0;
      border-radius: 10px;
      opacity: 0;
      transition: opacity 0.3s ease;
    }
    .btn:hover { transform: translateY(-2px); }
    .btn:hover::after { opacity: 1; }
    .btn:active { transform: translateY(0px); }

    /* Login Button */
    .btn-login {
      background: linear-gradient(135deg, #0891b2 0%, #0e7490 50%, #155e75 100%);
      color: #ecfeff;
      box-shadow:
        0 4px 16px rgba(34,211,238,0.15),
        inset 0 1px 0 rgba(255,255,255,0.1);
    }
    .btn-login::after {
      background: linear-gradient(135deg, rgba(34,211,238,0.15), transparent);
    }
    .btn-login:hover {
      box-shadow:
        0 6px 28px rgba(34,211,238,0.3),
        0 0 0 1px rgba(34,211,238,0.35),
        inset 0 1px 0 rgba(255,255,255,0.15);
    }

    /* Register Button */
    .btn-register {
      background: linear-gradient(135deg, #4c1d95 0%, #5b21b6 60%, #6d28d9 100%);
      color: #ede9fe;
      box-shadow:
        0 4px 16px rgba(167,139,250,0.12),
        inset 0 1px 0 rgba(255,255,255,0.08);
    }
    .btn-register::after {
      background: linear-gradient(135deg, rgba(167,139,250,0.15), transparent);
    }
    .btn-register:hover {
      box-shadow:
        0 6px 24px rgba(167,139,250,0.28),
        0 0 0 1px rgba(167,139,250,0.35),
        inset 0 1px 0 rgba(255,255,255,0.1);
    }

    .btn-icon { font-size: 0.85rem; opacity: 0.85; }

    /* ─── Modal Overlay ─── */
    .modal-overlay {
      position: fixed;
      inset: 0;
      z-index: 100;
      background: rgba(10, 15, 30, 0.75);
      backdrop-filter: blur(8px);
      -webkit-backdrop-filter: blur(8px);
      display: flex;
      align-items: center;
      justify-content: center;
      opacity: 0;
      pointer-events: none;
      transition: opacity 0.3s ease;
    }
    .modal-overlay.active {
      opacity: 1;
      pointer-events: all;
    }

    /* Modal Box */
    .modal-box {
      position: relative;
      width: min(420px, 92vw);
      background: linear-gradient(145deg, rgba(15,23,42,0.95), rgba(10,15,30,0.98));
      border: 1px solid var(--glass-border);
      border-radius: 20px;
      padding: 44px 36px 36px;
      overflow: hidden;
      transform: translateY(24px) scale(0.97);
      transition: transform 0.35s cubic-bezier(0.34,1.56,0.64,1), opacity 0.3s ease;
      opacity: 0;
    }
    .modal-overlay.active .modal-box {
      transform: translateY(0) scale(1);
      opacity: 1;
    }

    /* Gradient top border */
    .modal-box::before {
      content: '';
      position: absolute;
      top: 0; left: 0; right: 0;
      height: 2px;
      background: linear-gradient(90deg, var(--cyan), var(--purple), var(--cyan));
      background-size: 200% 100%;
      animation: shimmer-line 3s linear infinite;
    }
    @keyframes shimmer-line {
      0%   { background-position: 0% 0%; }
      100% { background-position: 200% 0%; }
    }

    /* Inner glow */
    .modal-box::after {
      content: '';
      position: absolute;
      top: -60px; left: 50%;
      transform: translateX(-50%);
      width: 200px; height: 120px;
      background: radial-gradient(ellipse, rgba(34,211,238,0.07) 0%, transparent 70%);
      pointer-events: none;
    }

    /* Close button */
    .modal-close {
      position: absolute;
      top: 18px; right: 20px;
      width: 28px; height: 28px;
      background: rgba(255,255,255,0.06);
      border: 1px solid rgba(255,255,255,0.12);
      border-radius: 6px;
      cursor: pointer;
      display: flex; align-items: center; justify-content: center;
      color: #64748b;
      font-size: 0.75rem;
      font-weight: 700;
      font-family: 'Rajdhani', sans-serif;
      z-index: 10;
      transition: background 0.2s, color 0.2s, border-color 0.2s, box-shadow 0.2s;
    }
    .modal-close:hover {
      background: rgba(239,68,68,0.12);
      border-color: rgba(239,68,68,0.35);
      color: #f87171;
      box-shadow: 0 0 8px rgba(239,68,68,0.12);
    }

    .modal-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-family: 'Orbitron', monospace;
      font-size: 0.58rem;
      letter-spacing: 0.22em;
      text-transform: uppercase;
      color: var(--cyan);
      margin-bottom: 10px;
    }
    .modal-badge-dot {
      width: 5px; height: 5px;
      background: var(--cyan);
      border-radius: 50%;
      box-shadow: 0 0 6px var(--cyan);
      animation: pulse-dot 2s infinite;
    }
    .modal-title {
      font-family: 'Orbitron', monospace;
      font-size: 1.45rem;
      font-weight: 800;
      color: var(--text-bright);
      margin-bottom: 4px;
      letter-spacing: 0.02em;
    }
    .modal-sub {
      font-size: 0.85rem;
      color: #64748b;
      letter-spacing: 0.04em;
      margin-bottom: 28px;
    }

    /* Form fields */
    .form-group {
      margin-bottom: 16px;
      position: relative;
    }
    .form-label {
      display: block;
      font-family: 'Orbitron', monospace;
      font-size: 0.6rem;
      letter-spacing: 0.18em;
      text-transform: uppercase;
      color: #94a3b8;
      margin-bottom: 7px;
    }
    .form-input {
      width: 100%;
      background: rgba(255,255,255,0.04);
      border: 1px solid var(--glass-border);
      border-radius: 10px;
      padding: 12px 14px;
      font-family: 'Rajdhani', sans-serif;
      font-size: 0.95rem;
      color: var(--text-bright);
      letter-spacing: 0.03em;
      outline: none;
      transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
    }
    .form-input::placeholder { color: var(--text-dim); }
    .form-input:focus {
      border-color: rgba(34,211,238,0.4);
      background: rgba(34,211,238,0.04);
      box-shadow: 0 0 0 3px rgba(34,211,238,0.07), 0 0 12px rgba(34,211,238,0.08);
    }

    /* Password toggle */
    .input-wrap {
      position: relative;
    }
    .input-toggle {
      position: absolute;
      right: 12px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      cursor: pointer;
      color: var(--text-dim);
      font-size: 0.9rem;
      padding: 4px;
      transition: color 0.2s;
    }
    .input-toggle:hover { color: var(--cyan); }

    /* Submit button */
    .btn-submit {
      width: 100%;
      margin-top: 8px;
      padding: 14px;
      font-family: 'Orbitron', monospace;
      font-size: 0.72rem;
      font-weight: 700;
      letter-spacing: 0.14em;
      text-transform: uppercase;
      border: none;
      border-radius: 10px;
      cursor: pointer;
      position: relative;
      overflow: hidden;
      transition: transform 0.2s ease, box-shadow 0.3s ease;
    }
    .btn-submit:hover { transform: translateY(-2px); }
    .btn-submit:active { transform: translateY(0); }

    .btn-submit-login {
      background: linear-gradient(135deg, #0891b2, #0e7490);
      color: #ecfeff;
      box-shadow: 0 4px 20px rgba(34,211,238,0.18);
    }
    .btn-submit-login:hover {
      box-shadow: 0 6px 28px rgba(34,211,238,0.32), 0 0 0 1px rgba(34,211,238,0.3);
    }
    .btn-submit-register {
      background: linear-gradient(135deg, #5b21b6, #6d28d9);
      color: #ede9fe;
      box-shadow: 0 4px 20px rgba(167,139,250,0.15);
    }
    .btn-submit-register:hover {
      box-shadow: 0 6px 28px rgba(167,139,250,0.28), 0 0 0 1px rgba(167,139,250,0.3);
    }

    .modal-footer-link {
      text-align: center;
      margin-top: 18px;
      font-size: 0.82rem;
      color: #64748b;
    }
    .modal-footer-link a, .modal-footer-link span {
      color: var(--cyan);
      cursor: pointer;
      text-decoration: none;
      font-weight: 600;
      transition: color 0.2s;
    }
    .modal-footer-link a:hover, .modal-footer-link span:hover {
      color: var(--purple);
    }

    .modal-divider {
      display: flex;
      align-items: center;
      gap: 10px;
      margin: 20px 0;
    }
    .modal-divider-line {
      flex: 1; height: 1px;
      background: var(--glass-border);
    }
    .modal-divider-text {
      font-size: 0.7rem;
      color: var(--text-dim);
      letter-spacing: 0.1em;
    }

    /* Register name row */
    .form-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 12px;
    }
    @media (max-width: 420px) {
      .form-row { grid-template-columns: 1fr; }
      .modal-box { padding: 32px 22px 28px; }
    }

    /* ─── Responsive ─── */
    @media (max-width: 860px) {
      html, body { overflow: auto; }
      .page-wrapper {
        grid-template-columns: 1fr;
        grid-template-rows: auto auto auto;
        height: auto;
        min-height: 100vh;
        padding: 80px 6vw 60px;
        gap: 40px;
        align-items: start;
      }
      .divider {
        width: 80px; height: 1px;
        background: linear-gradient(90deg, transparent, rgba(34,211,238,0.25), transparent);
        justify-self: center;
      }
      .divider::after { top: 50%; left: 50%; }
      .right-panel {
        padding: 0;
        animation-name: slide-up;
      }
      .glass-card { width: 100%; max-width: 400px; }
      .left-panel { padding: 0; text-align: center; }
      .hero-subtitle { max-width: 100%; }
      .stat-row { justify-content: center; }
    }

    @media (max-width: 480px) {
      .hero-title { font-size: 1.6rem; }
      .glass-card { padding: 28px 22px 32px; }
    }
  </style>
</head>
<body>

<!-- Display session messages (auto-dismiss after 1 second) -->
<?php if (!empty($error_messages) || !empty($success_message)): ?>
<div id="session-message" style="position:fixed; top:20px; left:50%; transform:translateX(-50%); z-index:200; text-align:center;">
  <?php if (!empty($error_messages)): ?>
    <div style="background:#ff4d4d; color:white; padding:15px 25px; border-radius:8px; box-shadow:0 0 20px rgba(255,0,0,0.3);">
      <?php foreach ($error_messages as $error): ?>
        <p style="margin:5px 0;"><?php echo htmlspecialchars($error); ?></p>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <?php if (!empty($success_message)): ?>
    <div style="background:#4CAF50; color:white; padding:15px 25px; border-radius:8px; box-shadow:0 0 20px rgba(0,255,0,0.3);">
      <p><?php echo htmlspecialchars($success_message); ?></p>
    </div>
  <?php endif; ?>
</div>
<script>
  // Auto‑remove the message after 1 second
  setTimeout(function() {
    var msgDiv = document.getElementById('session-message');
    if (msgDiv) msgDiv.style.display = 'none';
  }, 1000);
</script>
<?php endif; ?>

<!-- Canvas & orbs -->
<canvas id="bg-canvas"></canvas>
<div class="grid-overlay"></div>
<div class="orb orb-1"></div>
<div class="orb orb-2"></div>
<div class="orb orb-3"></div>

<!-- ══════════════════════════════════════
     LOGIN MODAL
══════════════════════════════════════ -->
<div class="modal-overlay" id="modal-login">
  <div class="modal-box">
    <button class="modal-close" onclick="closeModal('modal-login')">✕</button>
    <div class="modal-badge">
      <div class="modal-badge-dot"></div>
      Access Portal
    </div>
    <div class="modal-title">Welcome Back</div>
    <div class="modal-sub">Sign in to continue your SQL journey</div>

    <form action="auth/login.php" method="POST">
      <div class="form-group">
        <label class="form-label">Username or Email</label>
        <input type="text" name="username_email" class="form-input" placeholder="Enter your username or email" autocomplete="username" required />
      </div>

      <div class="form-group">
        <label class="form-label">Password</label>
        <div class="input-wrap">
          <input type="password" name="password" id="login-pass" class="form-input" placeholder="Enter your password" autocomplete="current-password" required style="padding-right:42px;" />
          <button type="button" class="input-toggle" onclick="togglePass('login-pass', this)">👁</button>
        </div>
      </div>

      <button type="submit" class="btn-submit btn-submit-login">
        ⬡ &nbsp; Sign In
      </button>
    </form>

    <div class="modal-footer-link">
      Don't have an account?
      <span onclick="switchModal('modal-login','modal-register')">Create one</span>
    </div>
  </div>
</div>

<!-- ══════════════════════════════════════
     REGISTER MODAL
══════════════════════════════════════ -->
<div class="modal-overlay" id="modal-register">
  <div class="modal-box">
    <button class="modal-close" onclick="closeModal('modal-register')">✕</button>
    <div class="modal-badge" style="color:var(--purple);">
      <div class="modal-badge-dot" style="background:var(--purple);box-shadow:0 0 6px var(--purple);"></div>
      New Account
    </div>
    <div class="modal-title">Create Account</div>
    <div class="modal-sub">Join and start mastering SQL today</div>

    <form action="auth/register.php" method="POST">
      <div class="form-group">
        <label class="form-label">Full Name</label>
        <input type="text" name="full_name" class="form-input" placeholder="Your full name" required />
      </div>

      <div class="form-group">
        <label class="form-label">Username</label>
        <input type="text" name="username" class="form-input" placeholder="Choose a username" autocomplete="username" required />
      </div>

      <div class="form-group">
        <label class="form-label">Email Address</label>
        <input type="email" name="email" class="form-input" placeholder="you@example.com" autocomplete="email" required />
      </div>

      <div class="form-group">
        <label class="form-label">Password</label>
        <div class="input-wrap">
          <input type="password" name="password" id="reg-pass" class="form-input" placeholder="Create a strong password" autocomplete="new-password" required style="padding-right:42px;" />
          <button type="button" class="input-toggle" onclick="togglePass('reg-pass', this)">👁</button>
        </div>
      </div>

      <button type="submit" class="btn-submit btn-submit-register">
        ✦ &nbsp; Create Account
      </button>
    </form>

    <div class="modal-footer-link">
      Already have an account?
      <span onclick="switchModal('modal-register','modal-login')">Sign in</span>
    </div>
  </div>
</div>

<!-- ─── Main Content ─── -->
<div class="page-wrapper">

  <!-- LEFT -->
  <div class="left-panel">
    <div class="system-tag">
      <span class="tag-badge">EDU SYSTEM</span>
      Initialized
    </div>

    <h1 class="hero-title">
      <span class="word-web">Web&nbsp;</span><span class="word-sql">SQL</span>
      <span class="word-learn">Learning</span>
      <span class="word-sys">System</span>
    </h1>

    <p class="hero-subtitle">
      Practice <span class="hl-cyan">SQL queries</span>, solve real-world
      <span class="hl-purple">database challenges</span>, and master
      relational databases — all in your browser.
    </p>

    <div class="stat-row">
      <div class="stat-item">
        <span class="stat-num">50+</span>
        <span class="stat-label">Lessons</span>
      </div>
      <div class="stat-divider"></div>
      <div class="stat-item">
        <span class="stat-num">120+</span>
        <span class="stat-label">Challenges</span>
      </div>
      <div class="stat-divider"></div>
      <div class="stat-item">
        <span class="stat-num">Live</span>
        <span class="stat-label">SQL Editor</span>
      </div>
    </div>
  </div>

  <!-- DIVIDER -->
  <div class="divider"></div>

  <!-- RIGHT -->
  <div class="right-panel">
    <div class="glass-card">
      <div class="card-corner tl"></div>
      <div class="card-corner tr"></div>
      <div class="card-corner bl"></div>
      <div class="card-corner br"></div>

      <div class="card-header">
        <div class="card-icon">⬡</div>
        <span class="card-label">Access Portal</span>
      </div>
      <div class="card-title">Select Your Path</div>

      <div class="btn-container">
        <!-- Login Button (full width) -->
        <button onclick="openModal('modal-login')" class="btn btn-login">
          <span class="btn-icon">⬡</span>
          Login
        </button>

        <!-- Register Button (full width) -->
        <button onclick="openModal('modal-register')" class="btn btn-register">
          <span class="btn-icon">✦</span>
          Register
        </button>
      </div>
    </div>
  </div>

</div><!-- end .page-wrapper -->

<script>
/* ─────────────────────────────────────────────────
   Particle + Connecting Lines Canvas Animation
───────────────────────────────────────────────── */
(function () {
  const canvas = document.getElementById('bg-canvas');
  const ctx    = canvas.getContext('2d');

  let W, H, particles;
  const COUNT     = 55;
  const MAX_DIST  = 140;
  const CYAN_HEX  = '34,211,238';
  const PURP_HEX  = '167,139,250';

  function resize() {
    W = canvas.width  = window.innerWidth;
    H = canvas.height = window.innerHeight;
  }

  function Particle() {
    this.x    = Math.random() * W;
    this.y    = Math.random() * H;
    this.vx   = (Math.random() - 0.5) * 0.3;
    this.vy   = (Math.random() - 0.5) * 0.3;
    this.r    = Math.random() * 1.5 + 0.5;
    this.col  = Math.random() > 0.5 ? CYAN_HEX : PURP_HEX;
  }

  Particle.prototype.update = function () {
    this.x += this.vx;
    this.y += this.vy;
    if (this.x < 0 || this.x > W) this.vx *= -1;
    if (this.y < 0 || this.y > H) this.vy *= -1;
  };

  function init() {
    particles = Array.from({ length: COUNT }, () => new Particle());
  }

  function draw() {
    ctx.clearRect(0, 0, W, H);

    // Draw connections
    for (let i = 0; i < particles.length; i++) {
      for (let j = i + 1; j < particles.length; j++) {
        const dx   = particles[i].x - particles[j].x;
        const dy   = particles[i].y - particles[j].y;
        const dist = Math.sqrt(dx * dx + dy * dy);
        if (dist < MAX_DIST) {
          const alpha = (1 - dist / MAX_DIST) * 0.18;
          ctx.beginPath();
          ctx.strokeStyle = `rgba(${particles[i].col},${alpha})`;
          ctx.lineWidth   = 0.6;
          ctx.moveTo(particles[i].x, particles[i].y);
          ctx.lineTo(particles[j].x, particles[j].y);
          ctx.stroke();
        }
      }
    }

    // Draw particles
    particles.forEach(p => {
      ctx.beginPath();
      ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
      ctx.fillStyle = `rgba(${p.col},0.55)`;
      ctx.fill();
      // soft glow
      ctx.beginPath();
      ctx.arc(p.x, p.y, p.r * 3, 0, Math.PI * 2);
      ctx.fillStyle = `rgba(${p.col},0.04)`;
      ctx.fill();
    });

    particles.forEach(p => p.update());
    requestAnimationFrame(draw);
  }

  resize();
  init();
  draw();
  window.addEventListener('resize', () => { resize(); init(); });
})();

/* ─────────────────────────────────────────────────
   Subtle Mouse Parallax on Glass Card
───────────────────────────────────────────────── */
(function () {
  const card = document.querySelector('.glass-card');
  if (!card) return;

  document.addEventListener('mousemove', (e) => {
    const cx = window.innerWidth  / 2;
    const cy = window.innerHeight / 2;
    const dx = (e.clientX - cx) / cx;
    const dy = (e.clientY - cy) / cy;
    card.style.transform = `perspective(900px) rotateY(${dx * 3}deg) rotateX(${-dy * 2}deg)`;
  });
  document.addEventListener('mouseleave', () => {
    card.style.transform = 'perspective(900px) rotateY(0deg) rotateX(0deg)';
  });
})();

/* ─────────────────────────────────────────────────
   Button ripple effect
───────────────────────────────────────────────── */
document.querySelectorAll('.btn').forEach(btn => {
  btn.addEventListener('click', function (e) {
    const rect = this.getBoundingClientRect();
    const x = e.clientX - rect.left;
    const y = e.clientY - rect.top;
    const ripple = document.createElement('span');
    Object.assign(ripple.style, {
      position: 'absolute',
      width: '6px', height: '6px',
      borderRadius: '50%',
      background: 'rgba(255,255,255,0.35)',
      top: y + 'px', left: x + 'px',
      transform: 'translate(-50%,-50%) scale(0)',
      animation: 'ripple-expand 0.55s ease forwards',
      pointerEvents: 'none',
    });
    this.appendChild(ripple);
    setTimeout(() => ripple.remove(), 600);
  });
});

// Inject ripple keyframe
const s = document.createElement('style');
s.textContent = '@keyframes ripple-expand { to { transform: translate(-50%,-50%) scale(28); opacity: 0; } }';
document.head.appendChild(s);

/* ─────────────────────────────────────────────────
   Modal Functions
───────────────────────────────────────────────── */
function openModal(id) {
  const overlay = document.getElementById(id);
  overlay.classList.add('active');
  document.body.style.overflow = 'hidden';
  overlay.querySelectorAll('.btn-submit').forEach(btn => {
    btn.addEventListener('click', rippleHandler);
  });
}

function closeModal(id) {
  const overlay = document.getElementById(id);
  overlay.classList.remove('active');
  document.body.style.overflow = '';
}

function switchModal(closeId, openId) {
  const closing = document.getElementById(closeId);
  closing.classList.remove('active');
  setTimeout(() => openModal(openId), 180);
}

// Close on backdrop click
document.querySelectorAll('.modal-overlay').forEach(overlay => {
  overlay.addEventListener('click', (e) => {
    if (e.target === overlay) closeModal(overlay.id);
  });
});

// Close on Escape key
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-overlay.active').forEach(m => closeModal(m.id));
  }
});

// Password toggle
function togglePass(inputId, btn) {
  const input = document.getElementById(inputId);
  if (input.type === 'password') {
    input.type = 'text';
    btn.textContent = '🙈';
  } else {
    input.type = 'password';
    btn.textContent = '👁';
  }
}

function rippleHandler(e) {
  const rect = this.getBoundingClientRect();
  const x = e.clientX - rect.left;
  const y = e.clientY - rect.top;
  const ripple = document.createElement('span');
  Object.assign(ripple.style, {
    position: 'absolute',
    width: '6px', height: '6px',
    borderRadius: '50%',
    background: 'rgba(255,255,255,0.35)',
    top: y + 'px', left: x + 'px',
    transform: 'translate(-50%,-50%) scale(0)',
    animation: 'ripple-expand 0.55s ease forwards',
    pointerEvents: 'none',
  });
  this.appendChild(ripple);
  setTimeout(() => ripple.remove(), 600);
}
</script>
</body>
</html>