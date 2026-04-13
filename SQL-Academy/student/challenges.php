<?php
require_once '../auth/auth_check.php';
requireStudent();
require_once '../config/database.php';

$user_id = $_SESSION['user_id'];

// Handle AJAX request for statuses
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'get_statuses') {
    header('Content-Type: application/json');
    $query = "SELECT challenge_id, completed FROM challenge_progress WHERE user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $statuses = [];
    while ($row = $result->fetch_assoc()) {
        $statuses[$row['challenge_id']] = (bool)$row['completed'];
    }
    echo json_encode($statuses);
    exit;
}

// Regular page load: fetch all challenges
$query = "
    SELECT c.*, 
           CASE WHEN cp.completed = 1 THEN 1 ELSE 0 END as completed
    FROM challenges c
    LEFT JOIN challenge_progress cp ON c.challenge_id = cp.challenge_id AND cp.user_id = ?
    WHERE c.is_active = 1
    ORDER BY 
        CASE c.difficulty 
            WHEN 'easy' THEN 1 
            WHEN 'medium' THEN 2 
            WHEN 'hard' THEN 3 
        END,
        c.title
";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$challenges = $stmt->get_result();

$full_name = htmlspecialchars($_SESSION['full_name'] ?? 'Student');
$first_name = explode(' ', $full_name)[0];

// Count totals for summary bar
$all_challenges = [];
while ($row = $challenges->fetch_assoc()) {
    $all_challenges[] = $row;
}
$total     = count($all_challenges);
$completed_count = count(array_filter($all_challenges, fn($c) => $c['completed']));
$easy_count   = count(array_filter($all_challenges, fn($c) => $c['difficulty'] === 'easy'));
$medium_count = count(array_filter($all_challenges, fn($c) => $c['difficulty'] === 'medium'));
$hard_count   = count(array_filter($all_challenges, fn($c) => $c['difficulty'] === 'hard'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Challenges | SQL Academy</title>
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

        /* ─── ANIMATIONS ─── */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(14px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .fade-up { animation: fadeUp 0.4s ease both; }
        .d1 { animation-delay: 0.04s; }
        .d2 { animation-delay: 0.09s; }
        .d3 { animation-delay: 0.14s; }
        .d4 { animation-delay: 0.19s; }
        .d5 { animation-delay: 0.24s; }

        /* ════════════════════════════
           NAVBAR (Dashboard button removed)
        ════════════════════════════ */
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
            display: flex; align-items: center; gap: 0.55rem; text-decoration: none;
        }
        .brand-icon {
            width: 32px; height: 32px;
            background: linear-gradient(135deg, var(--cyan), var(--purple));
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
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
            padding: 0.34rem 0.85rem; border-radius: 7px;
            font-size: 0.76rem; font-weight: 600;
            text-decoration: none; border: 1px solid;
            transition: background 0.15s; font-family: 'Outfit', sans-serif;
            background: transparent; cursor: pointer; line-height: 1; white-space: nowrap;
        }
        .nav-btn i { font-size: 0.68rem; }
        .nav-btn-sign {
            color: var(--cyan); border-color: rgba(34,211,238,0.28);
        }
        .nav-btn-sign:hover { background: rgba(34,211,238,0.09); border-color: var(--cyan); color: var(--cyan); }

        /* ════════════════════════════
           PAGE LAYOUT
        ════════════════════════════ */
        .page-wrap {
            max-width: 1240px;
            margin: 0 auto;
            padding: 2.2rem 1.5rem 4rem;
            position: relative;
            z-index: 1;
        }

        /* ─── BACK BUTTON (well placed, kept) ─── */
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
            transition: background 0.15s, border-color 0.15s;
            font-family: 'Outfit', sans-serif;
            margin-bottom: 1.2rem;
        }
        .back-btn i { font-size: 0.7rem; }
        .back-btn:hover {
            background: rgba(34,211,238,0.1);
            border-color: var(--cyan);
            color: var(--cyan);
        }

        /* ─── SUMMARY BAR ─── */
        .summary-bar {
            display: flex;
            gap: 0.8rem;
            flex-wrap: wrap;
            margin-bottom: 1.6rem;
            align-items: center;
        }
        .summary-chip {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.35rem 0.9rem;
            border-radius: 8px;
            font-size: 0.76rem;
            font-weight: 600;
            border: 1px solid;
        }
        .summary-chip .chip-num {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.88rem;
        }
        .chip-total   { background: rgba(255,255,255,0.04); border-color: var(--border2); color: var(--dim); }
        .chip-done    { background: rgba(34,211,238,0.08);  border-color: rgba(34,211,238,0.22); color: var(--cyan); }
        .chip-easy    { background: rgba(74,222,128,0.08);  border-color: rgba(74,222,128,0.22); color: var(--green); }
        .chip-medium  { background: rgba(250,204,21,0.08);  border-color: rgba(250,204,21,0.22); color: var(--yellow); }
        .chip-hard    { background: rgba(248,113,113,0.08); border-color: rgba(248,113,113,0.22); color: var(--red); }

        /* ─── FILTER TABS ─── */
        .filter-row {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1.6rem;
            flex-wrap: wrap;
        }
        .filter-tab {
            display: inline-flex; align-items: center; gap: 0.3rem;
            padding: 0.32rem 0.9rem; border-radius: 7px;
            font-size: 0.76rem; font-weight: 600;
            border: 1px solid var(--border2);
            background: transparent; color: var(--dim);
            cursor: pointer; transition: all 0.14s;
            font-family: 'Outfit', sans-serif;
        }
        .filter-tab:hover { border-color: rgba(34,211,238,0.3); color: var(--text); }
        .filter-tab.active {
            background: rgba(34,211,238,0.1);
            border-color: rgba(34,211,238,0.4);
            color: var(--cyan);
        }
        .filter-tab i { font-size: 0.68rem; }

        /* search */
        .search-wrap {
            margin-left: auto;
            position: relative;
        }
        .search-wrap i {
            position: absolute; left: 0.7rem; top: 50%; transform: translateY(-50%);
            color: var(--muted); font-size: 0.75rem; pointer-events: none;
        }
        .search-input {
            background: var(--bg2);
            border: 1px solid var(--border2);
            border-radius: 8px;
            color: var(--text);
            font-family: 'Outfit', sans-serif;
            font-size: 0.78rem;
            padding: 0.34rem 0.9rem 0.34rem 2rem;
            outline: none;
            width: 200px;
            transition: border-color 0.15s;
        }
        .search-input::placeholder { color: var(--muted); }
        .search-input:focus { border-color: rgba(34,211,238,0.4); }

        /* ─── CHALLENGE GRID ─── */
        .challenge-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));
            gap: 1rem;
        }

        .challenge-card {
            background: var(--bg2);
            border: 1px solid var(--border2);
            border-radius: 14px;
            padding: 1.4rem;
            display: flex;
            flex-direction: column;
            gap: 0.9rem;
            position: relative;
            overflow: hidden;
            transition: border-color 0.18s, transform 0.18s, box-shadow 0.18s;
        }
        .challenge-card:hover {
            border-color: rgba(34,211,238,0.3);
            transform: translateY(-3px);
            box-shadow: 0 8px 28px rgba(0,0,0,0.35);
        }
        .challenge-card.is-done {
            border-color: rgba(34,211,238,0.18);
        }
        .challenge-card.is-done::after {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 2px;
            background: linear-gradient(90deg, var(--cyan), var(--purple));
        }

        .card-num {
            position: absolute;
            top: 1rem; right: 1.1rem;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.62rem;
            color: var(--muted);
            font-weight: 600;
        }

        .card-top {
            display: flex;
            align-items: flex-start;
            gap: 0.6rem;
        }
        .card-icon {
            width: 38px; height: 38px; flex-shrink: 0;
            border-radius: 9px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1rem;
        }
        .icon-easy   { background: rgba(74,222,128,0.12);  color: var(--green); }
        .icon-medium { background: rgba(250,204,21,0.12);  color: var(--yellow); }
        .icon-hard   { background: rgba(248,113,113,0.12); color: var(--red); }

        .card-title-wrap { flex: 1; min-width: 0; padding-right: 2rem; }
        .card-title {
            font-size: 0.93rem;
            font-weight: 700;
            color: var(--text);
            line-height: 1.3;
            margin-bottom: 0.1rem;
        }

        .diff-pill {
            display: inline-block;
            font-size: 0.6rem;
            font-weight: 700;
            padding: 0.12rem 0.52rem;
            border-radius: 4px;
            text-transform: uppercase;
            letter-spacing: 0.07em;
        }
        .diff-easy   { background: rgba(74,222,128,0.12);  color: var(--green); }
        .diff-medium { background: rgba(250,204,21,0.12);  color: var(--yellow); }
        .diff-hard   { background: rgba(248,113,113,0.12); color: var(--red); }

        .card-desc {
            font-size: 0.8rem;
            color: var(--dim);
            line-height: 1.65;
            flex: 1;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .card-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.6rem;
            padding-top: 0.7rem;
            border-top: 1px solid var(--border);
        }

        .status-chip {
            font-size: 0.68rem;
            font-weight: 600;
            padding: 0.2rem 0.65rem;
            border-radius: 6px;
            display: flex; align-items: center; gap: 0.3rem;
        }
        .chip-done    { background: rgba(34,211,238,0.08);  color: var(--cyan);  border: 1px solid rgba(34,211,238,0.2);  }
        .chip-pending { background: rgba(255,255,255,0.03); color: var(--muted); border: 1px solid var(--border); }

        .btn-start {
            display: inline-flex; align-items: center; gap: 0.32rem;
            background: linear-gradient(135deg, #0e7490, #0b6378);
            color: #fff; padding: 0.4rem 1rem;
            border-radius: 7px; font-size: 0.76rem; font-weight: 600;
            border: 1px solid rgba(34,211,238,0.2);
            cursor: pointer; font-family: 'Outfit', sans-serif;
            text-decoration: none;
            transition: transform 0.14s, box-shadow 0.14s;
        }
        .btn-start:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 14px rgba(8,145,178,0.28);
            color: #fff;
        }
        .btn-start.btn-redo {
            background: transparent;
            color: var(--cyan);
            border-color: rgba(34,211,238,0.3);
        }
        .btn-start.btn-redo:hover {
            background: rgba(34,211,238,0.08);
            box-shadow: none;
        }
        .btn-start i { font-size: 0.65rem; }

        .empty-state {
            grid-column: 1 / -1;
            text-align: center;
            padding: 4rem 1rem;
            color: var(--muted);
        }
        .empty-state i { font-size: 2.5rem; display: block; margin-bottom: 0.6rem; opacity: 0.25; }
        .empty-state p { font-size: 0.87rem; }

        .hidden { display: none !important; }

        @media (max-width: 560px) {
            .top-nav { padding: 0 1rem; }
            .nav-welcome { display: none; }
            .search-wrap { margin-left: 0; }
            .search-input { width: 100%; }
            .filter-row { flex-direction: column; align-items: flex-start; }
        }
    </style>
</head>
<body>

<!-- ══════ NAVBAR (no Dashboard button) ══════ -->
<nav class="top-nav">
    <a class="brand" href="#">
        <div class="brand-icon"><i class="bi bi-terminal-fill"></i></div>
        <span class="brand-name">SQL Academy</span>
    </a>
    <div class="nav-right">
        <span class="nav-welcome">Welcome, <span><?php echo $first_name; ?></span></span>
        <a href="../auth/logout.php" class="nav-btn nav-btn-sign">
            <i class="bi bi-box-arrow-right"></i> Sign out
        </a>
    </div>
</nav>

<!-- ══════ PAGE WRAP ══════ -->
<div class="page-wrap">

    <!-- Back button (kept, well placed) -->
    <a href="dashboard.php" class="back-btn">
        <i class="bi bi-arrow-left-circle-fill"></i> Go back to Dashboard
    </a>

    <!-- Hero section REMOVED as requested -->

    <!-- SUMMARY BAR -->
    <div class="summary-bar fade-up d2">
        <div class="summary-chip chip-total">
            <span class="chip-num"><?php echo $total; ?></span> Total
        </div>
        <div class="summary-chip chip-done">
            <i class="bi bi-check2-circle"></i>
            <span class="chip-num"><?php echo $completed_count; ?></span> Completed
        </div>
        <div class="summary-chip chip-easy">
            <span class="chip-num"><?php echo $easy_count; ?></span> Easy
        </div>
        <div class="summary-chip chip-medium">
            <span class="chip-num"><?php echo $medium_count; ?></span> Medium
        </div>
        <div class="summary-chip chip-hard">
            <span class="chip-num"><?php echo $hard_count; ?></span> Hard
        </div>
    </div>

    <!-- FILTER ROW -->
    <div class="filter-row fade-up d3">
        <button class="filter-tab active" data-filter="all">
            <i class="bi bi-grid"></i> All
        </button>
        <button class="filter-tab" data-filter="easy">
            <i class="bi bi-circle-fill" style="color:var(--green); font-size:0.45rem;"></i> Easy
        </button>
        <button class="filter-tab" data-filter="medium">
            <i class="bi bi-circle-fill" style="color:var(--yellow); font-size:0.45rem;"></i> Medium
        </button>
        <button class="filter-tab" data-filter="hard">
            <i class="bi bi-circle-fill" style="color:var(--red); font-size:0.45rem;"></i> Hard
        </button>
        <button class="filter-tab" data-filter="pending">
            <i class="bi bi-hourglass-split"></i> Not Done
        </button>
        <button class="filter-tab" data-filter="done">
            <i class="bi bi-check2-circle"></i> Completed
        </button>
        <div class="search-wrap">
            <i class="bi bi-search"></i>
            <input class="search-input" id="search-input" type="text" placeholder="Search challenges…">
        </div>
    </div>

    <!-- CHALLENGE GRID -->
    <div class="challenge-grid fade-up d4" id="challenge-grid">

        <?php if ($total > 0): ?>
            <?php foreach ($all_challenges as $i => $challenge):
                $diff     = strtolower($challenge['difficulty'] ?? 'medium');
                $done     = (bool)$challenge['completed'];
                $num      = str_pad($i + 1, 2, '0', STR_PAD_LEFT);
                $desc     = htmlspecialchars($challenge['description'] ?? '');
                $title    = htmlspecialchars($challenge['title']);
                $cid      = $challenge['challenge_id'];
            ?>
            <div class="challenge-card <?php echo $done ? 'is-done' : ''; ?>"
                 data-diff="<?php echo $diff; ?>"
                 data-completed="<?php echo $done ? '1' : '0'; ?>"
                 data-id="<?php echo $cid; ?>"
                 data-title="<?php echo strtolower($title); ?>">

                <span class="card-num">#<?php echo $num; ?></span>

                <div class="card-top">
                    <div class="card-icon icon-<?php echo $diff; ?>">
                        <?php
                            if ($diff === 'easy')   echo '<i class="bi bi-lightning-charge-fill"></i>';
                            elseif ($diff === 'hard') echo '<i class="bi bi-fire"></i>';
                            else                      echo '<i class="bi bi-cpu"></i>';
                        ?>
                    </div>
                    <div class="card-title-wrap">
                        <div class="card-title"><?php echo $title; ?></div>
                        <span class="diff-pill diff-<?php echo $diff; ?>"><?php echo ucfirst($diff); ?></span>
                    </div>
                </div>

                <p class="card-desc"><?php echo $desc; ?></p>

                <div class="card-footer">
                    <span class="status-chip <?php echo $done ? 'chip-done' : 'chip-pending'; ?>">
                        <?php if ($done): ?>
                            <i class="bi bi-check-circle-fill" style="font-size:0.65rem;"></i> Completed
                        <?php else: ?>
                            <i class="bi bi-circle" style="font-size:0.65rem;"></i> Not done
                        <?php endif; ?>
                    </span>
                    <a href="challenge_workspace.php?id=<?php echo $cid; ?>"
                       class="btn-start <?php echo $done ? 'btn-redo' : ''; ?>">
                        <?php if ($done): ?>
                            <i class="bi bi-arrow-repeat"></i> Redo
                        <?php else: ?>
                            <i class="bi bi-play-fill"></i> Start
                        <?php endif; ?>
                    </a>
                </div>

            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="bi bi-trophy"></i>
                <p>No challenges available at the moment.</p>
            </div>
        <?php endif; ?>

        <div class="empty-state hidden" id="no-results">
            <i class="bi bi-search"></i>
            <p>No challenges match your filter.</p>
        </div>

    </div>

</div><!-- /page-wrap -->

<script>
/* ════════════════════════════════
   FILTER + SEARCH
════════════════════════════════ */
const cards       = Array.from(document.querySelectorAll('.challenge-card[data-id]'));
const tabs        = document.querySelectorAll('.filter-tab');
const searchInput = document.getElementById('search-input');
const noResults   = document.getElementById('no-results');

let activeFilter = 'all';
let searchQuery  = '';

function applyFilters() {
    let visible = 0;
    cards.forEach(card => {
        const diff      = card.dataset.diff;
        const done      = card.dataset.completed === '1';
        const titleText = card.dataset.title || '';

        let matchFilter = false;
        if (activeFilter === 'all')     matchFilter = true;
        else if (activeFilter === 'done')    matchFilter = done;
        else if (activeFilter === 'pending') matchFilter = !done;
        else matchFilter = (diff === activeFilter);

        const matchSearch = titleText.includes(searchQuery.toLowerCase());

        if (matchFilter && matchSearch) {
            card.classList.remove('hidden');
            visible++;
        } else {
            card.classList.add('hidden');
        }
    });
    noResults.classList.toggle('hidden', visible > 0);
}

tabs.forEach(tab => {
    tab.addEventListener('click', () => {
        tabs.forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
        activeFilter = tab.dataset.filter;
        applyFilters();
    });
});

searchInput.addEventListener('input', () => {
    searchQuery = searchInput.value.trim();
    applyFilters();
});

/* ════════════════════════════════
   REFRESH STATUSES (AJAX)
════════════════════════════════ */
async function refreshStatuses() {
    try {
        const fd = new FormData();
        fd.append('action', 'get_statuses');
        const res  = await fetch(window.location.href, { method: 'POST', body: fd });
        const data = await res.json();

        cards.forEach(card => {
            const id   = card.dataset.id;
            const done = !!data[id];
            card.dataset.completed = done ? '1' : '0';
            card.classList.toggle('is-done', done);

            const chip = card.querySelector('.status-chip');
            if (chip) {
                chip.className = 'status-chip ' + (done ? 'chip-done' : 'chip-pending');
                chip.innerHTML = done
                    ? '<i class="bi bi-check-circle-fill" style="font-size:0.65rem;"></i> Completed'
                    : '<i class="bi bi-circle" style="font-size:0.65rem;"></i> Not done';
            }

            const btn = card.querySelector('.btn-start');
            if (btn) {
                btn.classList.toggle('btn-redo', done);
                btn.innerHTML = done
                    ? '<i class="bi bi-arrow-repeat"></i> Redo'
                    : '<i class="bi bi-play-fill"></i> Start';
            }
        });
        applyFilters();
    } catch (e) {
        console.error('Status refresh failed', e);
    }
}

window.addEventListener('pageshow', refreshStatuses);
setInterval(refreshStatuses, 30000);
</script>

</body>
</html>
<?php
$stmt->close();
$conn->close();
?>