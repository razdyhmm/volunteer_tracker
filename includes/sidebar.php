<?php
$current = basename($_SERVER['PHP_SELF']);
$user    = getCurrentUser();
$section = basename(dirname($_SERVER['PHP_SELF']));

$path_prefix = ($section === 'admin' || $section === 'volunteer') ? $section . '/' : 'admin/';

$nav = [
    ['file' => 'dashboard.php',   'icon' => 'fa-gauge-high',     'label' => 'Dashboard'],
    ['file' => 'volunteers.php',  'icon' => 'fa-users',          'label' => 'Volunteers'],
    ['file' => 'events.php',      'icon' => 'fa-calendar-days',  'label' => 'Events'],
    ['file' => 'shifts.php',      'icon' => 'fa-clock',          'label' => 'Shifts'],
    ['file' => 'assignments.php', 'icon' => 'fa-clipboard-list', 'label' => 'Assignments'],
    ['file' => 'applications.php','icon' => 'fa-inbox',          'label' => 'Applications'],
    ['file' => 'reports.php',     'icon' => 'fa-chart-bar',      'label' => 'Reports'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --red:       #C8102E;
            --red-dark:  #9B0B22;
            --red-light: #F5D0D7;
            --white:     #FFFFFF;
            --off-white: #FAF8F8;
            --gray-100:  #F4F4F4;
            --gray-200:  #E8E8E8;
            --gray-500:  #8A8A8A;
            --gray-800:  #222222;
            --sidebar-w: 240px;
            --shadow:    0 2px 12px rgba(0,0,0,0.07);
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--off-white);
            color: var(--gray-800);
            display: flex;
            min-height: 100vh;
        }

        /* SIDEBAR */
        .sidebar {
            width: var(--sidebar-w);
            background: var(--white);
            border-right: 1px solid var(--gray-200);
            display: flex; flex-direction: column;
            position: fixed; top: 0; left: 0; bottom: 0;
            z-index: 100;
        }
        .sidebar-brand {
            padding: 24px 20px 20px;
            border-bottom: 1px solid var(--gray-200);
            display: flex; align-items: center; gap: 12px;
        }
        .brand-logo { width: 38px; height: 38px; border-radius: 10px; object-fit: cover; flex-shrink: 0; }
        .sidebar-brand span { font-family: 'Playfair Display', serif; font-size: 0.95rem; color: var(--gray-800); line-height: 1.3; }

        .sidebar-nav { flex: 1; padding: 16px 12px; overflow-y: auto; }
        .nav-label {
            font-size: 0.68rem; font-weight: 500; text-transform: uppercase;
            letter-spacing: 0.08em; color: var(--gray-500);
            padding: 0 8px; margin: 12px 0 6px;
        }
        .nav-item {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 12px; border-radius: 8px;
            text-decoration: none; color: var(--gray-500);
            font-size: 0.9rem; transition: background 0.15s, color 0.15s;
            margin-bottom: 2px;
        }
        .nav-item i { width: 18px; text-align: center; font-size: 14px; }
        .nav-item:hover { background: var(--gray-100); color: var(--gray-800); }
        .nav-item.active { background: var(--red-light); color: var(--red); font-weight: 500; }
        .nav-item.active i { color: var(--red); }
        .nav-badge {
            margin-left: auto; background: var(--red); color: white;
            font-size: 10px; font-weight: 600; padding: 2px 7px;
            border-radius: 10px; min-width: 18px; text-align: center;
        }

        .sidebar-footer { padding: 16px 12px; border-top: 1px solid var(--gray-200); }
        .user-card {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 12px; background: var(--gray-100); border-radius: 10px;
        }
        .user-avatar {
            width: 34px; height: 34px; background: var(--red); border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            color: white; font-size: 13px; font-weight: 500; flex-shrink: 0;
        }
        .user-info { flex: 1; min-width: 0; }
        .user-info strong { display: block; font-size: 0.85rem; color: var(--gray-800); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .user-info span   { font-size: 0.75rem; color: var(--gray-500); text-transform: capitalize; }
        .logout-btn { color: var(--gray-500); font-size: 14px; text-decoration: none; transition: color 0.15s; }
        .logout-btn:hover { color: var(--red); }

        /* MAIN */
        .main { margin-left: var(--sidebar-w); flex: 1; display: flex; flex-direction: column; min-height: 100vh; }
        .topbar {
            background: var(--white); border-bottom: 1px solid var(--gray-200);
            padding: 0px 32px; display: flex; align-items: center; justify-content: space-between;
            position: sticky; top: 0; z-index: 50;
            min-height: auto;
            height: 44px;
        }
        .topbar h1 { font-family: 'Playfair Display', serif; font-size: 1.35rem; color: var(--gray-800); margin: 0; padding: 0; line-height: 1; }
        .topbar .badge { background: var(--red-light); color: var(--red); font-size: 0.75rem; font-weight: 500; padding: 4px 10px; border-radius: 20px; }
        .content { padding: 16px 32px 32px 32px; flex: 1; margin-top: 0px; }

        /* CARDS */
        .card { background: var(--white); border-radius: 14px; box-shadow: var(--shadow); border: 1px solid var(--gray-200); }
        .card-header { padding: 16px 20px; border-bottom: 1px solid var(--gray-200); display: flex; align-items: center; justify-content: space-between; }
        .card-title  { font-size: 13px; font-weight: 500; color: var(--gray-800); }
        .card-body   { padding: 20px; }

        /* STAT CARDS */
        .stat-card {
            background: var(--white); border-radius: 14px; padding: 20px;
            border: 1px solid var(--gray-200); box-shadow: var(--shadow);
            display: flex; flex-direction: column; gap: 10px;
            transition: box-shadow 0.15s, transform 0.15s;
        }
        .stat-card:hover { box-shadow: 0 4px 16px rgba(0,0,0,0.08); transform: translateY(-1px); }
        .stat-top { display: flex; align-items: center; justify-content: space-between; }
        .stat-icon { width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 16px; }
        .si-red   { background: var(--red-light); color: var(--red); }
        .si-gray  { background: var(--gray-100);  color: var(--gray-800); }
        .si-green { background: #D1FAE5; color: #065F46; }
        .si-amber { background: #FEF3C7; color: #92400E; }
        .stat-num { font-family: 'Playfair Display', serif; font-size: 2rem; line-height: 1; color: var(--gray-800); }
        .stat-lbl { font-size: 12px; color: var(--gray-500); }

        /* TABLE */
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        thead th { text-align: left; padding: 10px 14px; font-size: 11px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.06em; color: var(--gray-500); border-bottom: 1px solid var(--gray-200); white-space: nowrap; }
        tbody td { padding: 12px 14px; border-bottom: 1px solid var(--gray-100); color: var(--gray-800); vertical-align: middle; }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover td { background: var(--off-white); }

        /* BADGES */
        .badge { display: inline-flex; align-items: center; padding: 3px 9px; border-radius: 20px; font-size: 11px; font-weight: 500; white-space: nowrap; }
        .badge-confirmed, .badge-active { background: #D1FAE5; color: #065F46; }
        .badge-pending   { background: #FEF3C7; color: #92400E; }
        .badge-cancelled { background: #FEE2E2; color: #991B1B; }
        .badge-completed { background: var(--gray-100); color: var(--gray-500); }

        /* BUTTONS */
        .btn { display: inline-flex; align-items: center; gap: 7px; padding: 9px 18px; border-radius: 8px; font-family: 'DM Sans', sans-serif; font-size: 0.875rem; font-weight: 500; cursor: pointer; text-decoration: none; border: none; transition: background 0.15s, box-shadow 0.15s; white-space: nowrap; }
        .btn-primary { background: var(--red); color: white; box-shadow: 0 2px 8px rgba(200,16,46,0.2); }
        .btn-primary:hover { background: var(--red-dark); }
        .btn-outline { background: white; color: var(--gray-800); border: 1.5px solid var(--gray-200); }
        .btn-outline:hover { background: var(--gray-100); }
        .btn-success { background: #D1FAE5; color: #065F46; }
        .btn-success:hover { background: #A7F3D0; }
        .btn-danger  { background: #FEE2E2; color: #991B1B; }
        .btn-danger:hover { background: #FECACA; }
        .btn-sm   { padding: 6px 12px; font-size: 0.8rem; border-radius: 6px; }
        .btn-icon { padding: 6px 8px; }

        /* FORMS */
        .form-group { margin-bottom: 16px; }
        .form-label { display: block; font-size: 12px; font-weight: 500; color: var(--gray-800); margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.04em; }
        .form-control { width: 100%; padding: 9px 12px; border: 1.5px solid var(--gray-200); border-radius: 8px; font-family: 'DM Sans', sans-serif; font-size: 13.5px; color: var(--gray-800); background: var(--white); outline: none; transition: border-color 0.15s, box-shadow 0.15s; }
        .form-control:focus { border-color: var(--red); box-shadow: 0 0 0 3px rgba(200,16,46,0.08); }
        select.form-control { cursor: pointer; }

        /* SEARCH */
        .search-bar { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .search-input-wrap { position: relative; }
        .search-input-wrap i { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: var(--gray-500); font-size: 13px; }
        .search-input { padding: 8px 12px 8px 32px; border: 1.5px solid var(--gray-200); border-radius: 8px; font-family: 'DM Sans', sans-serif; font-size: 13px; outline: none; min-width: 220px; transition: border-color 0.15s; }
        .search-input:focus { border-color: var(--red); }

        /* MODAL */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.45); z-index: 999; align-items: center; justify-content: center; }
        .modal-overlay.open { display: flex; }
        .modal { background: white; border-radius: 16px; width: 480px; max-width: 95vw; max-height: 90vh; overflow-y: auto; box-shadow: 0 8px 32px rgba(0,0,0,0.12); animation: modalIn 0.2s ease; }
        @keyframes modalIn { from { opacity: 0; transform: scale(0.96) translateY(8px); } to { opacity: 1; transform: scale(1) translateY(0); } }
        .modal-header { padding: 20px 24px 16px; border-bottom: 1px solid var(--gray-200); display: flex; align-items: center; justify-content: space-between; }
        .modal-title  { font-size: 15px; font-weight: 500; color: var(--gray-800); }
        .modal-close  { background: none; border: none; cursor: pointer; color: var(--gray-500); font-size: 18px; transition: color 0.15s; }
        .modal-close:hover { color: var(--red); }
        .modal-body   { padding: 20px 24px; }
        .modal-footer { padding: 14px 24px 20px; display: flex; gap: 10px; justify-content: flex-end; }

        /* ALERT */
        .alert { padding: 12px 16px; border-radius: 8px; font-size: 13px; margin-bottom: 18px; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: #D1FAE5; color: #065F46; border-left: 4px solid #10B981; }
        .alert-error   { background: #FEE2E2; color: #991B1B; border-left: 4px solid var(--red); }

        /* HELPERS */
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .flex { display: flex; }
        .items-center { align-items: center; }
        .justify-between { justify-content: space-between; }
        .gap-2 { gap: 8px; }
        .mb-4  { margin-bottom: 16px; }
        .mb-6  { margin-bottom: 24px; }
        .text-muted { color: var(--gray-500); font-size: 12px; }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-brand">
        <img src="https://cdn.scholaro.com/logos/381148-167523-181582956.png" alt="WMSU Logo" class="brand-logo">
        <span>Volunteer<br>Tracker</span>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-label">Main Menu</div>
        <?php
        $sb_conn    = getConnection();
        $sb_pending = $sb_conn->query("SELECT COUNT(*) AS c FROM assignments WHERE status='Pending'")->fetch_assoc()['c'];
        $sb_conn->close();
        foreach ($nav as $item): ?>
        <a href="<?= BASE_URL . $path_prefix . $item['file'] ?>"
           class="nav-item <?= ($current === $item['file']) ? 'active' : '' ?>">
            <i class="fas <?= $item['icon'] ?>"></i>
            <?= $item['label'] ?>
            <?php if ($item['file'] === 'applications.php' && $sb_pending > 0): ?>
                <span class="nav-badge"><?= $sb_pending ?></span>
            <?php endif; ?>
        </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
            <div class="user-info">
                <strong><?= htmlspecialchars($user['name']) ?></strong>
                <span><?= $user['role'] ?></span>
            </div>
            <a href="<?= BASE_URL ?>logout.php" class="logout-btn" title="Logout">
                <i class="fas fa-right-from-bracket"></i>
            </a>
        </div>
    </div>
</aside>

<main class="main">
    <div class="topbar">
        <h1><?= $pageTitle ?? 'Dashboard' ?></h1>
        <span class="badge"><?= APP_NAME ?></span>
    </div>
    <div class="content">