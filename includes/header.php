<?php
function renderHeader($title = 'Lost & Found System', $activePage = '') {
    $user = getCurrentUser();
    $isAdmin = $user['role'] === 'admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?> — Lost &amp; Found</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --primary:   #1a56db;
            --primary-d: #1340a8;
            --accent:    #0ea5e9;
            --success:   #16a34a;
            --danger:    #dc2626;
            --warning:   #d97706;
            --bg:        #f1f5f9;
            --card:      #ffffff;
            --text:      #1e293b;
            --muted:     #64748b;
            --border:    #e2e8f0;
            --radius:    10px;
            --shadow:    0 2px 12px rgba(0,0,0,.08);
        }

        body { font-family: 'Segoe UI', system-ui, sans-serif; background: var(--bg); color: var(--text); min-height: 100vh; }

        /* ── NAV ── */
        nav {
            background: linear-gradient(135deg, #1a56db 0%, #0ea5e9 100%);
            color: #fff;
            padding: 0 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 62px;
            box-shadow: 0 2px 10px rgba(26,86,219,.35);
            position: sticky; top: 0; z-index: 100;
        }
        .nav-brand { font-size: 1.2rem; font-weight: 700; letter-spacing: .5px; display:flex; align-items:center; gap:.5rem; text-decoration:none; color:#fff; }
        .nav-brand span { font-size:1.4rem; }
        .nav-links { display: flex; gap: .25rem; align-items: center; }
        .nav-links a {
            color: rgba(255,255,255,.88);
            text-decoration: none;
            padding: .45rem .85rem;
            border-radius: 6px;
            font-size: .88rem;
            font-weight: 500;
            transition: background .15s;
        }
        .nav-links a:hover, .nav-links a.active { background: rgba(255,255,255,.18); color: #fff; }
        .nav-user { font-size: .82rem; opacity: .8; margin-right: .5rem; }
        .btn-logout {
            background: rgba(255,255,255,.18);
            border: 1px solid rgba(255,255,255,.3);
            color: #fff;
            padding: .38rem .85rem;
            border-radius: 6px;
            cursor: pointer;
            font-size: .85rem;
            text-decoration: none;
            transition: background .15s;
        }
        .btn-logout:hover { background: rgba(255,255,255,.3); }

        /* ── LAYOUT ── */
        .container { max-width: 1200px; margin: 0 auto; padding: 2rem 1.5rem; }
        .page-header { margin-bottom: 1.5rem; }
        .page-header h1 { font-size: 1.6rem; font-weight: 700; }
        .page-header p  { color: var(--muted); margin-top: .25rem; }

        /* ── CARDS ── */
        .card { background: var(--card); border-radius: var(--radius); box-shadow: var(--shadow); padding: 1.5rem; margin-bottom: 1.25rem; }

        /* ── ALERTS ── */
        .alert { padding: .85rem 1.1rem; border-radius: var(--radius); margin-bottom: 1rem; font-size: .9rem; display:flex; gap:.6rem; align-items:center; }
        .alert-success { background:#dcfce7; color:#166534; border:1px solid #bbf7d0; }
        .alert-error   { background:#fee2e2; color:#991b1b; border:1px solid #fecaca; }
        .alert-info    { background:#dbeafe; color:#1e40af; border:1px solid #bfdbfe; }
        .alert-warning { background:#fef3c7; color:#92400e; border:1px solid #fde68a; }

        /* ── BUTTONS ── */
        .btn { display:inline-flex; align-items:center; gap:.4rem; padding:.52rem 1.1rem; border-radius:7px; font-size:.875rem; font-weight:600; cursor:pointer; text-decoration:none; border:none; transition: all .15s; }
        .btn-primary   { background:var(--primary);  color:#fff; }
        .btn-primary:hover   { background:var(--primary-d); }
        .btn-success   { background:var(--success);  color:#fff; }
        .btn-success:hover   { background:#15803d; }
        .btn-danger    { background:var(--danger);   color:#fff; }
        .btn-danger:hover    { background:#b91c1c; }
        .btn-warning   { background:var(--warning);  color:#fff; }
        .btn-warning:hover   { background:#b45309; }
        .btn-secondary { background:#e2e8f0; color:var(--text); }
        .btn-secondary:hover { background:#cbd5e1; }
        .btn-sm { padding:.35rem .75rem; font-size:.78rem; }

        /* ── FORMS ── */
        .form-group { margin-bottom: 1.1rem; }
        .form-group label { display:block; margin-bottom:.4rem; font-size:.875rem; font-weight:600; color:var(--text); }
        .form-control {
            width:100%; padding:.6rem .85rem;
            border:1.5px solid var(--border);
            border-radius:7px; font-size:.9rem;
            background:#fff; color:var(--text);
            transition: border-color .15s, box-shadow .15s;
        }
        .form-control:focus { outline:none; border-color:var(--primary); box-shadow:0 0 0 3px rgba(26,86,219,.15); }
        select.form-control { cursor:pointer; }

        /* ── TABLE ── */
        .table-wrap { overflow-x:auto; border-radius:var(--radius); }
        table { width:100%; border-collapse:collapse; background:var(--card); }
        thead th { background: linear-gradient(135deg,#1a56db,#0ea5e9); color:#fff; padding:.75rem 1rem; text-align:left; font-size:.82rem; font-weight:600; text-transform:uppercase; letter-spacing:.5px; }
        tbody td { padding:.75rem 1rem; border-bottom:1px solid var(--border); font-size:.875rem; vertical-align:middle; }
        tbody tr:hover { background:#f8fafc; }
        tbody tr:last-child td { border-bottom:none; }

        /* ── BADGES ── */
        .badge { display:inline-block; padding:.2rem .65rem; border-radius:50px; font-size:.75rem; font-weight:700; text-transform:uppercase; }
        .badge-lost    { background:#fee2e2; color:#dc2626; }
        .badge-found   { background:#dcfce7; color:#16a34a; }
        .badge-claimed { background:#dbeafe; color:#1d4ed8; }
        .badge-admin   { background:#fef3c7; color:#d97706; }
        .badge-user    { background:#e0e7ff; color:#4338ca; }

        /* ── STATS ── */
        .stats-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:1rem; margin-bottom:1.5rem; }
        .stat-card { background:var(--card); border-radius:var(--radius); padding:1.25rem; box-shadow:var(--shadow); display:flex; align-items:center; gap:1rem; }
        .stat-icon { width:48px; height:48px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1.4rem; flex-shrink:0; }
        .stat-icon.blue   { background:#dbeafe; }
        .stat-icon.red    { background:#fee2e2; }
        .stat-icon.green  { background:#dcfce7; }
        .stat-icon.yellow { background:#fef3c7; }
        .stat-val  { font-size:1.7rem; font-weight:800; line-height:1; }
        .stat-label{ font-size:.8rem; color:var(--muted); margin-top:.25rem; }

        /* ── SEARCH BAR ── */
        .search-bar { display:flex; gap:.75rem; flex-wrap:wrap; align-items:flex-end; margin-bottom:1.25rem; }
        .search-bar .form-group { margin-bottom:0; flex:1; min-width:150px; }

        /* ── MODAL ── */
        .modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:999; align-items:center; justify-content:center; }
        .modal-overlay.show { display:flex; }
        .modal { background:#fff; border-radius:12px; padding:1.75rem; width:90%; max-width:560px; max-height:90vh; overflow-y:auto; box-shadow:0 20px 60px rgba(0,0,0,.25); animation: fadeIn .2s; }
        @keyframes fadeIn { from{opacity:0;transform:scale(.96)} to{opacity:1;transform:scale(1)} }
        .modal-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:1.25rem; }
        .modal-title { font-size:1.15rem; font-weight:700; }
        .modal-close { background:none; border:none; font-size:1.4rem; cursor:pointer; color:var(--muted); line-height:1; }
        .modal-close:hover { color:var(--danger); }

        /* ── RESPONSIVE ── */
        @media(max-width:600px){
            nav { padding:0 1rem; }
            .nav-links a { padding:.4rem .55rem; font-size:.8rem; }
            .container { padding:1.25rem 1rem; }
        }
    </style>
</head>
<body>
<nav>
    <a class="nav-brand" href="dashboard.php"><span>🔍</span> Lost &amp; Found</a>
    <div style="display:flex;align-items:center;gap:.5rem;">
        <div class="nav-links">
            <a href="dashboard.php" class="<?= $activePage==='dashboard'?'active':'' ?>">Dashboard</a>
            <a href="items.php" class="<?= $activePage==='items'?'active':'' ?>">Items</a>
            <?php if($isAdmin): ?>
            <a href="users.php" class="<?= $activePage==='users'?'active':'' ?>">Users</a>
            <a href="audit.php"  class="<?= $activePage==='audit'?'active':'' ?>">Audit Log</a>
            <?php endif; ?>
        </div>
        <span class="nav-user">👤 <?= htmlspecialchars($user['full_name']) ?></span>
        <a href="logout.php" class="btn-logout">Logout</a>
    </div>
</nav>
<?php
}

function renderFooter() {
?>
<footer style="text-align:center;padding:1.5rem;color:#94a3b8;font-size:.8rem;margin-top:2rem;border-top:1px solid #e2e8f0;">
    &copy; <?= date('Y') ?> Lost &amp; Found System &mdash; Activity 6: PHP User Authentication &amp; CRUD
</footer>
</body>
</html>
<?php
}
?>