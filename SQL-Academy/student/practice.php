<?php
// student/practice.php
require_once '../auth/auth_check.php';
requireStudent();
require_once '../config/database.php';

$user_id = $_SESSION['user_id'];

// ── AJAX: schema_table ────────────────────────────────────────────────
$practice_tables = ['user_students','user_subjects','user_enrollments','user_grades'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'schema_table') {
    header('Content-Type: application/json');
    $tbl = $_POST['table'] ?? '';
    if (!in_array($tbl, $practice_tables)) { echo json_encode(['error' => 'Invalid table']); exit; }
    $cr    = $conn->query("SELECT COUNT(*) AS cnt FROM `$tbl` WHERE user_id = $user_id");
    $total = $cr ? (int)$cr->fetch_assoc()['cnt'] : 0;
    $dr    = $conn->query("SELECT * FROM `$tbl` WHERE user_id = $user_id LIMIT 10");
    $rows  = $fields = [];
    if ($dr && $dr->num_rows > 0) {
        while ($row = $dr->fetch_assoc()) { unset($row['user_id'], $row['id']); $rows[] = $row; }
        $fields = array_keys($rows[0]);
    } else {
        $sr = $conn->query("DESCRIBE `$tbl`");
        while ($col = $sr->fetch_assoc()) {
            if (!in_array($col['Field'], ['user_id','id'])) $fields[] = $col['Field'];
        }
    }
    echo json_encode(['fields' => $fields, 'rows' => $rows, 'count' => $total]);
    $conn->close(); exit;
}

// ── AJAX: reset_sandbox ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reset_sandbox') {
    header('Content-Type: application/json');
    try {
        $conn->begin_transaction();
        foreach ($practice_tables as $t) {
            $conn->query("DELETE FROM `$t` WHERE user_id = $user_id");
        }
        $conn->commit();
        $conn->query("INSERT INTO user_students    (user_id,student_id,first_name,last_name,course,year_level) SELECT $user_id,student_id,first_name,last_name,course,year_level FROM students");
        $conn->query("INSERT INTO user_subjects    (user_id,subject_id,subject_name,units) SELECT $user_id,subject_id,subject_name,units FROM subjects");
        $conn->query("INSERT INTO user_enrollments (user_id,enrollment_id,student_id,subject_id) SELECT $user_id,enrollment_id,student_id,subject_id FROM enrollments");
        $conn->query("INSERT INTO user_grades      (user_id,grade_id,student_id,subject_id,grade) SELECT $user_id,grade_id,student_id,subject_id,grade FROM grades");
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    $conn->close(); exit;
}

// ── AJAX: execute_query (live preview & manual execute) ───────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'execute_query') {
    header('Content-Type: application/json');
    $sql = trim($_POST['sql_query'] ?? '');
    $is_live = ($_POST['is_live'] ?? '') === 'true';
    $resp = ['success' => false, 'error' => '', 'rows' => 0, 'html' => '', 'execution_time_ms' => 0];

    if (empty($sql)) { $resp['error'] = 'empty'; echo json_encode($resp); exit; }

    // Rewriter (same as before)
    function rewriteUserSQL($sql, $user_id) {
        $sql = trim(rtrim(trim($sql), ';'));
        $map = [
            'students'    => 'user_students',
            'subjects'    => 'user_subjects',
            'enrollments' => 'user_enrollments',
            'grades'      => 'user_grades',
        ];
        if (preg_match('/^\s*SELECT\b/i', $sql)) {
            foreach ($map as $prod => $user) {
                $sql = preg_replace_callback('/\b(FROM|JOIN)\s+' . preg_quote($prod, '/') . '\b/i', function($m) use ($user) { return $m[1] . ' ' . $user; }, $sql);
            }
            $hasJoin = preg_match('/\bJOIN\b/i', $sql);
            if ($hasJoin) {
                foreach ($map as $prod => $userTable) {
                    $sql = preg_replace_callback('/\b(FROM|JOIN)\s+' . preg_quote($userTable, '/') . '(\s+(?:AS\s+)?(\w+))?/i',
                        function($m) use ($userTable, $user_id) {
                            $keyword = $m[1];
                            $alias   = isset($m[3]) && $m[3] !== '' ? $m[3] : $userTable;
                            return "$keyword (SELECT * FROM $userTable WHERE user_id = $user_id) AS $alias";
                        }, $sql);
                }
                return $sql;
            }
            if (stripos($sql, 'WHERE') === false) {
                if (preg_match('/\b(GROUP\s+BY|ORDER\s+BY|LIMIT|HAVING)\b/i', $sql, $m, PREG_OFFSET_CAPTURE)) {
                    $pos = $m[0][1];
                    $sql = substr($sql, 0, $pos) . " WHERE user_id = $user_id " . substr($sql, $pos);
                } else {
                    $sql .= " WHERE user_id = $user_id";
                }
            } else {
                $sql = preg_replace('/\bWHERE\b/i', "WHERE user_id = $user_id AND ", $sql, 1);
            }
            return $sql;
        }
        if (preg_match('/^\s*INSERT\s+INTO\s+(\w+)\s*\(([^)]+)\)\s*VALUES\s*\(([^)]+)\)/is', $sql, $m)) {
            $userTable = $map[strtolower($m[1])] ?? $m[1];
            $colList   = $m[2]; $valList = $m[3];
            if (!preg_match('/\buser_id\b/i', $colList)) { $colList = "user_id, $colList"; $valList = "$user_id, $valList"; }
            return "INSERT INTO $userTable ($colList) VALUES ($valList)";
        }
        if (preg_match('/^\s*UPDATE\s+(\w+)\s+SET\b/i', $sql, $m)) {
            $userTable = $map[strtolower($m[1])] ?? $m[1];
            $sql = preg_replace('/^\s*UPDATE\s+' . preg_quote($m[1], '/') . '\b/i', "UPDATE $userTable", $sql);
            if (stripos($sql, 'WHERE') === false) { $sql .= " WHERE user_id = $user_id"; }
            else { $sql = preg_replace('/\bWHERE\b/i', "WHERE user_id = $user_id AND ", $sql, 1); }
            return $sql;
        }
        if (preg_match('/^\s*DELETE\s+FROM\s+(\w+)/i', $sql, $m)) {
            $userTable = $map[strtolower($m[1])] ?? $m[1];
            $sql = preg_replace('/^\s*DELETE\s+FROM\s+' . preg_quote($m[1], '/') . '\b/i', "DELETE FROM $userTable", $sql);
            if (stripos($sql, 'WHERE') === false) { $sql .= " WHERE user_id = $user_id"; }
            else { $sql = preg_replace('/\bWHERE\b/i', "WHERE user_id = $user_id AND ", $sql, 1); }
            return $sql;
        }
        return false;
    }

    // Block dangerous DDL
    if (preg_match('/\b(CREATE|DROP|ALTER|TRUNCATE|RENAME|GRANT|REVOKE)\b/i', $sql)) {
        $resp['error'] = 'forbidden';
        $resp['message'] = 'Statement not allowed in practice mode.';
        echo json_encode($resp); exit;
    }

    $rewritten = rewriteUserSQL($sql, $user_id);
    if ($rewritten === false) {
        $resp['error'] = 'rewrite';
        $resp['message'] = 'Could not process query.';
        echo json_encode($resp); exit;
    }

    $start = microtime(true);
    $result = $conn->query($rewritten);
    $execMs = round((microtime(true) - $start) * 1000);
    $rowsAffected = 0;

    if ($result === false) {
        $resp['error'] = 'syntax';
        $resp['message'] = $conn->error;
        $resp['execution_time_ms'] = $execMs;
        echo json_encode($resp); exit;
    }

    $isSelect = (bool)preg_match('/^\s*SELECT/i', $rewritten);
    if ($isSelect && $result instanceof mysqli_result) {
        $rowsAffected = $result->num_rows;
        // Build HTML table
        $html = '<div class="table-responsive"><table class="dtable"><thead><tr>';
        foreach ($result->fetch_fields() as $f) {
            if (in_array($f->name, ['user_id','id'])) continue;
            $html .= '<th>' . htmlspecialchars($f->name) . '</th>';
        }
        $html .= '</thead><tbody>';
        $result->data_seek(0);
        while ($row = $result->fetch_assoc()) {
            $html .= '<tr>';
            foreach ($row as $k => $v) {
                if (in_array($k, ['user_id','id'])) continue;
                $html .= '<td>' . htmlspecialchars((string)($v ?? 'NULL')) . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table></div>';
        $result->free();
        $resp['html'] = $html;
    } else {
        $rowsAffected = $conn->affected_rows;
        $resp['html'] = '<div class="alert-ok"><i class="bi bi-check2-circle"></i> Query executed. Rows affected: <strong>' . $rowsAffected . '</strong></div>';
    }

    // Log original query
    $qt = strtoupper(preg_match('/^\s*(\w+)/', $sql, $lm) ? $lm[1] : 'QUERY');
    $ls = $conn->prepare("INSERT INTO query_logs (user_id,query_text,query_type,execution_time_ms,rows_affected) VALUES (?,?,?,?,?)");
    if ($ls) { $ls->bind_param("issii", $user_id, $sql, $qt, $execMs, $rowsAffected); $ls->execute(); $ls->close(); }

    $resp['success'] = true;
    $resp['rows'] = $rowsAffected;
    $resp['execution_time_ms'] = $execMs;
    echo json_encode($resp);
    $conn->close(); exit;
}

// ── Regular page load: schema row counts ─────────────────────────────
$schema_tables = [];
foreach ($practice_tables as $tbl) {
    $cr  = $conn->query("SELECT COUNT(*) AS cnt FROM `$tbl` WHERE user_id = $user_id");
    $cnt = $cr ? (int)$cr->fetch_assoc()['cnt'] : 0;
    $schema_tables[] = ['name' => $tbl, 'display' => substr($tbl, 5), 'rows' => $cnt];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Practice SQL | SQL Academy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/codemirror.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/theme/dracula.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/codemirror.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.2/mode/sql/sql.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
        html, body { height: 100%; overflow: hidden; }
        body {
            background: var(--bg);
            font-family: 'Outfit', sans-serif;
            color: var(--text);
            background-image:
                radial-gradient(ellipse at 15% 20%, rgba(34,211,238,0.05) 0, transparent 55%),
                radial-gradient(ellipse at 85% 80%, rgba(167,139,250,0.05) 0, transparent 55%);
        }
        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(34,211,238,0.2); border-radius: 4px; }

        /* Navbar */
        .top-nav {
            background: rgba(10,18,34,0.95); backdrop-filter: blur(18px);
            border-bottom: 1px solid var(--border2);
            padding: 0 2rem; height: var(--nav-h);
            display: flex; align-items: center; justify-content: space-between;
            position: sticky; top: 0; z-index: 200;
            flex-shrink: 0;
        }
        .brand { display: flex; align-items: center; gap: 0.55rem; text-decoration: none; }
        .brand-icon {
            width: 32px; height: 32px;
            background: linear-gradient(135deg, var(--cyan), var(--purple));
            border-radius: 8px; display: flex; align-items: center; justify-content: center;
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
            font-size: 0.76rem; font-weight: 600; text-decoration: none;
            border: 1px solid rgba(34,211,238,0.28); color: var(--cyan);
            background: transparent; transition: background 0.15s; cursor: pointer;
        }
        .nav-btn:hover { background: rgba(34,211,238,0.08); border-color: var(--cyan); }

        /* Main container */
        .app { height: 100%; display: flex; flex-direction: column; }
        .main-container { flex: 1; overflow-y: auto; padding: 1.5rem; }
        .page-wrap { max-width: 1600px; margin: 0 auto; }

        .back-btn {
            display: inline-flex; align-items: center; gap: 0.38rem;
            padding: 0.42rem 1rem; border-radius: 8px;
            font-size: 0.78rem; font-weight: 600; text-decoration: none;
            color: var(--cyan); border: 1px solid rgba(34,211,238,0.28);
            background: rgba(34,211,238,0.04); transition: 0.15s; margin-bottom: 1.2rem;
        }
        .back-btn:hover { background: rgba(34,211,238,0.1); border-color: var(--cyan); }

        .page-title {
            font-weight: 800; font-size: clamp(1.5rem, 3vw, 2rem);
            background: linear-gradient(135deg, var(--cyan), var(--purple));
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
            margin-bottom: 0.5rem;
        }
        .hero p { color: var(--dim); font-size: 0.95rem; margin-bottom: 1.5rem; }

        /* Main grid */
        .main-grid { display: grid; grid-template-columns: 1fr 1.2fr; gap: 1.2rem; margin-top: 0.5rem; }
        @media (max-width: 860px) { .main-grid { grid-template-columns: 1fr; } }

        /* Editor card (with CodeMirror) */
        .editor-card {
            background: var(--bg2); border: 1px solid var(--border2);
            border-radius: 14px; padding: 1rem;
            display: flex; flex-direction: column; height: 100%;
        }
        .editor-header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 0.75rem;
        }
        .editor-header label { font-weight: 600; color: var(--cyan); font-size: 0.85rem; }
        .live-toggle { font-size: 0.75rem; color: var(--dim); display: flex; align-items: center; gap: 0.3rem; cursor: pointer; }
        .live-toggle input { accent-color: var(--cyan); }

        .editor-wrapper { flex: 1; min-height: 280px; }
        .CodeMirror {
            background: #0f172a; border: 1px solid rgba(34,211,238,0.12);
            border-radius: 12px; font-family: 'JetBrains Mono', monospace;
            font-size: 0.85rem; height: 100%;
        }
        .CodeMirror-gutters { background: #0f172a; border-right: 1px solid rgba(255,255,255,0.03); }

        .editor-actions {
            display: flex; justify-content: space-between; align-items: center;
            margin-top: 0.75rem; gap: 0.5rem; flex-wrap: wrap;
        }
        .btn-reset {
            display: inline-flex; align-items: center; gap: 0.3rem;
            padding: 0.4rem 1rem; border-radius: 40px; font-size: 0.75rem; font-weight: 600;
            border: 1px solid #f59e0b; color: #f59e0b;
            background: rgba(245,158,11,0.08); cursor: pointer;
            transition: 0.15s;
        }
        .btn-reset:hover { background: rgba(245,158,11,0.18); }
        .btn-execute {
            display: inline-flex; align-items: center; gap: 0.38rem;
            padding: 0.5rem 1.3rem; border-radius: 40px; font-size: 0.8rem; font-weight: 600;
            background: linear-gradient(135deg, #0e7490, #0b6378);
            border: none; color: #fff; cursor: pointer;
            transition: transform 0.15s, box-shadow 0.15s;
        }
        .btn-execute:hover { transform: translateY(-1px); box-shadow: 0 4px 14px rgba(8,145,178,0.35); }

        /* Results panel */
        .results-panel {
            background: var(--bg2); border: 1px solid var(--border2);
            border-radius: 14px; padding: 1rem;
            display: flex; flex-direction: column; height: 100%;
        }
        .results-header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 0.75rem; flex-wrap: wrap; gap: 0.5rem;
        }
        .results-header h5 { color: var(--cyan); font-weight: 700; margin: 0; font-size: 0.9rem; }
        .results-stats { display: flex; gap: 0.5rem; }
        .mbadge {
            font-family: 'JetBrains Mono', monospace; font-size: 0.66rem;
            padding: 0.2rem 0.65rem; border-radius: 5px; font-weight: 600;
            display: inline-flex; align-items: center; gap: 0.3rem;
        }
        .mb-time { background: rgba(34,211,238,0.07); color: var(--cyan); border: 1px solid rgba(34,211,238,0.16); }
        .mb-rows { background: rgba(74,222,128,0.07); color: var(--green); border: 1px solid rgba(74,222,128,0.16); }

        .results-scroll {
            flex: 1; overflow-y: auto; background: #071025;
            border-radius: 12px; padding: 0.75rem; min-height: 220px;
        }
        .dtable { width: 100%; border-collapse: collapse; }
        .dtable th {
            background: #152331; color: var(--cyan);
            font-family: 'JetBrains Mono', monospace; font-size: 0.7rem; font-weight: 700;
            padding: 0.52rem 0.85rem; border-bottom: 1px solid rgba(34,211,238,0.14);
            text-align: left; white-space: nowrap; position: sticky; top: 0;
        }
        .dtable td {
            padding: 0.46rem 0.85rem; border-bottom: 1px solid var(--border);
            font-family: 'JetBrains Mono', monospace; font-size: 0.74rem; color: var(--dim);
        }
        .dtable tr:last-child td { border-bottom: none; }
        .dtable tr:hover td { background: rgba(255,255,255,0.018); }
        .null-val { color: var(--muted); font-style: italic; }

        .empty-results { text-align: center; padding: 2rem; color: var(--muted); }
        .empty-results i { font-size: 2rem; margin-bottom: 0.5rem; opacity: 0.35; display: block; }
        .alert-err {
            background: rgba(248,113,113,0.07); border: 1px solid rgba(248,113,113,0.22);
            color: #fca5a5; border-radius: 9px; padding: 0.85rem 1rem; font-size: 0.8rem;
            display: flex; align-items: flex-start; gap: 0.55rem;
        }
        .alert-ok {
            background: rgba(74,222,128,0.06); border: 1px solid rgba(74,222,128,0.18);
            color: #86efac; border-radius: 9px; padding: 0.85rem 1rem; font-size: 0.8rem;
            display: flex; align-items: center; gap: 0.55rem;
        }

        /* Schema drawer */
        .schema-card {
            background: var(--bg2); border: 1px solid var(--border2);
            border-radius: 14px; padding: 0.8rem 1rem; margin-top: 1.2rem;
        }
        .schema-header {
            display: flex; justify-content: space-between; align-items: center;
            cursor: pointer; color: var(--cyan); font-weight: 600; font-size: 0.88rem;
            user-select: none;
        }
        .schema-header .left { display: flex; align-items: center; gap: 0.45rem; }
        .schema-header i.chevron { font-size: 0.75rem; color: var(--dim); transition: transform 0.2s; }
        .schema-header.open i.chevron { transform: rotate(180deg); }
        .schema-tables { max-height: 0; overflow: hidden; transition: max-height 0.3s ease; }
        .schema-tables.show { max-height: 600px; overflow-y: auto; margin-top: 0.75rem; }

        .table-item { margin-bottom: 0.4rem; }
        .table-list-header {
            padding: 0.55rem 0.85rem; border-radius: 8px;
            display: flex; justify-content: space-between; align-items: center;
            cursor: pointer; background: rgba(255,255,255,0.03);
            font-size: 0.82rem; color: var(--dim); font-weight: 600;
            transition: background 0.15s; border: 1px solid var(--border);
        }
        .table-list-header:hover { background: rgba(34,211,238,0.06); color: var(--text); }
        .tbl-left { display: flex; align-items: center; gap: 0.4rem; }
        .row-badge {
            background: #1e293b; color: var(--dim);
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.65rem; font-weight: 600;
            padding: 0.18rem 0.55rem; border-radius: 5px;
        }
        .table-detail {
            margin-top: 0.4rem; margin-left: 0.5rem;
            padding: 0.75rem; background: #0f172a;
            border-radius: 8px; display: none;
        }
        .table-detail.show { display: block; }
        .record-count { font-size: 0.7rem; color: var(--dim); margin-bottom: 0.5rem; }
        .detail-table { width: 100%; border-collapse: collapse; }
        .detail-table th {
            background: #152331; color: var(--cyan);
            font-family: 'JetBrains Mono', monospace; font-size: 0.66rem; font-weight: 700;
            padding: 0.38rem 0.65rem; border-bottom: 1px solid rgba(34,211,238,0.1); text-align: left;
        }
        .detail-table td {
            padding: 0.32rem 0.65rem; border-bottom: 1px solid rgba(255,255,255,0.04);
            font-family: 'JetBrains Mono', monospace; font-size: 0.7rem; color: var(--dim);
        }
    </style>
</head>
<body>
<div class="app">
    <nav class="top-nav">
        <a class="brand" href="#">
            <div class="brand-icon"><i class="bi bi-terminal-fill"></i></div>
            <span class="brand-name">SQL Academy</span>
        </a>
        <div class="nav-right">
            <span class="nav-welcome">Welcome, <span><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Student'); ?></span></span>
            <a href="../auth/logout.php" class="nav-btn"><i class="bi bi-box-arrow-right"></i> Sign out</a>
        </div>
    </nav>

    <div class="main-container">
        <div class="page-wrap">
            <a href="dashboard.php" class="back-btn"><i class="bi bi-arrow-left-circle-fill"></i> Back to Dashboard</a>

            <div class="hero">
                <h1 class="page-title">SQL Practice</h1>
                <p>Write and execute SQL queries against your <strong>personal sandbox</strong>. Changes you make only affect your own view.</p>
            </div>

            <div id="alert-area"></div>

            <div class="main-grid">
                <!-- LEFT: Editor -->
                <div class="editor-card">
                    <div class="editor-header">
                        <label><i class="bi bi-code-slash me-1"></i> Your solution</label>
                        <label class="live-toggle">
                            <input type="checkbox" id="liveToggle" checked>
                            <i class="bi bi-play-circle"></i> Live preview
                        </label>
                    </div>
                    <div class="editor-wrapper">
                        <textarea id="sql_editor" style="display:none;"></textarea>
                    </div>
                    <div class="editor-actions">
                        <div class="d-flex gap-2 flex-wrap">
                            <button type="button" class="btn-reset" id="resetBtn">
                                <i class="bi bi-arrow-counterclockwise"></i> Reset Sandbox
                            </button>
                        </div>
                        <button type="button" id="executeBtn" class="btn-execute">
                            <i class="bi bi-play-fill"></i> Execute
                        </button>
                    </div>
                </div>

                <!-- RIGHT: Results -->
                <div class="results-panel">
                    <div class="results-header">
                        <h5><i class="bi bi-table me-1"></i> Live Results</h5>
                        <div class="results-stats">
                            <span id="exec-time" class="mbadge mb-time" style="display:none;"></span>
                            <span id="rows-count" class="mbadge mb-rows" style="display:none;"></span>
                        </div>
                    </div>
                    <div class="results-scroll" id="results-area">
                        <div class="empty-results">
                            <i class="bi bi-arrow-left"></i>
                            <p>Your query results will appear here as you type.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Schema drawer -->
            <div class="schema-card">
                <div class="schema-header" id="schemaHeader" onclick="toggleSchema()">
                    <span class="left"><i class="bi bi-database"></i> Your Database Schema</span>
                    <i class="bi bi-chevron-down chevron" id="schemaChevron"></i>
                </div>
                <div class="schema-tables" id="schemaTables">
                    <?php foreach ($schema_tables as $table): ?>
                        <div class="table-item">
                            <div class="table-list-header" onclick="toggleTableDetails('<?php echo htmlspecialchars($table['name']); ?>')">
                                <span class="tbl-left">
                                    <i class="bi bi-table"></i>
                                    <?php echo htmlspecialchars($table['display']); ?>
                                </span>
                                <span class="row-badge"><?php echo $table['rows']; ?> rows</span>
                            </div>
                            <div class="table-detail" id="detail-<?php echo htmlspecialchars($table['name']); ?>"></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// ------------------------------------------------------------------
// CodeMirror Editor (SQL syntax highlighting)
// ------------------------------------------------------------------
const editor = CodeMirror.fromTextArea(document.getElementById('sql_editor'), {
    lineNumbers: true,
    mode: 'text/x-mysql',
    theme: 'dracula',
    indentWithTabs: true,
    smartIndent: true,
    lineWrapping: true,
    matchBrackets: true,
    autofocus: true,
    extraKeys: { 'Ctrl-Enter': () => executeQuery(editor.getValue().trim(), false) }
});
setTimeout(() => editor.refresh(), 100);

// DOM elements
const executeBtn    = document.getElementById('executeBtn');
const resultsArea   = document.getElementById('results-area');
const alertArea     = document.getElementById('alert-area');
const liveToggle    = document.getElementById('liveToggle');
const execTimeSpan  = document.getElementById('exec-time');
const rowsCountSpan = document.getElementById('rows-count');
const resetBtn      = document.getElementById('resetBtn');
let liveTimeout     = null;

function showAlert(type, text) {
    const d = document.createElement('div');
    d.className = `alert alert-${type} bg-transparent border-${type} text-${type} alert-dismissible fade show`;
    d.innerHTML = `${text}<button type="button" class="btn-close" data-bs-dismiss="alert"></button>`;
    alertArea.appendChild(d);
    setTimeout(() => d.remove(), 5000);
}

function fmtTime(ms) {
    if (ms == null) return '';
    if (ms < 1)    return '< 1 ms';
    if (ms < 1000) return ms + ' ms';
    return (ms / 1000).toFixed(2) + ' s';
}

async function executeQuery(sql, isLive = false) {
    if (!sql) {
        if (!isLive) showAlert('danger', 'Query cannot be empty.');
        resultsArea.innerHTML = '<div class="empty-results"><i class="bi bi-exclamation-circle"></i><p>Please enter a query.</p></div>';
        execTimeSpan.style.display = rowsCountSpan.style.display = 'none';
        return;
    }

    if (!isLive) {
        executeBtn.disabled  = true;
        executeBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Executing…';
    }
    resultsArea.style.opacity = '0.5';

    try {
        const fd = new FormData();
        fd.append('action',    'execute_query');
        fd.append('sql_query', sql);
        fd.append('is_live',   isLive ? 'true' : 'false');

        const data = await (await fetch(window.location.href, { method: 'POST', body: fd })).json();

        if (data.error) {
            const msg = data.message || 'An error occurred.';
            resultsArea.innerHTML = `<div class="alert-err"><i class="bi bi-exclamation-triangle-fill"></i><div>${msg}</div></div>`;
            execTimeSpan.style.display = rowsCountSpan.style.display = 'none';
            if (!isLive && data.error !== 'empty') {
                Swal.fire({ icon:'error', title:'SQL Error', html:`<pre>${msg}</pre>`,
                    background:'#1a2634', color:'#e2e8f0', confirmButtonColor:'#22d3ee' });
            }
            return;
        }

        resultsArea.innerHTML = data.html || '<p class="text-secondary p-3">No results.</p>';
        execTimeSpan.textContent    = fmtTime(data.execution_time_ms);
        execTimeSpan.style.display  = 'inline-block';
        rowsCountSpan.textContent   = (data.rows ?? 0) + ' row' + ((data.rows ?? 0) !== 1 ? 's' : '');
        rowsCountSpan.style.display = 'inline-block';

        if (!isLive && data.message) {
            Swal.fire({ icon:'success', title:'Executed', text: data.message,
                background:'#1a2634', color:'#e2e8f0', confirmButtonColor:'#22d3ee',
                timer: 1500, timerProgressBar: true });
        }
    } catch (err) {
        resultsArea.innerHTML = `<div class="alert-err"><i class="bi bi-exclamation-triangle-fill"></i><div>${err.message}</div></div>`;
        execTimeSpan.style.display = rowsCountSpan.style.display = 'none';
        if (!isLive) showAlert('danger', err.message);
    } finally {
        if (!isLive) {
            executeBtn.disabled  = false;
            executeBtn.innerHTML = '<i class="bi bi-play-fill"></i> Execute';
        }
        resultsArea.style.opacity = '1';
    }
}

// Manual execute
executeBtn.addEventListener('click', () => executeQuery(editor.getValue().trim(), false));

// Live preview on editor change (if toggle is checked)
editor.on('change', cm => {
    if (!liveToggle.checked) return;
    clearTimeout(liveTimeout);
    liveTimeout = setTimeout(() => {
        const sql = cm.getValue().trim();
        if (sql) executeQuery(sql, true);
        else {
            resultsArea.innerHTML = '<div class="empty-results"><i class="bi bi-arrow-left"></i><p>Your query results will appear here as you type.</p></div>';
            execTimeSpan.style.display = rowsCountSpan.style.display = 'none';
        }
    }, 700);
});

// Initial run if live preview is on and there is content
if (liveToggle.checked && editor.getValue().trim())
    setTimeout(() => executeQuery(editor.getValue().trim(), true), 500);

// Reset Sandbox
resetBtn.addEventListener('click', async () => {
    if (!confirm('Reset your sandbox to the original data? This will undo all your changes.')) return;
    resetBtn.disabled  = true;
    resetBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
    try {
        const fd = new FormData(); fd.append('action', 'reset_sandbox');
        const data = await (await fetch(window.location.href, { method: 'POST', body: fd })).json();
        if (data.success) location.reload();
        else alert('Reset failed.');
    } catch(e) { alert('Error: ' + e.message); }
    finally {
        resetBtn.disabled  = false;
        resetBtn.innerHTML = '<i class="bi bi-arrow-counterclockwise"></i> Reset Sandbox';
    }
});

// Schema drawer functions
function toggleSchema() {
    document.getElementById('schemaTables').classList.toggle('show');
    document.getElementById('schemaHeader').classList.toggle('open');
}

async function toggleTableDetails(tableName) {
    const d = document.getElementById(`detail-${tableName}`);
    if (d.classList.contains('show')) { d.classList.remove('show'); return; }
    d.classList.add('show');
    if (d.innerHTML.trim()) return;
    d.innerHTML = '<div style="text-align:center;padding:.75rem;color:var(--muted);font-size:.75rem;"><span class="spinner-border spinner-border-sm"></span> Loading…</div>';
    try {
        const fd = new FormData(); fd.append('action','schema_table'); fd.append('table',tableName);
        const data = await (await fetch(window.location.href, { method: 'POST', body: fd })).json();
        if (data.error) { d.innerHTML = `<div style="color:var(--red);font-size:.75rem;">${data.error}</div>`; return; }
        let html = `<div class="record-count"><strong>Total rows:</strong> ${data.count}</div>`;
        if (data.rows && data.rows.length) {
            html += '<div style="overflow-x:auto;"><table class="detail-table"><thead><tr>';
            data.fields.forEach(f => html += `<th>${f}</th>`);
            html += '</tr></thead><tbody>';
            data.rows.forEach(r => {
                html += '<tr>';
                data.fields.forEach(f => html += `<td>${r[f] != null ? r[f] : 'NULL'}</td>`);
                html += '</tr>';
            });
            html += '</tbody></table></div>';
            if (data.count > data.rows.length) html += `<div style="font-size:.68rem;color:var(--muted);margin-top:.35rem;">Showing ${data.rows.length} of ${data.count} rows</div>`;
        } else html += '<div style="font-size:.75rem;color:var(--muted);">No rows in this table.</div>';
        d.innerHTML = html;
    } catch(e) { d.innerHTML = '<div style="color:var(--red);font-size:.75rem;">Error loading table data.</div>'; }
}
</script>
</body>
</html>
<?php $conn->close(); ?>