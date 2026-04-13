<?php
// student/lesson.php
session_start();
require_once '../config/database.php';

$is_logged_in = isset($_SESSION['user_id']);
$user_name = '';
if ($is_logged_in) {
    $user_name = htmlspecialchars($_SESSION['full_name'] ?? 'Student');
    $first_name = explode(' ', $user_name)[0];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SQL Tutorial | SQL Academy</title>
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

        html, body {
            height: 100%;
        }

        body {
            background: var(--bg);
            font-family: 'Outfit', sans-serif;
            color: var(--text);
            background-image:
                radial-gradient(ellipse at 15% 20%, rgba(34,211,238,0.05) 0, transparent 55%),
                radial-gradient(ellipse at 85% 80%, rgba(167,139,250,0.05) 0, transparent 55%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ════════════════════════════
           TOP NAVBAR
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
            flex-shrink: 0;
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
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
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
        .nav-welcome span {
            color: var(--cyan);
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
            transition: background 0.15s, box-shadow 0.15s;
            font-family: 'Outfit', sans-serif;
            background: transparent;
            cursor: pointer;
            line-height: 1;
            white-space: nowrap;
        }
        .nav-btn i { font-size: 0.68rem; }
        .nav-btn-signout {
            border-color: rgba(34,211,238,0.28);
            color: var(--cyan);
        }
        .nav-btn-signout:hover {
            background: rgba(34,211,238,0.09);
            border-color: var(--cyan);
            color: var(--cyan);
        }
        .nav-btn-login {
            border-color: rgba(74,222,128,0.28);
            color: var(--green);
        }
        .nav-btn-login:hover {
            background: rgba(74,222,128,0.09);
            border-color: var(--green);
            color: var(--green);
        }

        /* ════════════════════════════
           PAGE LAYOUT — true full-height split
        ════════════════════════════ */
        .page-outer {
            flex: 1;
            display: flex;
            overflow: hidden;          /* children scroll independently */
        }

        /* ─── LEFT PANEL ─── */
        .left-panel {
            width: 258px;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            gap: 0.6rem;
            padding: 1.4rem 0 1.4rem 1.5rem;
            position: sticky;
            top: var(--nav-h);
            height: calc(100vh - var(--nav-h));
            overflow: hidden;
        }

        /* Back-to-dashboard button – only shown when logged in */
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
            width: 100%;
            justify-content: center;
            font-family: 'Outfit', sans-serif;
            flex-shrink: 0;
        }
        .back-btn i { font-size: 0.7rem; }
        .back-btn:hover {
            background: rgba(34,211,238,0.1);
            border-color: var(--cyan);
            color: var(--cyan);
        }

        /* Sidebar */
        .sidebar {
            flex: 1;
            min-height: 0;
            display: flex;
            flex-direction: column;
            background: var(--bg2);
            border: 1px solid var(--border2);
            border-radius: 12px;
            overflow: hidden;
        }
        .sidebar-hd {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.8rem 1rem;
            border-bottom: 1px solid var(--border2);
            background: rgba(255,255,255,0.02);
            flex-shrink: 0;
        }
        .sidebar-hd span {
            font-weight: 700;
            font-size: 0.83rem;
            color: var(--text);
        }
        .sidebar-scroll {
            overflow-y: auto;
            flex: 1;
            padding: 0.4rem 0.5rem 1rem;
        }
        .sidebar-scroll::-webkit-scrollbar { width: 3px; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: rgba(34,211,238,0.22); border-radius: 4px; }

        .nav-cat {
            font-size: 0.59rem;
            text-transform: uppercase;
            letter-spacing: 0.13em;
            font-weight: 700;
            color: var(--cyan);
            padding: 0.85rem 0.55rem 0.28rem;
            display: flex;
            align-items: center;
            gap: 0.32rem;
        }
        .nav-cat i { font-size: 0.62rem; opacity: 0.75; }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 0.38rem;
            padding: 0.38rem 0.65rem;
            border-radius: 6px;
            color: var(--dim);
            text-decoration: none;
            font-size: 0.78rem;
            font-weight: 500;
            border-left: 2px solid transparent;
            transition: all 0.12s;
            cursor: pointer;
            margin-bottom: 1px;
        }
        .nav-item:hover {
            background: rgba(34,211,238,0.06);
            color: #c8d8e8;
            border-left-color: rgba(34,211,238,0.22);
        }
        .nav-item.active {
            background: rgba(34,211,238,0.1);
            color: var(--cyan);
            border-left-color: var(--cyan);
            font-weight: 600;
        }
        .nav-dot {
            width: 4px; height: 4px;
            border-radius: 50%;
            background: currentColor;
            opacity: 0.38;
            flex-shrink: 0;
        }

        /* ─── RIGHT PANEL ─── */
        .right-panel {
            flex: 1;
            min-width: 0;
            overflow-y: auto;
            padding: 1.4rem 1.5rem 3rem 1.4rem;
        }
        .right-panel::-webkit-scrollbar { width: 4px; }
        .right-panel::-webkit-scrollbar-thumb { background: rgba(34,211,238,0.15); border-radius: 4px; }

        /* Breadcrumb */
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 0.38rem;
            margin-bottom: 0.9rem;
            font-size: 0.75rem;
            color: var(--muted);
        }
        .breadcrumb a {
            color: var(--muted);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.22rem;
            transition: color 0.12s;
        }
        .breadcrumb a:hover { color: var(--dim); }
        .bc-sep { opacity: 0.3; font-size: 0.7rem; }
        .bc-now { color: var(--cyan); font-weight: 600; }

        /* ════════════════════════════
           LESSON CARD
        ════════════════════════════ */
        .lesson-card {
            background: var(--bg2);
            border: 1px solid var(--border2);
            border-radius: 12px;
            overflow: hidden;
        }

        .card-hd {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
            padding: 1.35rem 1.75rem 1.1rem;
            border-bottom: 1px solid var(--border2);
            background: rgba(255,255,255,0.015);
        }
        .card-hd h2 {
            font-family: 'Outfit', sans-serif;
            font-weight: 800;
            font-size: 1.5rem;
            color: var(--cyan);
            line-height: 1.2;
            margin: 0;
        }
        .lsn-badge {
            display: inline-flex;
            align-items: center;
            font-size: 0.64rem;
            font-weight: 700;
            padding: 0.2rem 0.6rem;
            border-radius: 4px;
            text-transform: uppercase;
            letter-spacing: 0.09em;
            border: 1px solid;
            white-space: nowrap;
            flex-shrink: 0;
            margin-top: 0.28rem;
        }

        .card-body {
            padding: 1.55rem 1.75rem 2rem;
        }
        .card-body > p:first-child {
            font-size: 0.97rem;
            color: #b0c4d8;
            line-height: 1.78;
            margin-bottom: 1.1rem;
        }
        .card-body p {
            color: var(--dim);
            line-height: 1.8;
            margin-bottom: 0.7rem;
            font-size: 0.91rem;
        }
        .card-body h3 {
            color: var(--purple);
            font-size: 0.92rem;
            font-weight: 700;
            margin-top: 1.45rem;
            margin-bottom: 0.55rem;
            display: flex;
            align-items: center;
            gap: 0.42rem;
        }
        .card-body h3::before {
            content: '';
            display: inline-block;
            width: 3px; height: 1em;
            background: var(--purple);
            border-radius: 2px;
            flex-shrink: 0;
        }
        .card-body ul {
            color: var(--dim);
            line-height: 1.9;
            padding-left: 1.15rem;
            margin-bottom: 0.7rem;
            font-size: 0.9rem;
        }
        .card-body ul li { margin-bottom: 0.18rem; }

        .card-body code {
            font-family: 'JetBrains Mono', monospace;
            background: rgba(244,114,182,0.08);
            color: var(--pink);
            padding: 0.11rem 0.38rem;
            border-radius: 5px;
            font-size: 0.77rem;
            border: 1px solid rgba(244,114,182,0.14);
        }
        .card-body pre code {
            background: none; color: inherit;
            padding: 0; border: none; font-size: inherit; border-radius: 0;
        }

        /* ════════════════════════════
           SQL CODE BLOCK
        ════════════════════════════ */
        .sql-block {
            background: #040810;
            border: 1px solid rgba(255,255,255,0.09);
            border-radius: 9px;
            overflow: hidden;
            margin: 0.7rem 0 0.9rem;
        }
        .sql-block-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.38rem 0.85rem;
            background: rgba(255,255,255,0.025);
            border-bottom: 1px solid rgba(255,255,255,0.07);
        }
        .sql-lang {
            font-size: 0.57rem;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--muted);
            display: flex;
            align-items: center;
            gap: 0.38rem;
        }
        .sql-lang::before {
            content: '';
            width: 6px; height: 6px;
            border-radius: 50%;
            background: var(--cyan);
            opacity: 0.5;
        }
        .sql-copy {
            font-size: 0.61rem;
            color: var(--muted);
            background: none;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.26rem;
            font-family: 'Outfit', sans-serif;
            transition: color 0.12s;
            padding: 0;
        }
        .sql-copy:hover { color: var(--dim); }
        .sql-block pre {
            padding: 0.9rem 1.05rem;
            margin: 0;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.81rem;
            line-height: 1.82;
            overflow-x: auto;
            background: transparent;
        }
        .sql-block pre::-webkit-scrollbar { height: 3px; }
        .sql-block pre::-webkit-scrollbar-thumb { background: rgba(34,211,238,0.18); border-radius: 2px; }

        /* TOKEN COLORS */
        .sk { color: #f472b6; font-weight: 700; }
        .sn { color: #e2e8f0; }
        .ss { color: #4ade80; }
        .snum { color: #fb923c; }
        .so { color: #22d3ee; }
        .sf { color: #facc15; font-weight: 600; }
        .sc { color: #3a4f62; font-style: italic; }
        .sp { color: #55687a; }
        .sw { color: #a78bfa; font-weight: 600; }

        /* ════════════════════════════
           CALLOUT BOXES
        ════════════════════════════ */
        .callout {
            display: flex;
            gap: 0.7rem;
            padding: 0.85rem 1.05rem;
            border-radius: 8px;
            border: 1px solid;
            margin: 0.9rem 0;
            font-size: 0.86rem;
            line-height: 1.65;
            align-items: flex-start;
        }
        .c-icon { font-size: 0.92rem; flex-shrink: 0; margin-top: 0.06rem; }
        .c-body { flex: 1; min-width: 0; }
        .c-body strong {
            display: block;
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            font-weight: 700;
            margin-bottom: 0.18rem;
        }
        .c-tip     { background: rgba(34,211,238,0.05);  border-color: rgba(34,211,238,0.2);  color: #93c5fd; }
        .c-tip     strong { color: var(--cyan); }
        .c-warn    { background: rgba(248,113,113,0.05); border-color: rgba(248,113,113,0.2); color: #fca5a5; }
        .c-warn    strong { color: var(--red); }
        .c-example { background: rgba(167,139,250,0.05); border-color: rgba(167,139,250,0.2); color: #c4b5fd; }
        .c-example strong { color: var(--purple); }

        /* ════════════════════════════
           TRY-IT BUTTON
        ════════════════════════════ */
        .btn-try {
            display: inline-flex;
            align-items: center;
            gap: 0.36rem;
            background: linear-gradient(135deg, #0e7490, #0b6378);
            color: #fff;
            padding: 0.46rem 1.05rem;
            border-radius: 7px;
            font-size: 0.77rem;
            font-weight: 600;
            margin-top: 0.95rem;
            margin-right: 0.45rem;
            border: 1px solid rgba(34,211,238,0.2);
            cursor: pointer;
            font-family: 'Outfit', sans-serif;
            transition: transform 0.14s, box-shadow 0.14s;
            text-decoration: none;
        }
        .btn-try:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 14px rgba(8,145,178,0.28);
            color: #fff;
        }
        .btn-try i { font-size: 0.68rem; }

        .sec-div {
            border: none;
            border-top: 1px solid var(--border);
            margin: 1.4rem 0;
        }

        /* ════════════════════════════
           RESPONSIVE
        ════════════════════════════ */
        @media (max-width: 860px) {
            .page-outer {
                flex-direction: column;
                overflow: visible;
            }
            .left-panel {
                width: 100%;
                height: auto;
                position: static;
                padding: 1rem 1rem 0;
                overflow: visible;
            }
            .sidebar {
                max-height: 260px;
            }
            .right-panel {
                overflow: visible;
                padding: 1rem;
            }
        }
        @media (max-width: 560px) {
            .top-nav { padding: 0 1rem; }
            .card-hd, .card-body { padding: 1.1rem; }
            .card-hd h2 { font-size: 1.2rem; }
            .nav-welcome { display: none; }
        }
    </style>
</head>
<body>

<!-- ══════ NAVBAR ══════ -->
<nav class="top-nav">
    <a class="brand" href="#">
        <div class="brand-icon"><i class="bi bi-terminal-fill"></i></div>
        <span class="brand-name">SQL Academy</span>
    </a>
    <div class="nav-right">
        <?php if ($is_logged_in): ?>
            <span class="nav-welcome">Welcome, <span><?php echo $first_name ?? $user_name; ?></span></span>
            <a href="../auth/logout.php" class="nav-btn nav-btn-signout">
                <i class="bi bi-box-arrow-right"></i> Sign out
            </a>
        <?php else: ?>
            <a href="../auth/login.php" class="nav-btn nav-btn-login">
                <i class="bi bi-box-arrow-in-right"></i> Login
            </a>
        <?php endif; ?>
    </div>
</nav>

<!-- ══════ PAGE OUTER ══════ -->
<div class="page-outer">

    <!-- LEFT PANEL: back button (only if logged in) + sidebar -->
    <div class="left-panel">
        <?php if ($is_logged_in): ?>
            <a href="dashboard.php" class="back-btn">
                <i class="bi bi-arrow-left-circle-fill"></i> Go back to Dashboard
            </a>
        <?php endif; ?>
        <aside class="sidebar">
            <div class="sidebar-hd">
                <i class="bi bi-book-half" style="color:var(--cyan); font-size:0.82rem;"></i>
                <span>SQL Tutorial</span>
            </div>
            <div class="sidebar-scroll" id="lesson-nav"></div>
        </aside>
    </div>

    <!-- RIGHT PANEL: breadcrumb + lesson -->
    <div class="right-panel">
        <nav class="breadcrumb">
            <a href="../index.php"><i class="bi bi-house-fill"></i> Home</a>
            <span class="bc-sep">›</span>
            <a href="#">Tutorial</a>
            <span class="bc-sep">›</span>
            <span class="bc-now" id="bc-now">Introduction</span>
        </nav>

        <div class="lesson-card">
            <div class="card-hd">
                <h2 id="lsn-title">Loading…</h2>
                <span class="lsn-badge" id="lsn-badge"></span>
            </div>
            <div class="card-body" id="lsn-body"></div>
        </div>
    </div>

</div><!-- /page-outer -->

<script>
/* ════════════════════════════════════════
   SQL SYNTAX HIGHLIGHTER
════════════════════════════════════════ */
const KW = new Set([
    'SELECT','FROM','WHERE','INSERT','INTO','VALUES','UPDATE','SET',
    'DELETE','CREATE','DROP','ALTER','TABLE','DATABASE','INDEX','VIEW',
    'JOIN','INNER','LEFT','RIGHT','FULL','OUTER','ON','AS',
    'ORDER','BY','GROUP','HAVING','LIMIT','DISTINCT','AND','OR','NOT',
    'IN','BETWEEN','LIKE','IS','NULL','EXISTS','ANY','ALL','UNION',
    'CASE','WHEN','THEN','ELSE','END','PRIMARY','KEY','FOREIGN',
    'REFERENCES','UNIQUE','DEFAULT','CHECK','AUTO_INCREMENT',
    'MODIFY','COLUMN','ADD','IF','TRUE','FALSE','ASC','DESC',
    'CONSTRAINT','USE','TRUNCATE','GRANT','REVOKE','OFFSET','RENAME'
]);
const FN = new Set([
    'COUNT','SUM','AVG','MIN','MAX','NOW','CURDATE','DATE',
    'YEAR','MONTH','DAY','IFNULL','COALESCE','LENGTH','UPPER',
    'LOWER','TRIM','ROUND','CONCAT','SUBSTRING','DATE_FORMAT',
    'LAST_INSERT_ID','ISNULL','NULLIF'
]);

function e(s){ return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

function hl(raw){
    let r='',i=0,s=raw,n=s.length;
    while(i<n){
        if((s[i]==='-'&&s[i+1]==='-')||s[i]==='#'){
            let end=s.indexOf('\n',i); if(end<0)end=n;
            r+=`<span class="sc">${e(s.slice(i,end))}</span>`; i=end; continue;
        }
        if(s[i]==='/'&&s[i+1]==='*'){
            let end=s.indexOf('*/',i+2); end=end<0?n:end+2;
            r+=`<span class="sc">${e(s.slice(i,end))}</span>`; i=end; continue;
        }
        if(s[i]==="'"){
            let j=i+1; while(j<n&&!(s[j]==="'"&&s[j-1]!=='\\'))j++; j++;
            r+=`<span class="ss">${e(s.slice(i,j))}</span>`; i=j; continue;
        }
        if(s[i]==='%'){ r+=`<span class="sw">%</span>`; i++; continue; }
        if(/[0-9]/.test(s[i])&&(i===0||!/[a-zA-Z_]/.test(s[i-1]))){
            let j=i; while(j<n&&/[0-9.]/.test(s[j]))j++;
            r+=`<span class="snum">${e(s.slice(i,j))}</span>`; i=j; continue;
        }
        if('<>=!+-*/'.includes(s[i])){ r+=`<span class="so">${e(s[i])}</span>`; i++; continue; }
        if('(),;.'.includes(s[i])){ r+=`<span class="sp">${e(s[i])}</span>`; i++; continue; }
        if(/[a-zA-Z_]/.test(s[i])){
            let j=i; while(j<n&&/[a-zA-Z0-9_]/.test(s[j]))j++;
            const w=s.slice(i,j), u=w.toUpperCase();
            if(KW.has(u))      r+=`<span class="sk">${e(w)}</span>`;
            else if(FN.has(u)) r+=`<span class="sf">${e(w)}</span>`;
            else               r+=`<span class="sn">${e(w)}</span>`;
            i=j; continue;
        }
        r+=e(s[i]); i++;
    }
    return r;
}

let _ci=0;
function sqlBlock(code){
    const id='cb'+(++_ci);
    return `<div class="sql-block">
        <div class="sql-block-bar">
            <span class="sql-lang">SQL</span>
            <button class="sql-copy" onclick="doCopy('${id}')"><i class="bi bi-clipboard"></i> Copy</button>
        </div>
        <pre id="${id}"><code>${hl(code.trim())}</code></pre>
    </div>`;
}
function doCopy(id){
    const el=document.getElementById(id); if(!el)return;
    navigator.clipboard.writeText(el.innerText).catch(()=>{});
    const btn=el.previousElementSibling?.querySelector('.sql-copy');
    if(btn){ btn.innerHTML='<i class="bi bi-check2"></i> Copied!';
             setTimeout(()=>{ btn.innerHTML='<i class="bi bi-clipboard"></i> Copy'; },1800); }
}

const tip  = t => `<div class="callout c-tip"><span class="c-icon">💡</span><div class="c-body"><strong>Tip</strong>${t}</div></div>`;
const warn = t => `<div class="callout c-warn"><span class="c-icon">⚠️</span><div class="c-body"><strong>Warning</strong>${t}</div></div>`;
const note = t => `<div class="callout c-example"><span class="c-icon">📌</span><div class="c-body"><strong>Note</strong>${t}</div></div>`;
const tryBtn=(q,l)=>`<button class="btn-try" data-q="${q.replace(/"/g,'&quot;')}"><i class="bi bi-play-fill"></i>${l||'Try it Yourself'}</button>`;

/* ════════════════════════════════════════
   LESSONS
════════════════════════════════════════ */
const L = {
intro:{ title:"SQL Introduction", badge:"Basics", body:`
<p>SQL (Structured Query Language) is the standard language for communicating with relational databases. It lets you store, retrieve, and manipulate data.</p>
<ul>
  <li>SQL stands for <strong>Structured Query Language</strong></li>
  <li>It became an ANSI/ISO standard in 1986</li>
  <li>Used by MySQL, PostgreSQL, SQL Server, Oracle, and more</li>
</ul>
<h3>What Can SQL Do?</h3>
<ul>
  <li>Retrieve data — <code>SELECT</code></li>
  <li>Insert new records — <code>INSERT INTO</code></li>
  <li>Update existing records — <code>UPDATE</code></li>
  <li>Delete records — <code>DELETE</code></li>
  <li>Create databases and tables — <code>CREATE</code></li>
  <li>Set access permissions — <code>GRANT</code>, <code>REVOKE</code></li>
</ul>
${tip('This tutorial uses a school database with four tables: <code>students</code>, <code>subjects</code>, <code>enrollments</code>, and <code>grades</code>. Click <em>Try it Yourself</em> to run queries live!')}
${sqlBlock('SELECT * FROM students;')}
${tryBtn('SELECT * FROM students;')}
`},

syntax:{ title:"SQL Syntax", badge:"Basics", body:`
<p>SQL statements are made up of keywords, table names, column names, and conditions. Every statement ends with a semicolon <code>;</code>.</p>
<h3>Basic Structure</h3>
${sqlBlock('SELECT column1, column2\nFROM   table_name\nWHERE  condition;')}
<ul>
  <li><strong>Pink words</strong> — SQL keywords (<code>SELECT</code>, <code>FROM</code>, <code>WHERE</code>)</li>
  <li><strong>White words</strong> — table and column names</li>
  <li>Keywords are case-insensitive, but UPPERCASE is the convention</li>
  <li>Text values must be in single quotes: <code>'CS'</code></li>
  <li>Numbers need no quotes: <code>2</code></li>
</ul>
<h3>Example</h3>
${sqlBlock("SELECT first_name, last_name\nFROM   students\nWHERE  year_level = 2;")}
${tryBtn("SELECT first_name, last_name FROM students WHERE year_level = 2;")}
`},

select:{ title:"SELECT Statement", badge:"Basics", body:`
<p>The <code>SELECT</code> statement retrieves data from a table. The result is called a <em>result-set</em>.</p>
<h3>Select Specific Columns</h3>
${sqlBlock('SELECT column1, column2\nFROM   table_name;')}
<h3>Select All Columns</h3>
${sqlBlock('SELECT *\nFROM   table_name;')}
<h3>Examples</h3>
${sqlBlock('-- Show everything\nSELECT * FROM students;\n\n-- Show only names\nSELECT first_name, last_name FROM students;')}
${tip('Use <code>SELECT *</code> for quick exploration. In production, always list the exact columns you need for better performance.')}
${tryBtn('SELECT first_name, last_name FROM students;')}
`},

select_distinct:{ title:"SELECT DISTINCT", badge:"Basics", body:`
<p><code>DISTINCT</code> filters out duplicate values and returns only unique results.</p>
<h3>Syntax</h3>
${sqlBlock('SELECT DISTINCT column1\nFROM   table_name;')}
<h3>List unique courses</h3>
${sqlBlock('SELECT DISTINCT course\nFROM   students;')}
<h3>Count unique courses</h3>
${sqlBlock('SELECT COUNT(DISTINCT course) AS total_courses\nFROM   students;')}
${tip('<code>DISTINCT</code> applies to the combination of all selected columns, not just the first.')}
${tryBtn('SELECT DISTINCT course FROM students;')}
`},

where:{ title:"WHERE Clause", badge:"Basics", body:`
<p><code>WHERE</code> filters rows — only rows that satisfy the condition are returned.</p>
<h3>Syntax</h3>
${sqlBlock('SELECT column1, column2\nFROM   table_name\nWHERE  condition;')}
<h3>Comparison Operators</h3>
<ul>
  <li><code>=</code> &nbsp;&nbsp; Equal to</li>
  <li><code>&gt;</code> &nbsp;&nbsp; Greater than</li>
  <li><code>&lt;</code> &nbsp;&nbsp; Less than</li>
  <li><code>&gt;=</code> &nbsp; Greater than or equal</li>
  <li><code>&lt;=</code> &nbsp; Less than or equal</li>
  <li><code>&lt;&gt;</code> or <code>!=</code> &nbsp; Not equal</li>
</ul>
<h3>Examples</h3>
${sqlBlock("-- All CS students\nSELECT * FROM students\nWHERE  course = 'CS';\n\n-- Grades above 2.0\nSELECT * FROM grades\nWHERE  grade > 2.0;\n\n-- CS students in year 2\nSELECT * FROM students\nWHERE  course = 'CS' AND year_level = 2;")}
${tryBtn("SELECT * FROM students WHERE course = 'CS';")}
`},

orderby:{ title:"ORDER BY", badge:"Basics", body:`
<p><code>ORDER BY</code> sorts results. Default is ascending (<code>ASC</code>). Use <code>DESC</code> to reverse.</p>
<h3>Syntax</h3>
${sqlBlock('SELECT column1, column2\nFROM   table_name\nORDER BY column1 ASC|DESC;')}
<h3>Examples</h3>
${sqlBlock("-- Alphabetical by last name\nSELECT * FROM students\nORDER BY last_name;\n\n-- Best grades first\nSELECT * FROM grades\nORDER BY grade ASC;\n\n-- By course, then last name\nSELECT * FROM students\nORDER BY course, last_name;")}
${tip('<code>ASC</code> is the default and can be omitted. Write it explicitly when you want the code to be clear.')}
${tryBtn('SELECT * FROM students ORDER BY last_name;')}
`},

and_or_not:{ title:"AND, OR, NOT", badge:"Basics", body:`
<p>Logical operators combine multiple conditions in a <code>WHERE</code> clause.</p>
<ul>
  <li><code>AND</code> — both conditions must be true</li>
  <li><code>OR</code> — at least one condition must be true</li>
  <li><code>NOT</code> — reverses (negates) the condition</li>
</ul>
${sqlBlock("-- AND: both must match\nSELECT * FROM students\nWHERE  course = 'CS' AND year_level = 2;\n\n-- OR: either matches\nSELECT * FROM students\nWHERE  course = 'CS' OR course = 'IT';\n\n-- NOT: exclude CS\nSELECT * FROM students\nWHERE  NOT course = 'CS';")}
${tip("Use parentheses to control evaluation order:<br><code>(course = 'CS' OR course = 'IT') AND year_level = 2</code>")}
${tryBtn("SELECT * FROM students WHERE course = 'CS' AND year_level = 2;")}
`},

insert:{ title:"INSERT INTO", badge:"Basics", body:`
<p><code>INSERT INTO</code> adds a new row to a table.</p>
<h3>Specify columns (recommended)</h3>
${sqlBlock('INSERT INTO table_name (column1, column2)\nVALUES (value1, value2);')}
<h3>All columns — must match table order</h3>
${sqlBlock('INSERT INTO table_name\nVALUES (value1, value2, value3);')}
<h3>Example — add a new student</h3>
${sqlBlock("INSERT INTO students (first_name, last_name, course, year_level)\nVALUES ('John', 'Doe', 'CS', 2);")}
${tip('Always specify column names. If the table structure changes later, your query will still work correctly.')}
${tryBtn("INSERT INTO students (first_name, last_name, course, year_level) VALUES ('John', 'Doe', 'CS', 2);")}
`},

null:{ title:"NULL Values", badge:"Basics", body:`
<p>A <code>NULL</code> value means a field has <strong>no data</strong>. It is not zero or an empty string — it means "unknown" or "missing."</p>
${warn('You cannot use <code>=</code> to test for NULL. You must use <code>IS NULL</code> or <code>IS NOT NULL</code>.')}
<h3>Find rows with NULL</h3>
${sqlBlock('SELECT * FROM students\nWHERE  last_name IS NULL;')}
<h3>Find rows without NULL</h3>
${sqlBlock('SELECT * FROM grades\nWHERE  grade IS NOT NULL;')}
${tip("NULL does not equal anything — not even another NULL. That's why <code>NULL = NULL</code> evaluates to FALSE in SQL.")}
${tryBtn('SELECT * FROM students WHERE last_name IS NULL;')}
`},

update:{ title:"UPDATE Statement", badge:"Basics", body:`
<p><code>UPDATE</code> modifies existing rows in a table.</p>
<h3>Syntax</h3>
${sqlBlock('UPDATE table_name\nSET    column1 = value1, column2 = value2\nWHERE  condition;')}
${warn('Omitting <code>WHERE</code> will update <strong>every row</strong> in the table. Always include it.')}
<h3>Update one column</h3>
${sqlBlock("UPDATE students\nSET    course = 'CS'\nWHERE  student_id = 5;")}
<h3>Update multiple columns</h3>
${sqlBlock("UPDATE students\nSET    course = 'IT', year_level = 3\nWHERE  student_id = 5;")}
${tryBtn("UPDATE students SET course = 'CS' WHERE student_id = 5;")}
`},

delete:{ title:"DELETE Statement", badge:"Basics", body:`
<p><code>DELETE</code> removes rows from a table.</p>
<h3>Syntax</h3>
${sqlBlock('DELETE FROM table_name\nWHERE  condition;')}
${warn('Without <code>WHERE</code>, <strong>all rows</strong> are deleted and cannot be recovered.')}
<h3>Delete one row</h3>
${sqlBlock('DELETE FROM students\nWHERE  student_id = 5;')}
<h3>Delete by condition</h3>
${sqlBlock("DELETE FROM students\nWHERE  course = 'CS';")}
${tip('Run a <code>SELECT</code> with the same <code>WHERE</code> condition first to preview which rows will be deleted.')}
${tryBtn('DELETE FROM students WHERE student_id = 5;')}
`},

limit:{ title:"SELECT TOP / LIMIT", badge:"Basics", body:`
<p><code>LIMIT</code> restricts how many rows are returned. Essential for previewing data or getting "top N" results.</p>
<h3>Syntax</h3>
${sqlBlock('SELECT column1, column2\nFROM   table_name\nLIMIT  number;')}
<h3>First 3 students</h3>
${sqlBlock('SELECT * FROM students\nLIMIT  3;')}
<h3>Top 3 best grades</h3>
${sqlBlock('SELECT * FROM grades\nORDER BY grade ASC\nLIMIT  3;')}
<h3>Pagination with OFFSET</h3>
${sqlBlock('-- Skip 10, return next 5\nSELECT * FROM students\nLIMIT  5 OFFSET 10;')}
${tip('<code>LIMIT + OFFSET</code> is how web applications implement page-by-page results.')}
${tryBtn('SELECT * FROM students LIMIT 3;')}
`},

min_max:{ title:"MIN() and MAX()", badge:"Functions", body:`
<p><code>MIN()</code> returns the smallest value. <code>MAX()</code> returns the largest. Both are aggregate functions.</p>
<h3>Syntax</h3>
${sqlBlock('SELECT MIN(column_name) FROM table_name;\nSELECT MAX(column_name) FROM table_name;')}
<h3>Best and worst grade</h3>
${sqlBlock('SELECT MIN(grade) AS best_grade,\n       MAX(grade) AS worst_grade\nFROM   grades;')}
<h3>Best grade per course</h3>
${sqlBlock('SELECT s.course, MIN(g.grade) AS best_grade\nFROM   students AS s\nJOIN   grades   AS g ON s.student_id = g.student_id\nGROUP BY s.course;')}
${tryBtn('SELECT MIN(grade) AS best_grade, MAX(grade) AS worst_grade FROM grades;')}
`},

count_sum_avg:{ title:"COUNT(), SUM(), AVG()", badge:"Functions", body:`
<p>These aggregate functions summarize data across multiple rows.</p>
<ul>
  <li><code>COUNT()</code> — number of rows</li>
  <li><code>SUM()</code> — total of a numeric column</li>
  <li><code>AVG()</code> — average of a numeric column</li>
</ul>
${sqlBlock('-- How many students?\nSELECT COUNT(*) AS total_students FROM students;\n\n-- Total subject units\nSELECT SUM(units) AS total_units FROM subjects;\n\n-- Average grade\nSELECT AVG(grade) AS average_grade FROM grades;')}
<h3>Combine in one query</h3>
${sqlBlock('SELECT COUNT(*) AS total,\n       AVG(grade)  AS avg_grade,\n       MIN(grade)  AS best_grade\nFROM   grades;')}
${tryBtn('SELECT COUNT(*) AS total, AVG(grade) AS avg_grade, MIN(grade) AS best_grade FROM grades;')}
`},

like:{ title:"LIKE Operator", badge:"Functions", body:`
<p><code>LIKE</code> searches for a pattern in a column. Two wildcards are available:</p>
<ul>
  <li><code>%</code> — any number of characters (including zero)</li>
  <li><code>_</code> — exactly one character</li>
</ul>
${sqlBlock("-- Starts with 'J'\nSELECT * FROM students WHERE first_name LIKE 'J%';\n\n-- Ends with 'son'\nSELECT * FROM students WHERE last_name LIKE '%son';\n\n-- Contains 'an'\nSELECT * FROM students WHERE first_name LIKE '%an%';\n\n-- Second letter is 'o'\nSELECT * FROM students WHERE first_name LIKE '_o%';")}
${tip("Use <code>NOT LIKE</code> to exclude patterns: <code>WHERE first_name NOT LIKE 'J%'</code>")}
${tryBtn("SELECT * FROM students WHERE first_name LIKE 'J%';")}
`},

between:{ title:"BETWEEN Operator", badge:"Functions", body:`
<p><code>BETWEEN</code> selects values within a range, inclusive on both ends. Works with numbers, text, and dates.</p>
<h3>Syntax</h3>
${sqlBlock('SELECT *\nFROM   table_name\nWHERE  column_name BETWEEN value1 AND value2;')}
<h3>Number range</h3>
${sqlBlock('SELECT * FROM grades\nWHERE  grade BETWEEN 1.5 AND 2.5;')}
<h3>Text range</h3>
${sqlBlock("SELECT * FROM students\nWHERE  last_name BETWEEN 'D' AND 'M';")}
<h3>NOT BETWEEN</h3>
${sqlBlock('SELECT * FROM grades\nWHERE  grade NOT BETWEEN 1.0 AND 2.0;')}
${tip('<code>BETWEEN 1.5 AND 2.5</code> is equivalent to <code>&gt;= 1.5 AND &lt;= 2.5</code>.')}
${tryBtn('SELECT * FROM grades WHERE grade BETWEEN 1.5 AND 2.5;')}
`},

aliases:{ title:"Aliases (AS)", badge:"Functions", body:`
<p>An <strong>alias</strong> gives a column or table a temporary name in the result. Makes output readable and shortens JOIN queries.</p>
<h3>Column alias</h3>
${sqlBlock('SELECT first_name AS fname,\n       last_name  AS lname\nFROM   students;')}
<h3>Table alias (used in JOINs)</h3>
${sqlBlock('SELECT s.first_name, g.grade\nFROM   students AS s\nJOIN   grades   AS g ON s.student_id = g.student_id;')}
<h3>Alias on an aggregate</h3>
${sqlBlock('SELECT AVG(grade) AS average_grade\nFROM   grades;')}
${tip('Table aliases like <code>s</code> and <code>g</code> save a lot of typing in complex JOIN queries.')}
${tryBtn('SELECT first_name AS fname, last_name AS lname FROM students;')}
`},

joins:{ title:"SQL JOINs Overview", badge:"Joins", body:`
<p>A <code>JOIN</code> combines rows from two or more tables based on a related column — usually a shared ID (foreign key).</p>
<h3>Types of JOINs</h3>
<ul>
  <li><code>INNER JOIN</code> — rows matching in <strong>both</strong> tables</li>
  <li><code>LEFT JOIN</code> — all from left + matched from right (NULL if no match)</li>
  <li><code>RIGHT JOIN</code> — all from right + matched from left</li>
  <li><code>FULL OUTER JOIN</code> — all rows from both (use UNION in MySQL)</li>
  <li><code>SELF JOIN</code> — a table joined with itself</li>
</ul>
<h3>Why JOINs?</h3>
<p>Student names are in <code>students</code>. Their grades are in <code>grades</code>. JOIN on the shared <code>student_id</code> to see both together:</p>
${sqlBlock('SELECT students.first_name, grades.grade\nFROM   students\nINNER JOIN grades ON students.student_id = grades.student_id;')}
${tryBtn('SELECT students.first_name, grades.grade FROM students INNER JOIN grades ON students.student_id = grades.student_id;','Try INNER JOIN')}
`},

inner_join:{ title:"INNER JOIN", badge:"Joins", body:`
<p><code>INNER JOIN</code> returns only rows that have a match in <strong>both</strong> tables. Rows without a match are excluded.</p>
<h3>Syntax</h3>
${sqlBlock('SELECT   column_name(s)\nFROM     table1\nINNER JOIN table2\n    ON table1.column = table2.column;')}
<h3>Students with their grades</h3>
${sqlBlock('SELECT s.first_name, s.last_name, g.grade\nFROM   students   AS s\nINNER JOIN grades AS g\n    ON s.student_id = g.student_id;')}
${tip('A student with multiple grades will appear once per grade row — that is the expected behavior.')}
${tryBtn('SELECT s.first_name, s.last_name, g.grade FROM students AS s INNER JOIN grades AS g ON s.student_id = g.student_id;')}
`},

left_join:{ title:"LEFT JOIN", badge:"Joins", body:`
<p><code>LEFT JOIN</code> returns <strong>all rows from the left table</strong> and matched rows from the right. Unmatched right-side columns become <code>NULL</code>.</p>
<h3>Syntax</h3>
${sqlBlock('SELECT   column_name(s)\nFROM     table1\nLEFT JOIN table2\n    ON table1.column = table2.column;')}
<h3>All students, with grades if available</h3>
${sqlBlock('SELECT s.first_name, g.grade\nFROM   students   AS s\nLEFT JOIN grades AS g\n    ON s.student_id = g.student_id;')}
<h3>Find students with NO grades</h3>
${sqlBlock('SELECT s.first_name\nFROM   students   AS s\nLEFT JOIN grades AS g\n    ON s.student_id = g.student_id\nWHERE  g.grade IS NULL;')}
${tryBtn('SELECT s.first_name, g.grade FROM students AS s LEFT JOIN grades AS g ON s.student_id = g.student_id;')}
`},

right_join:{ title:"RIGHT JOIN", badge:"Joins", body:`
<p><code>RIGHT JOIN</code> returns <strong>all rows from the right table</strong> and matched rows from the left. The mirror of <code>LEFT JOIN</code>.</p>
<h3>Syntax</h3>
${sqlBlock('SELECT   column_name(s)\nFROM     table1\nRIGHT JOIN table2\n    ON table1.column = table2.column;')}
<h3>All grades, with student name if available</h3>
${sqlBlock('SELECT s.first_name, g.grade\nFROM   students    AS s\nRIGHT JOIN grades AS g\n    ON s.student_id = g.student_id;')}
${tip('Most developers rewrite <code>RIGHT JOIN</code> as a <code>LEFT JOIN</code> by swapping the table order — it reads more naturally.')}
${tryBtn('SELECT s.first_name, g.grade FROM students AS s RIGHT JOIN grades AS g ON s.student_id = g.student_id;')}
`},

self_join:{ title:"SELF JOIN", badge:"Joins", body:`
<p>A <strong>self join</strong> joins a table with itself. You must use aliases to distinguish the two "copies."</p>
<h3>Syntax</h3>
${sqlBlock('SELECT column_name(s)\nFROM   table1 AS T1,\n       table1 AS T2\nWHERE  condition;')}
<h3>Pairs of students in the same course</h3>
${sqlBlock("SELECT a.first_name AS student1,\n       b.first_name AS student2,\n       a.course\nFROM   students AS a,\n       students AS b\nWHERE  a.student_id <> b.student_id\n  AND  a.course = b.course\nORDER BY a.course;")}
${tip('The condition <code>a.student_id &lt;&gt; b.student_id</code> prevents a student from pairing with themselves.')}
${tryBtn("SELECT a.first_name AS student1, b.first_name AS student2, a.course FROM students a, students b WHERE a.student_id <> b.student_id AND a.course = b.course ORDER BY a.course;")}
`},

union:{ title:"UNION Operator", badge:"Joins", body:`
<p><code>UNION</code> combines results of two or more <code>SELECT</code> statements into one result set.</p>
<ul>
  <li>Each SELECT must have the same <strong>number of columns</strong></li>
  <li>Corresponding columns must have <strong>compatible data types</strong></li>
  <li><code>UNION</code> removes duplicates; <code>UNION ALL</code> keeps them</li>
</ul>
<h3>UNION — removes duplicates</h3>
${sqlBlock('SELECT first_name FROM students\nUNION\nSELECT subject_name FROM subjects;')}
<h3>UNION ALL — keeps duplicates (faster)</h3>
${sqlBlock('SELECT first_name FROM students\nUNION ALL\nSELECT subject_name FROM subjects;')}
${tryBtn('SELECT first_name FROM students UNION SELECT subject_name FROM subjects;')}
`},

group_by:{ title:"GROUP BY", badge:"Advanced", body:`
<p><code>GROUP BY</code> groups rows with the same value into summary rows. Almost always used with aggregate functions.</p>
<h3>Syntax</h3>
${sqlBlock('SELECT   column_name, aggregate_function(column)\nFROM     table_name\nWHERE    condition\nGROUP BY column_name;')}
<h3>Count students per course</h3>
${sqlBlock('SELECT course, COUNT(*) AS total\nFROM   students\nGROUP BY course;')}
<h3>Average grade per student</h3>
${sqlBlock('SELECT student_id, AVG(grade) AS avg_grade\nFROM   grades\nGROUP BY student_id;')}
<h3>Best grade per course</h3>
${sqlBlock('SELECT s.course, MIN(g.grade) AS best_grade\nFROM   students AS s\nJOIN   grades   AS g ON s.student_id = g.student_id\nGROUP BY s.course;')}
${tryBtn('SELECT course, COUNT(*) AS total FROM students GROUP BY course;')}
`},

having:{ title:"HAVING Clause", badge:"Advanced", body:`
<p><code>HAVING</code> filters groups after <code>GROUP BY</code>. It works like <code>WHERE</code>, but for aggregate results.</p>
<h3>Syntax</h3>
${sqlBlock('SELECT   column_name, aggregate_function(column)\nFROM     table_name\nGROUP BY column_name\nHAVING   condition;')}
<h3>Students with average grade below 2.0</h3>
${sqlBlock('SELECT student_id, AVG(grade) AS avg_grade\nFROM   grades\nGROUP BY student_id\nHAVING AVG(grade) < 2.0;')}
<h3>Courses with more than 5 students</h3>
${sqlBlock('SELECT course, COUNT(*) AS total\nFROM   students\nGROUP BY course\nHAVING COUNT(*) > 5;')}
${tip('<strong>Rule of thumb:</strong><br>• <code>WHERE</code> — filters individual rows (before grouping)<br>• <code>HAVING</code> — filters groups (after grouping)')}
${tryBtn('SELECT student_id, AVG(grade) AS avg_grade FROM grades GROUP BY student_id HAVING AVG(grade) < 2.0;')}
`},

exists:{ title:"EXISTS Operator", badge:"Advanced", body:`
<p><code>EXISTS</code> checks whether a subquery returns any rows. Returns <code>TRUE</code> as soon as one matching row is found.</p>
<h3>Syntax</h3>
${sqlBlock('SELECT column_name(s)\nFROM   table_name\nWHERE  EXISTS (\n    SELECT 1 FROM table_name WHERE condition\n);')}
<h3>Students who have at least one grade</h3>
${sqlBlock('SELECT first_name, last_name\nFROM   students\nWHERE  EXISTS (\n    SELECT 1 FROM grades\n    WHERE  grades.student_id = students.student_id\n);')}
<h3>NOT EXISTS — students with no grades</h3>
${sqlBlock('SELECT first_name, last_name\nFROM   students\nWHERE  NOT EXISTS (\n    SELECT 1 FROM grades\n    WHERE  grades.student_id = students.student_id\n);')}
${tryBtn('SELECT first_name, last_name FROM students WHERE EXISTS (SELECT 1 FROM grades WHERE grades.student_id = students.student_id);')}
`},

any_all:{ title:"ANY and ALL", badge:"Advanced", body:`
<p>Compare a value against a list of values returned by a subquery.</p>
<ul>
  <li><code>ANY</code> — TRUE if the condition is met by <strong>at least one</strong> value</li>
  <li><code>ALL</code> — TRUE if the condition is met by <strong>every</strong> value</li>
</ul>
<h3>ANY — at least one grade above 2.0</h3>
${sqlBlock('SELECT first_name\nFROM   students\nWHERE  student_id = ANY (\n    SELECT student_id FROM grades WHERE grade > 2.0\n);')}
<h3>ALL — every grade above 2.0</h3>
${sqlBlock('SELECT first_name\nFROM   students\nWHERE  student_id = ALL (\n    SELECT student_id FROM grades WHERE grade > 2.0\n);')}
${tip('<code>ANY</code> is similar to <code>IN</code> with a subquery. <code>ALL</code> is stricter — every value must satisfy the condition.')}
${tryBtn('SELECT first_name FROM students WHERE student_id = ANY (SELECT student_id FROM grades WHERE grade > 2.0);')}
`},

select_into:{ title:"SELECT INTO", badge:"Advanced", body:`
<p>Copies data from one table into a <strong>new</strong> table. In MySQL, use <code>CREATE TABLE … AS SELECT</code>.</p>
<h3>MySQL Syntax</h3>
${sqlBlock('CREATE TABLE new_table AS\nSELECT column1, column2\nFROM   existing_table\nWHERE  condition;')}
<h3>Backup the students table</h3>
${sqlBlock('CREATE TABLE students_backup AS\nSELECT * FROM students;')}
<h3>Copy only CS students</h3>
${sqlBlock("CREATE TABLE cs_students AS\nSELECT * FROM students\nWHERE  course = 'CS';")}
${warn('This creates a <em>new</em> table. To copy into an existing table, use <code>INSERT INTO … SELECT</code> instead.')}
${tryBtn('CREATE TABLE students_backup AS SELECT * FROM students;')}
`},

insert_select:{ title:"INSERT INTO SELECT", badge:"Advanced", body:`
<p>Copies data from one table into an <strong>existing</strong> table.</p>
<h3>Syntax</h3>
${sqlBlock('INSERT INTO table2 (column1, column2)\nSELECT column1, column2\nFROM   table1\nWHERE  condition;')}
<h3>Copy CS students into cs_students</h3>
${sqlBlock("INSERT INTO cs_students (first_name, last_name, course)\nSELECT first_name, last_name, course\nFROM   students\nWHERE  course = 'CS';")}
<h3>Copy all students</h3>
${sqlBlock('INSERT INTO students_archive\nSELECT * FROM students;')}
${tryBtn("INSERT INTO cs_students (first_name, last_name, course) SELECT first_name, last_name, course FROM students WHERE course = 'CS';")}
`},

case:{ title:"CASE Expression", badge:"Advanced", body:`
<p><code>CASE</code> adds if-then-else logic inside SQL. Evaluates conditions in order and returns the first match.</p>
<h3>Syntax</h3>
${sqlBlock("CASE\n    WHEN condition1 THEN result1\n    WHEN condition2 THEN result2\n    ELSE default_result\nEND")}
<h3>Classify grades into labels</h3>
${sqlBlock("SELECT s.first_name, g.grade,\n    CASE\n        WHEN g.grade < 1.5 THEN 'Excellent'\n        WHEN g.grade < 2.0 THEN 'Good'\n        WHEN g.grade < 3.0 THEN 'Passing'\n        ELSE 'Failed'\n    END AS grade_label\nFROM   students AS s\nJOIN   grades   AS g ON s.student_id = g.student_id;")}
${tip('The <code>ELSE</code> clause is optional, but without it unmatched rows return <code>NULL</code>.')}
${tryBtn("SELECT s.first_name, g.grade, CASE WHEN g.grade < 1.5 THEN 'Excellent' WHEN g.grade < 2.0 THEN 'Good' ELSE 'Needs Improvement' END AS grade_label FROM students AS s JOIN grades AS g ON s.student_id = g.student_id;")}
`},

null_functions:{ title:"NULL Functions", badge:"Advanced", body:`
<p>Handle <code>NULL</code> values gracefully so results show meaningful defaults instead of empty cells.</p>
<ul>
  <li><code>IFNULL(expr, alt)</code> — returns <code>alt</code> when <code>expr</code> is NULL (MySQL)</li>
  <li><code>COALESCE(e1, e2, …)</code> — returns the first non-NULL value (SQL standard)</li>
</ul>
<h3>IFNULL — replace NULL grade with 0</h3>
${sqlBlock('SELECT s.first_name,\n       IFNULL(g.grade, 0) AS grade\nFROM   students AS s\nLEFT JOIN grades AS g ON s.student_id = g.student_id;')}
<h3>COALESCE — first non-NULL value</h3>
${sqlBlock("SELECT s.first_name,\n       COALESCE(g.grade, 'No grade yet') AS grade\nFROM   students AS s\nLEFT JOIN grades AS g ON s.student_id = g.student_id;")}
${tip('<code>COALESCE</code> works in all major databases. <code>IFNULL</code> is MySQL-specific.')}
${tryBtn("SELECT s.first_name, IFNULL(g.grade, 0) AS grade FROM students AS s LEFT JOIN grades AS g ON s.student_id = g.student_id;")}
`},

create_db:{ title:"CREATE DATABASE", badge:"DB & Tables", body:`
<p><code>CREATE DATABASE</code> creates a new, empty database.</p>
<h3>Syntax</h3>
${sqlBlock('CREATE DATABASE database_name;')}
<h3>Safe — only create if it does not exist</h3>
${sqlBlock('CREATE DATABASE IF NOT EXISTS my_school;')}
<h3>Select it to use</h3>
${sqlBlock('USE my_school;')}
${tip('You need the appropriate privileges to create a database on most servers.')}
${tryBtn('CREATE DATABASE my_test_db;')}
`},

drop_db:{ title:"DROP DATABASE", badge:"DB & Tables", body:`
<p><code>DROP DATABASE</code> permanently deletes a database along with all its tables and data.</p>
<h3>Syntax</h3>
${sqlBlock('DROP DATABASE database_name;')}
<h3>Safe — only drop if it exists</h3>
${sqlBlock('DROP DATABASE IF EXISTS my_test_db;')}
${warn('This action is <strong>irreversible</strong>. Always back up before dropping a database.')}
${tryBtn('DROP DATABASE IF EXISTS my_test_db;')}
`},

create_table:{ title:"CREATE TABLE", badge:"DB & Tables", body:`
<p><code>CREATE TABLE</code> defines a new table with its columns and data types.</p>
<h3>Syntax</h3>
${sqlBlock('CREATE TABLE table_name (\n    column1  datatype,\n    column2  datatype,\n    ...\n);')}
<h3>Common Data Types</h3>
<ul>
  <li><code>INT</code> — whole numbers</li>
  <li><code>VARCHAR(n)</code> — variable-length text up to n characters</li>
  <li><code>DECIMAL(p, s)</code> — decimal numbers (e.g., grades: 1.75)</li>
  <li><code>DATE</code> — date values (YYYY-MM-DD)</li>
</ul>
<h3>Example</h3>
${sqlBlock('CREATE TABLE teachers (\n    teacher_id  INT          PRIMARY KEY,\n    first_name  VARCHAR(50)  NOT NULL,\n    last_name   VARCHAR(50)  NOT NULL,\n    subject     VARCHAR(100)\n);')}
${tryBtn('CREATE TABLE teachers (teacher_id INT PRIMARY KEY, first_name VARCHAR(50), last_name VARCHAR(50), subject VARCHAR(100));')}
`},

drop_table:{ title:"DROP TABLE", badge:"DB & Tables", body:`
<p><code>DROP TABLE</code> deletes a table — its structure and all data.</p>
<h3>Syntax</h3>
${sqlBlock('DROP TABLE table_name;')}
<h3>Safe version</h3>
${sqlBlock('DROP TABLE IF EXISTS teachers;')}
${warn('Unlike <code>DELETE</code>, this removes the table itself. It cannot be recovered.')}
${tip("To delete all rows but keep the table structure, use <code>TRUNCATE TABLE teachers;</code>.")}
${tryBtn('DROP TABLE IF EXISTS teachers;')}
`},

alter_table:{ title:"ALTER TABLE", badge:"DB & Tables", body:`
<p><code>ALTER TABLE</code> modifies an existing table — add, remove, or change columns without recreating it.</p>
<h3>Add a column</h3>
${sqlBlock('ALTER TABLE students\nADD email VARCHAR(100);')}
<h3>Drop a column</h3>
${sqlBlock('ALTER TABLE students\nDROP COLUMN email;')}
<h3>Modify a column's data type</h3>
${sqlBlock('ALTER TABLE students\nMODIFY COLUMN year_level TINYINT;')}
<h3>Rename a column (MySQL 8+)</h3>
${sqlBlock('ALTER TABLE students\nRENAME COLUMN year_level TO year;')}
${warn("Check existing data before changing a column's type — converting text to integer on a column containing letters will cause an error.")}
${tryBtn('ALTER TABLE students ADD email VARCHAR(100);')}
`},

constraints:{ title:"Constraints", badge:"DB & Tables", body:`
<p>Constraints are rules applied to columns to enforce data integrity.</p>
<ul>
  <li><code>NOT NULL</code> — column must always have a value</li>
  <li><code>UNIQUE</code> — all values must be different</li>
  <li><code>PRIMARY KEY</code> — unique identifier for each row (NOT NULL + UNIQUE)</li>
  <li><code>FOREIGN KEY</code> — links to a primary key in another table</li>
  <li><code>CHECK</code> — values must satisfy a condition</li>
  <li><code>DEFAULT</code> — default value when none is provided</li>
</ul>
<h3>Table with multiple constraints</h3>
${sqlBlock("CREATE TABLE students (\n    student_id  INT          AUTO_INCREMENT PRIMARY KEY,\n    first_name  VARCHAR(50)  NOT NULL,\n    last_name   VARCHAR(50)  NOT NULL,\n    course      VARCHAR(20)  DEFAULT 'Undecided',\n    year_level  INT          CHECK (year_level BETWEEN 1 AND 4)\n);")}
${tryBtn('ALTER TABLE students ADD PRIMARY KEY (student_id);')}
`},

views:{ title:"Views", badge:"DB & Tables", body:`
<p>A <strong>view</strong> is a saved <code>SELECT</code> query stored as a virtual table. It does not store data physically — it runs the query each time you access it.</p>
<h3>Create a view</h3>
${sqlBlock("CREATE VIEW high_achievers AS\nSELECT s.first_name, s.last_name,\n       AVG(g.grade) AS avg_grade\nFROM   students AS s\nJOIN   grades   AS g ON s.student_id = g.student_id\nGROUP BY s.student_id\nHAVING AVG(g.grade) < 2.0;")}
<h3>Query the view</h3>
${sqlBlock('SELECT * FROM high_achievers;')}
<h3>Drop a view</h3>
${sqlBlock('DROP VIEW IF EXISTS high_achievers;')}
${tip('Views are great for simplifying complex queries, restricting data access, and keeping calculated columns always up to date.')}
${tryBtn('SELECT * FROM high_achievers;')}
`},

indexes:{ title:"Indexes", badge:"DB & Tables", body:`
<p>An <strong>index</strong> speeds up <code>SELECT</code> queries on columns you frequently search, sort, or join on.</p>
<h3>Create an index</h3>
${sqlBlock('CREATE INDEX idx_lastname\nON students (last_name);')}
<h3>Create a unique index</h3>
${sqlBlock('CREATE UNIQUE INDEX idx_email\nON students (email);')}
<h3>Drop an index</h3>
${sqlBlock('DROP INDEX idx_lastname ON students;')}
${warn('Indexes speed up reads (<code>SELECT</code>) but slow down writes (<code>INSERT</code>, <code>UPDATE</code>, <code>DELETE</code>). Only index columns you filter or sort on frequently.')}
${tryBtn('CREATE INDEX idx_lastname ON students (last_name);')}
`},

auto_increment:{ title:"Auto Increment", badge:"DB & Tables", body:`
<p><code>AUTO_INCREMENT</code> automatically generates a unique, sequential number each time a new row is inserted. Typically used for primary keys.</p>
<h3>Syntax</h3>
${sqlBlock('CREATE TABLE table_name (\n    id    INT  AUTO_INCREMENT PRIMARY KEY,\n    name  VARCHAR(50)\n);')}
<h3>Insert without specifying the ID</h3>
${sqlBlock("INSERT INTO students (first_name, last_name, course)\nVALUES ('Maria', 'Santos', 'CS');\n-- student_id is assigned automatically")}
<h3>Get the last inserted ID</h3>
${sqlBlock('SELECT LAST_INSERT_ID();')}
<h3>Start from a specific number</h3>
${sqlBlock('ALTER TABLE students AUTO_INCREMENT = 1000;')}
${tryBtn('CREATE TABLE new_table (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(50));')}
`},

dates:{ title:"SQL Dates", badge:"DB & Tables", body:`
<p>MySQL provides many built-in functions for working with date and time values.</p>
<ul>
  <li><code>NOW()</code> — current date and time</li>
  <li><code>CURDATE()</code> — current date only</li>
  <li><code>YEAR(date)</code>, <code>MONTH(date)</code>, <code>DAY(date)</code> — extract parts</li>
  <li><code>DATE_FORMAT(date, format)</code> — format as readable text</li>
</ul>
<h3>Current date and time</h3>
${sqlBlock('SELECT NOW();\nSELECT CURDATE();')}
<h3>Format date nicely</h3>
${sqlBlock("SELECT DATE_FORMAT(NOW(), '%M %d, %Y') AS today;")}
<h3>Filter by year</h3>
${sqlBlock('SELECT * FROM students\nWHERE  YEAR(created_at) = 2024;')}
${tip("MySQL stores dates as <code>YYYY-MM-DD</code> and datetimes as <code>YYYY-MM-DD HH:MM:SS</code>.")}
${tryBtn('SELECT NOW();')}
`},

comments:{ title:"Comments", badge:"DB & Tables", body:`
<p>Comments document your SQL code. They are ignored by the database engine and never executed.</p>
<ul>
  <li><code>--</code> — single-line comment (SQL standard)</li>
  <li><code>#</code> — single-line comment (MySQL only)</li>
  <li><code>/* … */</code> — multi-line comment</li>
</ul>
<h3>Single-line</h3>
${sqlBlock("-- Get all students sorted by last name\nSELECT * FROM students   -- show all columns\nORDER BY last_name;")}
<h3>Multi-line</h3>
${sqlBlock("/*\n  Average grade per course.\n  Last updated: 2024\n*/\nSELECT s.course, AVG(g.grade) AS avg_grade\nFROM   students AS s\nJOIN   grades   AS g ON s.student_id = g.student_id\nGROUP BY s.course;")}
${tip("Good comments explain <em>why</em> you wrote the query a certain way, not just what it does.")}
${tryBtn("SELECT * FROM students; -- This is a comment")}
`}
};

/* ════════════════════════════════════════
   NAVIGATION STRUCTURE
════════════════════════════════════════ */
const CATS = [
    { name:"SQL Basics",        icon:"bi-database",   ids:["intro","syntax","select","select_distinct","where","orderby","and_or_not","insert","null","update","delete","limit"] },
    { name:"SQL Functions",     icon:"bi-calculator", ids:["min_max","count_sum_avg","like","between","aliases"] },
    { name:"Joins & Unions",    icon:"bi-diagram-3",  ids:["joins","inner_join","left_join","right_join","self_join","union"] },
    { name:"Advanced SQL",      icon:"bi-lightning",  ids:["group_by","having","exists","any_all","select_into","insert_select","case","null_functions"] },
    { name:"Database & Tables", icon:"bi-table",      ids:["create_db","drop_db","create_table","drop_table","alter_table","constraints","views","indexes","auto_increment","dates","comments"] }
];

const BADGE_STYLE = {
    'Basics':      { bg:'rgba(34,211,238,0.1)',  fg:'#22d3ee', bd:'rgba(34,211,238,0.25)'  },
    'Functions':   { bg:'rgba(250,204,21,0.1)',  fg:'#facc15', bd:'rgba(250,204,21,0.25)'  },
    'Joins':       { bg:'rgba(167,139,250,0.1)', fg:'#a78bfa', bd:'rgba(167,139,250,0.25)' },
    'Advanced':    { bg:'rgba(244,114,182,0.1)', fg:'#f472b6', bd:'rgba(244,114,182,0.25)' },
    'DB & Tables': { bg:'rgba(74,222,128,0.1)',  fg:'#4ade80', bd:'rgba(74,222,128,0.25)'  }
};

function buildNav(){
    const nav = document.getElementById('lesson-nav');
    let html = '';
    for(const cat of CATS){
        html += `<div class="nav-cat"><i class="bi ${cat.icon}"></i>${cat.name}</div>`;
        for(const id of cat.ids){
            const l = L[id];
            if(l) html += `<a href="#" class="nav-item" data-id="${id}"><span class="nav-dot"></span>${l.title}</a>`;
        }
    }
    nav.innerHTML = html;
    nav.querySelectorAll('.nav-item').forEach(a => {
        a.addEventListener('click', ev => {
            ev.preventDefault();
            const id = a.dataset.id;
            if(L[id]){ show(id); setActive(id); window.location.hash = id; }
        });
    });
}

function setActive(id){
    document.querySelectorAll('.nav-item').forEach(a => a.classList.toggle('active', a.dataset.id === id));
}

function show(id){
    const l = L[id]; if(!l) return;

    document.getElementById('lsn-title').textContent = l.title;
    document.getElementById('bc-now').textContent    = l.title;

    const badgeEl = document.getElementById('lsn-badge');
    const bs = BADGE_STYLE[l.badge] || BADGE_STYLE['Basics'];
    badgeEl.textContent = l.badge || '';
    badgeEl.style.cssText = `background:${bs.bg};color:${bs.fg};border-color:${bs.bd};`;
    badgeEl.style.display = l.badge ? '' : 'none';

    document.getElementById('lsn-body').innerHTML = l.body;

    document.querySelectorAll('.btn-try').forEach(btn => {
        btn.addEventListener('click', () => {
            const q = encodeURIComponent(btn.getAttribute('data-q') || '');
            window.location.href = `practice.php?sql=${q}`;
        });
    });

    /* scroll the right panel back to top */
    document.querySelector('.right-panel').scrollTo({ top: 0, behavior: 'smooth' });
}

function init(){
    const hash = window.location.hash.slice(1);
    const id   = (hash && L[hash]) ? hash : 'intro';
    show(id);
    setActive(id);
}

buildNav();
init();
window.addEventListener('hashchange', init);
</script>
</body>
</html>