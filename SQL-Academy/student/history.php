<?php
// student/history.php
require_once '../auth/auth_check.php';
requireStudent();
require_once '../config/database.php';

$user_id = $_SESSION['user_id'];

// Pagination setup
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$limit = 15;
$offset = ($page - 1) * $limit;

// Count total logs for this user
$count_stmt = $conn->prepare("SELECT COUNT(*) as total FROM query_logs WHERE user_id = ?");
$count_stmt->bind_param("i", $user_id);
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_rows = $count_result->fetch_assoc()['total'];
$count_stmt->close();
$total_pages = ceil($total_rows / $limit);

// Fetch logs for current page
$query = "SELECT log_id, query_text, query_type, execution_time_ms, rows_affected, executed_at 
          FROM query_logs 
          WHERE user_id = ? 
          ORDER BY executed_at DESC 
          LIMIT ? OFFSET ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("iii", $user_id, $limit, $offset);
$stmt->execute();
$logs = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Query History | SQL Academy</title>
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
            --green:   #4ade80;
            --yellow:  #facc15;
            --red:     #f87171;
            --text:    #e2e8f0;
            --muted:   #64748b;
            --dim:     #94a3b8;
            --nav-h:   54px;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background: var(--bg);
            font-family: 'Outfit', sans-serif;
            color: var(--text);
            background-image: radial-gradient(ellipse at 15% 20%, rgba(34,211,238,0.05) 0, transparent 55%),
                              radial-gradient(ellipse at 85% 80%, rgba(167,139,250,0.05) 0, transparent 55%);
            min-height: 100vh;
        }

        /* Scrollbar */
        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { background: var(--bg2); }
        ::-webkit-scrollbar-thumb { background: rgba(34,211,238,0.22); border-radius: 4px; }

        /* Navbar (identical to practice.php) */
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
            background: linear-gradient(135deg, var(--cyan), var(--purple));
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .brand-icon i { font-size: 0.8rem; color: #0a0f1a; }
        .brand-name {
            font-weight: 800;
            font-size: 1rem;
            background: linear-gradient(135deg, var(--cyan), var(--purple));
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
        }
        .nav-btn i { font-size: 0.68rem; }
        .nav-btn-signout {
            border-color: rgba(34,211,238,0.28);
            color: var(--cyan);
        }
        .nav-btn-signout:hover {
            background: rgba(34,211,238,0.09);
            border-color: var(--cyan);
        }

        /* Page layout */
        .container-custom {
            max-width: 1280px;
            margin: 0 auto;
            padding: 2rem 1.5rem 4rem;
        }

        /* Back button */
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.38rem;
            padding: 0.42rem 1rem;
            border-radius: 8px;
            font-size: 0.78rem;
            font-weight: 600;
            text-decoration: none;
            color: var(--cyan);
            border: 1px solid rgba(34,211,238,0.28);
            background: rgba(34,211,238,0.04);
            transition: 0.15s;
            margin-bottom: 1.5rem;
        }
        .back-btn:hover {
            background: rgba(34,211,238,0.1);
            border-color: var(--cyan);
        }

        /* Hero */
        .hero h1 {
            font-size: clamp(1.8rem, 4vw, 2.6rem);
            font-weight: 800;
            margin-bottom: 0.5rem;
        }
        .hero .grad {
            background: linear-gradient(135deg, var(--cyan), var(--purple));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .hero p {
            color: var(--dim);
            font-size: 0.95rem;
            margin-bottom: 1.5rem;
        }

        /* Table card */
        .table-card {
            background: var(--bg2);
            border: 1px solid var(--border2);
            border-radius: 16px;
            overflow: hidden;
            padding: 1.5rem;
        }
        .table-custom {
            width: 100%;
            font-size: 0.85rem;
            border-collapse: collapse;
        }
        .table-custom th {
            background: #152331;
            color: var(--cyan);
            font-weight: 600;
            padding: 0.75rem 0.8rem;
            border-bottom: 1px solid rgba(34,211,238,0.2);
        }
        .table-custom td {
            padding: 0.7rem 0.8rem;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            color: var(--dim);
            vertical-align: middle;
        }
        .table-custom tr:hover td {
            background: rgba(255,255,255,0.02);
        }
        .query-preview {
            max-width: 380px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.8rem;
            color: var(--purple);
        }
        .badge-query-type {
            display: inline-block;
            padding: 0.2rem 0.55rem;
            border-radius: 6px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }
        .badge-select { background: rgba(34,211,238,0.1); color: var(--cyan); }
        .badge-insert { background: rgba(74,222,128,0.1); color: var(--green); }
        .badge-update { background: rgba(250,204,21,0.1); color: var(--yellow); }
        .badge-delete { background: rgba(248,113,113,0.1); color: var(--red); }

        /* Pagination */
        .pagination .page-link {
            background: transparent;
            border: 1px solid rgba(34,211,238,0.2);
            color: var(--cyan);
            margin: 0 2px;
            border-radius: 8px;
            font-size: 0.8rem;
            padding: 0.4rem 0.8rem;
        }
        .pagination .page-link:hover {
            background: rgba(34,211,238,0.1);
            border-color: var(--cyan);
        }
        .pagination .active .page-link {
            background: var(--cyan);
            border-color: var(--cyan);
            color: #0B1120;
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--muted);
        }
        .empty-state i {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            opacity: 0.4;
        }
        .btn-outline-cyan {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.5rem 1rem;
            border-radius: 40px;
            font-size: 0.8rem;
            font-weight: 600;
            text-decoration: none;
            color: var(--cyan);
            border: 1px solid rgba(34,211,238,0.28);
            background: rgba(34,211,238,0.04);
            transition: 0.15s;
        }
        .btn-outline-cyan:hover {
            background: rgba(34,211,238,0.1);
            border-color: var(--cyan);
        }
    </style>
</head>
<body>

<!-- Navbar (identical to practice.php) -->
<nav class="top-nav">
    <a class="brand" href="#">
        <div class="brand-icon"><i class="bi bi-terminal-fill"></i></div>
        <span class="brand-name">SQL Academy</span>
    </a>
    <div class="nav-right">
        <span class="nav-welcome">Welcome, <span><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Student'); ?></span></span>
        <a href="../auth/logout.php" class="nav-btn nav-btn-signout">
            <i class="bi bi-box-arrow-right"></i> Sign out
        </a>
    </div>
</nav>

<div class="container-custom">
    <!-- Back button -->
    <a href="dashboard.php" class="back-btn">
        <i class="bi bi-arrow-left-circle-fill"></i> Back to Dashboard
    </a>

    <!-- Hero -->
    <div class="hero mb-4">
        <h1>Query <span class="grad">History</span></h1>
        <p>Review all SQL queries you have executed in the playground.</p>
    </div>

    <!-- History table card -->
    <div class="table-card">
        <?php if ($logs && $logs->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-custom">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Query</th>
                            <th>Type</th>
                            <th>Time (ms)</th>
                            <th>Rows</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($log = $logs->fetch_assoc()): 
                            $type = strtoupper($log['query_type']);
                            $badgeClass = '';
                            if ($type === 'SELECT') $badgeClass = 'badge-select';
                            elseif ($type === 'INSERT') $badgeClass = 'badge-insert';
                            elseif ($type === 'UPDATE') $badgeClass = 'badge-update';
                            elseif ($type === 'DELETE') $badgeClass = 'badge-delete';
                            else $badgeClass = 'badge-select';
                        ?>
                            <tr>
                                <td><?php echo date('M j, Y H:i', strtotime($log['executed_at'])); ?></td>
                                <td class="query-preview" title="<?php echo htmlspecialchars($log['query_text']); ?>">
                                    <?php echo htmlspecialchars($log['query_text']); ?>
                                </td>
                                <td><span class="badge-query-type <?php echo $badgeClass; ?>"><?php echo htmlspecialchars($type); ?></span></td>
                                <td><?php echo $log['execution_time_ms']; ?> ms</td>
                                <td><?php echo $log['rows_affected']; ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <nav class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                            <li class="page-item"><a class="page-link" href="?page=<?php echo $page-1; ?>">Previous</a></li>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        <?php if ($page < $total_pages): ?>
                            <li class="page-item"><a class="page-link" href="?page=<?php echo $page+1; ?>">Next</a></li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="bi bi-clock-history"></i>
                <p>No query history found. Start practicing to see your queries here.</p>
                <a href="practice.php" class="btn-outline-cyan"><i class="bi bi-play-fill"></i> Go to Practice</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php 
if (isset($logs) && $logs) $logs->free();
if (isset($stmt)) $stmt->close();
$conn->close(); 
?>