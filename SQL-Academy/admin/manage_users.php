<?php
session_start();

require_once '../config/database.php';

// Guard: must be logged in as admin
if (!isset($_SESSION['admin_id']) || $_SESSION['admin_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}
$admin_id = $_SESSION['admin_id'];
$admin_name = htmlspecialchars($_SESSION['admin_name'] ?? 'Admin');
$first_name = explode(' ', $admin_name)[0];

$success = '';
$error   = '';

/* ══════════════════════════════════════════
   HANDLE POST ACTIONS
══════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ── ADD USER ──
    if ($action === 'add') {
        $full_name = trim($_POST['full_name'] ?? '');
        $username  = trim($_POST['username'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $password  = $_POST['password'] ?? '';
        $role      = $_POST['role'] ?? 'student';

        if (empty($full_name) || empty($username) || empty($email) || empty($password)) {
            $error = 'All fields are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email address.';
        } elseif (strlen($password) < 4) {
            $error = 'Password must be at least 4 characters.';
        } else {
            // Check if username or email already exists
            $check = $conn->prepare("SELECT user_id FROM users WHERE username = ? OR email = ?");
            $check->bind_param("ss", $username, $email);
            $check->execute();
            $check->store_result();
            if ($check->num_rows > 0) {
                $error = 'Username or email already exists.';
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (full_name, username, email, password_hash, role) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sssss", $full_name, $username, $email, $hashed, $role);
                if ($stmt->execute()) {
                    $success = "User \"$full_name\" added successfully.";
                } else {
                    $error = 'Database error: ' . $stmt->error;
                }
                $stmt->close();
            }
            $check->close();
        }
    }

    // ── EDIT USER ──
    elseif ($action === 'edit') {
        $user_id    = intval($_POST['user_id'] ?? 0);
        $full_name  = trim($_POST['full_name'] ?? '');
        $username   = trim($_POST['username'] ?? '');
        $email      = trim($_POST['email'] ?? '');
        $role       = $_POST['role'] ?? 'student';

        if ($user_id <= 0) {
            $error = 'Invalid user ID.';
        } elseif (empty($full_name) || empty($username) || empty($email)) {
            $error = 'Full name, username, and email are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email address.';
        } else {
            // Check uniqueness excluding current user
            $check = $conn->prepare("SELECT user_id FROM users WHERE (username = ? OR email = ?) AND user_id != ?");
            $check->bind_param("ssi", $username, $email, $user_id);
            $check->execute();
            $check->store_result();
            if ($check->num_rows > 0) {
                $error = 'Username or email already exists.';
            } else {
                $stmt = $conn->prepare("UPDATE users SET full_name = ?, username = ?, email = ?, role = ? WHERE user_id = ?");
                $stmt->bind_param("ssssi", $full_name, $username, $email, $role, $user_id);
                if ($stmt->execute()) {
                    $success = "User updated successfully.";
                } else {
                    $error = 'Database error: ' . $stmt->error;
                }
                $stmt->close();
            }
            $check->close();
        }
    }

    // ── RESET PASSWORD ──
    elseif ($action === 'reset_password') {
        $user_id  = intval($_POST['user_id'] ?? 0);
        $new_pass = trim($_POST['new_password'] ?? '');
        if ($user_id <= 0) {
            $error = 'Invalid user ID.';
        } elseif (empty($new_pass) || strlen($new_pass) < 4) {
            $error = 'Password must be at least 4 characters.';
        } else {
            $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
            $stmt->bind_param("si", $hashed, $user_id);
            if ($stmt->execute()) {
                $success = 'Password reset successfully.';
            } else {
                $error = 'Database error: ' . $stmt->error;
            }
            $stmt->close();
        }
    }

    // ── DELETE USER ──
    elseif ($action === 'delete') {
        $user_id = intval($_POST['user_id'] ?? 0);
        if ($user_id <= 0) {
            $error = 'Invalid user ID.';
        } elseif ($user_id == $admin_id) {
            $error = 'You cannot delete your own account.';
        } else {
            // Foreign keys with ON DELETE CASCADE will handle related tables
            $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
            $stmt->bind_param("i", $user_id);
            if ($stmt->execute() && $stmt->affected_rows > 0) {
                $success = 'User deleted successfully.';
            } elseif ($stmt->affected_rows === 0) {
                $error = 'User not found.';
            } else {
                $error = 'Could not delete: ' . $stmt->error;
            }
            $stmt->close();
        }
    }

    // PRG pattern – redirect to avoid re-POST on refresh
    $qs = $success ? '?msg=' . urlencode($success) : '?err=' . urlencode($error);
    header('Location: manage_users.php' . $qs);
    exit;
}

// Flash messages from redirect
if (isset($_GET['msg'])) $success = htmlspecialchars($_GET['msg']);
if (isset($_GET['err'])) $error   = htmlspecialchars($_GET['err']);

/* ══════════════════════════════════════════
   FILTERS & PAGINATION
══════════════════════════════════════════ */
$search = trim($_GET['search'] ?? '');
$role_filter = $_GET['role'] ?? '';

$where = [];
$params = [];
$types = '';

if ($search !== '') {
    $where[] = '(full_name LIKE ? OR username LIKE ? OR email LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like; $params[] = $like; $params[] = $like;
    $types .= 'sss';
}
if ($role_filter !== '') {
    $where[] = 'role = ?';
    $params[] = $role_filter;
    $types .= 's';
}

$sql = "SELECT user_id, full_name, username, email, role, created_at FROM users";
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY user_id ASC';

$users = false;
if ($params) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $users = $stmt->get_result();
    $stmt->close();
} else {
    $users = $conn->query($sql);
}

$total_users = $users ? $users->num_rows : 0;

// Count totals for stats
$total_all = 0;
$res = $conn->query("SELECT COUNT(*) c FROM users");
if ($res) { $r = $res->fetch_assoc(); $total_all = $r['c']; $res->free(); }

$total_admins = 0;
$res = $conn->query("SELECT COUNT(*) c FROM users WHERE role = 'admin'");
if ($res) { $r = $res->fetch_assoc(); $total_admins = $r['c']; $res->free(); }

$total_students = $total_all - $total_admins;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users | SQL Academy</title>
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

        /* Back button (orange theme) */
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

        .page-wrap {
            max-width: 1280px;
            margin: 0 auto;
            padding: 2.2rem 1.5rem 4rem;
            position: relative;
            z-index: 1;
        }

        .page-header {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 1.5rem;
            margin-bottom: 1.8rem;
            flex-wrap: wrap;
        }
        .page-header h1 { font-size: clamp(1.5rem, 3vw, 2.1rem); font-weight: 800; line-height: 1.2; }
        .page-header h1 .grad {
            background: linear-gradient(135deg, var(--orange), var(--pink));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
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
            transition: opacity 0.5s;
        }
        .toast-bar.success { background: rgba(74,222,128,0.08); border: 1px solid rgba(74,222,128,0.22); color: var(--green); }
        .toast-bar.error   { background: rgba(248,113,113,0.08); border: 1px solid rgba(248,113,113,0.22); color: var(--red); }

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
        .search-input:focus { border-color: var(--orange); }
        .filter-select {
            background: var(--bg2); border: 1px solid var(--border2);
            border-radius: 8px; padding: 0.5rem 0.8rem;
            color: var(--text); font-family: 'Outfit', sans-serif; font-size: 0.83rem;
            outline: none; cursor: pointer;
        }
        .filter-select:focus { border-color: var(--orange); }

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

        .role-badge { font-size: 0.62rem; font-weight: 700; padding: 0.14rem 0.55rem; border-radius: 4px; text-transform: uppercase; letter-spacing: 0.06em; }
        .role-admin { background: rgba(251,146,60,0.1); color: var(--orange); }
        .role-student { background: rgba(34,211,238,0.1); color: var(--cyan); }

        .actions-cell { display: flex; align-items: center; gap: 0.4rem; flex-wrap: nowrap; }

        .empty-state { text-align: center; padding: 3rem 1rem; color: var(--muted); font-size: 0.85rem; }
        .empty-state i { font-size: 2.2rem; display: block; margin-bottom: 0.5rem; opacity: 0.25; }

        /* MODAL STYLES */
        .modal-overlay {
            display: none; position: fixed; inset: 0; z-index: 500;
            background: rgba(4,8,20,0.82); backdrop-filter: blur(6px);
            align-items: center; justify-content: center; padding: 1rem;
        }
        .modal-overlay.open { display: flex; }
        .modal-box {
            background: var(--bg2); border: 1px solid var(--border2);
            border-radius: 20px; width: 100%; max-width: 500px;
            max-height: 90vh; overflow-y: auto;
            animation: fadeUp 0.25s ease both;
        }
        .modal-hd {
            display: flex; align-items: center; justify-content: space-between;
            padding: 1.2rem 1.8rem; border-bottom: 1px solid var(--border);
            position: sticky; top: 0; background: var(--bg2);
        }
        .modal-hd h2 { font-size: 1.1rem; font-weight: 700; display: flex; align-items: center; gap: 0.6rem; margin: 0; }
        .modal-hd h2 i { color: var(--orange); }
        .modal-close {
            background: none; border: none; color: var(--muted); cursor: pointer;
            font-size: 1.2rem; line-height: 1; padding: 0.2rem; transition: color 0.15s;
        }
        .modal-close:hover { color: var(--text); }
        .modal-body { padding: 1.8rem; }
        .modal-footer {
            display: flex; align-items: center; justify-content: flex-end; gap: 0.8rem;
            padding: 1.2rem 1.8rem; border-top: 1px solid var(--border);
            position: sticky; bottom: 0; background: var(--bg2);
        }

        .form-group { margin-bottom: 1.2rem; }
        .form-group label {
            display: block; font-size: 0.75rem; font-weight: 600;
            color: var(--dim); text-transform: uppercase; letter-spacing: 0.08em;
            margin-bottom: 0.5rem;
        }
        .form-group label .req { color: var(--orange); margin-left: 2px; }
        .form-control {
            width: 100%; background: var(--bg2); border: 1px solid var(--border2);
            border-radius: 10px; padding: 0.7rem 1rem;
            color: var(--text); font-family: 'Outfit', sans-serif; font-size: 0.85rem;
            outline: none; transition: border-color 0.15s;
        }
        .form-control:focus { border-color: var(--orange); box-shadow: 0 0 0 3px rgba(251,146,60,0.1); }
        .form-control::placeholder { color: var(--muted); }
        select.form-control option { background: #0c1525; }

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
        .delete-user-name {
            display: inline-block; background: rgba(248,113,113,0.08);
            border: 1px solid rgba(248,113,113,0.2); border-radius: 8px;
            padding: 0.3rem 0.8rem; font-size: 0.85rem; color: var(--red);
            font-weight: 600; margin-bottom: 1rem;
        }
        .del-actions { display: flex; gap: 0.8rem; justify-content: center; }

        @media (max-width: 700px) {
            .page-header { flex-direction: column; align-items: flex-start; }
            .top-nav { padding: 0 1rem; }
            .actions-cell { flex-wrap: wrap; }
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

<div class="page-wrap">
    <!-- Back to Dashboard button -->
    <a href="dashboard.php" class="back-btn">
        <i class="bi bi-arrow-left-circle-fill"></i> Back to Dashboard
    </a>

    <div class="page-header fade-up">
        <div>
            <h1><span class="grad">Manage</span> Users</h1>
            <p>View, add, edit, and remove student & admin accounts.</p>
        </div>
        <button class="btn btn-add" id="openAddModalBtn">
            <i class="bi bi-person-plus"></i> Add User
        </button>
    </div>

    <?php if ($success): ?>
        <div class="toast-bar success fade-up" id="toastMsg"><i class="bi bi-check-circle-fill"></i> <?php echo $success; ?></div>
    <?php elseif ($error): ?>
        <div class="toast-bar error fade-up" id="toastMsg"><i class="bi bi-exclamation-triangle-fill"></i> <?php echo $error; ?></div>
    <?php endif; ?>

    <div class="stat-pills fade-up delay-1">
        <div class="stat-pill sp-orange">
            <div><div class="sp-val"><?php echo $total_all; ?></div><div class="sp-lbl">Total Users</div></div>
        </div>
        <div class="stat-pill sp-green">
            <div><div class="sp-val"><?php echo $total_admins; ?></div><div class="sp-lbl">Admins</div></div>
        </div>
        <div class="stat-pill sp-red">
            <div><div class="sp-val"><?php echo $total_students; ?></div><div class="sp-lbl">Students</div></div>
        </div>
    </div>

    <div class="filter-bar fade-up delay-2">
        <form method="GET" action="manage_users.php">
            <div class="search-wrap">
                <i class="bi bi-search"></i>
                <input type="text" name="search" class="search-input" placeholder="Search by name, username, email..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <select name="role" class="filter-select">
                <option value="">All Roles</option>
                <option value="admin"   <?php if ($role_filter === 'admin')   echo 'selected'; ?>>Admin</option>
                <option value="student" <?php if ($role_filter === 'student') echo 'selected'; ?>>Student</option>
            </select>
            <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Filter</button>
            <?php if ($search || $role_filter): ?>
                <a href="manage_users.php" class="btn btn-ghost"><i class="bi bi-x"></i> Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-card fade-up delay-3">
        <div class="table-card-hd">
            <span class="table-card-hd-title"><i class="bi bi-people"></i> Users</span>
            <span class="pill pill-orange"><?php echo $total_users; ?> shown</span>
        </div>
        <div style="overflow-x:auto;">
            <?php if ($users && $total_users > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr><th>ID</th><th>Full Name</th><th>Username</th><th>Email</th><th>Role</th><th>Created</th><th style="width:200px;">Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php while ($u = $users->fetch_assoc()): ?>
                        <tr>
                            <td style="font-family:'JetBrains Mono';color:var(--muted);">#<?php echo $u['user_id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($u['full_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($u['username']); ?></td>
                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                            <td><span class="role-badge role-<?php echo $u['role']; ?>"><?php echo ucfirst($u['role']); ?></span></td>
                            <td style="font-size:0.75rem;color:var(--muted);"><?php echo date('M j, Y', strtotime($u['created_at'])); ?></td>
                            <td class="actions-cell">
                                <button class="btn btn-ghost btn-sm edit-user"
                                        data-id="<?php echo $u['user_id']; ?>"
                                        data-name="<?php echo htmlspecialchars($u['full_name'], ENT_QUOTES); ?>"
                                        data-username="<?php echo htmlspecialchars($u['username'], ENT_QUOTES); ?>"
                                        data-email="<?php echo htmlspecialchars($u['email'], ENT_QUOTES); ?>"
                                        data-role="<?php echo $u['role']; ?>">
                                    <i class="bi bi-pencil"></i> Edit
                                </button>
                                <button class="btn btn-ghost btn-sm reset-pw"
                                        data-id="<?php echo $u['user_id']; ?>"
                                        data-name="<?php echo htmlspecialchars($u['full_name'], ENT_QUOTES); ?>">
                                    <i class="bi bi-key"></i> Reset PW
                                </button>
                                <?php if ($u['user_id'] != $admin_id): ?>
                                    <button class="btn btn-danger btn-sm delete-user"
                                            data-id="<?php echo $u['user_id']; ?>"
                                            data-name="<?php echo htmlspecialchars($u['full_name'], ENT_QUOTES); ?>">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                <?php else: ?>
                                    <span class="btn btn-ghost btn-sm disabled" style="opacity:0.4;"><i class="bi bi-lock"></i> Self</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="bi bi-people"></i>
                    No users found<?php echo ($search || $role_filter) ? ' matching your filters.' : '.'; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ADD/EDIT USER MODAL -->
<div class="modal-overlay" id="userModal">
    <div class="modal-box">
        <div class="modal-hd">
            <h2 id="modalTitle"><i class="bi bi-person-plus"></i> Add User</h2>
            <button class="modal-close" onclick="closeModal()"><i class="bi bi-x-lg"></i></button>
        </div>
        <form method="POST" action="manage_users.php" id="userForm">
            <div class="modal-body">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="user_id" id="formUserId" value="">
                <div class="form-group">
                    <label>Full Name <span class="req">*</span></label>
                    <input type="text" name="full_name" id="formFullName" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Username <span class="req">*</span></label>
                    <input type="text" name="username" id="formUsername" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Email <span class="req">*</span></label>
                    <input type="email" name="email" id="formEmail" class="form-control" required>
                </div>
                <div class="form-group" id="passwordGroup">
                    <label>Password <span class="req">*</span></label>
                    <input type="password" name="password" id="formPassword" class="form-control" placeholder="Min. 4 characters">
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <select name="role" id="formRole" class="form-control">
                        <option value="student">Student</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn btn-add" id="submitBtn">Add User</button>
            </div>
        </form>
    </div>
</div>

<!-- RESET PASSWORD MODAL -->
<div class="modal-overlay" id="resetPwModal">
    <div class="modal-box">
        <div class="modal-hd">
            <h2><i class="bi bi-key"></i> Reset Password</h2>
            <button class="modal-close" onclick="closeResetModal()"><i class="bi bi-x-lg"></i></button>
        </div>
        <form method="POST" action="manage_users.php" id="resetForm">
            <div class="modal-body">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" id="resetUserId">
                <div class="form-group">
                    <label>User</label>
                    <input type="text" id="resetUserName" class="form-control" disabled>
                </div>
                <div class="form-group">
                    <label>New Password <span class="req">*</span></label>
                    <input type="password" name="new_password" id="newPassword" class="form-control" placeholder="Min. 4 characters" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeResetModal()">Cancel</button>
                <button type="submit" class="btn btn-add">Reset Password</button>
            </div>
        </form>
    </div>
</div>

<!-- DELETE CONFIRM MODAL -->
<div class="delete-overlay" id="deleteModal">
    <div class="delete-box">
        <div class="di"><i class="bi bi-trash3-fill"></i></div>
        <h3>Delete User?</h3>
        <div class="delete-user-name" id="deleteUserName"></div>
        <p>This will permanently remove the user and all their data (progress, grades, etc.). This action cannot be undone.</p>
        <div class="del-actions">
            <button class="btn btn-ghost" onclick="closeDeleteModal()">Cancel</button>
            <form method="POST" action="manage_users.php" id="deleteForm">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="user_id" id="deleteUserId">
                <button type="submit" class="btn btn-danger">Yes, Delete</button>
            </form>
        </div>
    </div>
</div>

<script>
// Modals
const userModal = document.getElementById('userModal');
const resetModal = document.getElementById('resetPwModal');
const deleteModal = document.getElementById('deleteModal');

function openAddModal() {
    document.getElementById('modalTitle').innerHTML = '<i class="bi bi-person-plus"></i> Add User';
    document.getElementById('formAction').value = 'add';
    document.getElementById('formUserId').value = '';
    document.getElementById('userForm').reset();
    document.getElementById('passwordGroup').style.display = 'block';
    document.getElementById('submitBtn').innerHTML = '<i class="bi bi-plus-lg"></i> Add User';
    userModal.classList.add('open');
}

function openEditModal(id, name, username, email, role) {
    document.getElementById('modalTitle').innerHTML = '<i class="bi bi-pencil"></i> Edit User';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('formUserId').value = id;
    document.getElementById('formFullName').value = name;
    document.getElementById('formUsername').value = username;
    document.getElementById('formEmail').value = email;
    document.getElementById('formRole').value = role;
    document.getElementById('passwordGroup').style.display = 'none';
    document.getElementById('submitBtn').innerHTML = '<i class="bi bi-check-lg"></i> Save Changes';
    userModal.classList.add('open');
}

function closeModal() { userModal.classList.remove('open'); }

function openResetModal(id, name) {
    document.getElementById('resetUserId').value = id;
    document.getElementById('resetUserName').value = name;
    document.getElementById('newPassword').value = '';
    resetModal.classList.add('open');
}
function closeResetModal() { resetModal.classList.remove('open'); }

function openDeleteModal(id, name) {
    document.getElementById('deleteUserId').value = id;
    document.getElementById('deleteUserName').innerText = name;
    deleteModal.classList.add('open');
}
function closeDeleteModal() { deleteModal.classList.remove('open'); }

// Event listeners
document.getElementById('openAddModalBtn').addEventListener('click', openAddModal);

document.querySelectorAll('.edit-user').forEach(btn => {
    btn.addEventListener('click', () => {
        openEditModal(btn.dataset.id, btn.dataset.name, btn.dataset.username, btn.dataset.email, btn.dataset.role);
    });
});

document.querySelectorAll('.reset-pw').forEach(btn => {
    btn.addEventListener('click', () => {
        openResetModal(btn.dataset.id, btn.dataset.name);
    });
});

document.querySelectorAll('.delete-user').forEach(btn => {
    btn.addEventListener('click', () => {
        openDeleteModal(btn.dataset.id, btn.dataset.name);
    });
});

// Close on backdrop click
userModal.addEventListener('click', (e) => { if (e.target === userModal) closeModal(); });
resetModal.addEventListener('click', (e) => { if (e.target === resetModal) closeResetModal(); });
deleteModal.addEventListener('click', (e) => { if (e.target === deleteModal) closeDeleteModal(); });

// ESC key
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        closeModal(); closeResetModal(); closeDeleteModal();
    }
});

// Auto-dismiss toast
const toast = document.getElementById('toastMsg');
if (toast) {
    setTimeout(() => {
        toast.style.transition = 'opacity 0.5s';
        toast.style.opacity = '0';
        setTimeout(() => { if (toast && toast.parentNode) toast.remove(); }, 500);
    }, 4000);
}
</script>
</body>
</html>
<?php $conn->close(); ?>