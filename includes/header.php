<?php
$user = getCurrentUser();
$current_page = basename(dirname($_SERVER['PHP_SELF']));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? 'Perpustakaan' ?> — SiPusBuku</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --bg: #0f1117;
            --surface: #1a1d27;
            --surface2: #222535;
            --border: #2e3247;
            --accent: #f0a500;
            --accent2: #e07b00;
            --text: #e8eaf0;
            --text-muted: #7b82a0;
            --success: #2ecc71;
            --danger: #e74c3c;
            --info: #3498db;
            --warning: #f39c12;
            --sidebar-w: 240px;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
        }

        /* ── SIDEBAR ── */
        .sidebar {
            width: var(--sidebar-w);
            background: var(--surface);
            border-right: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0; left: 0; bottom: 0;
            z-index: 100;
        }
        .sidebar-logo {
            padding: 28px 24px 20px;
            border-bottom: 1px solid var(--border);
        }
        .sidebar-logo h1 {
            font-family: 'Playfair Display', serif;
            font-size: 1.4rem;
            color: var(--accent);
            letter-spacing: 0.02em;
        }
        .sidebar-logo span {
            font-size: 0.72rem;
            color: var(--text-muted);
            display: block;
            margin-top: 2px;
            text-transform: uppercase;
            letter-spacing: 0.12em;
        }
        .sidebar-nav {
            flex: 1;
            padding: 16px 0;
            overflow-y: auto;
        }
        .nav-label {
            font-size: 0.65rem;
            font-weight: 600;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--text-muted);
            padding: 12px 24px 6px;
        }
        .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 24px;
            color: var(--text-muted);
            text-decoration: none;
            font-size: 0.88rem;
            font-weight: 500;
            transition: all 0.18s;
            border-left: 3px solid transparent;
        }
        .nav-item:hover {
            color: var(--text);
            background: var(--surface2);
            border-left-color: var(--border);
        }
        .nav-item.active {
            color: var(--accent);
            background: rgba(240,165,0,0.08);
            border-left-color: var(--accent);
        }
        .nav-item i { width: 18px; text-align: center; font-size: 0.9rem; }
        .sidebar-footer {
            padding: 16px 24px;
            border-top: 1px solid var(--border);
        }
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
        }
        .user-avatar {
            width: 34px; height: 34px;
            border-radius: 50%;
            background: var(--accent);
            display: flex; align-items: center; justify-content: center;
            font-weight: 700;
            font-size: 0.85rem;
            color: #000;
            flex-shrink: 0;
        }
        .user-name { font-size: 0.82rem; font-weight: 600; color: var(--text); }
        .user-role { font-size: 0.7rem; color: var(--text-muted); }
        .btn-logout {
            display: flex; align-items: center; gap: 8px;
            width: 100%;
            padding: 9px 14px;
            background: rgba(231,76,60,0.12);
            border: 1px solid rgba(231,76,60,0.25);
            border-radius: 8px;
            color: #e74c3c;
            font-size: 0.82rem;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.18s;
        }
        .btn-logout:hover { background: rgba(231,76,60,0.22); }

        /* ── MAIN ── */
        .main-content {
            margin-left: var(--sidebar-w);
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        .topbar {
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            padding: 18px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky; top: 0;
            z-index: 50;
        }
        .topbar h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.3rem;
            font-weight: 600;
        }
        .page-body { padding: 28px 32px; }

        /* ── CARDS ── */
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            overflow: hidden;
        }
        .card-header {
            padding: 18px 24px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .card-header h3 { font-size: 0.95rem; font-weight: 600; }
        .card-body { padding: 24px; }

        /* ── TABLE ── */
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 0.86rem; }
        thead th {
            background: var(--surface2);
            padding: 11px 14px;
            text-align: left;
            font-weight: 600;
            font-size: 0.75rem;
            letter-spacing: 0.07em;
            text-transform: uppercase;
            color: var(--text-muted);
            white-space: nowrap;
        }
        tbody tr { border-bottom: 1px solid var(--border); transition: background 0.12s; }
        tbody tr:last-child { border-bottom: none; }
        tbody tr:hover { background: var(--surface2); }
        tbody td { padding: 12px 14px; color: var(--text); vertical-align: middle; }

        /* ── BUTTONS ── */
        .btn {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 9px 18px;
            border-radius: 8px;
            border: none;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.84rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.18s;
            white-space: nowrap;
        }
        .btn-primary { background: var(--accent); color: #000; }
        .btn-primary:hover { background: var(--accent2); }
        .btn-sm { padding: 6px 12px; font-size: 0.78rem; }
        .btn-edit { background: rgba(52,152,219,0.15); color: var(--info); border: 1px solid rgba(52,152,219,0.3); }
        .btn-edit:hover { background: rgba(52,152,219,0.28); }
        .btn-delete { background: rgba(231,76,60,0.12); color: var(--danger); border: 1px solid rgba(231,76,60,0.25); }
        .btn-delete:hover { background: rgba(231,76,60,0.25); }
        .btn-success { background: var(--success); color: #fff; }
        .btn-success:hover { filter: brightness(1.1); }
        .btn-outline { background: transparent; color: var(--text-muted); border: 1px solid var(--border); }
        .btn-outline:hover { border-color: var(--text-muted); color: var(--text); }

        /* ── FORM ── */
        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; font-size: 0.82rem; font-weight: 600; color: var(--text-muted); margin-bottom: 7px; text-transform: uppercase; letter-spacing: 0.07em; }
        .form-control {
            width: 100%;
            padding: 10px 14px;
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: 8px;
            color: var(--text);
            font-family: 'DM Sans', sans-serif;
            font-size: 0.88rem;
            transition: border-color 0.18s;
            outline: none;
        }
        .form-control:focus { border-color: var(--accent); }
        .form-control option { background: var(--surface); }
        textarea.form-control { resize: vertical; min-height: 90px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
        .form-row-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 18px; }
        .form-actions { display: flex; gap: 10px; margin-top: 24px; }

        /* ── ALERTS ── */
        .alert { padding: 12px 16px; border-radius: 8px; font-size: 0.86rem; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: rgba(46,204,113,0.12); border: 1px solid rgba(46,204,113,0.3); color: #2ecc71; }
        .alert-danger  { background: rgba(231,76,60,0.12); border: 1px solid rgba(231,76,60,0.3); color: #e74c3c; }
        .alert-info    { background: rgba(52,152,219,0.12); border: 1px solid rgba(52,152,219,0.3); color: #3498db; }

        /* ── BADGE ── */
        .badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 0.72rem; font-weight: 600; }
        .badge-success { background: rgba(46,204,113,0.15); color: #2ecc71; }
        .badge-danger  { background: rgba(231,76,60,0.12); color: #e74c3c; }
        .badge-warning { background: rgba(243,156,18,0.15); color: #f39c12; }
        .badge-info    { background: rgba(52,152,219,0.12); color: #3498db; }

        /* ── STATS CARDS ── */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 28px; }
        .stat-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 22px 24px;
        }
        .stat-icon { font-size: 1.6rem; margin-bottom: 12px; }
        .stat-value { font-family: 'Playfair Display', serif; font-size: 2rem; font-weight: 700; color: var(--accent); }
        .stat-label { font-size: 0.78rem; color: var(--text-muted); margin-top: 3px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.08em; }

        /* ── EMPTY STATE ── */
        .empty-state { text-align: center; padding: 50px 20px; color: var(--text-muted); }
        .empty-state i { font-size: 2.5rem; margin-bottom: 14px; opacity: 0.4; }
        .empty-state p { font-size: 0.9rem; }

        /* ── MODAL ── */
        .modal-backdrop { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6); z-index:200; align-items:center; justify-content:center; }
        .modal-backdrop.show { display:flex; }
        .modal { background:var(--surface); border:1px solid var(--border); border-radius:14px; width:90%; max-width:520px; max-height:90vh; overflow-y:auto; }
        .modal-header { padding:20px 24px; border-bottom:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; }
        .modal-header h4 { font-size:1rem; font-weight:600; }
        .modal-body { padding:24px; }
        .btn-close { background:none; border:none; color:var(--text-muted); font-size:1.1rem; cursor:pointer; }
        .btn-close:hover { color:var(--text); }

        @media (max-width: 900px) {
            .stats-grid { grid-template-columns: 1fr 1fr; }
            .form-row, .form-row-3 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<aside class="sidebar">
    <div class="sidebar-logo">
        <h1><i class="fas fa-book-open"></i> SiPusBuku</h1>
        <span>Sistem Informasi Perpustakaan</span>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-label">Utama</div>
        <a href="/perpustakaan/dashboard.php" class="nav-item <?= ($current_page == 'perpustakaan' && basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'active' : '' ?>">
            <i class="fas fa-chart-line"></i> Dashboard
        </a>
        <div class="nav-label">Modul</div>
        <a href="/perpustakaan/modules/kategori/" class="nav-item <?= $current_page == 'kategori' ? 'active' : '' ?>">
            <i class="fas fa-tags"></i> Kategori Buku
        </a>
        <a href="/perpustakaan/modules/buku/" class="nav-item <?= $current_page == 'buku' ? 'active' : '' ?>">
            <i class="fas fa-book"></i> Manajemen Buku
        </a>
        <a href="/perpustakaan/modules/anggota/" class="nav-item <?= $current_page == 'anggota' ? 'active' : '' ?>">
            <i class="fas fa-users"></i> Anggota
        </a>
        <a href="/perpustakaan/modules/peminjaman/" class="nav-item <?= $current_page == 'peminjaman' ? 'active' : '' ?>">
            <i class="fas fa-clipboard-list"></i> Peminjaman
        </a>
    </nav>
    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar"><?= strtoupper(substr($user['nama_lengkap'], 0, 1)) ?></div>
            <div>
                <div class="user-name"><?= htmlspecialchars($user['nama_lengkap']) ?></div>
                <div class="user-role">Administrator</div>
            </div>
        </div>
        <a href="/perpustakaan/logout.php" class="btn-logout">
            <i class="fas fa-sign-out-alt"></i> Keluar
        </a>
    </div>
</aside>
<div class="main-content">
    <div class="topbar">
        <h2><?= $page_title ?? 'Dashboard' ?></h2>
        <span style="font-size:0.8rem;color:var(--text-muted);"><?= date('l, d F Y') ?></span>
    </div>
    <div class="page-body">
