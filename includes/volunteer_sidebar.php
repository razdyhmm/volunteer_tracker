<?php
$current = basename($_SERVER['PHP_SELF']);
$user    = getCurrentUser();

$nav = [
    ['file' => 'dashboard.php',   'icon' => 'fa-gauge-high',    'label' => 'Dashboard'],
    ['file' => 'events.php',      'icon' => 'fa-calendar-days', 'label' => 'Browse Events'],
    ['file' => 'my_schedule.php', 'icon' => 'fa-calendar-check','label' => 'My Schedule'],
    ['file' => 'attendance.php',  'icon' => 'fa-clipboard-user','label' => 'Attendance'],
    ['file' => 'profile.php',     'icon' => 'fa-user',          'label' => 'My Profile'],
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
            --red-light: #FDEAED;
            --white:     #FFFFFF;
            --off-white: #F8F7F7;
            --gray-100:  #F2F2F2;
            --gray-200:  #E5E5E5;
            --gray-400:  #ABABAB;
            --gray-500:  #888888;
            --gray-700:  #444444;
            --gray-800:  #1E1E1E;
            --sidebar-w: 248px;
            --shadow-sm: 0 1px 4px rgba(0,0,0,0.06);
            --shadow:    0 4px 16px rgba(0,0,0,0.08);
            --shadow-lg: 0 8px 32px rgba(0,0,0,0.12);
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--off-white);
            color: var(--gray-800);
            display: flex;
            min-height: 100vh;
            font-size: 14px;
        }

        /* SIDEBAR */
        .sidebar {
            width: var(--sidebar-w);
            background: var(--white);
            border-right: 1px solid var(--gray-200);
            display: flex; flex-direction: column;
            position: fixed; top: 0; left: 0; bottom: 0;
            z-index: 200;
        }
        .sidebar-brand {
            padding: 20px 18px;
            display: flex; align-items: center; gap: 11px;
            border-bottom: 1px solid var(--gray-200);
        }
        .brand-logo { width: 38px; height: 38px; border-radius: 10px; object-fit: cover; flex-shrink: 0; }
        .brand-text strong { display: block; font-family: 'Playfair Display', serif; font-size: 13px; }
        .brand-text span   { font-size: 11px; color: var(--gray-500); }

        .sidebar-nav { flex: 1; padding: 14px 10px; overflow-y: auto; }
        .nav-section-label {
            font-size: 10px; font-weight: 500; text-transform: uppercase;
            letter-spacing: 0.1em; color: var(--gray-400); padding: 8px 10px 4px;
        }
        .nav-item {
            display: flex; align-items: center; gap: 10px;
            padding: 9px 12px; border-radius: 9px;
            text-decoration: none; color: var(--gray-500);
            font-size: 13.5px; transition: all 0.15s; margin-bottom: 2px;
        }
        .nav-item i { width: 17px; text-align: center; font-size: 13px; }
        .nav-item:hover { background: var(--gray-100); color: var(--gray-800); }
        .nav-item.active { background: var(--red-light); color: var(--red); font-weight: 500; }

        .sidebar-footer { padding: 12px 10px; border-top: 1px solid var(--gray-200); }
        .user-card {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 12px; background: var(--gray-100); border-radius: 10px;
        }
        .user-avatar {
            width: 32px; height: 32px; background: var(--red); border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            color: white; font-size: 12px; font-weight: 600; flex-shrink: 0;
        }
        .user-info { flex: 1; min-width: 0; }
        .user-info strong { display: block; font-size: 12.5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .user-info small  { font-size: 11px; color: var(--gray-500); }
        .logout-link { color: var(--gray-400); font-size: 13px; text-decoration: none; transition: color 0.15s; }
        .logout-link:hover { color: var(--red); }

        /* MAIN */
        .main { margin-left: var(--sidebar-w); flex: 1; display: flex; flex-direction: column; min-height: 100vh; }
        .topbar {
            background: var(--white); border-bottom: 1px solid var(--gray-200);
            padding: 0px 28px; display: flex; align-items: center; justify-content: space-between;
            position: sticky; top: 0; z-index: 100; box-shadow: var(--shadow-sm);
            min-height: auto;
            height: 44px;
        }
        .topbar h1 { font-family: 'Playfair Display', serif; font-size: 1.25rem; margin: 0; padding: 0; line-height: 1; }
        .topbar-badge {
            background: var(--red-light); color: var(--red);
            font-size: 11px; font-weight: 500; padding: 4px 10px; border-radius: 20px;
        }
        .content { padding: 16px 28px 28px 28px; flex: 1; margin-top: 0px; }

        /* COMPONENTS */
        .card { background: var(--white); border-radius: 14px; border: 1px solid var(--gray-200); box-shadow: var(--shadow-sm); }
        .card-header { padding: 18px 22px; border-bottom: 1px solid var(--gray-200); display: flex; align-items: center; justify-content: space-between; }
        .card-title  { font-size: 13px; font-weight: 500; color: var(--gray-800); }

        .stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 14px; }
        .stat-card {
            background: var(--white); border-radius: 14px; border: 1px solid var(--gray-200);
            box-shadow: var(--shadow-sm); padding: 20px; display: flex; flex-direction: column; gap: 10px;
            transition: box-shadow 0.15s, transform 0.15s;
        }
        .stat-card:hover { box-shadow: var(--shadow); transform: translateY(-1px); }
        .stat-top { display: flex; align-items: center; justify-content: space-between; }
        .stat-icon { width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 16px; }
        .si-red   { background: var(--red-light); color: var(--red); }
        .si-green { background: #D1FAE5; color: #065F46; }
        .si-amber { background: #FEF3C7; color: #92400E; }
        .si-gray  { background: var(--gray-100); color: var(--gray-700); }
        .stat-num { font-family: 'Playfair Display', serif; font-size: 2rem; line-height: 1; color: var(--gray-800); }
        .stat-lbl { font-size: 12px; color: var(--gray-500); }

        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        thead th {
            padding: 10px 14px; font-size: 11px; font-weight: 500;
            text-transform: uppercase; letter-spacing: 0.07em;
            color: var(--gray-500); border-bottom: 1px solid var(--gray-200); text-align: left;
        }
        tbody td { padding: 12px 14px; border-bottom: 1px solid var(--gray-100); font-size: 13.5px; vertical-align: middle; }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover td { background: var(--off-white); }

        .badge { display: inline-flex; align-items: center; padding: 3px 9px; border-radius: 20px; font-size: 11px; font-weight: 500; white-space: nowrap; }
        .badge-confirmed { background: #D1FAE5; color: #065F46; }
        .badge-pending   { background: #FEF3C7; color: #92400E; }
        .badge-cancelled { background: #FEE2E2; color: #991B1B; }
        .badge-active    { background: #D1FAE5; color: #065F46; }
        .badge-completed { background: var(--gray-100); color: var(--gray-500); }

        .btn {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 8px 16px; border-radius: 8px;
            font-family: 'DM Sans', sans-serif; font-size: 13px; font-weight: 500;
            cursor: pointer; border: none; text-decoration: none; transition: all 0.15s; white-space: nowrap;
        }
        .btn-primary { background: var(--red); color: white; box-shadow: 0 2px 8px rgba(200,16,46,0.25); }
        .btn-primary:hover { background: var(--red-dark); }
        .btn-outline { background: white; color: var(--gray-700); border: 1.5px solid var(--gray-200); }
        .btn-outline:hover { background: var(--gray-100); }
        .btn-danger  { background: #FEE2E2; color: #991B1B; }
        .btn-danger:hover { background: #FECACA; }
        .btn-sm { padding: 5px 11px; font-size: 12px; border-radius: 6px; }

        .form-group { margin-bottom: 16px; }
        .form-label { display: block; font-size: 12px; font-weight: 500; color: var(--gray-700); margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.04em; }
        .form-control {
            width: 100%; padding: 9px 12px; border: 1.5px solid var(--gray-200); border-radius: 8px;
            font-family: 'DM Sans', sans-serif; font-size: 13.5px; color: var(--gray-800);
            background: var(--white); outline: none; transition: border-color 0.15s, box-shadow 0.15s;
        }
        .form-control:focus { border-color: var(--red); box-shadow: 0 0 0 3px rgba(200,16,46,0.08); }

        .search-bar { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .search-input-wrap { position: relative; }
        .search-input-wrap i { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: var(--gray-400); font-size: 13px; }
        .search-input { padding: 8px 12px 8px 32px; border: 1.5px solid var(--gray-200); border-radius: 8px; font-family: 'DM Sans', sans-serif; font-size: 13px; outline: none; min-width: 220px; transition: border-color 0.15s; }
        .search-input:focus { border-color: var(--red); }

        .alert { padding: 12px 16px; border-radius: 8px; font-size: 13px; margin-bottom: 18px; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: #D1FAE5; color: #065F46; border-left: 4px solid #10B981; }
        .alert-error   { background: #FEE2E2; color: #991B1B; border-left: 4px solid var(--red); }

        .flex { display: flex; }
        .items-center { align-items: center; }
        .justify-between { justify-content: space-between; }
        .gap-2 { gap: 8px; }
        .mb-4  { margin-bottom: 16px; }
        .mb-6  { margin-bottom: 24px; }
        .text-muted { color: var(--gray-500); font-size: 12px; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-brand">
        <img src="https://cdn.scholaro.com/logos/381148-167523-181582956.png" alt="WMSU Logo" class="brand-logo">
        <div class="brand-text">
            <strong>Volunteer Tracker</strong>
            <span>Volunteer Portal</span>
        </div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section-label">Menu</div>
        <?php foreach ($nav as $item): ?>
        <a href="<?= BASE_URL ?>volunteer/<?= $item['file'] ?>"
           class="nav-item <?= ($current === $item['file']) ? 'active' : '' ?>">
            <i class="fas <?= $item['icon'] ?>"></i>
            <?= $item['label'] ?>
        </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
            <div class="user-info">
                <strong><?= htmlspecialchars($user['name']) ?></strong>
                <small>Volunteer</small>
            </div>
            <a href="<?= BASE_URL ?>logout.php" class="logout-link" title="Logout">
                <i class="fas fa-right-from-bracket"></i>
            </a>
        </div>
    </div>
</aside>

<main class="main">
    <div class="topbar">
        <h1><?= $pageTitle ?? 'Dashboard' ?></h1>
        <span class="topbar-badge"><i class="fas fa-user"></i> &nbsp;Volunteer</span>
    </div>
    <div class="content">