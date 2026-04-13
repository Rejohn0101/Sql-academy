<?php
session_start();

require_once '../config/database.php';

// Guard: must be logged in as admin
if (!isset($_SESSION['admin_id']) || $_SESSION['admin_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$admin_name = htmlspecialchars($_SESSION['admin_name'] ?? 'Admin');
$first_name = explode(' ', $admin_name)[0];

$search = trim($_GET['search'] ?? '');

// Get total number of challenges (used for completion rate)
$total_challenges = 0;
$res = $conn->query("SELECT COUNT(*) AS total FROM challenges");
if ($res) { $r = $res->fetch_assoc(); $total_challenges = $r['total']; $res->free(); }

// Build student query – only from users and challenge_progress (no grades)
$where = ["u.role = 'student'"];
$params = [];
$types = '';

if ($search !== '') {
    $where[] = "(u.full_name LIKE ? OR u.username LIKE ? OR u.email LIKE ?)";
    $like = "%$search%";
    $params[] = $like; $params[] = $like; $params[] = $like;
    $types .= 'sss';
}

$sql = "SELECT 
            u.user_id,
            u.full_name,
            u.username,
            u.email,
            SUM(cp.completed) AS completed_challenges,
            MAX(cp.completed_at) AS last_activity
        FROM users u
        LEFT JOIN challenge_progress cp ON u.user_id = cp.user_id
        WHERE " . implode(' AND ', $where) . "
        GROUP BY u.user_id
        ORDER BY u.full_name ASC";

if ($params) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $students = $stmt->get_result();
    $stmt->close();
} else {
    $students = $conn->query($sql);
}

$total_students = $students ? $students->num_rows : 0;

// Overall stats (simple counts)
$total_completed_all = 0;
$res = $conn->query("SELECT SUM(completed) AS completed FROM challenge_progress");
if ($res) { $r = $res->fetch_assoc(); $total_completed_all = $r['completed'] ?? 0; $res->free(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Progress | SQL Academy</title>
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

        /* ── NAVBAR (simple welcome + sign out) ── */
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

        .stat-pills {
            display: flex;
            gap: 0.7rem;
            flex-wrap: wrap;
            margin-bottom: 1.5rem;
        }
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
        .stat-pill .sp-val {
            font-family: 'JetBrains Mono', monospace;
            font-weight: 700;
            font-size: 1.1rem;
        }
        .stat-pill .sp-lbl {
            color: var(--muted);
            font-size: 0.69rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            margin-top: 0.05rem;
        }
        .sp-orange .sp-val { color: var(--orange); }
        .sp-green  .sp-val { color: var(--green);  }

        .filter-bar {
            display: flex;
            align-items: center;
            gap: 0.7rem;
            flex-wrap: wrap;
            margin-bottom: 1.2rem;
        }
        .filter-bar form {
            display: flex;
            align-items: center;
            gap: 0.7rem;
            flex-wrap: wrap;
            width: 100%;
        }
        .search-wrap {
            position: relative;
            flex: 1;
            min-width: 200px;
        }
        .search-wrap i {
            position: absolute;
            left: 0.8rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--muted);
            font-size: 0.82rem;
            pointer-events: none;
        }
        .search-input {
            width: 100%;
            background: var(--bg2);
            border: 1px solid var(--border2);
            border-radius: 8px;
            padding: 0.5rem 0.8rem 0.5rem 2.2rem;
            color: var(--text);
            font-family: 'Outfit', sans-serif;
            font-size: 0.83rem;
            outline: none;
            transition: border-color 0.15s;
        }
        .search-input:focus {
            border-color: var(--orange);
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 600;
            border: 1px solid;
            cursor: pointer;
            font-family: 'Outfit', sans-serif;
            text-decoration: none;
            transition: transform 0.13s, box-shadow 0.13s, background 0.13s;
            line-height: 1;
            white-space: nowrap;
        }
        .btn-primary {
            background: linear-gradient(135deg, #0e7490, #0b6378);
            color: #fff;
            border-color: rgba(34,211,238,0.2);
        }
        .btn-primary:hover {
            box-shadow: 0 4px 14px rgba(8,145,178,0.3);
            color: #fff;
            transform: translateY(-1px);
        }
        .btn-ghost {
            background: transparent;
            color: var(--dim);
            border-color: var(--border2);
        }
        .btn-ghost:hover {
            background: rgba(255,255,255,0.04);
            color: var(--text);
            transform: translateY(-1px);
        }
        .btn-sm {
            padding: 0.3rem 0.7rem;
            font-size: 0.73rem;
        }

        .table-card {
            background: var(--bg2);
            border: 1px solid var(--border2);
            border-radius: 14px;
            overflow: hidden;
        }
        .table-card-hd {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1.1rem 1.4rem;
            border-bottom: 1px solid var(--border);
            background: rgba(255,255,255,0.015);
        }
        .table-card-hd-title {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            font-size: 0.87rem;
            font-weight: 700;
        }
        .table-card-hd-title i {
            color: var(--orange);
        }
        .pill {
            font-size: 0.61rem;
            font-weight: 700;
            padding: 0.18rem 0.65rem;
            border-radius: 99px;
            border: 1px solid;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }
        .pill-orange {
            background: rgba(251,146,60,0.08);
            color: var(--orange);
            border-color: rgba(251,146,60,0.22);
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        .data-table th {
            padding: 0.65rem 1rem;
            color: var(--muted);
            font-weight: 600;
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            border-bottom: 1px solid var(--border);
            text-align: left;
            white-space: nowrap;
        }
        .data-table td {
            padding: 0.85rem 1rem;
            border-bottom: 1px solid var(--border);
            color: var(--text);
            vertical-align: middle;
            font-size: 0.83rem;
        }
        .data-table tr:last-child td {
            border-bottom: none;
        }
        .data-table tr:hover td {
            background: rgba(255,255,255,0.018);
        }

        .progress-bar-bg {
            width: 100px;
            height: 6px;
            background: var(--bg3);
            border-radius: 3px;
            overflow: hidden;
            display: inline-block;
            margin-left: 8px;
        }
        .progress-bar-fill {
            height: 100%;
            background: var(--green);
            border-radius: 3px;
            width: 0%;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: var(--muted);
            font-size: 0.85rem;
        }
        .empty-state i {
            font-size: 2.2rem;
            display: block;
            margin-bottom: 0.5rem;
            opacity: 0.25;
        }

        /* Modal */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 500;
            background: rgba(4,8,20,0.82);
            backdrop-filter: blur(6px);
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .modal-overlay.open {
            display: flex;
        }
        .modal-box {
            background: var(--bg2);
            border: 1px solid var(--border2);
            border-radius: 20px;
            width: 100%;
            max-width: 800px;
            max-height: 85vh;
            overflow-y: auto;
            animation: fadeUp 0.25s ease both;
        }
        .modal-hd {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1.2rem 1.8rem;
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            background: var(--bg2);
            z-index: 10;
        }
        .modal-hd h2 {
            font-size: 1.1rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            margin: 0;
        }
        .modal-hd h2 i {
            color: var(--orange);
        }
        .modal-close {
            background: none;
            border: none;
            color: var(--muted);
            cursor: pointer;
            font-size: 1.2rem;
            line-height: 1;
            padding: 0.2rem;
            transition: color 0.15s;
        }
        .modal-close:hover {
            color: var(--text);
        }
        .modal-body {
            padding: 1.5rem;
        }
        .detail-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        .detail-table th,
        .detail-table td {
            padding: 0.6rem 0.8rem;
            border-bottom: 1px solid var(--border);
            text-align: left;
            font-size: 0.8rem;
        }
        .detail-table th {
            color: var(--muted);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            font-size: 0.68rem;
        }
        .badge-completed {
            background: rgba(74,222,128,0.1);
            color: var(--green);
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            font-size: 0.7rem;
        }
        .badge-pending {
            background: rgba(100,116,139,0.2);
            color: var(--dim);
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            font-size: 0.7rem;
        }
        .diff-badge {
            font-size: 0.62rem;
            font-weight: 700;
            padding: 0.14rem 0.55rem;
            border-radius: 4px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            white-space: nowrap;
        }
        .diff-easy   { background: rgba(74,222,128,0.1);  color: var(--green);  }
        .diff-medium { background: rgba(250,204,21,0.1);  color: var(--yellow); }
        .diff-hard   { background: rgba(248,113,113,0.1); color: var(--red);    }

        @media (max-width: 700px) {
            .page-header { flex-direction: column; align-items: flex-start; }
            .top-nav { padding: 0 1rem; }
            .data-table th, .data-table td { padding: 0.6rem; }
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
            <h1><span class="grad">Student</span> Progress</h1>
            <p>Monitor challenge completion across all students.</p>
        </div>
    </div>

    <div class="stat-pills fade-up delay-1">
        <div class="stat-pill sp-orange">
            <div><div class="sp-val"><?php echo $total_students; ?></div><div class="sp-lbl">Students</div></div>
        </div>
        <div class="stat-pill sp-green">
            <div><div class="sp-val"><?php echo $total_completed_all; ?></div><div class="sp-lbl">Total Completed</div></div>
        </div>
    </div>

    <div class="filter-bar fade-up delay-2">
        <form method="GET" action="student_progress.php">
            <div class="search-wrap">
                <i class="bi bi-search"></i>
                <input type="text" name="search" class="search-input" placeholder="Search by name, username, email..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Filter</button>
            <?php if ($search): ?>
                <a href="student_progress.php" class="btn btn-ghost"><i class="bi bi-x"></i> Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-card fade-up delay-3">
        <div class="table-card-hd">
            <span class="table-card-hd-title"><i class="bi bi-graph-up"></i> Student Performance</span>
            <span class="pill pill-orange"><?php echo $total_students; ?> shown</span>
        </div>
        <div style="overflow-x:auto;">
            <?php if ($students && $total_students > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Student</th><th>Email</th><th>Completed</th><th>Completion Rate</th><th>Last Activity</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($s = $students->fetch_assoc()):
                        $completed = (int)$s['completed_challenges'];
                        $completion_rate = $total_challenges > 0 ? round(($completed / $total_challenges) * 100, 1) : 0;
                        $last_activity = $s['last_activity'] ? date('M j, Y', strtotime($s['last_activity'])) : 'Never';
                    ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($s['full_name']); ?></strong><br><span style="font-size:0.7rem;color:var(--muted);">@<?php echo htmlspecialchars($s['username']); ?></span></td>
                            <td><?php echo htmlspecialchars($s['email']); ?></td>
                            <td><?php echo $completed; ?> / <?php echo $total_challenges; ?></td>
                            <td>
                                <?php echo $completion_rate; ?>%
                                <div class="progress-bar-bg"><div class="progress-bar-fill" style="width: <?php echo $completion_rate; ?>%;"></div></div>
                            </td>
                            <td><?php echo $last_activity; ?></td>
                            <td>
                                <button class="btn btn-ghost btn-sm view-details"
                                        data-id="<?php echo $s['user_id']; ?>"
                                        data-name="<?php echo htmlspecialchars($s['full_name'], ENT_QUOTES); ?>">
                                    <i class="bi bi-eye"></i> Details
                                </button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="bi bi-people"></i>
                    No students found<?php echo $search ? ' matching your search.' : '.'; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- DETAIL MODAL -->
<div class="modal-overlay" id="detailModal">
    <div class="modal-box">
        <div class="modal-hd">
            <h2><i class="bi bi-person-badge"></i> <span id="detailStudentName"></span> – Challenge Progress</h2>
            <button class="modal-close" onclick="closeDetailModal()"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="modal-body">
            <div id="detailContent">Loading...</div>
        </div>
    </div>
</div>

<script>
const detailModal = document.getElementById('detailModal');

function closeDetailModal() {
    detailModal.classList.remove('open');
}

async function showDetails(userId, studentName) {
    document.getElementById('detailStudentName').innerText = studentName;
    document.getElementById('detailContent').innerHTML = '<div style="text-align:center;padding:2rem;"><i class="bi bi-hourglass-split"></i> Loading...</div>';
    detailModal.classList.add('open');
    
    try {
        const response = await fetch('get_student_details.php?user_id=' + userId);
        const data = await response.json();
        if (data.success) {
            let html = '<table class="detail-table"><thead><tr><th>Challenge</th><th>Difficulty</th><th>Status</th><th>Completed At</th></tr></thead><tbody>';
            data.challenges.forEach(ch => {
                let statusBadge = ch.completed ? '<span class="badge-completed"><i class="bi bi-check-circle-fill"></i> Completed</span>' : '<span class="badge-pending"><i class="bi bi-clock"></i> Not attempted</span>';
                html += `<tr>
                            <td><strong>${escapeHtml(ch.title)}</strong><br><span style="font-size:0.7rem;color:var(--muted);">${escapeHtml(ch.description.substring(0, 60))}${ch.description.length > 60 ? '...' : ''}</span></td>
                            <td><span class="diff-badge diff-${ch.difficulty}">${ch.difficulty}</span></td>
                            <td>${statusBadge}</td>
                            <td>${ch.completed_at ? new Date(ch.completed_at).toLocaleDateString() : '—'}</td>
                         </tr>`;
            });
            html += '</tbody></table>';
            if (data.challenges.length === 0) html = '<p style="color:var(--muted);text-align:center;">No challenges found.</p>';
            document.getElementById('detailContent').innerHTML = html;
        } else {
            document.getElementById('detailContent').innerHTML = '<p style="color:var(--red);">Error loading details.</p>';
        }
    } catch (err) {
        document.getElementById('detailContent').innerHTML = '<p style="color:var(--red);">Network error.</p>';
    }
}

function escapeHtml(str) {
    if (!str) return '';
    return str.replace(/[&<>]/g, function(m) {
        if (m === '&') return '&amp;';
        if (m === '<') return '&lt;';
        if (m === '>') return '&gt;';
        return m;
    });
}

document.querySelectorAll('.view-details').forEach(btn => {
    btn.addEventListener('click', () => {
        showDetails(btn.dataset.id, btn.dataset.name);
    });
});

detailModal.addEventListener('click', (e) => { if (e.target === detailModal) closeDetailModal(); });
document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeDetailModal(); });
</script>
</body>
</html>
<?php $conn->close(); ?>