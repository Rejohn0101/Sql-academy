<?php
session_start();

require_once '../config/database.php';

// Guard: must be logged in as admin
if (!isset($_SESSION['admin_id']) || $_SESSION['admin_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}
$admin_id   = $_SESSION['admin_id'];
$admin_name = htmlspecialchars($_SESSION['admin_name'] ?? 'Admin');
$first_name = explode(' ', $admin_name)[0];

$success = '';
$error   = '';

/* ══════════════════════════════════════════
   HANDLE POST ACTIONS
══════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ── ADD ──
    if ($action === 'add') {
        $title          = trim($_POST['title'] ?? '');
        $description    = trim($_POST['description'] ?? '');
        $difficulty     = $_POST['difficulty'] ?? 'easy';
        $expected_query = trim($_POST['expected_query'] ?? '');
        $expected_rows  = intval($_POST['expected_rows'] ?? 0);
        $is_active      = 1;

        if ($title === '' || $description === '' || $expected_query === '') {
            $error = 'Title, description, and expected query are required.';
        } else {
            $stmt = $conn->prepare("
                INSERT INTO challenges (title, description, difficulty, expected_query, expected_rows, is_active, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("ssssiii", $title, $description, $difficulty, $expected_query, $expected_rows, $is_active, $admin_id);
            if ($stmt->execute()) {
                $success = "Challenge \"$title\" added successfully.";
            } else {
                $error = 'Database error: ' . $stmt->error;
            }
            $stmt->close();
        }
    }

    // ── EDIT ──
    elseif ($action === 'edit') {
        $challenge_id   = intval($_POST['challenge_id'] ?? 0);
        $title          = trim($_POST['title'] ?? '');
        $description    = trim($_POST['description'] ?? '');
        $difficulty     = $_POST['difficulty'] ?? 'easy';
        $expected_query = trim($_POST['expected_query'] ?? '');
        $expected_rows  = intval($_POST['expected_rows'] ?? 0);

        if ($challenge_id <= 0) {
            $error = 'Invalid challenge ID.';
        } elseif ($title === '' || $description === '' || $expected_query === '') {
            $error = 'Title, description, and expected query are required.';
        } else {
            $stmt = $conn->prepare("
                UPDATE challenges
                SET title=?, description=?, difficulty=?, expected_query=?, expected_rows=?
                WHERE challenge_id=?
            ");
            $stmt->bind_param("ssssii", $title, $description, $difficulty, $expected_query, $expected_rows, $challenge_id);
            if ($stmt->execute()) {
                $success = "Challenge updated successfully.";
            } else {
                $error = 'Database error: ' . $stmt->error;
            }
            $stmt->close();
        }
    }

    // ── TOGGLE ACTIVE ──
    elseif ($action === 'toggle') {
        $challenge_id = intval($_POST['challenge_id'] ?? 0);
        if ($challenge_id > 0) {
            $stmt = $conn->prepare("UPDATE challenges SET is_active = NOT is_active WHERE challenge_id = ?");
            $stmt->bind_param("i", $challenge_id);
            if ($stmt->execute()) {
                $success = 'Challenge status updated.';
            } else {
                $error = 'Database error: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $error = 'Invalid challenge ID.';
        }
    }

    // ── DELETE ──
    elseif ($action === 'delete') {
        $challenge_id = intval($_POST['challenge_id'] ?? 0);
        if ($challenge_id > 0) {
            $stmt = $conn->prepare("DELETE FROM challenge_progress WHERE challenge_id = ?");
            $stmt->bind_param("i", $challenge_id);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare("DELETE FROM challenges WHERE challenge_id = ?");
            $stmt->bind_param("i", $challenge_id);
            if ($stmt->execute() && $stmt->affected_rows > 0) {
                $success = 'Challenge deleted successfully.';
            } elseif ($stmt->affected_rows === 0) {
                $error = 'Challenge not found.';
            } else {
                $error = 'Could not delete: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $error = 'Invalid challenge ID.';
        }
    }

    // PRG pattern — redirect to avoid re-POST on refresh
    $qs = $success ? '?msg=' . urlencode($success) : '?err=' . urlencode($error);
    header('Location: manage_challenges.php' . $qs);
    exit;
}

// Pick up flash messages from redirect
if (isset($_GET['msg'])) $success = htmlspecialchars($_GET['msg']);
if (isset($_GET['err'])) $error   = htmlspecialchars($_GET['err']);

/* ══════════════════════════════════════════
   FILTERS
══════════════════════════════════════════ */
$filter_diff   = $_GET['diff']   ?? '';
$filter_status = $_GET['status'] ?? '';
$search        = trim($_GET['q'] ?? '');

$where  = [];
$params = [];
$types  = '';

if ($filter_diff !== '') {
    $where[]  = 'difficulty = ?';
    $params[] = $filter_diff;
    $types   .= 's';
}
if ($filter_status === 'active') {
    $where[] = 'is_active = 1';
} elseif ($filter_status === 'inactive') {
    $where[] = 'is_active = 0';
}
if ($search !== '') {
    $where[]  = '(title LIKE ? OR description LIKE ?)';
    $like     = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $types   .= 'ss';
}

$sql = "SELECT c.*,
               (SELECT COUNT(*) FROM challenge_progress cp WHERE cp.challenge_id = c.challenge_id) AS attempts,
               (SELECT COUNT(*) FROM challenge_progress cp WHERE cp.challenge_id = c.challenge_id AND cp.completed = 1) AS completions
        FROM challenges c";
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY FIELD(c.difficulty, "easy", "medium", "hard"), c.challenge_id ASC';

$challenges = false;
if ($params) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $challenges = $stmt->get_result();
    $stmt->close();
} else {
    $challenges = $conn->query($sql);
}

$shown_count = ($challenges && $challenges !== false) ? $challenges->num_rows : 0;

// Totals for header pills
$total_all      = 0;
$res = $conn->query("SELECT COUNT(*) c FROM challenges");
if ($res) { $r = $res->fetch_assoc(); $total_all = $r['c']; $res->free(); }

$total_active   = 0;
$res = $conn->query("SELECT COUNT(*) c FROM challenges WHERE is_active=1");
if ($res) { $r = $res->fetch_assoc(); $total_active = $r['c']; $res->free(); }

$total_inactive = $total_all - $total_active;

$easy_c = 0; $med_c = 0; $hard_c = 0;
$res = $conn->query("SELECT difficulty, COUNT(*) c FROM challenges GROUP BY difficulty");
if ($res) {
    while ($r = $res->fetch_assoc()) {
        if ($r['difficulty'] === 'easy')       $easy_c = $r['c'];
        elseif ($r['difficulty'] === 'medium') $med_c  = $r['c'];
        else                                   $hard_c = $r['c'];
    }
    $res->free();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Challenges | SQL Academy</title>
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
        html, body { height: 100%; }
        body {
            background: var(--bg);
            font-family: 'Outfit', sans-serif;
            color: var(--text);
            min-height: 100vh;
            background-image:
                radial-gradient(ellipse at 10% 10%, rgba(34,211,238,0.07) 0, transparent 50%),
                radial-gradient(ellipse at 90% 85%, rgba(167,139,250,0.07) 0, transparent 50%);
        }
        body::before {
            content: ''; position: fixed; inset: 0;
            background-image:
                linear-gradient(rgba(34,211,238,0.02) 1px, transparent 1px),
                linear-gradient(90deg, rgba(34,211,238,0.02) 1px, transparent 1px);
            background-size: 40px 40px;
            pointer-events: none; z-index: 0;
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(14px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .fade-up  { animation: fadeUp 0.4s ease both; }
        .delay-1  { animation-delay: 0.05s; }
        .delay-2  { animation-delay: 0.10s; }
        .delay-3  { animation-delay: 0.15s; }

        /* ── NAVBAR (Simple: Welcome + Sign out) ── */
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
        .brand {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            text-decoration: none;
        }
        .brand-icon {
            width: 32px; height: 32px;
            background: linear-gradient(135deg, var(--orange), var(--pink));
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .brand-icon i { font-size: 0.8rem; color: #0a0f1a; }
        .brand-name {
            font-weight: 800;
            font-size: 1rem;
            background: linear-gradient(135deg, var(--orange), var(--pink));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .nav-right {
            display: flex;
            align-items: center;
            gap: 0.55rem;
        }
        .nav-welcome {
            color: var(--muted);
            font-size: 0.78rem;
            margin-right: 0.3rem;
        }
        .nav-welcome span {
            color: var(--orange);
            font-weight: 600;
        }
        .nav-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.32rem;
            padding: 0.34rem 0.85rem;
            border-radius: 7px;
            font-size: 0.76rem;
            font-weight: 600;
            text-decoration: none;
            border: 1px solid;
            transition: background 0.15s;
            background: transparent;
            cursor: pointer;
            line-height: 1;
            white-space: nowrap;
            color: var(--orange);
            border-color: rgba(251,146,60,0.28);
        }
        .nav-btn:hover {
            background: rgba(251,146,60,0.09);
            border-color: var(--orange);
            color: var(--orange);
        }
        .nav-btn i { font-size: 0.68rem; }

        /* Back button — now using orange theme (same as logout) */
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.38rem;
            padding: 0.42rem 1rem;
            border-radius: 8px;
            font-size: 0.78rem;
            font-weight: 600;
            text-decoration: none;
            color: var(--orange);
            border: 1px solid rgba(251,146,60,0.28);
            background: rgba(251,146,60,0.04);
            transition: 0.15s;
            margin-bottom: 1.5rem;
        }
        .back-btn:hover {
            background: rgba(251,146,60,0.1);
            border-color: var(--orange);
            color: var(--orange);
        }

        /* ── PAGE WRAP ── */
        .page-wrap {
            max-width: 1280px;
            margin: 0 auto;
            padding: 2.2rem 1.5rem 4rem;
            position: relative;
            z-index: 1;
        }

        /* ── PAGE HEADER ── */
        .page-header {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 1.5rem;
            margin-bottom: 1.8rem;
            flex-wrap: wrap;
        }
        .page-header h1 {
            font-size: clamp(1.5rem, 3vw, 2.1rem);
            font-weight: 800;
            line-height: 1.2;
        }
        .page-header h1 .grad {
            background: linear-gradient(135deg, var(--orange), var(--pink));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .page-header p {
            color: var(--dim);
            font-size: 0.88rem;
            margin-top: 0.25rem;
        }

        /* ── STAT PILLS ── */
        .stat-pills { display: flex; gap: 0.7rem; flex-wrap: wrap; margin-bottom: 1.5rem; }
        .stat-pill {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--bg2);
            border: 1px solid var(--border2);
            border-radius: 10px;
            padding: 0.65rem 1rem;
            font-size: 0.8rem;
        }
        .stat-pill .sp-val { font-family: 'JetBrains Mono', monospace; font-weight: 700; font-size: 1.1rem; }
        .stat-pill .sp-lbl { color: var(--muted); font-size: 0.69rem; text-transform: uppercase; letter-spacing: 0.08em; margin-top: 0.05rem; }
        .sp-orange .sp-val { color: var(--orange); }
        .sp-green  .sp-val { color: var(--green);  }
        .sp-red    .sp-val { color: var(--red);    }

        /* ── TOAST ── */
        .toast-bar {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            padding: 0.85rem 1.2rem;
            border-radius: 10px;
            font-size: 0.84rem;
            font-weight: 500;
            margin-bottom: 1.2rem;
            transition: opacity 0.5s;
        }
        .toast-bar.success { background: rgba(74,222,128,0.08); border: 1px solid rgba(74,222,128,0.22); color: var(--green); }
        .toast-bar.error   { background: rgba(248,113,113,0.08); border: 1px solid rgba(248,113,113,0.22); color: var(--red); }

        /* ── FILTER BAR ── */
        .filter-bar { display: flex; align-items: center; gap: 0.7rem; flex-wrap: wrap; margin-bottom: 1.2rem; }
        .filter-bar form { display: flex; align-items: center; gap: 0.7rem; flex-wrap: wrap; width: 100%; }
        .search-wrap { position: relative; flex: 1; min-width: 200px; }
        .search-wrap i { position: absolute; left: 0.8rem; top: 50%; transform: translateY(-50%); color: var(--muted); font-size: 0.82rem; pointer-events: none; }
        .search-input {
            width: 100%; background: var(--bg2); border: 1px solid var(--border2);
            border-radius: 8px; padding: 0.5rem 0.8rem 0.5rem 2.2rem;
            color: var(--text); font-family: 'Outfit', sans-serif; font-size: 0.83rem;
            outline: none; transition: border-color 0.15s;
        }
        .search-input::placeholder { color: var(--muted); }
        .search-input:focus { border-color: var(--orange); }

        .filter-select {
            background: var(--bg2); border: 1px solid var(--border2);
            border-radius: 8px; padding: 0.5rem 0.8rem;
            color: var(--text); font-family: 'Outfit', sans-serif; font-size: 0.83rem;
            outline: none; cursor: pointer; transition: border-color 0.15s;
        }
        .filter-select:focus { border-color: var(--orange); }
        .filter-select option { background: #0c1525; }

        /* ── BUTTONS ── */
        .btn {
            display: inline-flex; align-items: center; gap: 0.35rem;
            padding: 0.5rem 1rem; border-radius: 8px; font-size: 0.8rem;
            font-weight: 600; border: 1px solid; cursor: pointer;
            font-family: 'Outfit', sans-serif; text-decoration: none;
            transition: transform 0.13s, box-shadow 0.13s, background 0.13s;
            line-height: 1; white-space: nowrap;
        }
        .btn:hover { transform: translateY(-1px); }
        .btn-primary { background: linear-gradient(135deg,#0e7490,#0b6378); color:#fff; border-color: rgba(34,211,238,0.2); }
        .btn-primary:hover { box-shadow: 0 4px 14px rgba(8,145,178,0.3); color:#fff; }
        .btn-add  { background: linear-gradient(135deg,#b45309,#92400e); color:#fff; border-color: rgba(251,146,60,0.3); }
        .btn-add:hover { box-shadow: 0 4px 14px rgba(251,146,60,0.25); color:#fff; }
        .btn-ghost { background: transparent; color: var(--dim); border-color: var(--border2); }
        .btn-ghost:hover { background: rgba(255,255,255,0.04); color: var(--text); }
        .btn-danger { background: rgba(248,113,113,0.1); color: var(--red); border-color: rgba(248,113,113,0.25); }
        .btn-danger:hover { background: rgba(248,113,113,0.18); box-shadow: none; }
        .btn-sm { padding: 0.3rem 0.7rem; font-size: 0.73rem; }

        /* ── TABLE CARD ── */
        .table-card { background: var(--bg2); border: 1px solid var(--border2); border-radius: 14px; overflow: hidden; }
        .table-card-hd {
            display: flex; align-items: center; justify-content: space-between;
            padding: 1.1rem 1.4rem; border-bottom: 1px solid var(--border);
            background: rgba(255,255,255,0.015);
        }
        .table-card-hd-title { display: flex; align-items: center; gap: 0.45rem; font-size: 0.87rem; font-weight: 700; }
        .table-card-hd-title i { color: var(--orange); }

        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th {
            padding: 0.65rem 1rem; color: var(--muted); font-weight: 600;
            font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.08em;
            border-bottom: 1px solid var(--border); text-align: left; white-space: nowrap;
        }
        .data-table td {
            padding: 0.85rem 1rem; border-bottom: 1px solid var(--border);
            color: var(--text); vertical-align: middle; font-size: 0.83rem;
        }
        .data-table tr:last-child td { border-bottom: none; }
        .data-table tr:hover td { background: rgba(255,255,255,0.018); }

        .diff-badge { font-size: 0.62rem; font-weight: 700; padding: 0.14rem 0.55rem; border-radius: 4px; text-transform: uppercase; letter-spacing: 0.06em; white-space: nowrap; }
        .diff-easy   { background: rgba(74,222,128,0.1);  color: var(--green);  }
        .diff-medium { background: rgba(250,204,21,0.1);  color: var(--yellow); }
        .diff-hard   { background: rgba(248,113,113,0.1); color: var(--red);    }

        .status-dot { display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.75rem; font-weight: 600; }
        .dot { width: 7px; height: 7px; border-radius: 50%; flex-shrink: 0; }
        .dot-on  { background: var(--green); box-shadow: 0 0 6px rgba(74,222,128,0.5); }
        .dot-off { background: var(--muted); }

        .actions-cell { display: flex; align-items: center; gap: 0.4rem; flex-wrap: nowrap; }

        .pill { font-size: 0.61rem; font-weight: 700; padding: 0.18rem 0.65rem; border-radius: 99px; border: 1px solid; text-transform: uppercase; letter-spacing: 0.08em; }
        .pill-orange { background: rgba(251,146,60,0.08); color: var(--orange); border-color: rgba(251,146,60,0.22); }

        .empty-state { text-align: center; padding: 3rem 1rem; color: var(--muted); font-size: 0.85rem; }
        .empty-state i { font-size: 2.2rem; display: block; margin-bottom: 0.5rem; opacity: 0.25; }

        /* ── MODAL OVERLAY ── */
        .modal-overlay {
            display: none; position: fixed; inset: 0; z-index: 500;
            background: rgba(4,8,20,0.82); backdrop-filter: blur(6px);
            align-items: center; justify-content: center; padding: 1rem;
        }
        .modal-overlay.open { display: flex; }

        .modal-box {
            background: var(--bg2); border: 1px solid var(--border2);
            border-radius: 20px; width: 100%; max-width: 720px;
            max-height: 90vh; overflow-y: auto;
            animation: fadeUp 0.25s ease both;
        }
        .modal-hd {
            display: flex; align-items: center; justify-content: space-between;
            padding: 1.2rem 1.8rem; border-bottom: 1px solid var(--border);
            position: sticky; top: 0; background: var(--bg2); z-index: 10;
        }
        .modal-hd h2 { font-size: 1.1rem; font-weight: 700; display: flex; align-items: center; gap: 0.6rem; margin: 0; }
        .modal-hd h2 i { color: var(--orange); }
        .modal-close {
            background: none; border: none; color: var(--muted); cursor: pointer;
            font-size: 1.2rem; line-height: 1; padding: 0.2rem; transition: color 0.15s;
        }
        .modal-close:hover { color: var(--text); }
        .modal-body { padding: 1.8rem; }

        /* ── FORM SECTIONS ── */
        .form-section {
            background: var(--bg3); border: 1px solid var(--border);
            border-radius: 14px; padding: 1.2rem 1.5rem; margin-bottom: 1.4rem;
        }
        .form-section-title {
            font-size: 0.7rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.1em; color: var(--orange); margin-bottom: 1rem;
            display: flex; align-items: center; gap: 0.5rem;
        }
        .form-section-title i { font-size: 0.8rem; }

        .form-group { margin-bottom: 1.2rem; }
        .form-group:last-child { margin-bottom: 0; }
        .form-group label {
            display: block; font-size: 0.75rem; font-weight: 600;
            color: var(--dim); text-transform: uppercase; letter-spacing: 0.08em;
            margin-bottom: 0.5rem;
        }
        .form-group label .req { color: var(--orange); margin-left: 2px; }
        .form-group .hint { font-size: 0.7rem; color: var(--muted); margin-top: 0.3rem; }
        .form-control {
            width: 100%; background: var(--bg2); border: 1px solid var(--border2);
            border-radius: 10px; padding: 0.7rem 1rem;
            color: var(--text); font-family: 'Outfit', sans-serif; font-size: 0.85rem;
            outline: none; transition: border-color 0.15s;
        }
        .form-control:focus { border-color: var(--orange); box-shadow: 0 0 0 3px rgba(251,146,60,0.1); }
        .form-control::placeholder { color: var(--muted); }
        textarea.form-control { resize: vertical; min-height: 90px; }
        textarea.form-control.mono { font-family: 'JetBrains Mono', monospace; font-size: 0.8rem; min-height: 120px; line-height: 1.5; }
        select.form-control option { background: #0c1525; }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.2rem;
        }

        .modal-footer {
            display: flex; align-items: center; justify-content: flex-end; gap: 0.8rem;
            padding: 1.2rem 1.8rem; border-top: 1px solid var(--border);
            position: sticky; bottom: 0; background: var(--bg2); z-index: 10;
        }

        /* ── DELETE CONFIRM ── */
        .delete-overlay {
            display: none; position: fixed; inset: 0; z-index: 600;
            background: rgba(4,8,20,0.88); backdrop-filter: blur(6px);
            align-items: center; justify-content: center; padding: 1rem;
        }
        .delete-overlay.open { display: flex; }
        .delete-box {
            background: var(--bg2); border: 1px solid rgba(248,113,113,0.3);
            border-radius: 20px; width: 100%; max-width: 420px; padding: 2rem 1.8rem;
            text-align: center; animation: fadeUp 0.22s ease both;
        }
        .delete-box .di { font-size: 2.5rem; color: var(--red); margin-bottom: 0.8rem; opacity: 0.85; }
        .delete-box h3 { font-size: 1.1rem; font-weight: 700; margin-bottom: 0.5rem; }
        .delete-box p  { font-size: 0.82rem; color: var(--muted); margin-bottom: 1.4rem; line-height: 1.6; }
        .delete-challenge-name {
            display: inline-block; background: rgba(248,113,113,0.08);
            border: 1px solid rgba(248,113,113,0.2); border-radius: 8px;
            padding: 0.3rem 0.8rem; font-size: 0.85rem; color: var(--red);
            font-weight: 600; margin-bottom: 1rem; max-width: 100%; word-break: break-word;
        }
        .del-actions { display: flex; gap: 0.8rem; justify-content: center; }

        @media (max-width: 700px) {
            .form-row { grid-template-columns: 1fr; gap: 1rem; }
            .page-header { flex-direction: column; align-items: flex-start; }
            .top-nav { padding: 0 1rem; }
            .actions-cell { flex-wrap: wrap; }
            .modal-body { padding: 1.2rem; }
            .form-section { padding: 1rem; }
        }
    </style>
</head>
<body>

<!-- ══════ NAVBAR (simple welcome + sign out) ══════ -->
<nav class="top-nav">
    <div style="display:flex;align-items:center;gap:0.75rem;">
        <a class="brand" href="dashboard.php">
            <div class="brand-icon"><i class="bi bi-shield-fill"></i></div>
            <span class="brand-name">SQL Academy</span>
        </a>
    </div>
    <div class="nav-right">
        <span class="nav-welcome">Welcome, <span><?php echo $first_name; ?></span></span>
        <a href="../auth/logout.php" class="nav-btn">
            <i class="bi bi-box-arrow-right"></i> Sign out
        </a>
    </div>
</nav>

<!-- ══════ PAGE WRAP ══════ -->
<div class="page-wrap">
    <!-- Back to Dashboard button (orange theme, matches logout) -->
    <a href="dashboard.php" class="back-btn">
        <i class="bi bi-arrow-left-circle-fill"></i> Back to Dashboard
    </a>

    <!-- HEADER -->
    <div class="page-header fade-up">
        <div>
            <h1><span class="grad">Manage</span> Challenges</h1>
            <p>Add, edit, delete, or toggle challenges visible to students.</p>
        </div>
        <button class="btn btn-add" id="openAddBtn">
            <i class="bi bi-plus-lg"></i> Add Challenge
        </button>
    </div>

    <!-- TOAST -->
    <?php if ($success): ?>
        <div class="toast-bar success fade-up" id="toastMsg"><i class="bi bi-check-circle-fill"></i> <?php echo $success; ?></div>
    <?php elseif ($error): ?>
        <div class="toast-bar error fade-up" id="toastMsg"><i class="bi bi-exclamation-triangle-fill"></i> <?php echo $error; ?></div>
    <?php endif; ?>

    <!-- STAT PILLS -->
    <div class="stat-pills fade-up delay-1">
        <div class="stat-pill sp-orange">
            <div><div class="sp-val"><?php echo $total_all; ?></div><div class="sp-lbl">Total</div></div>
        </div>
        <div class="stat-pill sp-green">
            <div><div class="sp-val"><?php echo $total_active; ?></div><div class="sp-lbl">Active</div></div>
        </div>
        <div class="stat-pill sp-red">
            <div><div class="sp-val"><?php echo $total_inactive; ?></div><div class="sp-lbl">Inactive</div></div>
        </div>
        <div class="stat-pill" style="gap:1.2rem;">
            <div style="text-align:center;">
                <div class="sp-val" style="color:var(--green);font-size:0.95rem;"><?php echo $easy_c; ?></div>
                <div class="sp-lbl">Easy</div>
            </div>
            <div style="width:1px;background:var(--border);"></div>
            <div style="text-align:center;">
                <div class="sp-val" style="color:var(--yellow);font-size:0.95rem;"><?php echo $med_c; ?></div>
                <div class="sp-lbl">Medium</div>
            </div>
            <div style="width:1px;background:var(--border);"></div>
            <div style="text-align:center;">
                <div class="sp-val" style="color:var(--red);font-size:0.95rem;"><?php echo $hard_c; ?></div>
                <div class="sp-lbl">Hard</div>
            </div>
        </div>
    </div>

    <!-- FILTER BAR -->
    <div class="filter-bar fade-up delay-2">
        <form method="GET" action="manage_challenges.php">
            <div class="search-wrap">
                <i class="bi bi-search"></i>
                <input type="text" name="q" class="search-input"
                       placeholder="Search by title or description…"
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <select name="diff" class="filter-select">
                <option value=""       <?php if ($filter_diff==='')       echo 'selected'; ?>>All Difficulties</option>
                <option value="easy"   <?php if ($filter_diff==='easy')   echo 'selected'; ?>>Easy</option>
                <option value="medium" <?php if ($filter_diff==='medium') echo 'selected'; ?>>Medium</option>
                <option value="hard"   <?php if ($filter_diff==='hard')   echo 'selected'; ?>>Hard</option>
            </select>
            <select name="status" class="filter-select">
                <option value=""         <?php if ($filter_status==='')         echo 'selected'; ?>>All Status</option>
                <option value="active"   <?php if ($filter_status==='active')   echo 'selected'; ?>>Active Only</option>
                <option value="inactive" <?php if ($filter_status==='inactive') echo 'selected'; ?>>Inactive Only</option>
            </select>
            <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Filter</button>
            <?php if ($search || $filter_diff || $filter_status): ?>
                <a href="manage_challenges.php" class="btn btn-ghost"><i class="bi bi-x"></i> Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- TABLE -->
    <div class="table-card fade-up delay-3">
        <div class="table-card-hd">
            <span class="table-card-hd-title"><i class="bi bi-trophy"></i> Challenges</span>
            <span class="pill pill-orange"><?php echo $shown_count; ?> shown</span>
        </div>
        <div style="overflow-x:auto;">
            <?php if ($challenges && $shown_count > 0): ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:42px;">ID</th>
                        <th>Title</th>
                        <th>Difficulty</th>
                        <th>Status</th>
                        <th>Attempts</th>
                        <th>Solved</th>
                        <th>Created</th>
                        <th style="width:220px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($ch = $challenges->fetch_assoc()):
                    $d       = strtolower($ch['difficulty']);
                    $solve_r = $ch['attempts'] > 0 ? round($ch['completions'] / $ch['attempts'] * 100) : 0;
                ?>
                    <tr>
                        <td style="font-family:'JetBrains Mono',monospace;color:var(--muted);font-size:0.78rem;">
                            #<?php echo $ch['challenge_id']; ?>
                        </td>
                        <td>
                            <div style="font-weight:600;max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                <?php echo htmlspecialchars($ch['title']); ?>
                            </div>
                            <div style="font-size:0.72rem;color:var(--muted);margin-top:0.15rem;max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                <?php echo htmlspecialchars($ch['description']); ?>
                            </div>
                          </div>
                        </td>
                        <td><span class="diff-badge diff-<?php echo $d; ?>"><?php echo ucfirst($d); ?></span></td>
                        <td>
                            <span class="status-dot">
                                <span class="dot <?php echo $ch['is_active'] ? 'dot-on' : 'dot-off'; ?>"></span>
                                <?php echo $ch['is_active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                        </td>
                        <td style="font-family:'JetBrains Mono',monospace;color:var(--dim);"><?php echo $ch['attempts']; ?></td>
                        <td style="white-space:nowrap;">
                            <span style="font-family:'JetBrains Mono',monospace;color:var(--green);font-weight:600;"><?php echo $ch['completions']; ?></span>
                            <span style="font-size:0.7rem;color:var(--muted);"> (<?php echo $solve_r; ?>%)</span>
                        </td>
                        <td style="font-size:0.75rem;color:var(--muted);white-space:nowrap;"><?php echo date('M j, Y', strtotime($ch['created_at'])); ?></td>
                        <td>
                            <div class="actions-cell">
                                <!-- Edit button -->
                                <button class="btn btn-ghost btn-sm edit-challenge"
                                        data-id="<?php echo $ch['challenge_id']; ?>"
                                        data-title="<?php echo htmlspecialchars($ch['title'], ENT_QUOTES); ?>"
                                        data-description="<?php echo htmlspecialchars($ch['description'], ENT_QUOTES); ?>"
                                        data-difficulty="<?php echo $ch['difficulty']; ?>"
                                        data-query="<?php echo htmlspecialchars($ch['expected_query'] ?? '', ENT_QUOTES); ?>"
                                        data-rows="<?php echo intval($ch['expected_rows']); ?>">
                                    <i class="bi bi-pencil"></i> Edit
                                </button>
                                <!-- Toggle form -->
                                <form method="POST" action="manage_challenges.php" style="display:inline;">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="challenge_id" value="<?php echo $ch['challenge_id']; ?>">
                                    <button type="submit" class="btn btn-ghost btn-sm"
                                        style="color:<?php echo $ch['is_active'] ? 'var(--yellow)' : 'var(--green)'; ?>;
                                               border-color:<?php echo $ch['is_active'] ? 'rgba(250,204,21,0.25)' : 'rgba(74,222,128,0.25)'; ?>;">
                                        <i class="bi <?php echo $ch['is_active'] ? 'bi-eye-slash' : 'bi-eye'; ?>"></i>
                                        <?php echo $ch['is_active'] ? 'Hide' : 'Show'; ?>
                                    </button>
                                </form>
                                <!-- Delete button -->
                                <button class="btn btn-danger btn-sm delete-challenge"
                                        data-id="<?php echo $ch['challenge_id']; ?>"
                                        data-title="<?php echo htmlspecialchars($ch['title'], ENT_QUOTES); ?>">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; $challenges->free(); ?>
                </tbody>
            </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="bi bi-trophy"></i>
                    No challenges found<?php echo ($search || $filter_diff || $filter_status) ? ' matching your filters.' : '.'; ?>
                    <?php if (!$search && !$filter_diff && !$filter_status): ?>
                        <br>
                        <button class="btn btn-add" style="margin-top:1rem;" id="emptyAddBtn">
                            <i class="bi bi-plus-lg"></i> Add First Challenge
                        </button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div><!-- /page-wrap -->


<!-- ══════════════════════════════════════════
     ADD / EDIT MODAL
══════════════════════════════════════════ -->
<div class="modal-overlay" id="challenge-modal">
    <div class="modal-box">
        <div class="modal-hd">
            <h2 id="modal-title"><i class="bi bi-trophy"></i> Add Challenge</h2>
            <button class="modal-close" onclick="closeModal()" type="button"><i class="bi bi-x-lg"></i></button>
        </div>
        <form method="POST" action="manage_challenges.php" id="challenge-form">
            <div class="modal-body">
                <input type="hidden" name="action"       id="form-action"       value="add">
                <input type="hidden" name="challenge_id" id="form-challenge-id" value="">

                <!-- SECTION 1: Basic Info -->
                <div class="form-section">
                    <div class="form-section-title">
                        <i class="bi bi-info-circle"></i> Basic Information
                    </div>

                    <div class="form-group">
                        <label>Title <span class="req">*</span></label>
                        <input type="text" name="title" id="form-title" class="form-control"
                               placeholder="e.g. Find all Computer Science students" required maxlength="150">
                    </div>

                    <div class="form-group">
                        <label>Description <span class="req">*</span></label>
                        <textarea name="description" id="form-description" class="form-control"
                                  placeholder="Describe what the student needs to do…" required rows="3"></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Difficulty <span class="req">*</span></label>
                            <select name="difficulty" id="form-difficulty" class="form-control">
                                <option value="easy">🟢 Easy</option>
                                <option value="medium">🟡 Medium</option>
                                <option value="hard">🔴 Hard</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Expected Rows</label>
                            <input type="number" name="expected_rows" id="form-rows"
                                   class="form-control" placeholder="0" min="0">
                            <div class="hint">How many rows the correct query should return</div>
                        </div>
                    </div>
                </div>

                <!-- SECTION 2: Solution -->
                <div class="form-section">
                    <div class="form-section-title">
                        <i class="bi bi-code-square"></i> Expected Solution
                    </div>

                    <div class="form-group">
                        <label>Expected Query <span class="req">*</span></label>
                        <textarea name="expected_query" id="form-query" class="form-control mono"
                                  placeholder="SELECT * FROM students WHERE course = 'Computer Science';"
                                  required rows="5"></textarea>
                        <div class="hint">The correct SQL query students need to write</div>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeModal()">
                    <i class="bi bi-x"></i> Cancel
                </button>
                <button type="submit" class="btn btn-add" id="submit-btn">
                    <i class="bi bi-plus-lg"></i> Add Challenge
                </button>
            </div>
        </form>
    </div>
</div>


<!-- ══════════════════════════════════════════
     DELETE CONFIRM MODAL
══════════════════════════════════════════ -->
<div class="delete-overlay" id="delete-modal">
    <div class="delete-box">
        <div class="di"><i class="bi bi-trash3-fill"></i></div>
        <h3>Delete Challenge?</h3>
        <div class="delete-challenge-name" id="delete-challenge-name"></div>
        <p id="delete-msg">This will permanently remove the challenge and all student progress tied to it. This action cannot be undone.</p>
        <div class="del-actions">
            <button class="btn btn-ghost" type="button" onclick="closeDeleteModal()">
                <i class="bi bi-x"></i> Cancel
            </button>
            <form method="POST" action="manage_challenges.php" style="display:inline;" id="delete-form">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="challenge_id" id="delete-id" value="">
                <button type="submit" class="btn btn-danger">
                    <i class="bi bi-trash"></i> Yes, Delete
                </button>
            </form>
        </div>
    </div>
</div>

<script>
/* ═══════════════════════════════════
   MODAL ELEMENTS
═══════════════════════════════════ */
const modal = document.getElementById('challenge-modal');
const modalTitle = document.getElementById('modal-title');
const formAction = document.getElementById('form-action');
const formChallengeId = document.getElementById('form-challenge-id');
const formTitle = document.getElementById('form-title');
const formDescription = document.getElementById('form-description');
const formDifficulty = document.getElementById('form-difficulty');
const formQuery = document.getElementById('form-query');
const formRows = document.getElementById('form-rows');
const submitBtn = document.getElementById('submit-btn');
const challengeForm = document.getElementById('challenge-form');

function openAddModal() {
    modalTitle.innerHTML = '<i class="bi bi-plus-lg"></i> Add Challenge';
    formAction.value = 'add';
    formChallengeId.value = '';
    challengeForm.reset();
    submitBtn.innerHTML = '<i class="bi bi-plus-lg"></i> Add Challenge';
    modal.classList.add('open');
    setTimeout(() => formTitle.focus(), 100);
}

function openEditModal(id, title, desc, difficulty, query, rows) {
    modalTitle.innerHTML = '<i class="bi bi-pencil"></i> Edit Challenge';
    formAction.value = 'edit';
    formChallengeId.value = id;
    formTitle.value = title;
    formDescription.value = desc;
    formDifficulty.value = difficulty;
    formQuery.value = query;
    formRows.value = rows;
    submitBtn.innerHTML = '<i class="bi bi-check-lg"></i> Save Changes';
    modal.classList.add('open');
    setTimeout(() => formTitle.focus(), 100);
}

function closeModal() {
    modal.classList.remove('open');
}

/* ═══════════════════════════════════
   DELETE MODAL
═══════════════════════════════════ */
const deleteModal = document.getElementById('delete-modal');
const deleteIdField = document.getElementById('delete-id');
const deleteChallengeNameSpan = document.getElementById('delete-challenge-name');

function openDeleteModal(id, title) {
    deleteIdField.value = id;
    deleteChallengeNameSpan.textContent = title;
    deleteModal.classList.add('open');
}

function closeDeleteModal() {
    deleteModal.classList.remove('open');
}

/* ═══════════════════════════════════
   ATTACH EVENT LISTENERS
═══════════════════════════════════ */
// Add buttons
document.getElementById('openAddBtn').addEventListener('click', openAddModal);
const emptyAddBtn = document.getElementById('emptyAddBtn');
if (emptyAddBtn) emptyAddBtn.addEventListener('click', openAddModal);

// Edit buttons (dynamic)
document.querySelectorAll('.edit-challenge').forEach(btn => {
    btn.addEventListener('click', (e) => {
        const id = btn.getAttribute('data-id');
        const title = btn.getAttribute('data-title');
        const desc = btn.getAttribute('data-description');
        const difficulty = btn.getAttribute('data-difficulty');
        const query = btn.getAttribute('data-query');
        const rows = btn.getAttribute('data-rows');
        openEditModal(id, title, desc, difficulty, query, rows);
    });
});

// Delete buttons
document.querySelectorAll('.delete-challenge').forEach(btn => {
    btn.addEventListener('click', (e) => {
        const id = btn.getAttribute('data-id');
        const title = btn.getAttribute('data-title');
        openDeleteModal(id, title);
    });
});

// Close modals on backdrop click
modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
deleteModal.addEventListener('click', (e) => { if (e.target === deleteModal) closeDeleteModal(); });

// ESC key
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        closeModal();
        closeDeleteModal();
    }
});

// Auto-dismiss toast after 4 seconds and remove from DOM
const toast = document.getElementById('toastMsg');
if (toast) {
    setTimeout(() => {
        toast.style.transition = 'opacity 0.5s';
        toast.style.opacity = '0';
        setTimeout(() => {
            if (toast && toast.parentNode) toast.remove();
        }, 500);
    }, 4000);
}
</script>
</body>
</html>
<?php $conn->close(); ?>