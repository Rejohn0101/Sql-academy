<?php
// student/dashboard.php
require_once '../auth/auth_check.php';
requireStudent();

require_once '../config/database.php';

$user_id = $_SESSION['user_id'];

// ─────────────────────────────────────────────────────────────
// STATIC LESSON COUNT (based on the number of lessons in lesson.php)
// Total lessons: 42 (intro, syntax, select, ... comments)
// ─────────────────────────────────────────────────────────────
$total_lessons = 42;

// Total active challenges (dynamic)
$total_challenges = 0;
$res = $conn->query("SELECT COUNT(*) as total FROM challenges WHERE is_active = 1");
if ($res) {
    $row = $res->fetch_assoc();
    $total_challenges = $row['total'];
    $res->free();
}

// Completed challenges by student
$completed_challenges = 0;
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM challenge_progress WHERE user_id = ? AND completed = 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
if ($row = $res->fetch_assoc()) {
    $completed_challenges = $row['total'];
}
$stmt->close();

// Recent challenges (last 5)
$recent = null;
$stmt = $conn->prepare("
    SELECT c.title, c.difficulty, cp.completed, cp.completed_at 
    FROM challenge_progress cp 
    JOIN challenges c ON cp.challenge_id = c.challenge_id 
    WHERE cp.user_id = ? 
    ORDER BY cp.completed_at DESC 
    LIMIT 5
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recent = $stmt->get_result();

$percent = $total_challenges > 0 ? round(($completed_challenges / $total_challenges) * 100) : 0;
$full_name = htmlspecialchars($_SESSION['full_name'] ?? 'Student');
$first_name = explode(' ', $full_name)[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | SQL Academy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg:      #070c18;
            --bg2:     #0c1525;
            --bg3:     #111e30;
            --border:  rgba(255,255,255,0.07);
            --border2: rgba(255,255,255,0.12);
            --cyan:    #22d3ee;
            --purple:  #a78bfa;
            --pink:    #f472b6;
            --green:   #4ade80;
            --yellow:  #facc15;
            --orange:  #fb923c;
            --red:     #f87171;
            --text:    #e2e8f0;
            --muted:   #64748b;
            --dim:     #94a3b8;
            --nav-h:   54px;
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        html, body {
            height: 100%;
        }

        body {
            background: var(--bg);
            font-family: 'Outfit', sans-serif;
            color: var(--text);
            min-height: 100vh;
            background-image:
                radial-gradient(ellipse at 10% 10%, rgba(34,211,238,0.07) 0, transparent 50%),
                radial-gradient(ellipse at 90% 85%, rgba(167,139,250,0.07) 0, transparent 50%),
                radial-gradient(ellipse at 50% 50%, rgba(244,114,182,0.03) 0, transparent 60%);
        }

        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background-image:
                linear-gradient(rgba(34,211,238,0.02) 1px, transparent 1px),
                linear-gradient(90deg, rgba(34,211,238,0.02) 1px, transparent 1px);
            background-size: 40px 40px;
            pointer-events: none;
            z-index: 0;
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(16px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .fade-up  { animation: fadeUp 0.45s ease both; }
        .delay-1  { animation-delay: 0.06s; }
        .delay-2  { animation-delay: 0.12s; }
        .delay-3  { animation-delay: 0.18s; }
        .delay-4  { animation-delay: 0.24s; }
        .delay-5  { animation-delay: 0.30s; }
        .delay-6  { animation-delay: 0.36s; }

        /* TOP NAVBAR */
        .top-nav {
            background: rgba(10,18,34,0.92);
            backdrop-filter: blur(18px);
            border-bottom: 1px solid var(--border2);
            padding: 0 2rem;
            height: var(--nav-h);
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 200;
        }
        .brand { display: flex; align-items: center; gap: 0.55rem; text-decoration: none; }
        .brand-icon {
            width: 32px; height: 32px;
            background: linear-gradient(135deg, var(--cyan), var(--purple));
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .brand-icon i { font-size: 0.8rem; color: #0a0f1a; }
        .brand-name {
            font-weight: 800; font-size: 1rem;
            background: linear-gradient(135deg, var(--cyan), var(--purple));
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }
        .nav-right { display: flex; align-items: center; gap: 0.55rem; }
        .nav-welcome { color: var(--muted); font-size: 0.78rem; margin-right: 0.3rem; }
        .nav-welcome span { color: var(--cyan); font-weight: 600; }
        .nav-btn {
            display: inline-flex; align-items: center; gap: 0.32rem;
            padding: 0.34rem 0.85rem; border-radius: 7px; font-size: 0.76rem;
            font-weight: 600; text-decoration: none; border: 1px solid;
            transition: background 0.15s, box-shadow 0.15s;
            font-family: 'Outfit', sans-serif; background: transparent;
            cursor: pointer; line-height: 1; white-space: nowrap;
            color: var(--cyan); border-color: rgba(34,211,238,0.28);
        }
        .nav-btn:hover { background: rgba(34,211,238,0.09); border-color: var(--cyan); color: var(--cyan); }
        .nav-btn i { font-size: 0.68rem; }

        /* PAGE WRAP */
        .page-wrap {
            max-width: 1240px; margin: 0 auto;
            padding: 2.4rem 1.5rem 4rem;
            position: relative; z-index: 1;
        }

        /* HERO */
        .hero {
            display: flex; align-items: flex-end; justify-content: space-between;
            gap: 2rem; margin-bottom: 2.4rem; flex-wrap: wrap;
        }
        .hero-text h1 {
            font-size: clamp(1.7rem, 3.5vw, 2.6rem); font-weight: 800;
            line-height: 1.18; color: var(--text); margin-bottom: 0.4rem;
        }
        .hero-text h1 .grad {
            background: linear-gradient(135deg, var(--cyan) 0%, var(--purple) 100%);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }
        .hero-text p { color: var(--dim); font-size: 0.93rem; max-width: 420px; line-height: 1.7; }
        .hero-date { display: flex; flex-direction: column; align-items: flex-end; gap: 0.15rem; flex-shrink: 0; }
        .hero-date .date-label { font-size: 0.65rem; text-transform: uppercase; letter-spacing: 0.12em; color: var(--muted); }
        .hero-date .date-val { font-family: 'JetBrains Mono', monospace; font-size: 0.83rem; color: var(--cyan); font-weight: 600; }

        /* STAT CARDS */
        .stats-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; margin-bottom: 1.8rem; }
        .stat-card {
            background: var(--bg2); border: 1px solid var(--border2);
            border-radius: 14px; padding: 1.4rem 1.5rem;
            position: relative; overflow: hidden;
            transition: border-color 0.2s, transform 0.2s;
        }
        .stat-card:hover { border-color: rgba(34,211,238,0.3); transform: translateY(-2px); }
        .stat-card::before {
            content: ''; position: absolute; top: 0; left: 0; right: 0; height: 2px;
            background: var(--stat-accent, linear-gradient(90deg, var(--cyan), var(--purple)));
        }
        .stat-card.accent-cyan   { --stat-accent: linear-gradient(90deg, #22d3ee, #06b6d4); }
        .stat-card.accent-purple { --stat-accent: linear-gradient(90deg, #a78bfa, #7c3aed); }
        .stat-card.accent-green  { --stat-accent: linear-gradient(90deg, #4ade80, #16a34a); }
        .stat-card.accent-pink   { --stat-accent: linear-gradient(90deg, #f472b6, #db2777); }
        .stat-icon { font-size: 1.1rem; margin-bottom: 0.7rem; opacity: 0.6; }
        .stat-card.accent-cyan   .stat-icon { color: var(--cyan); }
        .stat-card.accent-purple .stat-icon { color: var(--purple); }
        .stat-card.accent-green  .stat-icon { color: var(--green); }
        .stat-card.accent-pink   .stat-icon { color: var(--pink); }
        .stat-value { font-family: 'JetBrains Mono', monospace; font-size: 2.2rem; font-weight: 700; line-height: 1.1; margin-bottom: 0.2rem; }
        .stat-card.accent-cyan   .stat-value { color: var(--cyan); }
        .stat-card.accent-purple .stat-value { color: var(--purple); }
        .stat-card.accent-green  .stat-value { color: var(--green); }
        .stat-card.accent-pink   .stat-value { color: var(--pink); }
        .stat-label { font-size: 0.69rem; text-transform: uppercase; letter-spacing: 0.11em; color: var(--muted); font-weight: 600; }
        .stat-sublabel { font-size: 0.72rem; color: var(--muted); margin-top: 0.45rem; }
        .prog-track { background: rgba(255,255,255,0.06); border-radius: 99px; height: 5px; margin-top: 0.6rem; overflow: hidden; }
        .prog-fill { height: 100%; border-radius: 99px; background: linear-gradient(90deg, var(--cyan), var(--purple)); transition: width 0.8s cubic-bezier(.22,.68,0,1.2); }

        /* MAIN GRID */
        .main-grid { display: grid; grid-template-columns: 1fr 380px; gap: 1.2rem; align-items: start; }

        /* SHARED CARD */
        .card { background: var(--bg2); border: 1px solid var(--border2); border-radius: 14px; overflow: hidden; }
        .card-hd {
            display: flex; align-items: center; justify-content: space-between;
            padding: 1.15rem 1.4rem; border-bottom: 1px solid var(--border);
            background: rgba(255,255,255,0.015);
        }
        .card-hd-title { display: flex; align-items: center; gap: 0.45rem; font-size: 0.87rem; font-weight: 700; color: var(--text); }
        .card-hd-title i { color: var(--cyan); font-size: 0.88rem; }
        .pill { font-size: 0.61rem; font-weight: 700; padding: 0.18rem 0.65rem; border-radius: 99px; border: 1px solid; text-transform: uppercase; letter-spacing: 0.08em; }
        .pill-cyan   { background: rgba(34,211,238,0.08);  color: var(--cyan);   border-color: rgba(34,211,238,0.22);  }
        .pill-green  { background: rgba(74,222,128,0.08);  color: var(--green);  border-color: rgba(74,222,128,0.22);  }
        .pill-purple { background: rgba(167,139,250,0.08); color: var(--purple); border-color: rgba(167,139,250,0.22); }
        .card-body { padding: 0.2rem 1.4rem 1.4rem; }

        /* ACTIVITY LIST */
        .activity-item { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 0.9rem 0; border-bottom: 1px solid var(--border); }
        .activity-item:last-child { border-bottom: none; }
        .activity-dot { width: 7px; height: 7px; border-radius: 50%; flex-shrink: 0; }
        .dot-done    { background: var(--cyan); box-shadow: 0 0 6px rgba(34,211,238,0.5); }
        .dot-pending { background: var(--muted); }
        .activity-info { flex: 1; min-width: 0; }
        .activity-title { font-size: 0.86rem; font-weight: 600; color: var(--text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .activity-meta { font-size: 0.72rem; color: var(--muted); margin-top: 0.18rem; display: flex; gap: 0.7rem; }
        .diff-badge { font-size: 0.62rem; font-weight: 700; padding: 0.12rem 0.5rem; border-radius: 4px; text-transform: uppercase; letter-spacing: 0.06em; }
        .diff-easy   { background: rgba(74,222,128,0.1);  color: var(--green);  }
        .diff-medium { background: rgba(250,204,21,0.1);  color: var(--yellow); }
        .diff-hard   { background: rgba(248,113,113,0.1); color: var(--red);    }
        .status-chip { font-size: 0.68rem; font-weight: 600; padding: 0.2rem 0.65rem; border-radius: 6px; white-space: nowrap; flex-shrink: 0; }
        .chip-done    { background: rgba(34,211,238,0.08);  color: var(--cyan);  border: 1px solid rgba(34,211,238,0.2);  }
        .chip-pending { background: rgba(255,255,255,0.03); color: var(--muted); border: 1px solid var(--border); }
        .empty-state { text-align: center; padding: 2.5rem 1rem; color: var(--muted); font-size: 0.85rem; }
        .empty-state i { font-size: 2rem; display: block; margin-bottom: 0.5rem; opacity: 0.3; }
        .card-footer-link {
            display: block; text-align: center; padding: 0.85rem 1.4rem;
            font-size: 0.78rem; font-weight: 600; color: var(--cyan);
            text-decoration: none; border-top: 1px solid var(--border);
            background: rgba(255,255,255,0.01); transition: background 0.15s;
        }
        .card-footer-link:hover { background: rgba(34,211,238,0.05); color: var(--cyan); }

        /* HUB GRID */
        .hub-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.8rem; padding: 1.1rem 1.4rem 1.4rem; }
        .hub-item {
            display: flex; flex-direction: column; align-items: flex-start; gap: 0.5rem;
            padding: 1.1rem 1rem; border-radius: 10px; background: rgba(255,255,255,0.02);
            border: 1px solid var(--border); text-decoration: none;
            transition: background 0.15s, border-color 0.15s, transform 0.15s;
        }
        .hub-item:hover { background: rgba(34,211,238,0.06); border-color: rgba(34,211,238,0.3); transform: translateY(-2px); }
        .hub-icon { width: 34px; height: 34px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 0.9rem; flex-shrink: 0; }
        .hub-icon.c { background: rgba(34,211,238,0.12);  color: var(--cyan); }
        .hub-icon.p { background: rgba(167,139,250,0.12); color: var(--purple); }
        .hub-icon.g { background: rgba(74,222,128,0.12);  color: var(--green); }
        .hub-icon.y { background: rgba(250,204,21,0.12);  color: var(--yellow); }
        .hub-name { font-size: 0.82rem; font-weight: 700; color: var(--text); line-height: 1.2; }
        .hub-desc { font-size: 0.7rem; color: var(--muted); line-height: 1.3; }

        /* SUGGESTED CHALLENGE */
        .suggest-wrap { padding: 1.1rem 1.4rem 1.4rem; }
        .suggest-card {
            background: rgba(34,211,238,0.04); border: 1px solid rgba(34,211,238,0.15);
            border-radius: 10px; padding: 1.2rem; position: relative; overflow: hidden;
        }
        .suggest-card::before {
            content: ''; position: absolute; top: -30px; right: -30px;
            width: 100px; height: 100px;
            background: radial-gradient(circle, rgba(34,211,238,0.12) 0%, transparent 70%);
            pointer-events: none;
        }
        .suggest-title { font-size: 0.97rem; font-weight: 700; color: var(--text); margin-bottom: 0.25rem; }
        .suggest-sub { font-size: 0.73rem; color: var(--dim); margin-bottom: 1rem; }
        .btn-primary {
            display: inline-flex; align-items: center; gap: 0.38rem; width: 100%;
            justify-content: center; background: linear-gradient(135deg, #0e7490, #0b6378);
            color: #fff; padding: 0.52rem 1rem; border-radius: 8px; font-size: 0.8rem;
            font-weight: 600; border: 1px solid rgba(34,211,238,0.2);
            cursor: pointer; font-family: 'Outfit', sans-serif; text-decoration: none;
            transition: transform 0.14s, box-shadow 0.14s;
        }
        .btn-primary:hover { transform: translateY(-1px); box-shadow: 0 4px 14px rgba(8,145,178,0.28); color: #fff; }

        /* QUOTE STRIP */
        .quote-strip {
            margin-top: 1.2rem; background: var(--bg2); border: 1px solid var(--border);
            border-left: 3px solid var(--cyan); border-radius: 10px;
            padding: 1rem 1.3rem; display: flex; align-items: center; gap: 0.9rem;
        }
        .quote-strip i { color: var(--cyan); font-size: 1.2rem; flex-shrink: 0; opacity: 0.7; }
        .quote-strip p { font-size: 0.82rem; color: var(--dim); line-height: 1.6; margin: 0; }
        .quote-strip p strong { color: var(--text); }

        /* ─── FLOATING FEEDBACK BUTTON ─── */
        .feedback-floating {
            position: fixed; bottom: 24px; right: 24px; z-index: 300;
            background: linear-gradient(135deg, var(--cyan), var(--purple));
            border: none; border-radius: 40px; padding: 10px 18px;
            box-shadow: 0 4px 14px rgba(34,211,238,0.3);
            transition: transform 0.2s, box-shadow 0.2s;
            display: flex; align-items: center; gap: 8px;
            color: #0a0f1a; font-weight: 700; font-size: 0.85rem; cursor: pointer;
        }
        .feedback-floating i { font-size: 1rem; }
        .feedback-floating:hover { transform: translateY(-3px); box-shadow: 0 8px 22px rgba(34,211,238,0.4); }

        /* ─── MODAL OVERLAY ─── */
        .modal-overlay {
            display: none; position: fixed; inset: 0;
            background: rgba(4,8,20,0.85); backdrop-filter: blur(8px);
            z-index: 1000; align-items: center; justify-content: center; padding: 1rem;
        }
        .modal-overlay.open { display: flex; }

        @keyframes modalIn {
            from { opacity: 0; transform: translateY(20px) scale(0.97); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }
        .modal-box {
            background: var(--bg2); border: 1px solid var(--border2);
            border-radius: 20px; max-width: 540px; width: 100%;
            animation: modalIn 0.28s cubic-bezier(.22,.68,0,1.1) both;
            overflow: hidden;
        }

        /* Modal header */
        .modal-hd {
            padding: 1.4rem 1.6rem 1.2rem;
            border-bottom: 1px solid var(--border);
            display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem;
        }
        .modal-hd-inner { display: flex; flex-direction: column; gap: 0.25rem; }
        .modal-hd-label {
            font-size: 0.63rem; text-transform: uppercase; letter-spacing: 0.12em;
            color: var(--cyan); font-weight: 700;
        }
        .modal-hd h2 { font-size: 1.15rem; font-weight: 700; margin: 0; color: var(--text); }
        .modal-hd p { font-size: 0.78rem; color: var(--muted); margin: 0; line-height: 1.5; }
        .modal-close {
            background: rgba(255,255,255,0.05); border: 1px solid var(--border2);
            border-radius: 8px; width: 30px; height: 30px;
            display: flex; align-items: center; justify-content: center;
            color: var(--muted); cursor: pointer; flex-shrink: 0;
            transition: background 0.15s, color 0.15s;
        }
        .modal-close:hover { background: rgba(255,255,255,0.09); color: var(--text); }
        .modal-close i { font-size: 0.85rem; }

        /* Modal body */
        .modal-body { padding: 1.6rem; }

        /* Form fields */
        .form-group { margin-bottom: 1.25rem; }
        .form-group:last-child { margin-bottom: 0; }
        .form-label {
            display: flex; align-items: center; gap: 0.35rem;
            font-size: 0.72rem; font-weight: 700; color: var(--dim);
            text-transform: uppercase; letter-spacing: 0.09em; margin-bottom: 0.5rem;
        }
        .form-label i { font-size: 0.7rem; opacity: 0.7; }

        .form-control {
            width: 100%; background: rgba(255,255,255,0.04);
            border: 1px solid var(--border2); border-radius: 10px;
            padding: 0.68rem 1rem; color: var(--text);
            font-family: 'Outfit', sans-serif; font-size: 0.85rem; outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .form-control:focus { border-color: var(--cyan); box-shadow: 0 0 0 3px rgba(34,211,238,0.1); }
        select.form-control option { background: #0c1525; }

        /* Textarea override — white bg for readability */
        textarea.form-control {
            resize: vertical; min-height: 110px; line-height: 1.6;
            background-color: #ffffff !important;
            color: #0a0c12 !important;
            border: 1px solid #cbd5e1 !important;
        }
        textarea.form-control::placeholder { color: #94a3b8 !important; opacity: 1; }
        textarea.form-control:focus {
            border-color: var(--cyan) !important;
            box-shadow: 0 0 0 3px rgba(34,211,238,0.15) !important;
            background-color: #ffffff !important;
            color: #0a0c12 !important;
        }

        /* Category selector grid */
        .category-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 0.55rem; }
        .cat-btn {
            display: flex; align-items: center; gap: 0.5rem;
            padding: 0.65rem 0.85rem; border-radius: 9px;
            background: rgba(255,255,255,0.03); border: 1px solid var(--border2);
            color: var(--dim); font-size: 0.79rem; font-weight: 600;
            cursor: pointer; transition: all 0.15s; font-family: 'Outfit', sans-serif;
        }
        .cat-btn i { font-size: 0.82rem; }
        .cat-btn:hover { background: rgba(34,211,238,0.06); border-color: rgba(34,211,238,0.25); color: var(--text); }
        .cat-btn.active {
            background: rgba(34,211,238,0.1); border-color: rgba(34,211,238,0.45);
            color: var(--cyan); box-shadow: 0 0 0 1px rgba(34,211,238,0.15) inset;
        }
        input[name="category"] { display: none; }

        /* Star rating */
        .star-rating { display: flex; gap: 5px; font-size: 1.25rem; cursor: pointer; margin-top: 4px; }
        .star-rating i { color: var(--muted); transition: color 0.1s, transform 0.1s; }
        .star-rating i:hover,
        .star-rating i.active { color: #facc15; transform: scale(1.15); }

        /* Alert / error */
        .form-alert {
            display: none; border-radius: 9px; padding: 0.7rem 1rem;
            font-size: 0.8rem; font-weight: 500; margin-top: 1rem;
            display: flex; align-items: center; gap: 0.55rem;
        }
        .form-alert { display: none; }
        .form-alert.show { display: flex; }
        .form-alert-error   { background: rgba(248,113,113,0.1); color: #f87171; border: 1px solid rgba(248,113,113,0.2); }
        .form-alert-success { background: rgba(34,211,238,0.08); color: var(--cyan); border: 1px solid rgba(34,211,238,0.2); }

        /* Modal footer */
        .modal-footer {
            padding: 1.1rem 1.6rem; border-top: 1px solid var(--border);
            display: flex; justify-content: flex-end; align-items: center;
            gap: 0.7rem; background: rgba(255,255,255,0.01);
        }
        .btn-ghost {
            background: transparent; border: 1px solid var(--border2);
            color: var(--dim); padding: 0.5rem 1.1rem; border-radius: 8px;
            font-weight: 600; font-size: 0.79rem; cursor: pointer;
            font-family: 'Outfit', sans-serif; transition: all 0.15s;
        }
        .btn-ghost:hover { background: rgba(255,255,255,0.05); color: var(--text); border-color: var(--border2); }
        .btn-submit {
            display: inline-flex; align-items: center; gap: 0.42rem;
            background: linear-gradient(135deg, #0e7490, #0b6378);
            color: #fff; border: 1px solid rgba(34,211,238,0.25);
            padding: 0.5rem 1.2rem; border-radius: 8px;
            font-weight: 700; font-size: 0.79rem; cursor: pointer;
            font-family: 'Outfit', sans-serif; transition: transform 0.14s, box-shadow 0.14s;
        }
        .btn-submit:hover:not(:disabled) { transform: translateY(-1px); box-shadow: 0 4px 14px rgba(8,145,178,0.3); }
        .btn-submit:disabled { opacity: 0.6; cursor: not-allowed; }

        /* ─── SUCCESS STATE ─── */
        .modal-success {
            display: none; flex-direction: column; align-items: center;
            text-align: center; padding: 3rem 2rem;
            animation: fadeUp 0.35s ease both;
        }
        .modal-success.show { display: flex; }
        .success-icon-wrap {
            width: 64px; height: 64px; border-radius: 50%;
            background: rgba(34,211,238,0.1); border: 1px solid rgba(34,211,238,0.25);
            display: flex; align-items: center; justify-content: center;
            margin-bottom: 1.3rem;
        }
        .success-icon-wrap i { font-size: 1.8rem; color: var(--cyan); }
        .success-title { font-size: 1.2rem; font-weight: 800; color: var(--text); margin-bottom: 0.5rem; }
        .success-body { font-size: 0.85rem; color: var(--dim); line-height: 1.7; max-width: 340px; margin-bottom: 1.6rem; }
        .btn-close-success {
            display: inline-flex; align-items: center; gap: 0.4rem;
            background: rgba(34,211,238,0.1); border: 1px solid rgba(34,211,238,0.25);
            color: var(--cyan); padding: 0.55rem 1.3rem; border-radius: 9px;
            font-weight: 700; font-size: 0.8rem; cursor: pointer;
            font-family: 'Outfit', sans-serif; transition: background 0.15s;
        }
        .btn-close-success:hover { background: rgba(34,211,238,0.16); }

        /* RESPONSIVE */
        @media (max-width: 960px) { .main-grid { grid-template-columns: 1fr; } }
        @media (max-width: 700px) { .stats-row { grid-template-columns: 1fr 1fr; } .hero { flex-direction: column; align-items: flex-start; } .hero-date { align-items: flex-start; } }
        @media (max-width: 440px) { .stats-row { grid-template-columns: 1fr; } .top-nav { padding: 0 1rem; } .nav-welcome { display: none; } .category-grid { grid-template-columns: 1fr 1fr; } }
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="top-nav">
    <a class="brand" href="#">
        <div class="brand-icon"><i class="bi bi-terminal-fill"></i></div>
        <span class="brand-name">SQL Academy</span>
    </a>
    <div class="nav-right">
        <span class="nav-welcome">Welcome, <span><?php echo $first_name; ?></span></span>
        <a href="../auth/logout.php" class="nav-btn">
            <i class="bi bi-box-arrow-right"></i> Sign out
        </a>
    </div>
</nav>

<!-- PAGE WRAP -->
<div class="page-wrap">

    <!-- HERO -->
    <div class="hero fade-up">
        <div class="hero-text">
            <h1>Good to see you, <span class="grad"><?php echo $first_name; ?></span>.</h1>
            <p>Your SQL journey continues. Pick up where you left off, tackle a new challenge, or explore the tutorial — every query makes you sharper.</p>
        </div>
        <div class="hero-date">
            <span class="date-label">Today</span>
            <span class="date-val" id="live-date"></span>
        </div>
    </div>

    <!-- STATS -->
    <div class="stats-row">
        <div class="stat-card accent-cyan fade-up delay-1">
            <div class="stat-icon"><i class="bi bi-book-half"></i></div>
            <div class="stat-value"><?php echo $total_lessons; ?></div>
            <div class="stat-label">Lessons</div>
            <div class="stat-sublabel">Available to study</div>
        </div>
        <div class="stat-card accent-purple fade-up delay-2">
            <div class="stat-icon"><i class="bi bi-trophy"></i></div>
            <div class="stat-value"><?php echo $total_challenges; ?></div>
            <div class="stat-label">Challenges</div>
            <div class="stat-sublabel">Total active</div>
        </div>
        <div class="stat-card accent-green fade-up delay-3">
            <div class="stat-icon"><i class="bi bi-check2-circle"></i></div>
            <div class="stat-value"><?php echo $completed_challenges; ?></div>
            <div class="stat-label">Completed</div>
            <div class="stat-sublabel">Challenges solved</div>
        </div>
        <div class="stat-card accent-pink fade-up delay-4">
            <div class="stat-icon"><i class="bi bi-bar-chart-line"></i></div>
            <div class="stat-value"><?php echo $percent; ?>%</div>
            <div class="stat-label">Progress</div>
            <div class="prog-track">
                <div class="prog-fill" style="width: <?php echo $percent; ?>%;"></div>
            </div>
        </div>
    </div>

    <!-- MAIN GRID -->
    <div class="main-grid">

        <!-- LEFT: Recent Activity -->
        <div class="fade-up delay-5">
            <div class="card">
                <div class="card-hd">
                    <span class="card-hd-title"><i class="bi bi-clock-history"></i> Recent Activity</span>
                    <span class="pill pill-cyan">Last 5</span>
                </div>
                <div class="card-body" style="padding-top:0;">
                    <?php if ($recent && $recent->num_rows > 0): ?>
                        <?php while ($row = $recent->fetch_assoc()):
                            $diff = strtolower($row['difficulty'] ?? 'medium');
                            $diff_class = $diff === 'easy' ? 'diff-easy' : ($diff === 'hard' ? 'diff-hard' : 'diff-medium');
                        ?>
                        <div class="activity-item">
                            <div class="activity-dot <?php echo $row['completed'] ? 'dot-done' : 'dot-pending'; ?>"></div>
                            <div class="activity-info">
                                <div class="activity-title"><?php echo htmlspecialchars($row['title']); ?></div>
                                <div class="activity-meta">
                                    <span class="diff-badge <?php echo $diff_class; ?>"><?php echo ucfirst($diff); ?></span>
                                    <?php if ($row['completed_at']): ?>
                                        <span><?php echo date('M j, Y', strtotime($row['completed_at'])); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <span class="status-chip <?php echo $row['completed'] ? 'chip-done' : 'chip-pending'; ?>">
                                <?php echo $row['completed'] ? '&#10003; Done' : '&#8943; Attempted'; ?>
                            </span>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="bi bi-journal-x"></i>
                            No challenges attempted yet.<br>Start one below!
                        </div>
                    <?php endif;
                        if ($recent) $recent->free();
                        $stmt->close();
                    ?>
                </div>
                <a href="challenges.php" class="card-footer-link">
                    Browse all challenges <i class="bi bi-arrow-right" style="font-size:0.7rem;"></i>
                </a>
            </div>

            <!-- Quote strip -->
            <div class="quote-strip fade-up delay-6">
                <i class="bi bi-lightbulb"></i>
                <p><strong>Did you know?</strong> SQL has been the industry standard for database queries since 1986. Mastering it opens doors in data science, backend development, analytics, and more.</p>
            </div>
        </div>

        <!-- RIGHT COLUMN -->
        <div style="display:flex; flex-direction:column; gap:1.2rem;" class="fade-up delay-5">

            <!-- Learning Hub -->
            <div class="card">
                <div class="card-hd">
                    <span class="card-hd-title"><i class="bi bi-grid-3x3-gap"></i> Learning Hub</span>
                </div>
                <div class="hub-grid">
                    <a href="lessons.php" class="hub-item">
                        <div class="hub-icon c"><i class="bi bi-book-half"></i></div>
                        <div class="hub-name">SQL Tutorial</div>
                        <div class="hub-desc">Read lessons &amp; syntax guides</div>
                    </a>
                    <a href="practice.php" class="hub-item">
                        <div class="hub-icon p"><i class="bi bi-code-square"></i></div>
                        <div class="hub-name">Playground</div>
                        <div class="hub-desc">Run live SQL queries</div>
                    </a>
                    <a href="challenges.php" class="hub-item">
                        <div class="hub-icon g"><i class="bi bi-trophy"></i></div>
                        <div class="hub-name">Challenges</div>
                        <div class="hub-desc">Test your skills</div>
                    </a>
                    <a href="history.php" class="hub-item">
                        <div class="hub-icon y"><i class="bi bi-journal-text"></i></div>
                        <div class="hub-name">Activity Log</div>
                        <div class="hub-desc">Track your progress</div>
                    </a>
                </div>
            </div>

            <!-- Suggested Challenge -->
            <div class="card">
                <div class="card-hd">
                    <span class="card-hd-title"><i class="bi bi-stars"></i> Suggested for You</span>
                    <span class="pill pill-purple">Recommended</span>
                </div>
                <div class="suggest-wrap">
                    <?php
                    $rec_stmt = $conn->prepare("
                        SELECT c.challenge_id, c.title, c.difficulty 
                        FROM challenges c 
                        LEFT JOIN challenge_progress cp ON c.challenge_id = cp.challenge_id AND cp.user_id = ?
                        WHERE (cp.completed IS NULL OR cp.completed = 0) AND c.is_active = 1
                        ORDER BY RAND() LIMIT 1
                    ");
                    $rec_stmt->bind_param("i", $user_id);
                    $rec_stmt->execute();
                    $rec_res = $rec_stmt->get_result();
                    if ($rec_res->num_rows > 0):
                        $rec = $rec_res->fetch_assoc();
                        $rdiff = strtolower($rec['difficulty'] ?? 'medium');
                        $rdiff_class = $rdiff === 'easy' ? 'diff-easy' : ($rdiff === 'hard' ? 'diff-hard' : 'diff-medium');
                    ?>
                    <div class="suggest-card">
                        <div class="suggest-title"><?php echo htmlspecialchars($rec['title']); ?></div>
                        <div class="suggest-sub">
                            <span class="diff-badge <?php echo $rdiff_class; ?>"><?php echo ucfirst($rdiff); ?></span>
                            &nbsp; Challenge &middot; Not yet completed
                        </div>
                        <a href="challenge_workspace.php?id=<?php echo $rec['challenge_id']; ?>" class="btn-primary">
                            <i class="bi bi-play-fill" style="font-size:0.72rem;"></i> Start Challenge
                        </a>
                    </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="bi bi-patch-check" style="color:var(--green); opacity:0.7;"></i>
                            All challenges completed. Outstanding work.
                        </div>
                    <?php endif;
                        $rec_stmt->close();
                    ?>
                </div>
            </div>

        </div><!-- /right col -->
    </div><!-- /main-grid -->

</div><!-- /page-wrap -->

<!-- FLOATING FEEDBACK BUTTON -->
<button class="feedback-floating" id="openFeedbackBtn">
    <i class="bi bi-chat-dots-fill"></i> Send Feedback
</button>

<!-- ═══════════════════════════════════════ -->
<!-- FEEDBACK MODAL                         -->
<!-- ═══════════════════════════════════════ -->
<div id="feedbackModal" class="modal-overlay">
    <div class="modal-box">

        <!-- Header -->
        <div class="modal-hd" id="modalHeader">
            <div class="modal-hd-inner">
                <span class="modal-hd-label"><i class="bi bi-send" style="margin-right:4px;"></i>Submit Feedback</span>
                <h2>Share Your Thoughts</h2>
                <p>Help us improve SQL Academy. Your input is reviewed by our team and taken seriously.</p>
            </div>
            <button class="modal-close" id="closeModalBtn" aria-label="Close">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <!-- Form view -->
        <div id="feedbackFormView">
            <form id="feedbackForm" novalidate>
                <div class="modal-body">

                    <!-- Category -->
                    <div class="form-group">
                        <label class="form-label">
                            <i class="bi bi-tag"></i> Category
                        </label>
                        <input type="hidden" name="category" id="fbCategory" value="bug">
                        <div class="category-grid">
                            <button type="button" class="cat-btn active" data-value="bug">
                                <i class="bi bi-bug"></i> Bug Report
                            </button>
                            <button type="button" class="cat-btn" data-value="feature">
                                <i class="bi bi-lightbulb"></i> Feature Request
                            </button>
                            <button type="button" class="cat-btn" data-value="improvement">
                                <i class="bi bi-sliders"></i> Improvement
                            </button>
                            <button type="button" class="cat-btn" data-value="other">
                                <i class="bi bi-chat-square-text"></i> General
                            </button>
                        </div>
                    </div>

                    <!-- Star rating -->
                    <div class="form-group">
                        <label class="form-label">
                            <i class="bi bi-star"></i> Overall Experience <span style="font-weight:400; text-transform:none; letter-spacing:0; color: var(--muted);">&nbsp;(optional)</span>
                        </label>
                        <div class="star-rating" id="starRating">
                            <i class="bi bi-star" data-value="1" title="Poor"></i>
                            <i class="bi bi-star" data-value="2" title="Fair"></i>
                            <i class="bi bi-star" data-value="3" title="Good"></i>
                            <i class="bi bi-star" data-value="4" title="Very Good"></i>
                            <i class="bi bi-star" data-value="5" title="Excellent"></i>
                        </div>
                        <input type="hidden" name="rating" id="fbRating" value="0">
                    </div>

                    <!-- Message -->
                    <div class="form-group">
                        <label class="form-label">
                            <i class="bi bi-pencil-square"></i> Message <span style="color:var(--red); font-size:0.65rem; margin-left:2px;">*</span>
                        </label>
                        <textarea
                            name="message"
                            id="fbMessage"
                            class="form-control"
                            rows="4"
                            placeholder="Describe the issue, suggestion, or experience in as much detail as possible. The more context you provide, the faster we can act on it."
                            required
                        ></textarea>
                    </div>

                    <!-- Error alert -->
                    <div class="form-alert form-alert-error" id="fbModalError">
                        <i class="bi bi-exclamation-circle-fill"></i>
                        <span id="fbErrorText">Please enter your feedback message.</span>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-ghost" id="cancelFeedbackBtn">
                        <i class="bi bi-x" style="font-size:0.75rem;"></i> Discard
                    </button>
                    <button type="submit" class="btn-submit" id="submitFeedbackBtn">
                        <i class="bi bi-send-fill" style="font-size:0.7rem;"></i>
                        <span id="submitBtnText">Submit Feedback</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Success state (hidden by default) -->
        <div class="modal-success" id="feedbackSuccess">
            <div class="success-icon-wrap">
                <i class="bi bi-check2-circle"></i>
            </div>
            <div class="success-title">Feedback Received</div>
            <p class="success-body">
                Thank you for taking the time to share your thoughts. Your submission has been recorded and will be reviewed by our development team. We genuinely appreciate every piece of feedback we receive.
            </p>
            <button class="btn-close-success" id="closeSuccessBtn">
                <i class="bi bi-arrow-left" style="font-size:0.7rem;"></i> Back to Dashboard
            </button>
        </div>

    </div>
</div>

<script>
// ─── Live date ───────────────────────────────────────
(function(){
    const el = document.getElementById('live-date');
    if (el) {
        const d = new Date();
        el.textContent = d.toLocaleDateString('en-US', { weekday:'short', month:'short', day:'numeric', year:'numeric' });
    }
})();

// ─── Modal helpers ───────────────────────────────────
const modal        = document.getElementById('feedbackModal');
const formView     = document.getElementById('feedbackFormView');
const successView  = document.getElementById('feedbackSuccess');
const modalHeader  = document.getElementById('modalHeader');

function openModal() {
    modal.classList.add('open');
    resetForm();
}
function closeModal() {
    modal.classList.remove('open');
}
function showSuccess() {
    formView.style.display   = 'none';
    modalHeader.style.display = 'none';
    successView.classList.add('show');
}
function resetForm() {
    document.getElementById('feedbackForm').reset();
    document.getElementById('fbRating').value = '0';
    selectedRating = 0;
    document.querySelectorAll('#starRating i').forEach(s => {
        s.classList.remove('bi-star-fill', 'active');
        s.classList.add('bi-star');
    });
    document.querySelectorAll('.cat-btn').forEach(b => b.classList.remove('active'));
    document.querySelector('.cat-btn[data-value="bug"]').classList.add('active');
    document.getElementById('fbCategory').value = 'bug';
    hideError();
    formView.style.display   = '';
    modalHeader.style.display = '';
    successView.classList.remove('show');
}

document.getElementById('openFeedbackBtn').addEventListener('click', openModal);
document.getElementById('closeModalBtn').addEventListener('click', closeModal);
document.getElementById('cancelFeedbackBtn').addEventListener('click', closeModal);
document.getElementById('closeSuccessBtn').addEventListener('click', closeModal);
modal.addEventListener('click', e => { if (e.target === modal) closeModal(); });

// ─── Category buttons ─────────────────────────────────
document.querySelectorAll('.cat-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.cat-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        document.getElementById('fbCategory').value = this.dataset.value;
    });
});

// ─── Star rating ─────────────────────────────────────
let selectedRating = 0;
const starIcons   = document.querySelectorAll('#starRating i');
const ratingInput = document.getElementById('fbRating');

starIcons.forEach(star => {
    star.addEventListener('mouseenter', function() {
        const val = parseInt(this.dataset.value);
        starIcons.forEach((s, i) => {
            if (i < val) {
                s.classList.replace('bi-star', 'bi-star-fill');
                s.classList.add('active');
            } else {
                s.classList.replace('bi-star-fill', 'bi-star');
                s.classList.remove('active');
            }
        });
    });
    star.addEventListener('click', function() {
        selectedRating = parseInt(this.dataset.value);
        ratingInput.value = selectedRating;
    });
});
document.getElementById('starRating').addEventListener('mouseleave', () => {
    starIcons.forEach((s, i) => {
        if (i < selectedRating) {
            s.classList.replace('bi-star', 'bi-star-fill');
            s.classList.add('active');
        } else {
            s.classList.replace('bi-star-fill', 'bi-star');
            s.classList.remove('active');
        }
    });
});

// ─── Error helpers ────────────────────────────────────
const errorDiv  = document.getElementById('fbModalError');
const errorText = document.getElementById('fbErrorText');
function showError(msg) {
    errorText.textContent = msg;
    errorDiv.classList.add('show');
}
function hideError() {
    errorDiv.classList.remove('show');
}

// ─── Form submit ──────────────────────────────────────
document.getElementById('feedbackForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    hideError();

    const category = document.getElementById('fbCategory').value;
    const rating   = ratingInput.value;
    const message  = document.getElementById('fbMessage').value.trim();

    if (!message) {
        showError('Please provide a message before submitting your feedback.');
        return;
    }

    const submitBtn  = document.getElementById('submitFeedbackBtn');
    const btnText    = document.getElementById('submitBtnText');
    const originalTxt = btnText.textContent;

    submitBtn.disabled = true;
    submitBtn.querySelector('i').className = 'bi bi-hourglass-split';
    btnText.textContent = 'Submitting...';

    const formData = new FormData();
    formData.append('category', category);
    formData.append('rating',   rating);
    formData.append('message',  message);

    try {
        const response = await fetch('submit_feedback.php', { method: 'POST', body: formData });
        const data     = await response.json();

        if (data.success) {
            showSuccess();
        } else {
            showError(data.message || 'An unexpected error occurred. Please try again.');
            submitBtn.disabled = false;
            submitBtn.querySelector('i').className = 'bi bi-send-fill';
            btnText.textContent = originalTxt;
        }
    } catch (err) {
        showError('A network error occurred. Please check your connection and try again.');
        submitBtn.disabled = false;
        submitBtn.querySelector('i').className = 'bi bi-send-fill';
        btnText.textContent = originalTxt;
    }
});
</script>
</body>
</html>
<?php $conn->close(); ?>