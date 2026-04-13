<?php
// admin/feedbacks.php
session_start();
require_once '../config/database.php';

// Admin guard
if (!isset($_SESSION['admin_id']) || $_SESSION['admin_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$admin_name = htmlspecialchars($_SESSION['full_name'] ?? 'Admin');
$first_name = explode(' ', $admin_name)[0];

// Auto-detect primary key column
$pk_column = 'id'; // fallback
$check = $conn->query("SHOW COLUMNS FROM feedback");
if ($check) {
    while ($col = $check->fetch_assoc()) {
        if ($col['Key'] == 'PRI') {
            $pk_column = $col['Field'];
            break;
        }
    }
    $check->free();
}

// Handle single delete
$success = '';
$error = '';
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM feedback WHERE $pk_column = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $success = "Feedback deleted successfully.";
    } else {
        $error = "Error deleting feedback.";
    }
    $stmt->close();
    header("Location: feedbacks.php" . ($success ? "?msg=" . urlencode($success) : "?err=" . urlencode($error)));
    exit;
}

// Handle bulk delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_delete']) && isset($_POST['selected_ids'])) {
    $ids = array_map('intval', $_POST['selected_ids']);
    if (count($ids) > 0) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $conn->prepare("DELETE FROM feedback WHERE $pk_column IN ($placeholders)");
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        if ($stmt->execute()) {
            $success = count($ids) . " feedback entries deleted.";
        } else {
            $error = "Error during bulk delete.";
        }
        $stmt->close();
    } else {
        $error = "No feedback selected.";
    }
    header("Location: feedbacks.php" . ($success ? "?msg=" . urlencode($success) : "?err=" . urlencode($error)));
    exit;
}

// Flash messages from redirect
if (isset($_GET['msg'])) $success = htmlspecialchars($_GET['msg']);
if (isset($_GET['err'])) $error   = htmlspecialchars($_GET['err']);

// Fetch all feedbacks with user info
$feedbacks = [];
$sql = "
    SELECT 
        f.$pk_column as id,
        f.user_id,
        f.category,
        f.rating,
        f.message,
        f.created_at,
        u.full_name,
        u.username,
        u.email
    FROM feedback f
    LEFT JOIN users u ON f.user_id = u.user_id
    ORDER BY f.created_at DESC
";
$res = $conn->query($sql);
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $feedbacks[] = $row;
    }
    $res->free();
}

// Stats
$total = count($feedbacks);
$rated_count = 0;
$category_counts = ['bug' => 0, 'feature' => 0, 'improvement' => 0, 'other' => 0];
foreach ($feedbacks as $fb) {
    if (!empty($fb['rating']) && $fb['rating'] > 0) $rated_count++;
    $cat = isset($fb['category']) ? $fb['category'] : 'other';
    if (array_key_exists($cat, $category_counts)) $category_counts[$cat]++;
    else $category_counts['other']++;
}

// Truncate helper
function truncate_msg($text, $limit = 80) {
    $plain = strip_tags($text);
    if (mb_strlen($plain) <= $limit) return $plain;
    return mb_substr($plain, 0, $limit) . '…';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedbacks | Admin | SQL Academy</title>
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

        /* ── NAVBAR ── */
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
            background: linear-gradient(135deg, var(--orange), var(--pink));
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
        }
        .brand-icon i { font-size: 0.8rem; color: #0a0f1a; }
        .brand-name {
            font-weight: 800; font-size: 1rem;
            background: linear-gradient(135deg, var(--orange), var(--pink));
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }
        .nav-right { display: flex; align-items: center; gap: 0.55rem; }
        .nav-welcome { color: var(--muted); font-size: 0.78rem; margin-right: 0.3rem; }
        .nav-welcome span { color: var(--orange); font-weight: 600; }
        .nav-btn {
            display: inline-flex; align-items: center; gap: 0.32rem;
            padding: 0.34rem 0.85rem; border-radius: 7px; font-size: 0.76rem;
            font-weight: 600; text-decoration: none; border: 1px solid;
            transition: background 0.15s; background: transparent;
            cursor: pointer; line-height: 1; white-space: nowrap;
            color: var(--orange); border-color: rgba(251,146,60,0.28);
        }
        .nav-btn:hover { background: rgba(251,146,60,0.09); border-color: var(--orange); color: var(--orange); }
        .nav-btn i { font-size: 0.68rem; }

        .back-btn {
            display: inline-flex; align-items: center; gap: 0.38rem;
            padding: 0.42rem 1rem; border-radius: 8px; font-size: 0.78rem;
            font-weight: 600; text-decoration: none; color: var(--orange);
            border: 1px solid rgba(251,146,60,0.28); background: rgba(251,146,60,0.04);
            transition: 0.15s; margin-bottom: 1.5rem;
        }
        .back-btn:hover { background: rgba(251,146,60,0.1); border-color: var(--orange); color: var(--orange); }

        .page-wrap {
            max-width: 1280px; margin: 0 auto;
            padding: 2.2rem 1.5rem 4rem;
            position: relative; z-index: 1;
        }
        .page-header {
            display: flex; align-items: flex-end; justify-content: space-between;
            gap: 1.5rem; margin-bottom: 1.8rem; flex-wrap: wrap;
        }
        .page-header h1 { font-size: clamp(1.5rem, 3vw, 2.1rem); font-weight: 800; line-height: 1.2; }
        .page-header h1 .grad {
            background: linear-gradient(135deg, var(--orange), var(--pink));
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }
        .page-header p { color: var(--dim); font-size: 0.88rem; margin-top: 0.25rem; }

        .stat-pills { display: flex; gap: 0.7rem; flex-wrap: wrap; margin-bottom: 1.5rem; }
        .stat-pill {
            display: flex; align-items: center; gap: 0.5rem;
            background: var(--bg2); border: 1px solid var(--border2);
            border-radius: 10px; padding: 0.65rem 1rem; font-size: 0.8rem;
        }
        .stat-pill .sp-val { font-family: 'JetBrains Mono', monospace; font-weight: 700; font-size: 1.1rem; }
        .stat-pill .sp-lbl { color: var(--muted); font-size: 0.69rem; text-transform: uppercase; letter-spacing: 0.08em; margin-top: 0.05rem; }
        .sp-orange .sp-val { color: var(--orange); }
        .sp-green  .sp-val { color: var(--green);  }
        .sp-red    .sp-val { color: var(--red);    }

        .toast-bar {
            display: flex; align-items: center; gap: 0.65rem;
            padding: 0.85rem 1.2rem; border-radius: 10px;
            font-size: 0.84rem; font-weight: 500; margin-bottom: 1.2rem;
        }
        .toast-bar.success { background: rgba(74,222,128,0.08); border: 1px solid rgba(74,222,128,0.22); color: var(--green); }
        .toast-bar.error   { background: rgba(248,113,113,0.08); border: 1px solid rgba(248,113,113,0.22); color: var(--red); }

        .table-card { background: var(--bg2); border: 1px solid var(--border2); border-radius: 14px; overflow: hidden; }
        .table-card-hd {
            display: flex; align-items: center; justify-content: space-between;
            padding: 1.1rem 1.4rem; border-bottom: 1px solid var(--border);
            background: rgba(255,255,255,0.015);
        }
        .table-card-hd-title { display: flex; align-items: center; gap: 0.45rem; font-size: 0.87rem; font-weight: 700; }
        .table-card-hd-title i { color: var(--orange); }
        .pill { font-size: 0.61rem; font-weight: 700; padding: 0.18rem 0.65rem; border-radius: 99px; border: 1px solid; text-transform: uppercase; letter-spacing: 0.08em; }
        .pill-orange { background: rgba(251,146,60,0.08); color: var(--orange); border-color: rgba(251,146,60,0.22); }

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

        .category-badge {
            font-size: 0.62rem; font-weight: 700; padding: 0.14rem 0.55rem;
            border-radius: 4px; text-transform: uppercase; letter-spacing: 0.06em; display: inline-block;
        }
        .cat-bug         { background: rgba(248,113,113,0.1);  color: var(--red);    }
        .cat-feature     { background: rgba(167,139,250,0.1);  color: var(--purple); }
        .cat-improvement { background: rgba(34,211,238,0.1);   color: var(--cyan);   }
        .cat-other       { background: rgba(100,116,139,0.2);  color: var(--dim);    }

        .rating-stars { color: var(--yellow); letter-spacing: 2px; font-size: 0.85rem; white-space: nowrap; }

        /* message preview in table */
        .msg-preview {
            color: var(--dim);
            font-size: 0.8rem;
            max-width: 260px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            display: block;
        }
        .msg-has-more {
            color: var(--orange);
            font-size: 0.7rem;
            font-weight: 600;
            white-space: nowrap;
            cursor: pointer;
            background: none;
            border: none;
            padding: 0;
            font-family: 'Outfit', sans-serif;
            display: inline-flex;
            align-items: center;
            gap: 3px;
            margin-top: 3px;
            transition: opacity 0.15s;
        }
        .msg-has-more:hover { opacity: 0.75; }

        .btn {
            display: inline-flex; align-items: center; gap: 0.35rem;
            padding: 0.5rem 1rem; border-radius: 8px; font-size: 0.8rem;
            font-weight: 600; border: 1px solid; cursor: pointer;
            font-family: 'Outfit', sans-serif; text-decoration: none;
            transition: transform 0.13s, background 0.13s; line-height: 1; white-space: nowrap;
        }
        .btn:hover { transform: translateY(-1px); }
        .btn-danger { background: rgba(248,113,113,0.1); color: var(--red); border-color: rgba(248,113,113,0.25); }
        .btn-danger:hover { background: rgba(248,113,113,0.18); }
        .btn-view { background: rgba(251,146,60,0.08); color: var(--orange); border-color: rgba(251,146,60,0.25); }
        .btn-view:hover { background: rgba(251,146,60,0.16); }
        .btn-ghost { background: transparent; color: var(--dim); border-color: var(--border2); }
        .btn-ghost:hover { background: rgba(255,255,255,0.04); color: var(--text); }
        .btn-sm { padding: 0.3rem 0.7rem; font-size: 0.73rem; }

        .actions-cell { display: flex; align-items: center; gap: 0.4rem; flex-wrap: nowrap; }

        .empty-state { text-align: center; padding: 3rem 1rem; color: var(--muted); font-size: 0.85rem; }
        .empty-state i { font-size: 2.2rem; display: block; margin-bottom: 0.5rem; opacity: 0.25; }

        /* ─── DELETE MODAL ─── */
        .delete-overlay {
            display: none; position: fixed; inset: 0; z-index: 600;
            background: rgba(4,8,20,0.88); backdrop-filter: blur(6px);
            align-items: center; justify-content: center; padding: 1rem;
        }
        .delete-overlay.open { display: flex; }
        .delete-box {
            background: var(--bg2); border: 1px solid rgba(248,113,113,0.3);
            border-radius: 20px; width: 100%; max-width: 420px;
            padding: 2rem 1.8rem; text-align: center;
            animation: fadeUp 0.22s ease both;
        }
        .delete-box .di { font-size: 2.5rem; color: var(--red); margin-bottom: 0.8rem; opacity: 0.85; }
        .delete-box h3 { font-size: 1.1rem; font-weight: 700; margin-bottom: 0.5rem; }
        .delete-box p { font-size: 0.82rem; color: var(--muted); margin-bottom: 1.4rem; line-height: 1.6; }
        .del-actions { display: flex; gap: 0.8rem; justify-content: center; }

        /* ─── VIEW MESSAGE MODAL ─── */
        .view-overlay {
            display: none; position: fixed; inset: 0; z-index: 600;
            background: rgba(4,8,20,0.88); backdrop-filter: blur(6px);
            align-items: center; justify-content: center; padding: 1rem;
        }
        .view-overlay.open { display: flex; }

        @keyframes modalIn {
            from { opacity: 0; transform: translateY(18px) scale(0.97); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }
        .view-box {
            background: var(--bg2); border: 1px solid var(--border2);
            border-radius: 20px; width: 100%; max-width: 560px;
            animation: modalIn 0.26s cubic-bezier(.22,.68,0,1.1) both;
            overflow: hidden;
        }
        .view-hd {
            padding: 1.2rem 1.5rem;
            border-bottom: 1px solid var(--border);
            display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem;
        }
        .view-hd-meta { display: flex; flex-direction: column; gap: 0.28rem; }
        .view-hd-label {
            font-size: 0.62rem; text-transform: uppercase; letter-spacing: 0.12em;
            color: var(--orange); font-weight: 700;
        }
        .view-hd-title { font-size: 1rem; font-weight: 700; color: var(--text); }
        .view-hd-sub { font-size: 0.76rem; color: var(--muted); }
        .view-close {
            background: rgba(255,255,255,0.05); border: 1px solid var(--border2);
            border-radius: 8px; width: 30px; height: 30px;
            display: flex; align-items: center; justify-content: center;
            color: var(--muted); cursor: pointer; flex-shrink: 0;
            transition: background 0.15s, color 0.15s;
        }
        .view-close:hover { background: rgba(255,255,255,0.09); color: var(--text); }
        .view-close i { font-size: 0.85rem; }

        .view-meta-row {
            display: flex; align-items: center; gap: 1rem;
            padding: 0.9rem 1.5rem; border-bottom: 1px solid var(--border);
            flex-wrap: wrap; background: rgba(255,255,255,0.01);
        }
        .view-meta-item { display: flex; align-items: center; gap: 0.4rem; font-size: 0.77rem; color: var(--dim); }
        .view-meta-item i { font-size: 0.72rem; color: var(--muted); }
        .view-meta-item strong { color: var(--text); font-weight: 600; }

        .view-body { padding: 1.4rem 1.5rem; }
        .view-body-label {
            font-size: 0.67rem; text-transform: uppercase; letter-spacing: 0.1em;
            color: var(--muted); font-weight: 700; margin-bottom: 0.6rem;
            display: flex; align-items: center; gap: 0.35rem;
        }
        .view-body-label i { font-size: 0.65rem; }
        .view-message-content {
            background: rgba(255,255,255,0.03); border: 1px solid var(--border2);
            border-radius: 10px; padding: 1.1rem 1.2rem;
            font-size: 0.87rem; color: var(--text); line-height: 1.75;
            white-space: pre-wrap; word-break: break-word;
            max-height: 320px; overflow-y: auto;
        }
        .view-message-content::-webkit-scrollbar { width: 4px; }
        .view-message-content::-webkit-scrollbar-track { background: transparent; }
        .view-message-content::-webkit-scrollbar-thumb { background: var(--border2); border-radius: 99px; }

        .view-footer {
            padding: 1rem 1.5rem; border-top: 1px solid var(--border);
            display: flex; justify-content: flex-end;
            background: rgba(255,255,255,0.01);
        }

        @media (max-width: 700px) {
            .page-header { flex-direction: column; align-items: flex-start; }
            .top-nav { padding: 0 1rem; }
            .actions-cell { flex-wrap: wrap; }
            .view-meta-row { gap: 0.6rem; }
        }
    </style>
</head>
<body>

<!-- NAVBAR -->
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

<div class="page-wrap">
    <a href="dashboard.php" class="back-btn">
        <i class="bi bi-arrow-left-circle-fill"></i> Back to Dashboard
    </a>

    <div class="page-header fade-up">
        <div>
            <h1><span class="grad">User</span> Feedbacks</h1>
            <p>View and manage feedback submitted by students and guests.</p>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="toast-bar success fade-up" id="toastMsg"><i class="bi bi-check-circle-fill"></i> <?php echo $success; ?></div>
    <?php elseif ($error): ?>
        <div class="toast-bar error fade-up" id="toastMsg"><i class="bi bi-exclamation-triangle-fill"></i> <?php echo $error; ?></div>
    <?php endif; ?>

    <div class="stat-pills fade-up delay-1">
        <div class="stat-pill sp-orange">
            <div><div class="sp-val"><?php echo $total; ?></div><div class="sp-lbl">Total</div></div>
        </div>
        <div class="stat-pill sp-green">
            <div><div class="sp-val"><?php echo $rated_count; ?></div><div class="sp-lbl">Rated</div></div>
        </div>
        <div class="stat-pill sp-red">
            <div><div class="sp-val"><?php echo $category_counts['bug']; ?></div><div class="sp-lbl">Bugs</div></div>
        </div>
        <div class="stat-pill">
            <div><div class="sp-val"><?php echo $category_counts['feature']; ?></div><div class="sp-lbl">Features</div></div>
        </div>
        <div class="stat-pill">
            <div><div class="sp-val"><?php echo $category_counts['improvement']; ?></div><div class="sp-lbl">Improvements</div></div>
        </div>
    </div>

    <div class="table-card fade-up delay-2">
        <?php if ($total > 0): ?>
        <form method="POST" id="bulkForm">
        <?php endif; ?>
        <div class="table-card-hd">
            <span class="table-card-hd-title"><i class="bi bi-chat-dots"></i> All submissions</span>
            <?php if ($total > 0): ?>
                <button type="button" class="btn btn-danger btn-sm" id="bulkDeleteBtn" disabled onclick="openBulkDeleteModal()">
                    <i class="bi bi-trash3"></i> Delete Selected
                </button>
            <?php endif; ?>
        </div>
        <div style="overflow-x:auto;">
            <?php if ($total > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="width:30px;"><input type="checkbox" id="selectAllCheckbox" class="select-all"></th>
                            <th>ID</th>
                            <th>User</th>
                            <th>Category</th>
                            <th>Rating</th>
                            <th>Message</th>
                            <th>Submitted</th>
                            <th style="width:110px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($feedbacks as $fb):
                            $id = $fb['id'] ?? 0;
                            if (!$id) continue;

                            $cat = isset($fb['category']) ? $fb['category'] : 'other';
                            $catClass = match($cat) {
                                'bug'         => 'cat-bug',
                                'feature'     => 'cat-feature',
                                'improvement' => 'cat-improvement',
                                default       => 'cat-other'
                            };

                            $userDisplay = '';
                            if (!empty($fb['full_name']))   $userDisplay = htmlspecialchars($fb['full_name']);
                            elseif (!empty($fb['username'])) $userDisplay = htmlspecialchars($fb['username']);
                            else                             $userDisplay = 'Anonymous';
                            if (!empty($fb['email']))
                                $userDisplay .= ' (' . htmlspecialchars($fb['email']) . ')';

                            $rating      = isset($fb['rating']) ? (int)$fb['rating'] : 0;
                            $rawMessage  = isset($fb['message']) ? $fb['message'] : '';
                            $msgLen      = mb_strlen(strip_tags($rawMessage));
                            $preview     = truncate_msg($rawMessage, 80);
                            $hasMore     = $msgLen > 80;

                            // JSON-safe full message for JS
                            $msgForJs    = htmlspecialchars($rawMessage, ENT_QUOTES, 'UTF-8');

                            $created     = isset($fb['created_at']) ? date('M j, Y g:i A', strtotime($fb['created_at'])) : 'Unknown';
                            $createdFull = isset($fb['created_at']) ? date('F j, Y \a\t g:i A', strtotime($fb['created_at'])) : 'Unknown';
                        ?>
                        <tr>
                            <td><input type="checkbox" name="selected_ids[]" value="<?php echo $id; ?>" class="row-checkbox"></td>
                            <td><?php echo $id; ?></td>
                            <td style="max-width:200px; overflow:hidden; text-overflow:ellipsis;">
                                <?php echo $userDisplay; ?>
                                <?php if (empty($fb['user_id'])): ?>
                                    <span style="font-size:0.65rem; color:#94a3b8;">(guest)</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="category-badge <?php echo $catClass; ?>"><?php echo ucfirst($cat); ?></span></td>
                            <td class="rating-stars">
                                <?php echo $rating > 0 ? str_repeat('★', $rating) . str_repeat('☆', 5 - $rating) : '—'; ?>
                            </td>
                            <td>
                                <span class="msg-preview"><?php echo htmlspecialchars($preview); ?></span>
                                <?php if ($hasMore): ?>
                                    <button
                                        class="msg-has-more view-msg-trigger"
                                        data-id="<?php echo $id; ?>"
                                        data-user="<?php echo htmlspecialchars($userDisplay, ENT_QUOTES); ?>"
                                        data-cat="<?php echo htmlspecialchars(ucfirst($cat), ENT_QUOTES); ?>"
                                        data-rating="<?php echo $rating; ?>"
                                        data-created="<?php echo htmlspecialchars($createdFull, ENT_QUOTES); ?>"
                                        data-message="<?php echo $msgForJs; ?>"
                                    >
                                        <i class="bi bi-arrow-right-circle" style="font-size:0.68rem;"></i> Read more
                                    </button>
                                <?php endif; ?>
                            </td>
                            <td style="white-space:nowrap;"><?php echo $created; ?></td>
                            <td class="actions-cell">
                                <button
                                    class="btn btn-view btn-sm view-msg-trigger"
                                    data-id="<?php echo $id; ?>"
                                    data-user="<?php echo htmlspecialchars($userDisplay, ENT_QUOTES); ?>"
                                    data-cat="<?php echo htmlspecialchars(ucfirst($cat), ENT_QUOTES); ?>"
                                    data-rating="<?php echo $rating; ?>"
                                    data-created="<?php echo htmlspecialchars($createdFull, ENT_QUOTES); ?>"
                                    data-message="<?php echo $msgForJs; ?>"
                                    title="View full message"
                                >
                                    <i class="bi bi-eye"></i>
                                </button>
                                <button
                                    class="btn btn-danger btn-sm delete-feedback"
                                    data-id="<?php echo $id; ?>"
                                    data-user="<?php echo addslashes($userDisplay); ?>"
                                    title="Delete"
                                >
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="bi bi-chat-dots"></i>
                    No feedback submissions yet.
                </div>
            <?php endif; ?>
        </div>
        <?php if ($total > 0): ?>
        </form>
        <?php endif; ?>
    </div>
</div>

<!-- ═══════════════════════════════════════════ -->
<!-- BULK DELETE CONFIRMATION MODAL              -->
<!-- ═══════════════════════════════════════════ -->
<div class="delete-overlay" id="bulkDeleteModal">
    <div class="delete-box">
        <div class="di"><i class="bi bi-trash3-fill"></i></div>
        <h3>Delete Selected Feedback?</h3>
        <p id="bulkDeleteInfo">This will permanently remove the selected feedback entries. This action cannot be undone.</p>
        <div class="del-actions">
            <button class="btn btn-ghost" onclick="closeBulkDeleteModal()">Cancel</button>
            <button class="btn btn-danger" id="confirmBulkDeleteBtn">
                <i class="bi bi-trash3"></i> Yes, Delete All
            </button>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════ -->
<!-- VIEW MESSAGE MODAL                          -->
<!-- ═══════════════════════════════════════════ -->
<div class="view-overlay" id="viewModal">
    <div class="view-box">
        <div class="view-hd">
            <div class="view-hd-meta">
                <span class="view-hd-label"><i class="bi bi-envelope-open" style="margin-right:4px;"></i>Feedback Entry</span>
                <div class="view-hd-title" id="viewUser">—</div>
                <div class="view-hd-sub" id="viewCreated">—</div>
            </div>
            <button class="view-close" id="closeViewModal" aria-label="Close">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="view-meta-row">
            <div class="view-meta-item">
                <i class="bi bi-tag"></i>
                <span>Category: <strong id="viewCat">—</strong></span>
            </div>
            <div class="view-meta-item">
                <i class="bi bi-star"></i>
                <span>Rating: <strong id="viewRating">—</strong></span>
            </div>
            <div class="view-meta-item">
                <i class="bi bi-hash"></i>
                <span>ID: <strong id="viewId">—</strong></span>
            </div>
        </div>

        <div class="view-body">
            <div class="view-body-label">
                <i class="bi bi-chat-square-text"></i> Message
            </div>
            <div class="view-message-content" id="viewMessage"></div>
        </div>

        <div class="view-footer">
            <button class="btn btn-ghost btn-sm" id="closeViewModalFooter">
                <i class="bi bi-x" style="font-size:0.75rem;"></i> Close
            </button>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════ -->
<!-- DELETE CONFIRMATION MODAL                   -->
<!-- ═══════════════════════════════════════════ -->
<div class="delete-overlay" id="deleteModal">
    <div class="delete-box">
        <div class="di"><i class="bi bi-trash3-fill"></i></div>
        <h3>Delete Feedback?</h3>
        <div class="delete-user-name" id="deleteFeedbackInfo"></div>
        <p>This will permanently remove this feedback entry. This action cannot be undone.</p>
        <div class="del-actions">
            <button class="btn btn-ghost" onclick="closeDeleteModal()">Cancel</button>
            <a href="#" id="confirmDeleteBtn" class="btn btn-danger">Yes, Delete</a>
        </div>
    </div>
</div>

<script>
// ─── Select all / bulk button ─────────────────────────
const selectAll     = document.getElementById('selectAllCheckbox');
const rowChecks     = document.querySelectorAll('.row-checkbox');
const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
const bulkForm      = document.getElementById('bulkForm');

function updateBulkButton() {
    if (bulkDeleteBtn) {
        bulkDeleteBtn.disabled = !Array.from(rowChecks).some(cb => cb.checked);
    }
}
if (selectAll) {
    selectAll.addEventListener('change', function() {
        rowChecks.forEach(cb => cb.checked = selectAll.checked);
        updateBulkButton();
    });
}
rowChecks.forEach(cb => cb.addEventListener('change', updateBulkButton));
updateBulkButton();

// ─── Bulk delete modal ────────────────────────────────
const bulkDeleteModal    = document.getElementById('bulkDeleteModal');
const bulkDeleteInfo     = document.getElementById('bulkDeleteInfo');
const confirmBulkDelBtn  = document.getElementById('confirmBulkDeleteBtn');

function openBulkDeleteModal() {
    const selected = Array.from(rowChecks).filter(cb => cb.checked).length;
    if (selected === 0) return;
    bulkDeleteInfo.textContent =
        `You are about to permanently delete ${selected} feedback entr${selected === 1 ? 'y' : 'ies'}. This action cannot be undone.`;
    bulkDeleteModal.classList.add('open');
}
function closeBulkDeleteModal() {
    bulkDeleteModal.classList.remove('open');
}
confirmBulkDelBtn.addEventListener('click', function() {
    // Inject a hidden field so PHP sees bulk_delete, then submit
    const hidden = document.createElement('input');
    hidden.type  = 'hidden';
    hidden.name  = 'bulk_delete';
    hidden.value = '1';
    bulkForm.appendChild(hidden);
    bulkForm.submit();
});
bulkDeleteModal.addEventListener('click', e => { if (e.target === bulkDeleteModal) closeBulkDeleteModal(); });

// ─── Single delete modal ──────────────────────────────
let deleteId = null;
const deleteModal        = document.getElementById('deleteModal');
const deleteFeedbackInfo = document.getElementById('deleteFeedbackInfo');
const confirmDeleteBtn   = document.getElementById('confirmDeleteBtn');

document.querySelectorAll('.delete-feedback').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.preventDefault();
        deleteId = this.dataset.id;
        deleteFeedbackInfo.innerText = this.dataset.user + ' (ID: ' + deleteId + ')';
        deleteModal.classList.add('open');
    });
});
function closeDeleteModal() { deleteModal.classList.remove('open'); deleteId = null; }
confirmDeleteBtn.addEventListener('click', function(e) {
    e.preventDefault();
    if (deleteId) window.location.href = 'feedbacks.php?delete=' + deleteId;
});
deleteModal.addEventListener('click', e => { if (e.target === deleteModal) closeDeleteModal(); });

// ─── View message modal ───────────────────────────────
const viewModal    = document.getElementById('viewModal');
const viewUser     = document.getElementById('viewUser');
const viewCreated  = document.getElementById('viewCreated');
const viewCat      = document.getElementById('viewCat');
const viewRating   = document.getElementById('viewRating');
const viewId       = document.getElementById('viewId');
const viewMessage  = document.getElementById('viewMessage');

function openViewModal(btn) {
    viewId.textContent      = '#' + btn.dataset.id;
    viewUser.textContent    = btn.dataset.user;
    viewCreated.textContent = btn.dataset.created;
    viewCat.textContent     = btn.dataset.cat;
    const rating            = parseInt(btn.dataset.rating) || 0;
    viewRating.textContent  = rating > 0
        ? '★'.repeat(rating) + '☆'.repeat(5 - rating) + '  (' + rating + '/5)'
        : 'Not rated';
    viewMessage.textContent = btn.dataset.message;
    viewModal.classList.add('open');
}
function closeViewModal() { viewModal.classList.remove('open'); }

document.querySelectorAll('.view-msg-trigger').forEach(btn => {
    btn.addEventListener('click', function() { openViewModal(this); });
});
document.getElementById('closeViewModal').addEventListener('click', closeViewModal);
document.getElementById('closeViewModalFooter').addEventListener('click', closeViewModal);
viewModal.addEventListener('click', e => { if (e.target === viewModal) closeViewModal(); });

// ─── ESC closes any open modal ────────────────────────
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') { closeDeleteModal(); closeBulkDeleteModal(); closeViewModal(); }
});

// ─── Auto-dismiss toast ───────────────────────────────
const toast = document.getElementById('toastMsg');
if (toast) {
    setTimeout(() => {
        toast.style.transition = 'opacity 0.5s';
        toast.style.opacity    = '0';
        setTimeout(() => { if (toast && toast.parentNode) toast.remove(); }, 500);
    }, 4000);
}
</script>
</body>
</html>
<?php $conn->close(); ?>