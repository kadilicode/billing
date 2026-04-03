<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? sanitize($pageTitle) . ' - ' : '' ?><?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --primary:   #1a6ef5;
            --primary-d: #1458cc;
            --accent:    #f04e23;
            --success:   #18b566;
            --warning:   #f5a623;
            --danger:    #e03131;
            --bg:        #f4f6fb;
            --sidebar-bg:#0f1b35;
            --sidebar-w: 250px;
            --card-bg:   #ffffff;
            --border:    #e5e9f2;
            --text:      #1a2340;
            --muted:     #6b7a99;
            --radius:    12px;
            --shadow:    0 2px 16px rgba(26,46,89,.08);
            --shadow-md: 0 4px 32px rgba(26,46,89,.13);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); color: var(--text); display: flex; min-height: 100vh; }

        /* ── Sidebar ── */
        .sidebar {
            width: var(--sidebar-w);
            background: var(--sidebar-bg);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0; left: 0; bottom: 0;
            z-index: 100;
            transition: transform .25s ease;
        }
        .sidebar-logo {
            padding: 22px 20px 18px;
            border-bottom: 1px solid rgba(255,255,255,.07);
            display: flex; align-items: center; gap: 12px;
        }
        .sidebar-logo img { height: 38px; border-radius: 8px; }
        .sidebar-logo .brand { color: #fff; font-weight: 700; font-size: 15px; line-height: 1.2; }
        .sidebar-logo .brand small { font-weight: 400; font-size: 11px; color: rgba(255,255,255,.45); display: block; }
        .sidebar-nav { flex: 1; padding: 12px 0; overflow-y: auto; }
        .nav-section { padding: 18px 20px 6px; font-size: 10px; text-transform: uppercase; letter-spacing: .1em; color: rgba(255,255,255,.3); font-weight: 600; }
        .nav-item { display: flex; align-items: center; gap: 12px; padding: 10px 20px; color: rgba(255,255,255,.6); text-decoration: none; font-size: 13.5px; font-weight: 500; border-radius: 0; transition: all .15s; cursor: pointer; position: relative; }
        .nav-item:hover { background: rgba(255,255,255,.07); color: #fff; }
        .nav-item.active { background: rgba(26,110,245,.25); color: #fff; }
        .nav-item.active::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 3px; background: var(--primary); border-radius: 0 3px 3px 0; }
        .nav-item i { width: 18px; text-align: center; font-size: 14px; }
        .nav-badge { margin-left: auto; background: var(--accent); color: #fff; border-radius: 20px; font-size: 10px; padding: 1px 7px; font-weight: 700; }
        .sidebar-footer { padding: 16px 20px; border-top: 1px solid rgba(255,255,255,.07); }
        .sidebar-user { display: flex; align-items: center; gap: 10px; color: rgba(255,255,255,.7); font-size: 12.5px; }
        .sidebar-user .avatar { width: 32px; height: 32px; background: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 12px; color: #fff; flex-shrink: 0; }

        /* ── Main ── */
        .main-wrap { margin-left: var(--sidebar-w); flex: 1; display: flex; flex-direction: column; min-height: 100vh; }
        .topbar { background: #fff; border-bottom: 1px solid var(--border); padding: 0 28px; height: 60px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 50; }
        .topbar-left { display: flex; align-items: center; gap: 16px; }
        .topbar-title { font-size: 16px; font-weight: 700; color: var(--text); }
        .topbar-right { display: flex; align-items: center; gap: 12px; }
        .btn-icon { width: 36px; height: 36px; border-radius: 8px; border: 1px solid var(--border); background: #fff; color: var(--muted); cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 14px; transition: all .15s; text-decoration: none; }
        .btn-icon:hover { background: var(--bg); color: var(--primary); }
        .page-content { padding: 28px; flex: 1; }

        /* ── Cards ── */
        .card { background: var(--card-bg); border-radius: var(--radius); box-shadow: var(--shadow); border: 1px solid var(--border); }
        .card-header { padding: 18px 22px 0; display: flex; align-items: center; justify-content: space-between; }
        .card-title { font-size: 15px; font-weight: 700; color: var(--text); }
        .card-body { padding: 18px 22px; }

        /* ── Stats ── */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 18px; margin-bottom: 24px; }
        .stat-card { background: var(--card-bg); border-radius: var(--radius); padding: 20px; box-shadow: var(--shadow); border: 1px solid var(--border); display: flex; align-items: flex-start; gap: 14px; }
        .stat-icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }
        .stat-icon.blue   { background: #e8f0fe; color: var(--primary); }
        .stat-icon.green  { background: #e8f9f0; color: var(--success); }
        .stat-icon.orange { background: #fff4e8; color: var(--warning); }
        .stat-icon.red    { background: #fde8e8; color: var(--danger); }
        .stat-label { font-size: 12px; color: var(--muted); font-weight: 500; margin-bottom: 4px; }
        .stat-value { font-size: 24px; font-weight: 800; color: var(--text); line-height: 1; }
        .stat-sub { font-size: 11px; color: var(--muted); margin-top: 4px; }

        /* ── Buttons ── */
        .btn { display: inline-flex; align-items: center; gap: 7px; padding: 9px 18px; border-radius: 8px; font-size: 13.5px; font-weight: 600; cursor: pointer; border: none; text-decoration: none; transition: all .15s; font-family: inherit; }
        .btn-primary { background: var(--primary); color: #fff; }
        .btn-primary:hover { background: var(--primary-d); }
        .btn-success { background: var(--success); color: #fff; }
        .btn-success:hover { background: #148f52; }
        .btn-danger  { background: var(--danger); color: #fff; }
        .btn-outline { background: #fff; color: var(--text); border: 1.5px solid var(--border); }
        .btn-outline:hover { border-color: var(--primary); color: var(--primary); }
        .btn-sm { padding: 6px 12px; font-size: 12px; }

        /* ── Tables ── */
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
        th { background: var(--bg); padding: 10px 14px; text-align: left; font-weight: 600; font-size: 11.5px; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); border-bottom: 1px solid var(--border); }
        td { padding: 12px 14px; border-bottom: 1px solid var(--border); color: var(--text); }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: rgba(26,110,245,.03); }

        /* ── Badges ── */
        .badge { display: inline-flex; align-items: center; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .badge-success { background: #e8f9f0; color: var(--success); }
        .badge-warning { background: #fff4e8; color: var(--warning); }
        .badge-danger  { background: #fde8e8; color: var(--danger); }
        .badge-info    { background: #e8f0fe; color: var(--primary); }
        .badge-muted   { background: var(--bg); color: var(--muted); }

        /* ── Forms ── */
        .form-group { margin-bottom: 18px; }
        label { display: block; font-size: 12.5px; font-weight: 600; color: var(--text); margin-bottom: 6px; }
        .form-control { width: 100%; padding: 10px 14px; border: 1.5px solid var(--border); border-radius: 8px; font-size: 14px; font-family: inherit; background: #fff; color: var(--text); transition: border .15s; outline: none; }
        .form-control:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(26,110,245,.1); }
        .form-row { display: grid; gap: 16px; }
        .form-row.cols-2 { grid-template-columns: 1fr 1fr; }
        .form-row.cols-3 { grid-template-columns: 1fr 1fr 1fr; }
        .toggle-wrap { display: flex; align-items: center; gap: 10px; }
        .toggle { position: relative; width: 42px; height: 24px; }
        .toggle input { opacity: 0; width: 0; height: 0; }
        .toggle-slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background: #ccd3e4; border-radius: 24px; transition: .25s; }
        .toggle-slider::before { content: ''; position: absolute; height: 18px; width: 18px; left: 3px; bottom: 3px; background: #fff; border-radius: 50%; transition: .25s; box-shadow: 0 1px 4px rgba(0,0,0,.2); }
        input:checked + .toggle-slider { background: var(--success); }
        input:checked + .toggle-slider::before { transform: translateX(18px); }

        /* ── Alerts ── */
        .alert { padding: 12px 16px; border-radius: 8px; font-size: 13.5px; margin-bottom: 16px; display: flex; align-items: flex-start; gap: 10px; }
        .alert-success { background: #e8f9f0; color: #125e36; border: 1px solid #b7eacf; }
        .alert-danger  { background: #fde8e8; color: #801c1c; border: 1px solid #f5b7b7; }
        .alert-info    { background: #e8f0fe; color: #1a3880; border: 1px solid #b0c8f9; }
        .alert-warning { background: #fff4e8; color: #7a4a0a; border: 1px solid #fad7a0; }

        /* ── Sidebar overlay (mobile) ── */
        .sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.5); z-index: 99; }

        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .sidebar-overlay.show { display: block; }
            .main-wrap { margin-left: 0; }
            .stats-grid { grid-template-columns: 1fr 1fr; }
            .form-row.cols-2, .form-row.cols-3 { grid-template-columns: 1fr; }
            .page-content { padding: 16px; }
        }
    </style>
</head>
<body>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <img src="https://i.ibb.co/6JgKgFW1/grok-image-1771875696946-removebg-preview.webp" alt="Logo" onerror="this.style.display='none'">
        <div class="brand">Kadili Hotspot <small>Network Management</small></div>
    </div>

    <nav class="sidebar-nav">
        <?php
        $role    = $_SESSION['role']    ?? 'reseller';
        $current = basename($_SERVER['PHP_SELF']);
        function navItem($href, $icon, $label, $current, $badge = null) {
            $isActive = ($current === basename($href)) ? 'active' : '';
            $badgeHtml = $badge ? '<span class="nav-badge">' . $badge . '</span>' : '';
            echo "<a href='$href' class='nav-item $isActive'><i class='fa $icon'></i> $label $badgeHtml</a>";
        }
        ?>

        <div class="nav-section">Main</div>
        <?php navItem('index.php', 'fa-th-large', 'Dashboard', $current); ?>
        <?php navItem('routers.php', 'fa-router', 'My Routers', $current); ?>
        <?php navItem('vouchers.php', 'fa-ticket-alt', 'Vouchers', $current); ?>
        <?php navItem('transactions.php', 'fa-exchange-alt', 'Transactions', $current); ?>

        <div class="nav-section">Finance</div>
        <?php navItem('wallet.php', 'fa-wallet', 'My Wallet', $current); ?>
        <?php navItem('withdraw.php', 'fa-money-bill-wave', 'Withdraw', $current); ?>

        <?php if ($role === 'admin'): ?>
        <div class="nav-section">Admin</div>
        <?php navItem('users.php', 'fa-users', 'All Users', $current); ?>
        <?php navItem('all_routers.php', 'fa-network-wired', 'All Routers', $current); ?>
        <?php navItem('promo_codes.php', 'fa-tags', 'Promo Codes', $current); ?>
        <?php navItem('announcements.php', 'fa-bullhorn', 'Announcements', $current); ?>
        <?php navItem('sms_logs.php', 'fa-sms', 'SMS Logs', $current); ?>
        <?php navItem('withdrawals.php', 'fa-hand-holding-usd', 'Withdrawals', $current); ?>
        <?php navItem('reports.php', 'fa-chart-bar', 'Reports', $current); ?>

        <div class="nav-section">Configuration</div>
        <?php navItem('settings.php', 'fa-cog', 'Settings', $current); ?>
        <?php endif; ?>

        <div class="nav-section">Account</div>
        <?php navItem('profile.php', 'fa-user-circle', 'My Profile', $current); ?>
        <a href="../logout.php" class="nav-item"><i class="fa fa-sign-out-alt"></i> Logout</a>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="avatar"><?= strtoupper(substr($_SESSION['name'] ?? 'U', 0, 1)) ?></div>
            <div>
                <div style="color:#fff;font-weight:600"><?= sanitize($_SESSION['name'] ?? 'User') ?></div>
                <div style="font-size:11px"><?= ucfirst($_SESSION['role'] ?? 'reseller') ?></div>
            </div>
        </div>
    </div>
</aside>

<div class="main-wrap">
    <div class="topbar">
        <div class="topbar-left">
            <button class="btn-icon" onclick="toggleSidebar()" id="sidebarToggle" style="display:none">
                <i class="fa fa-bars"></i>
            </button>
            <div class="topbar-title"><?= isset($pageTitle) ? sanitize($pageTitle) : APP_NAME ?></div>
        </div>
        <div class="topbar-right">
            <a href="index.php" class="btn-icon" title="Dashboard"><i class="fa fa-home"></i></a>
            <a href="profile.php" class="btn-icon" title="Profile"><i class="fa fa-user"></i></a>
            <a href="../logout.php" class="btn-icon" title="Logout"><i class="fa fa-sign-out-alt"></i></a>
        </div>
    </div>
    <div class="page-content">
