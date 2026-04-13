<?php
// student/challenge_workspace.php
error_reporting(E_ALL);
ini_set('display_errors', 0);

function jsonErrorHandler($errno, $errstr, $errfile, $errline) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'internal',
        'message' => "PHP Error: $errstr in $errfile on line $errline"]);
    exit;
}
set_error_handler('jsonErrorHandler');
register_shutdown_function(function () {
    $e = error_get_last();
    if ($e && in_array($e['type'], [E_ERROR, E_PARSE])) {
        jsonErrorHandler($e['type'], $e['message'], $e['file'], $e['line']);
    }
});

require_once '../auth/auth_check.php';
requireStudent();
require_once '../config/database.php';

$user_id      = intval($_SESSION['user_id']);
$challenge_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// ══════════════════════════════════════════════════════════════════════
// SANDBOX HELPER
// ══════════════════════════════════════════════════════════════════════
function resetSandbox(mysqli $conn, int $uid): void {
    $conn->begin_transaction();
    foreach (['user_students','user_subjects','user_enrollments','user_grades'] as $t) {
        $conn->query("DELETE FROM `$t` WHERE user_id = $uid");
    }
    $conn->commit();
    $conn->query("INSERT INTO user_students    (user_id,student_id,first_name,last_name,course,year_level)
                  SELECT $uid,student_id,first_name,last_name,course,year_level FROM students");
    $conn->query("INSERT INTO user_subjects    (user_id,subject_id,subject_name,units)
                  SELECT $uid,subject_id,subject_name,units FROM subjects");
    $conn->query("INSERT INTO user_enrollments (user_id,enrollment_id,student_id,subject_id)
                  SELECT $uid,enrollment_id,student_id,subject_id FROM enrollments");
    $conn->query("INSERT INTO user_grades      (user_id,grade_id,student_id,subject_id,grade)
                  SELECT $uid,grade_id,student_id,subject_id,grade FROM grades");
}

// Only reset on page load (GET), never on AJAX POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    try { resetSandbox($conn, $user_id); } catch (Exception $e) { error_log($e->getMessage()); }
}

// ══════════════════════════════════════════════════════════════════════
// LOAD CHALLENGE
// ══════════════════════════════════════════════════════════════════════
$stmt = $conn->prepare("SELECT * FROM challenges WHERE challenge_id = ? AND is_active = 1");
$stmt->bind_param("i", $challenge_id);
$stmt->execute();
$challenge = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$challenge) { header("Location: challenges.php"); exit; }

$already_completed = false;
$stmt = $conn->prepare("SELECT completed FROM challenge_progress WHERE user_id = ? AND challenge_id = ?");
$stmt->bind_param("ii", $user_id, $challenge_id);
$stmt->execute();
$prog = $stmt->get_result()->fetch_assoc();
if ($prog) $already_completed = (bool)$prog['completed'];
$stmt->close();

// ══════════════════════════════════════════════════════════════════════
// QUERY REWRITER
// ══════════════════════════════════════════════════════════════════════
function rewriteQuery(string $sql, int $uid): string {
    static $tableMap = [
        'students'    => 'user_students',
        'subjects'    => 'user_subjects',
        'enrollments' => 'user_enrollments',
        'grades'      => 'user_grades',
    ];

    $sql  = rtrim($sql);
    $semi = str_ends_with($sql, ';');
    if ($semi) $sql = substr($sql, 0, -1);

    preg_match('/^\s*(SELECT|INSERT|UPDATE|DELETE)/i', $sql, $tm);
    $type = strtoupper($tm[1] ?? 'SELECT');

    if ($type === 'SELECT') {
        // ── Step 1: protect "alias.column" tokens ──────────────────────
        $dotTokens = [];
        $sql = preg_replace_callback(
            '/\b([a-zA-Z_][a-zA-Z0-9_]*)\.(\*|[a-zA-Z_][a-zA-Z0-9_]*)\b/',
            function ($m) use (&$dotTokens) {
                $token = '__DOTTOK_' . count($dotTokens) . '__';
                $dotTokens[$token] = $m[0];
                return $token;
            },
            $sql
        );

        // ── Step 2: rewrite table names to per-user subqueries ─────────
        $names = implode('|', array_keys($tableMap));
        $kwRe  = 'WHERE|ON|SET|JOIN|LEFT|RIGHT|INNER|OUTER|CROSS|FULL|GROUP|ORDER|'
               . 'HAVING|LIMIT|UNION|AS|FROM|SELECT|AND|OR|NOT|IN|IS|NULL|BY|'
               . 'DISTINCT|COUNT|SUM|AVG|MIN|MAX|CASE|WHEN|THEN|ELSE|END|'
               . 'INSERT|UPDATE|DELETE|OFFSET|BETWEEN|LIKE|EXISTS|USING|INTO';

        $sql = preg_replace_callback(
            '/\b(' . $names . ')\b'
            . '(?:\s+(?:AS\s+)?(?!(?:' . $kwRe . ')\b)([a-zA-Z_][a-zA-Z0-9_]*))?/i',
            function ($m) use ($tableMap, $uid) {
                $priv  = $tableMap[strtolower($m[1])];
                $alias = !empty($m[2]) ? $m[2] : $m[1];
                return "(SELECT * FROM `$priv` WHERE user_id = $uid) AS `$alias`";
            },
            $sql
        );

        // ── Step 3: restore dot-reference tokens ───────────────────────
        $sql = str_replace(array_keys($dotTokens), array_values($dotTokens), $sql);

    } else {
        // ── DML: rewrite table names only ──────────────────────────────
        $names = implode('|', array_keys($tableMap));
        $sql   = preg_replace_callback(
            '/\b(' . $names . ')\b/i',
            fn($m) => $tableMap[strtolower($m[0])],
            $sql
        );

        if ($type === 'UPDATE' || $type === 'DELETE') {
            if (!preg_match('/\buser_id\s*=/i', $sql)) {
                if (preg_match('/\bWHERE\b/i', $sql)) {
                    $sql = preg_replace('/\bWHERE\b/i', "WHERE user_id = $uid AND ", $sql, 1);
                } else {
                    $sql .= " WHERE user_id = $uid";
                }
            }

        } elseif ($type === 'INSERT') {
            if (preg_match(
                '/^\s*INSERT\s+(?:INTO\s+)?(\w+)\s*\(([^)]+)\)\s*VALUES\s*\((.+)\)\s*$/is',
                $sql, $ins
            )) {
                $sql = "INSERT INTO {$ins[1]} (user_id, {$ins[2]}) VALUES ($uid, {$ins[3]})";
            }
            elseif (preg_match(
                '/^\s*INSERT\s+(?:INTO\s+)?(\w+)\s*VALUES\s*\((.+)\)\s*$/is',
                $sql, $ins
            )) {
                $sql = "INSERT INTO {$ins[1]} VALUES ($uid, {$ins[2]})";
            }
        }
    }

    return $sql . ($semi ? ';' : '');
}

// ══════════════════════════════════════════════════════════════════════
// HELPERS
// ══════════════════════════════════════════════════════════════════════
function fetchClean(mysqli_result $res): array {
    $rows = [];
    while ($row = $res->fetch_assoc()) {
        unset($row['user_id'], $row['id']);
        $rows[] = array_map(fn($v) => $v === null ? 'NULL' : trim((string)$v), $row);
    }
    return $rows;
}

function resultsMatch(mysqli $conn, string $userSql, string $expSql, int $uid): bool {
    $uRes = $conn->query(rewriteQuery($userSql, $uid));
    if (!($uRes instanceof mysqli_result)) return false;
    $uRows = fetchClean($uRes);

    $eRes = $conn->query(rewriteQuery($expSql, $uid));
    if (!($eRes instanceof mysqli_result)) return false;
    $eRows = fetchClean($eRes);

    $sort = fn(array &$r) => usort($r, fn($a,$b) => strcmp(json_encode(array_values($a)), json_encode(array_values($b))));
    $sort($uRows); $sort($eRows);
    return $uRows === $eRows;
}

function buildTable(mysqli_result $res): string {
    if ($res->num_rows === 0) return '<p class="text-secondary mb-0">Query returned no rows.</p>';
    $html = '<div class="table-responsive"><table class="table table-custom table-hover mb-0"><thead><tr>';
    foreach ($res->fetch_fields() as $f) {
        if (in_array($f->name, ['user_id','id'])) continue;
        $html .= '<th>' . htmlspecialchars($f->name) . '</th>';
    }
    $html .= '</tr></thead><tbody>';
    $res->data_seek(0);
    while ($row = $res->fetch_assoc()) {
        $html .= '<tr>';
        foreach ($row as $k => $v) {
            if (in_array($k, ['user_id','id'])) continue;
            $html .= '<td>' . htmlspecialchars((string)($v ?? 'NULL')) . '</td>';
        }
        $html .= '</tr>';
    }
    return $html . '</tbody></table></div>';
}

// ══════════════════════════════════════════════════════════════════════
// SCHEMA INFO
// ══════════════════════════════════════════════════════════════════════
$practice_tables = ['user_students','user_subjects','user_enrollments','user_grades'];
$tables = [];
foreach ($practice_tables as $tbl) {
    $cr  = $conn->query("SELECT COUNT(*) AS cnt FROM `$tbl` WHERE user_id = $user_id");
    $cnt = $cr ? (int)$cr->fetch_assoc()['cnt'] : 0;
    $tables[] = ['name' => $tbl, 'display' => substr($tbl, 5), 'rows' => $cnt];
}

// ══════════════════════════════════════════════════════════════════════
// POST HANDLERS
// ══════════════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    // ── schema_table ──────────────────────────────────────────────────
    if ($_POST['action'] === 'schema_table') {
        $tbl = $_POST['table'] ?? '';
        if (!in_array($tbl, $practice_tables)) { echo json_encode(['error' => 'Invalid table']); exit; }
        $cr    = $conn->query("SELECT COUNT(*) AS cnt FROM `$tbl` WHERE user_id = $user_id");
        $total = $cr ? (int)$cr->fetch_assoc()['cnt'] : 0;
        $dr    = $conn->query("SELECT * FROM `$tbl` WHERE user_id = $user_id LIMIT 10");
        $rows  = $fields = [];
        if ($dr && $dr->num_rows > 0) {
            while ($row = $dr->fetch_assoc()) { unset($row['user_id'],$row['id']); $rows[] = $row; }
            $fields = array_keys($rows[0]);
        } else {
            $sr = $conn->query("DESCRIBE `$tbl`");
            while ($col = $sr->fetch_assoc()) {
                if (!in_array($col['Field'],['user_id','id'])) $fields[] = $col['Field'];
            }
        }
        echo json_encode(['fields' => $fields, 'rows' => $rows, 'count' => $total]);
        exit;
    }

    // ── reset_sandbox ─────────────────────────────────────────────────
    if ($_POST['action'] === 'reset_sandbox') {
        try {
            resetSandbox($conn, $user_id);
            echo json_encode(['success' => true, 'message' => 'Sandbox reset to original state.']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Reset failed: ' . $e->getMessage()]);
        }
        exit;
    }

    // ── execute_query ─────────────────────────────────────────────────
    if ($_POST['action'] === 'execute_query') {
        try {
            $sql     = trim($_POST['sql_query'] ?? '');
            $is_live = ($_POST['is_live'] ?? '') === 'true';

            $resp = [
                'success' => false, 'error' => '', 'rows' => 0, 'html' => '',
                'debug' => '', 'completed' => false, 'already_done' => false,
                'message' => '', 'execution_time_ms' => 0,
            ];

            if ($sql === '') { $resp['error'] = 'empty'; echo json_encode($resp); exit; }

            $rewritten = rewriteQuery($sql, $user_id);
            $t0        = microtime(true);
            $result    = $conn->query($rewritten);
            $execMs    = (int)round((microtime(true) - $t0) * 1000);

            if ($result === false) {
                $resp['error']             = 'syntax';
                $resp['execution_time_ms'] = $execMs;
                $resp['message']           = 'SQL Error: ' . $conn->error;
                $resp['debug']             = 'Rewritten SQL: ' . htmlspecialchars($rewritten);
                echo json_encode($resp);
                exit;
            }

            $isSelect     = (bool)preg_match('/^\s*SELECT/i', $rewritten);
            $rowsAffected = 0;

            if ($isSelect && $result instanceof mysqli_result) {
                $rowsAffected = $result->num_rows;
                $resp['html'] = buildTable($result);
                $result->free();
            } else {
                $rowsAffected = $conn->affected_rows;
                $resp['html'] = '<p class="text-secondary mb-0">Query executed. Rows affected: ' . $rowsAffected . '</p>';
            }

            // Log
            $qt = strtoupper(preg_match('/^\s*(\w+)/', $sql, $lm) ? $lm[1] : 'QUERY');
            $ls = $conn->prepare("INSERT INTO query_logs (user_id,query_text,query_type,execution_time_ms,rows_affected) VALUES (?,?,?,?,?)");
            if ($ls) { $ls->bind_param("issii",$user_id,$sql,$qt,$execMs,$rowsAffected); $ls->execute(); $ls->close(); }

            $resp['already_done']      = $already_completed;
            $resp['rows']              = $rowsAffected;
            $resp['execution_time_ms'] = $execMs;

            // ── GRADING ──────────────────────────────────────────────────
            if (!$is_live && !$already_completed) {
                $expQuery = $challenge['expected_query'] ?? null;
                $expRows  = $challenge['expected_rows']  ?? null;
                $mark     = false;

                if ($isSelect) {
                    if ($expQuery && resultsMatch($conn, $sql, $expQuery, $user_id)) {
                        $mark = true;
                        $resp['message'] = 'Correct! Challenge completed.';
                    } else {
                        $resp['message'] = 'Result set does not match the expected output.';
                    }

                } else {
                    resetSandbox($conn, $user_id);
                    $t0        = microtime(true);
                    $dmlRes    = $conn->query($rewritten);
                    $execMs    = (int)round((microtime(true) - $t0) * 1000);
                    $rowsAffected = ($dmlRes !== false) ? $conn->affected_rows : 0;

                    $resp['rows']              = $rowsAffected;
                    $resp['execution_time_ms'] = $execMs;
                    $resp['html']              = '<p class="text-secondary mb-0">Query executed. Rows affected: ' . $rowsAffected . '</p>';

                    if ($dmlRes === false) {
                        $resp['error']   = 'syntax';
                        $resp['message'] = 'SQL Error: ' . $conn->error;
                        echo json_encode($resp);
                        exit;
                    }

                    if ($expRows !== null && $rowsAffected == intval($expRows)) {
                        $mark = true;
                        $resp['message'] = 'Correct! Challenge completed.';
                    } else {
                        $resp['message'] = "Expected $expRows row(s) affected, got $rowsAffected.";
                    }
                }

                if ($mark) {
                    $up = $conn->prepare(
                        "INSERT INTO challenge_progress (user_id,challenge_id,completed,completed_at)
                         VALUES (?,?,1,NOW())
                         ON DUPLICATE KEY UPDATE completed=1,completed_at=NOW()"
                    );
                    $up->bind_param("ii", $user_id, $challenge_id);
                    $up->execute(); $up->close();
                    $resp['completed']    = true;
                    $resp['already_done'] = false;
                }

            } elseif ($already_completed) {
                $resp['message'] = 'This challenge was already completed.';
            } else {
                $resp['message'] = 'Query executed (live preview).';
            }

            $resp['success'] = true;
            echo json_encode($resp);
            exit;

        } catch (Exception $e) {
            echo json_encode(['success'=>false,'error'=>'exception','message'=>$e->getMessage()]);
            exit;
        }
    }

    // ── force_complete ────────────────────────────────────────────────
    if ($_POST['action'] === 'force_complete') {
        $up = $conn->prepare(
            "INSERT INTO challenge_progress (user_id,challenge_id,completed,completed_at)
             VALUES (?,?,1,NOW())
             ON DUPLICATE KEY UPDATE completed=1,completed_at=NOW()"
        );
        $up->bind_param("ii", $user_id, $challenge_id);
        $up->execute(); $up->close();
        echo json_encode(['success'=>true,'completed'=>true,'message'=>'Marked as completed.']);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($challenge['title']); ?> | SQL Academy</title>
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
            --bg:#070c18;--bg2:#0c1525;--bg3:#111e30;
            --border:rgba(255,255,255,.07);--border2:rgba(255,255,255,.12);
            --cyan:#22d3ee;--purple:#a78bfa;--green:#4ade80;
            --yellow:#facc15;--red:#f87171;--text:#e2e8f0;
            --muted:#64748b;--dim:#94a3b8;--nav-h:54px;
        }
        *{margin:0;padding:0;box-sizing:border-box}
        html,body{height:100%;overflow:hidden}
        body{background:var(--bg);font-family:'Outfit',sans-serif;color:var(--text);
            background-image:radial-gradient(ellipse at 15% 20%,rgba(34,211,238,.05) 0,transparent 55%),
                             radial-gradient(ellipse at 85% 80%,rgba(167,139,250,.05) 0,transparent 55%)}
        ::-webkit-scrollbar{width:4px;height:4px}
        ::-webkit-scrollbar-track{background:var(--bg2)}
        ::-webkit-scrollbar-thumb{background:rgba(34,211,238,.22);border-radius:4px}
        .top-nav{background:rgba(10,18,34,.92);backdrop-filter:blur(18px);border-bottom:1px solid var(--border2);
            padding:0 2rem;height:var(--nav-h);display:flex;align-items:center;justify-content:space-between;
            position:sticky;top:0;z-index:200;flex-shrink:0}
        .brand{display:flex;align-items:center;gap:.55rem;text-decoration:none}
        .brand-icon{width:32px;height:32px;background:linear-gradient(135deg,var(--cyan),var(--purple));
            border-radius:8px;display:flex;align-items:center;justify-content:center}
        .brand-icon i{font-size:.8rem;color:#0a0f1a}
        .brand-name{font-weight:800;font-size:1rem;background:linear-gradient(135deg,var(--cyan),var(--purple));
            -webkit-background-clip:text;-webkit-text-fill-color:transparent}
        .nav-right{display:flex;align-items:center;gap:.55rem}
        .nav-welcome{color:var(--muted);font-size:.78rem;margin-right:.3rem}
        .nav-btn{display:inline-flex;align-items:center;gap:.32rem;padding:.34rem .85rem;border-radius:7px;
            font-size:.76rem;font-weight:600;text-decoration:none;border:1px solid;
            transition:background .15s;background:transparent;cursor:pointer}
        .nav-btn-signout{border-color:rgba(34,211,238,.28);color:var(--cyan)}
        .nav-btn-signout:hover{background:rgba(34,211,238,.09);border-color:var(--cyan)}
        .app{height:100%;display:flex;flex-direction:column}
        .main-container{flex:1;overflow-y:auto;padding:1.5rem}
        .page-wrap{max-width:1600px;margin:0 auto}
        .back-btn{display:inline-flex;align-items:center;gap:.38rem;padding:.42rem 1rem;border-radius:8px;
            font-size:.78rem;font-weight:600;text-decoration:none;color:var(--cyan);
            border:1px solid rgba(34,211,238,.28);background:rgba(34,211,238,.04);
            transition:.15s;margin-bottom:1.2rem}
        .back-btn:hover{background:rgba(34,211,238,.1);border-color:var(--cyan)}
        .page-title{font-weight:800;font-size:clamp(1.5rem,3vw,2rem);
            background:linear-gradient(135deg,var(--cyan),var(--purple));
            -webkit-background-clip:text;-webkit-text-fill-color:transparent;margin-bottom:.5rem}
        .difficulty-badge{display:inline-flex;align-items:center;gap:.3rem;padding:.25rem .8rem;
            border-radius:20px;font-size:.7rem;font-weight:700;text-transform:uppercase}
        .difficulty-easy  {background:rgba(74,222,128,.12);color:var(--green); border:1px solid rgba(74,222,128,.25)}
        .difficulty-medium{background:rgba(250,204,21,.12); color:var(--yellow);border:1px solid rgba(250,204,21,.25)}
        .difficulty-hard  {background:rgba(248,113,113,.12);color:var(--red);   border:1px solid rgba(248,113,113,.25)}
        .completed-badge  {background:rgba(34,211,238,.12); color:var(--cyan);  border:1px solid rgba(34,211,238,.25)}
        .challenge-card{background:var(--bg2);border:1px solid var(--border2);border-radius:14px;
            padding:1.2rem 1.5rem;margin-bottom:1rem}
        .challenge-card h5{color:var(--cyan);font-weight:700;margin-bottom:.5rem}
        .challenge-card p{color:var(--dim);line-height:1.6;font-size:.9rem}
        .expected-rows{font-size:.75rem;color:var(--purple);margin-top:.5rem}
        .editor-card{background:var(--bg2);border:1px solid var(--border2);border-radius:14px;
            padding:1rem;display:flex;flex-direction:column;height:100%}
        .editor-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem}
        .editor-header label{font-weight:600;color:var(--cyan);font-size:.85rem}
        .live-toggle{font-size:.75rem;color:var(--dim);display:flex;align-items:center;gap:.3rem}
        .live-toggle input{accent-color:var(--cyan)}
        .editor-wrapper{flex:1;min-height:280px}
        .CodeMirror{background:#0f172a;border:1px solid rgba(34,211,238,.12);border-radius:12px;
            font-family:'JetBrains Mono',monospace;font-size:.85rem;height:100%}
        .CodeMirror-gutters{background:#0f172a;border-right:1px solid rgba(255,255,255,.03)}
        .editor-actions{display:flex;justify-content:space-between;align-items:center;
            margin-top:.75rem;gap:.5rem;flex-wrap:wrap}
        .btn-outline-cyan{border:1px solid rgba(34,211,238,.28);color:var(--cyan);border-radius:40px;
            padding:.4rem 1rem;font-size:.75rem;font-weight:500;background:transparent;
            transition:.2s;display:inline-flex;align-items:center;gap:.3rem;cursor:pointer}
        .btn-outline-cyan:hover{background:rgba(34,211,238,.1);border-color:var(--cyan)}
        .btn-warning-custom{background:rgba(245,158,11,.2);border:1px solid #f59e0b;color:#f59e0b;
            border-radius:40px;padding:.4rem 1rem;font-size:.75rem;font-weight:500;cursor:pointer}
        .btn-warning-custom:hover{background:rgba(245,158,11,.3)}
        .btn-gradient{background:linear-gradient(135deg,#0e7490,#0b6378);border:none;color:white;
            border-radius:40px;padding:.5rem 1.2rem;font-weight:500;font-size:.8rem;
            transition:.2s;cursor:pointer}
        .btn-gradient:hover{transform:translateY(-1px);box-shadow:0 4px 12px rgba(8,145,178,.4)}
        .debug-box{background:#0b1220;border-left:4px solid #f59e0b;padding:.5rem .8rem;
            border-radius:8px;font-family:'JetBrains Mono',monospace;font-size:.75rem;
            margin-top:.5rem;word-break:break-all}
        .results-panel{background:var(--bg2);border:1px solid var(--border2);border-radius:14px;
            padding:1rem;display:flex;flex-direction:column;height:100%}
        .results-header{display:flex;justify-content:space-between;align-items:center;
            margin-bottom:.75rem;flex-wrap:wrap}
        .results-header h5{color:var(--cyan);font-weight:700;margin:0;font-size:.9rem}
        .results-stats{display:flex;gap:.5rem}
        .results-stats .badge{background:var(--bg3);color:var(--dim);font-weight:500;padding:.25rem .6rem}
        .results-scroll{flex:1;overflow-y:auto;background:#071025;border-radius:12px;padding:.75rem}
        .table-custom{width:100%;font-size:.8rem;border-collapse:collapse}
        .table-custom th{background:#152331;color:var(--cyan);font-weight:600;padding:.5rem;position:sticky;top:0}
        .table-custom td{padding:.4rem .5rem;border-bottom:1px solid rgba(255,255,255,.05);color:var(--dim)}
        .empty-results{text-align:center;padding:2rem;color:var(--muted)}
        .empty-results i{font-size:2rem;margin-bottom:.5rem;opacity:.5;display:block}
        .schema-card{background:var(--bg2);border:1px solid var(--border2);border-radius:14px;
            padding:.8rem 1rem;margin-top:1rem}
        .schema-header{display:flex;justify-content:space-between;align-items:center;
            cursor:pointer;color:var(--cyan);font-weight:600}
        .schema-tables{max-height:0;overflow:hidden;transition:max-height .3s ease}
        .schema-tables.show{max-height:500px;overflow-y:auto;margin-top:.75rem}
        .table-item{margin-bottom:.5rem}
        .table-list-header{padding:.5rem;border-radius:8px;display:flex;
            justify-content:space-between;align-items:center;cursor:pointer;
            background:rgba(34,211,238,.05);font-size:.8rem}
        .table-list-header:hover{background:rgba(34,211,238,.15)}
        .table-list-header .badge{background:#1e293b;color:#94a3b8}
        .table-detail{margin-top:.5rem;margin-left:.5rem;padding:.75rem;
            background:#0f172a;border-radius:8px;display:none}
        .table-detail.show{display:block}
        .record-count{font-size:.7rem;color:var(--dim);margin-bottom:.5rem}
        .main-grid{display:grid;grid-template-columns:1fr 1.2fr;gap:1.2rem;margin-top:.5rem}
        .left-panel{display:flex;flex-direction:column;gap:1rem}
        @media(max-width:860px){.main-grid{grid-template-columns:1fr}.top-nav{padding:0 1rem}}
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
            <span class="nav-welcome">Welcome, <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Student'); ?></span>
            <a href="../auth/logout.php" class="nav-btn nav-btn-signout"><i class="bi bi-box-arrow-right"></i> Sign out</a>
        </div>
    </nav>

    <div class="main-container">
        <div class="page-wrap">
            <a href="challenges.php" class="back-btn"><i class="bi bi-arrow-left-circle-fill"></i> Back to Challenges</a>

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h1 class="page-title"><?php echo htmlspecialchars($challenge['title']); ?></h1>
                <div class="d-flex gap-2" id="badge-area">
                    <?php $diff = strtolower($challenge['difficulty'] ?? 'medium'); ?>
                    <span class="difficulty-badge difficulty-<?php echo $diff; ?>"><?php echo ucfirst($diff); ?></span>
                    <?php if ($already_completed): ?>
                        <span class="difficulty-badge completed-badge">
                            <i class="bi bi-check-circle-fill"></i> Completed
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <div id="alert-area"></div>

            <div class="main-grid">
                <!-- LEFT -->
                <div class="left-panel">
                    <div class="challenge-card">
                        <h5><i class="bi bi-quote me-1"></i> Challenge</h5>
                        <p><?php echo nl2br(htmlspecialchars($challenge['description'])); ?></p>
                        <?php if ($challenge['expected_rows'] !== null): ?>
                            <div class="expected-rows">
                                <i class="bi bi-table"></i>
                                Expected rows affected: <?php echo $challenge['expected_rows']; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="editor-card">
                        <div class="editor-header">
                            <label><i class="bi bi-code-slash"></i> Your solution</label>
                            <label class="live-toggle">
                                <input type="checkbox" id="livePreviewCheckbox" checked>
                                <i class="bi bi-play-circle"></i> Live preview
                            </label>
                        </div>
                        <div class="editor-wrapper">
                            <textarea id="sql_query" style="display:none;"></textarea>
                        </div>
                        <div class="editor-actions">
                            <div class="d-flex gap-2 flex-wrap">
                                <?php if (!$already_completed): ?>
                                    <button type="button" id="forceCompleteBtn" class="btn-outline-cyan">
                                        <i class="bi bi-check-circle"></i> Mark Completed
                                    </button>
                                <?php endif; ?>
                                <button type="button" id="resetSandboxBtn" class="btn-warning-custom">
                                    <i class="bi bi-arrow-counterclockwise"></i> Reset Sandbox
                                </button>
                            </div>
                            <button type="button" id="executeBtn" class="btn-gradient">
                                <i class="bi bi-play-fill"></i> Execute
                            </button>
                        </div>
                        <div id="debug-area" class="mt-2"></div>
                    </div>
                </div>

                <!-- RIGHT -->
                <div class="results-panel">
                    <div class="results-header">
                        <h5><i class="bi bi-table"></i> Live Results</h5>
                        <div class="results-stats">
                            <span id="execution-time" class="badge" style="display:none;"></span>
                            <span id="rows-count"     class="badge" style="display:none;"></span>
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
                <div class="schema-header" onclick="toggleSchema()">
                    <span><i class="bi bi-database me-1"></i> Your Database Schema</span>
                    <i class="bi bi-chevron-down" id="schemaChevron"></i>
                </div>
                <div class="schema-tables" id="schemaTables">
                    <?php foreach ($tables as $table): ?>
                        <div class="table-item">
                            <div class="table-list-header"
                                 onclick="toggleTableDetails('<?php echo htmlspecialchars($table['name']); ?>')">
                                <span><?php echo htmlspecialchars($table['display']); ?></span>
                                <span class="badge"><?php echo $table['rows']; ?> rows</span>
                            </div>
                            <div class="table-detail"
                                 id="detail-<?php echo htmlspecialchars($table['name']); ?>"></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const challengeId      = <?php echo $challenge_id; ?>;
const alreadyCompleted = <?php echo json_encode($already_completed); ?>;

const editor = CodeMirror.fromTextArea(document.getElementById('sql_query'), {
    lineNumbers: true, mode: 'text/x-mysql', theme: 'dracula',
    indentWithTabs: true, smartIndent: true, lineWrapping: true,
    matchBrackets: true, autofocus: true,
    extraKeys: { 'Ctrl-Enter': () => document.getElementById('executeBtn').click() }
});
setTimeout(() => editor.refresh(), 100);

const executeBtn       = document.getElementById('executeBtn');
const resultsArea      = document.getElementById('results-area');
const debugArea        = document.getElementById('debug-area');
const alertArea        = document.getElementById('alert-area');
const forceCompleteBtn = document.getElementById('forceCompleteBtn');
const resetSandboxBtn  = document.getElementById('resetSandboxBtn');
const liveCheckbox     = document.getElementById('livePreviewCheckbox');
const execTimeSpan     = document.getElementById('execution-time');
const rowsCountSpan    = document.getElementById('rows-count');
let liveTimeout        = null;

function showAlert(type, text) {
    const d = document.createElement('div');
    d.className = `alert alert-${type} bg-transparent border-${type} text-${type} alert-dismissible fade show`;
    d.innerHTML = `${text}<button type="button" class="btn-close" data-bs-dismiss="alert"></button>`;
    alertArea.appendChild(d);
    setTimeout(() => d.remove(), 5000);
}

function updateCompletionUI() {
    if (document.querySelector('.completed-badge')) return;
    const ba = document.getElementById('badge-area');
    if (ba) {
        const b = document.createElement('span');
        b.className = 'difficulty-badge completed-badge';
        b.innerHTML = '<i class="bi bi-check-circle-fill"></i> Completed';
        ba.appendChild(b);
    }
    if (forceCompleteBtn) forceCompleteBtn.style.display = 'none';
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
    debugArea.innerHTML = '';

    try {
        const fd = new FormData();
        fd.append('action',    'execute_query');
        fd.append('sql_query', sql);
        fd.append('is_live',   isLive ? 'true' : 'false');

        const data = await (await fetch(window.location.href, { method: 'POST', body: fd })).json();

        if (data.error) {
            const msg = data.message || 'An error occurred.';
            resultsArea.innerHTML = `<div class="empty-results text-danger">
                <i class="bi bi-exclamation-triangle"></i><p>${msg}</p>
                ${data.debug ? `<small class="text-warning d-block mt-2" style="word-break:break-all">${data.debug}</small>` : ''}
            </div>`;
            execTimeSpan.style.display = rowsCountSpan.style.display = 'none';
            if (!isLive && data.error !== 'empty') {
                Swal.fire({ icon:'error', title:'SQL Error',
                    html:`<pre style="text-align:left;font-size:.8rem;white-space:pre-wrap">${msg}</pre>`,
                    background:'#1a2634', color:'#e2e8f0', confirmButtonColor:'#22d3ee' });
            }
            return;
        }

        resultsArea.innerHTML = data.html || '<p class="text-secondary p-3">No results.</p>';
        debugArea.innerHTML   = data.debug ? `<div class="debug-box"><strong>Debug:</strong> ${data.debug}</div>` : '';

        execTimeSpan.textContent    = fmtTime(data.execution_time_ms);
        execTimeSpan.style.display  = 'inline-block';
        rowsCountSpan.textContent   = (data.rows ?? 0) + ' row' + ((data.rows ?? 0) !== 1 ? 's' : '');
        rowsCountSpan.style.display = 'inline-block';

        if (data.already_done) { updateCompletionUI(); return; }

        if (!isLive) {
            if (data.completed) {
                updateCompletionUI();
                Swal.fire({ icon:'success', title:'Correct!', text: data.message,
                    background:'#1a2634', color:'#e2e8f0', confirmButtonColor:'#22d3ee',
                    timer: 2800, timerProgressBar: true });
            } else {
                Swal.fire({ icon:'error', title:'Incorrect', text: data.message,
                    background:'#1a2634', color:'#e2e8f0', confirmButtonColor:'#22d3ee' });
            }
        }

    } catch (err) {
        resultsArea.innerHTML = `<div class="empty-results text-danger"><i class="bi bi-exclamation-triangle"></i><p>${err.message}</p></div>`;
        execTimeSpan.style.display = rowsCountSpan.style.display = 'none';
        if (!isLive) Swal.fire({ icon:'error', title:'Error', text: err.message,
            background:'#1a2634', color:'#e2e8f0', confirmButtonColor:'#22d3ee' });
    } finally {
        if (!isLive) {
            executeBtn.disabled  = false;
            executeBtn.innerHTML = '<i class="bi bi-play-fill"></i> Execute';
        }
        resultsArea.style.opacity = '1';
    }
}

executeBtn.addEventListener('click', () => executeQuery(editor.getValue().trim(), false));

editor.on('change', cm => {
    if (!liveCheckbox.checked) return;
    clearTimeout(liveTimeout);
    liveTimeout = setTimeout(() => {
        const sql = cm.getValue().trim();
        if (sql) executeQuery(sql, true);
        else {
            resultsArea.innerHTML = '<div class="empty-results"><i class="bi bi-arrow-left"></i><p>Your query results will appear here as you type.</p></div>';
            debugArea.innerHTML = '';
            execTimeSpan.style.display = rowsCountSpan.style.display = 'none';
        }
    }, 700);
});

if (liveCheckbox.checked && editor.getValue().trim())
    setTimeout(() => executeQuery(editor.getValue().trim(), true), 500);

if (forceCompleteBtn) {
    forceCompleteBtn.addEventListener('click', async () => {
        if (!confirm('Mark this challenge as completed without solving it?')) return;
        forceCompleteBtn.disabled  = true;
        forceCompleteBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        try {
            const fd = new FormData(); fd.append('action','force_complete');
            const data = await (await fetch(window.location.href,{method:'POST',body:fd})).json();
            if (data.success) {
                updateCompletionUI();
                Swal.fire({icon:'success',title:'Marked Complete',text:data.message,
                    background:'#1a2634',color:'#e2e8f0',confirmButtonColor:'#22d3ee',timer:2000});
            }
        } catch(e){ showAlert('danger','Error: '+e.message); }
        finally {
            forceCompleteBtn.disabled  = false;
            forceCompleteBtn.innerHTML = '<i class="bi bi-check-circle"></i> Mark Completed';
        }
    });
}

if (resetSandboxBtn) {
    resetSandboxBtn.addEventListener('click', async () => {
        if (!confirm('Reset your private data to the original state? This will undo all your changes.')) return;
        resetSandboxBtn.disabled  = true;
        resetSandboxBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        try {
            const fd = new FormData(); fd.append('action','reset_sandbox');
            const data = await (await fetch(window.location.href,{method:'POST',body:fd})).json();
            if (data.success) {
                Swal.fire({icon:'success',title:'Reset Complete',text:data.message,
                    background:'#1a2634',color:'#e2e8f0',confirmButtonColor:'#22d3ee',timer:2000})
                    .then(()=>location.reload());
            } else showAlert('danger', data.message||'Reset failed.');
        } catch(e){ showAlert('danger','Error: '+e.message); }
        finally {
            resetSandboxBtn.disabled  = false;
            resetSandboxBtn.innerHTML = '<i class="bi bi-arrow-counterclockwise"></i> Reset Sandbox';
        }
    });
}

if (alreadyCompleted) updateCompletionUI();

function toggleSchema() {
    document.getElementById('schemaTables').classList.toggle('show');
    const ch = document.getElementById('schemaChevron');
    ch.classList.toggle('bi-chevron-down');
    ch.classList.toggle('bi-chevron-up');
}

async function toggleTableDetails(tableName) {
    const d = document.getElementById(`detail-${tableName}`);
    if (d.classList.contains('show')) { d.classList.remove('show'); return; }
    d.classList.add('show');
    if (d.innerHTML.trim()) return;
    d.innerHTML = '<div class="text-center py-2"><span class="spinner-border spinner-border-sm"></span> Loading…</div>';
    try {
        const fd = new FormData();
        fd.append('action','schema_table');
        fd.append('table', tableName);
        const data = await (await fetch(window.location.href,{method:'POST',body:fd})).json();
        if (data.error) { d.innerHTML=`<div class="text-danger">${data.error}</div>`; return; }
        let html = `<div class="record-count"><strong>Total rows:</strong> ${data.count}</div>`;
        if (data.rows.length) {
            html += '<div class="table-responsive"><table class="table table-sm table-custom"><thead><tr>';
            data.fields.forEach(f => html += `<th>${f}</th>`);
            html += '</tr></thead><tbody>';
            data.rows.forEach(r => {
                html += '<tr>';
                data.fields.forEach(f => html += `<td>${r[f]!=null?r[f]:'NULL'}</td>`);
                html += '</tr>';
            });
            html += '</tbody></table></div>';
            if (data.count > data.rows.length)
                html += `<div class="text-muted" style="font-size:.72rem">Showing ${data.rows.length} of ${data.count} rows</div>`;
        } else html += '<div class="text-secondary">No rows in this table.</div>';
        d.innerHTML = html;
    } catch(e) { d.innerHTML='<div class="text-danger">Error loading table.</div>'; }
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $conn->close(); ?>