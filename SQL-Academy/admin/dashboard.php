<?php
session_start();
require_once '../config/database.php';
if (!isset($_SESSION['admin_id']) || $_SESSION['admin_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$admin_name = htmlspecialchars($_SESSION['full_name'] ?? 'Admin');
$first_name = explode(' ', $admin_name)[0];

// ── Total registered users (students only) ──
$total_users = 0;
$res = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'student'");
if ($res) { $row = $res->fetch_assoc(); $total_users = $row['total']; $res->free(); }

// ── Total challenges ──
$total_challenges = 0;
$res = $conn->query("SELECT COUNT(*) as total FROM challenges");
if ($res) { $row = $res->fetch_assoc(); $total_challenges = $row['total']; $res->free(); }

// ── Active challenges ──
$active_challenges = 0;
$res = $conn->query("SELECT COUNT(*) as total FROM challenges WHERE is_active = 1");
if ($res) { $row = $res->fetch_assoc(); $active_challenges = $row['total']; $res->free(); }

// ── Total completions all-time ──
$total_completions = 0;
$res = $conn->query("SELECT COUNT(*) as total FROM challenge_progress WHERE completed = 1");
if ($res) { $row = $res->fetch_assoc(); $total_completions = $row['total']; $res->free(); }

// ── Queries today ──
$queries_today = 0;
$res = $conn->query("SELECT COUNT(*) as total FROM query_logs WHERE DATE(executed_at) = CURDATE()");
if ($res) { $row = $res->fetch_assoc(); $queries_today = $row['total']; $res->free(); }

// ── Completion rate ──
$completion_rate = 0;
if ($total_challenges > 0 && $total_users > 0) {
    $max_possible = $total_challenges * $total_users;
    $completion_rate = $max_possible > 0 ? round(($total_completions / $max_possible) * 100) : 0;
}

// ── Most attempted challenges ──
$hot_challenges = $conn->query("
    SELECT c.title, c.difficulty,
           COUNT(*) as attempts,
           SUM(cp.completed) as completions
    FROM challenge_progress cp
    JOIN challenges c ON cp.challenge_id = c.challenge_id
    GROUP BY cp.challenge_id
    ORDER BY attempts DESC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | SQL Academy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg:      #070c18;
            --bg2:     #0c1525;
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
                radial-gradient(ellipse at 90% 85%, rgba(167,139,250,0.07) 0, transparent 50%),
                radial-gradient(ellipse at 50% 50%, rgba(244,114,182,0.03) 0, transparent 60%);
        }
        body::before {
            content: '';
            position: fixed; inset: 0;
            background-image:
                linear-gradient(rgba(34,211,238,0.02) 1px, transparent 1px),
                linear-gradient(90deg, rgba(34,211,238,0.02) 1px, transparent 1px);
            background-size: 40px 40px;
            pointer-events: none; z-index: 0;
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
            flex-shrink: 0;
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
        .nav-welcome span { color: var(--orange); font-weight: 600; }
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
            transition: background 0.15s, box-shadow 0.15s;
            font-family: 'Outfit', sans-serif;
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

        /* ── PAGE ── */
        .page-wrap {
            max-width: 1280px; margin: 0 auto;
            padding: 2.4rem 1.5rem 4rem;
            position: relative; z-index: 1;
        }

        /* ── HERO ── */
        .hero { display: flex; align-items: flex-end; justify-content: space-between; gap: 2rem; margin-bottom: 2.4rem; flex-wrap: wrap; }
        .hero-text h1 { font-size: clamp(1.7rem, 3.5vw, 2.6rem); font-weight: 800; line-height: 1.18; margin-bottom: 0.4rem; }
        .hero-text h1 .grad { background: linear-gradient(135deg, var(--orange) 0%, var(--pink) 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .hero-text p { color: var(--dim); font-size: 0.93rem; max-width: 460px; line-height: 1.7; }
        .hero-date { display: flex; flex-direction: column; align-items: flex-end; gap: 0.15rem; flex-shrink: 0; }
        .hero-date .date-label { font-size: 0.65rem; text-transform: uppercase; letter-spacing: 0.12em; color: var(--muted); }
        .hero-date .date-val { font-family: 'JetBrains Mono', monospace; font-size: 0.83rem; color: var(--orange); font-weight: 600; }

        /* ── STAT CARDS ── */
        .stats-row { display: grid; grid-template-columns: repeat(5, 1fr); gap: 1rem; margin-bottom: 1.8rem; }
        .stat-card {
            background: var(--bg2); border: 1px solid var(--border2); border-radius: 14px;
            padding: 1.3rem 1.4rem; position: relative; overflow: hidden;
            transition: border-color 0.2s, transform 0.2s;
        }
        .stat-card:hover { border-color: rgba(251,146,60,0.3); transform: translateY(-2px); }
        .stat-card::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 2px; background: var(--sa); }
        .sa-orange { --sa: linear-gradient(90deg,#fb923c,#f97316); }
        .sa-cyan   { --sa: linear-gradient(90deg,#22d3ee,#06b6d4); }
        .sa-green  { --sa: linear-gradient(90deg,#4ade80,#16a34a); }
        .sa-pink   { --sa: linear-gradient(90deg,#f472b6,#db2777); }
        .sa-yellow { --sa: linear-gradient(90deg,#facc15,#eab308); }

        .stat-icon { font-size: 1rem; margin-bottom: 0.65rem; opacity: 0.65; }
        .sa-orange .stat-icon { color: var(--orange); }
        .sa-cyan   .stat-icon { color: var(--cyan);   }
        .sa-green  .stat-icon { color: var(--green);  }
        .sa-pink   .stat-icon { color: var(--pink);   }
        .sa-yellow .stat-icon { color: var(--yellow); }

        .stat-value { font-family: 'JetBrains Mono', monospace; font-size: 2rem; font-weight: 700; line-height: 1.1; margin-bottom: 0.18rem; }
        .sa-orange .stat-value { color: var(--orange); }
        .sa-cyan   .stat-value { color: var(--cyan);   }
        .sa-green  .stat-value { color: var(--green);  }
        .sa-pink   .stat-value { color: var(--pink);   }
        .sa-yellow .stat-value { color: var(--yellow); }

        .stat-label    { font-size: 0.67rem; text-transform: uppercase; letter-spacing: 0.11em; color: var(--muted); font-weight: 600; }
        .stat-sublabel { font-size: 0.71rem; color: var(--muted); margin-top: 0.32rem; }

        .prog-track { background: rgba(255,255,255,0.06); border-radius: 99px; height: 4px; overflow: hidden; margin-top: 0.5rem; }
        .prog-fill  { height: 100%; border-radius: 99px; }

        /* ── LAYOUT ── */
        .full-col { margin-bottom: 1.2rem; }

        /* ── CARD ── */
        .card { background: var(--bg2); border: 1px solid var(--border2); border-radius: 14px; overflow: hidden; }
        .card-hd {
            display: flex; align-items: center; justify-content: space-between;
            padding: 1.1rem 1.4rem; border-bottom: 1px solid var(--border);
            background: rgba(255,255,255,0.015);
        }
        .card-hd-title { display: flex; align-items: center; gap: 0.45rem; font-size: 0.87rem; font-weight: 700; color: var(--text); }
        .card-hd-title i { color: var(--orange); font-size: 0.88rem; }

        .pill { font-size: 0.61rem; font-weight: 700; padding: 0.18rem 0.65rem; border-radius: 99px; border: 1px solid; text-transform: uppercase; letter-spacing: 0.08em; }
        .pill-orange { background: rgba(251,146,60,0.08);  color: var(--orange); border-color: rgba(251,146,60,0.22); }
        .pill-green  { background: rgba(74,222,128,0.08);  color: var(--green);  border-color: rgba(74,222,128,0.22); }

        /* ── TABLE ── */
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th {
            padding: 0.6rem 1rem; color: var(--muted); font-weight: 600;
            font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.08em;
            border-bottom: 1px solid var(--border); text-align: left; white-space: nowrap;
        }
        .data-table td {
            padding: 0.75rem 1rem; border-bottom: 1px solid var(--border);
            color: var(--text); vertical-align: middle; font-size: 0.83rem;
        }
        .data-table tr:last-child td { border-bottom: none; }
        .data-table tr:hover td { background: rgba(255,255,255,0.02); }

        /* ── BADGES ── */
        .diff-badge { font-size: 0.62rem; font-weight: 700; padding: 0.14rem 0.55rem; border-radius: 4px; text-transform: uppercase; letter-spacing: 0.06em; white-space: nowrap; }
        .diff-easy   { background: rgba(74,222,128,0.1);  color: var(--green);  }
        .diff-medium { background: rgba(250,204,21,0.1);  color: var(--yellow); }
        .diff-hard   { background: rgba(248,113,113,0.1); color: var(--red);    }

        /* ── HUB ── */
        .hub-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; padding: 1rem 1.4rem 1.4rem; }
        .hub-item {
            display: flex; flex-direction: column; align-items: flex-start; gap: 0.45rem;
            padding: 1rem; border-radius: 10px;
            background: rgba(255,255,255,0.02); border: 1px solid var(--border);
            text-decoration: none; transition: background 0.15s, border-color 0.15s, transform 0.15s;
        }
        .hub-item:hover { background: rgba(251,146,60,0.06); border-color: rgba(251,146,60,0.3); transform: translateY(-2px); }
        .hub-icon { width: 32px; height: 32px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 0.88rem; }
        .hi-o { background: rgba(251,146,60,0.12);  color: var(--orange); }
        .hi-g { background: rgba(74,222,128,0.12);  color: var(--green);  }
        .hi-y { background: rgba(250,204,21,0.12);  color: var(--yellow); }
        .hi-c { background: rgba(34,211,238,0.12);  color: var(--cyan);   }
        .hub-name { font-size: 0.8rem; font-weight: 700; color: var(--text); }
        .hub-desc { font-size: 0.68rem; color: var(--muted); }

        .card-footer-link {
            display: block; text-align: center; padding: 0.8rem 1.4rem;
            font-size: 0.76rem; font-weight: 600; color: var(--orange);
            text-decoration: none; border-top: 1px solid var(--border);
            background: rgba(255,255,255,0.01); transition: background 0.15s;
        }
        .card-footer-link:hover { background: rgba(251,146,60,0.05); color: var(--orange); }

        .empty-state { text-align: center; padding: 2.2rem 1rem; color: var(--muted); font-size: 0.84rem; }
        .empty-state i { font-size: 1.8rem; display: block; margin-bottom: 0.4rem; opacity: 0.3; }

        /* ── TWO COL for hub + hot challenges ── */
        .two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 1.2rem; margin-bottom: 1.2rem; }

        /* ── RESPONSIVE ── */
        @media (max-width: 960px)  { .two-col { grid-template-columns: 1fr; } }
        @media (max-width: 800px)  { .stats-row { grid-template-columns: repeat(3, 1fr); } }
        @media (max-width: 700px)  { .stats-row { grid-template-columns: repeat(2, 1fr); } .hero { flex-direction: column; align-items: flex-start; } .hero-date { align-items: flex-start; } }
        @media (max-width: 440px)  { .stats-row { grid-template-columns: 1fr; } .top-nav { padding: 0 1rem; } .nav-welcome { display: none; } }
    </style>
</head>
<body>

<!-- ══════ NAVBAR ══════ -->
<nav class="top-nav">
    <a class="brand" href="#">
        <div class="brand-icon"><i class="bi bi-shield-fill"></i></div>
        <span class="brand-name">SQL Academy</span>
    </a>
    <div class="nav-right">
        <span class="nav-welcome">Welcome, <span><?php echo $first_name; ?></span></span>
        <a href="../auth/logout.php" class="nav-btn">
            <i class="bi bi-box-arrow-right"></i> Sign out
        </a>
    </div>
</nav>

<!-- ══════ PAGE ══════ -->
<div class="page-wrap">

    <!-- HERO -->
    <div class="hero fade-up">
        <div class="hero-text">
            <h1>Admin Overview, <span class="grad"><?php echo $first_name; ?></span>.</h1>
            <p>Here's a live snapshot of SQL Academy — students, challenges, query activity, and performance metrics all in one place.</p>
        </div>
        <div class="hero-date">
            <span class="date-label">Today</span>
            <span class="date-val" id="live-date"></span>
        </div>
    </div>

    <!-- ══ STAT CARDS ══ -->
    <div class="stats-row">
        <div class="stat-card sa-orange fade-up delay-1">
            <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
            <div class="stat-value"><?php echo $total_users; ?></div>
            <div class="stat-label">Students</div>
            <div class="stat-sublabel">Registered accounts</div>
        </div>
        <div class="stat-card sa-cyan fade-up delay-2">
            <div class="stat-icon"><i class="bi bi-trophy-fill"></i></div>
            <div class="stat-value"><?php echo $active_challenges; ?></div>
            <div class="stat-label">Active Challenges</div>
            <div class="stat-sublabel"><?php echo $total_challenges; ?> total published</div>
        </div>
        <div class="stat-card sa-green fade-up delay-3">
            <div class="stat-icon"><i class="bi bi-check2-all"></i></div>
            <div class="stat-value"><?php echo $total_completions; ?></div>
            <div class="stat-label">Completions</div>
            <div class="stat-sublabel">All-time solved</div>
        </div>
        <div class="stat-card sa-pink fade-up delay-4">
            <div class="stat-icon"><i class="bi bi-terminal-fill"></i></div>
            <div class="stat-value"><?php echo $queries_today; ?></div>
            <div class="stat-label">Queries Today</div>
            <div class="stat-sublabel">Playground activity</div>
        </div>
        <div class="stat-card sa-yellow fade-up delay-5">
            <div class="stat-icon"><i class="bi bi-bar-chart-line-fill"></i></div>
            <div class="stat-value"><?php echo $completion_rate; ?>%</div>
            <div class="stat-label">Completion Rate</div>
            <div class="prog-track">
                <div class="prog-fill" style="width:<?php echo $completion_rate; ?>%;background:linear-gradient(90deg,var(--yellow),var(--orange));"></div>
            </div>
        </div>
    </div>

    <!-- ══ ROW: Admin Hub + Hot Challenges ══ -->
    <div class="two-col fade-up delay-5">

        <!-- Admin Hub -->
        <div class="card">
            <div class="card-hd">
                <span class="card-hd-title"><i class="bi bi-grid-3x3-gap"></i> Admin Hub</span>
            </div>
            <div class="hub-grid">
                <a href="manage_challenges.php" class="hub-item">
                    <div class="hub-icon hi-o"><i class="bi bi-trophy"></i></div>
                    <div class="hub-name">Challenges</div>
                    <div class="hub-desc">Add, edit, toggle active</div>
                </a>
                <a href="manage_users.php" class="hub-item">
                    <div class="hub-icon hi-g"><i class="bi bi-people"></i></div>
                    <div class="hub-name">Users</div>
                    <div class="hub-desc">View &amp; manage students</div>
                </a>
                <a href="student_progress.php" class="hub-item">
                    <div class="hub-icon hi-y"><i class="bi bi-graph-up"></i></div>
                    <div class="hub-name">Progress</div>
                    <div class="hub-desc">Per-student analytics</div>
                </a>
                <a href="feedbacks.php" class="hub-item">
                    <div class="hub-icon hi-c"><i class="bi bi-chat-dots"></i></div>
                    <div class="hub-name">Feedbacks</div>
                    <div class="hub-desc">View &amp; manage user feedback</div>
                </a>
            </div>
        </div>

        <!-- Hot Challenges -->
        <div class="card">
            <div class="card-hd">
                <span class="card-hd-title"><i class="bi bi-fire"></i> Hot Challenges</span>
                <span class="pill pill-orange">Most attempted</span>
            </div>
            <div style="overflow-x:auto;">
                <?php if ($hot_challenges && $hot_challenges->num_rows > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Challenge</th>
                            <th>Diff</th>
                            <th>Attempts</th>
                            <th>Solved</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($hc = $hot_challenges->fetch_assoc()):
                        $d    = strtolower($hc['difficulty']);
                        $rate = $hc['attempts'] > 0 ? round($hc['completions'] / $hc['attempts'] * 100) : 0;
                    ?>
                        <tr>
                            <td style="max-width:190px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:600;">
                                <?php echo htmlspecialchars($hc['title']); ?>
                            </td>
                            <td><span class="diff-badge diff-<?php echo $d; ?>"><?php echo ucfirst($d); ?></span></td>
                            <td style="font-family:'JetBrains Mono',monospace;color:var(--dim);"><?php echo $hc['attempts']; ?></td>
                            <td style="white-space:nowrap;">
                                <span style="font-family:'JetBrains Mono',monospace;color:var(--green);font-weight:600;"><?php echo $hc['completions']; ?></span>
                                <span style="font-size:0.7rem;color:var(--muted);"> (<?php echo $rate; ?>%)</span>
                            </td>
                        </tr>
                    <?php endwhile; $hot_challenges->free(); ?>
                    </tbody>
                </table>
                <?php else: ?>
                    <div class="empty-state"><i class="bi bi-trophy"></i>No challenge data yet.</div>
                <?php endif; ?>
            </div>
            <a href="manage_challenges.php" class="card-footer-link">Manage challenges <i class="bi bi-arrow-right" style="font-size:0.7rem;"></i></a>
        </div>

    </div>

</div><!-- /page-wrap -->

<script>
(function(){
    const el = document.getElementById('live-date');
    if (!el) return;
    el.textContent = new Date().toLocaleDateString('en-US', { weekday:'short', month:'short', day:'numeric', year:'numeric' });
})();
</script>
</body>
</html>
<?php $conn->close(); ?>