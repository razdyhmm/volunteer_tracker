<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireVolunteer();

$pageTitle = 'Attendance';
$user = getCurrentUser();
$conn = getConnection();

// Get volunteer record
$user_result = $conn->query("SELECT email FROM users WHERE id = " . $user['id'])->fetch_assoc();
$vol = $conn->query("SELECT * FROM volunteers WHERE email = '" . $conn->real_escape_string($user_result['email']) . "' LIMIT 1")->fetch_assoc();
$vol_id = $vol['volunteer_id'] ?? 0;

$filter = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');

$where  = "WHERE a.volunteer_id = $vol_id AND e.event_date < CURDATE()";
$params = [];
$types  = '';

if ($filter !== '') {
    $where   .= " AND a.status = ?";
    $params[] = $filter;
    $types   .= 's';
}
if ($search !== '') {
    $where   .= " AND (e.event_name LIKE ? OR r.role_name LIKE ?)";
    $s        = "%$search%";
    $params[] = $s;
    $params[] = $s;
    $types   .= 'ss';
}

$sql = "
    SELECT
        a.assignment_id, a.status, a.assigned_at,
        e.event_name, e.event_date, e.location,
        sh.start_time, sh.end_time,
        r.role_name,
        TIMESTAMPDIFF(MINUTE, sh.start_time, sh.end_time) AS duration_mins
    FROM assignments a
    JOIN shifts sh ON a.shift_id  = sh.shift_id
    JOIN events e  ON sh.event_id = e.event_id
    JOIN roles r   ON a.role_id   = r.role_id
    $where
    ORDER BY e.event_date DESC
";

$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$records = $stmt->get_result();
$total   = $records->num_rows;

// Summary stats (past events only)
$stats = $conn->query("
    SELECT
        COUNT(a.assignment_id)                                              AS total,
        COUNT(CASE WHEN a.status='Confirmed' THEN 1 END)                   AS attended,
        COUNT(CASE WHEN a.status='Cancelled' THEN 1 END)                   AS cancelled,
        COUNT(DISTINCT sh.event_id)                                         AS unique_events,
        SUM(TIMESTAMPDIFF(MINUTE, sh.start_time, sh.end_time))             AS total_minutes
    FROM assignments a
    JOIN shifts sh ON a.shift_id  = sh.shift_id
    JOIN events e  ON sh.event_id = e.event_id
    WHERE a.volunteer_id = $vol_id
      AND e.event_date < CURDATE()
      AND a.status = 'Confirmed'
")->fetch_assoc();

$total_hours = $stats['total_minutes'] ? round($stats['total_minutes'] / 60, 1) : 0;

// Count per status for tabs
$counts = [];
foreach (['Confirmed','Cancelled'] as $s) {
    $counts[$s] = $conn->query("
        SELECT COUNT(*) AS c FROM assignments a
        JOIN shifts sh ON a.shift_id = sh.shift_id
        JOIN events e  ON sh.event_id = e.event_id
        WHERE a.volunteer_id = $vol_id AND e.event_date < CURDATE() AND a.status = '$s'
    ")->fetch_assoc()['c'];
}

$conn->close();
include '../includes/volunteer_sidebar.php';
?>

<!-- Summary stats -->
<div class="stat-grid mb-6">
    <div class="stat-card">
        <div class="stat-top"><div class="stat-icon si-red"><i class="fas fa-calendar-days"></i></div></div>
        <div class="stat-num"><?= $stats['unique_events'] ?? 0 ?></div>
        <div class="stat-lbl">Events Attended</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><div class="stat-icon si-green"><i class="fas fa-circle-check"></i></div></div>
        <div class="stat-num"><?= $stats['attended'] ?? 0 ?></div>
        <div class="stat-lbl">Confirmed Shifts</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><div class="stat-icon si-red"><i class="fas fa-clock"></i></div></div>
        <div class="stat-num"><?= $total_hours ?></div>
        <div class="stat-lbl">Total Hours Served</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><div class="stat-icon si-amber"><i class="fas fa-xmark"></i></div></div>
        <div class="stat-num"><?= $stats['cancelled'] ?? 0 ?></div>
        <div class="stat-lbl">Cancelled</div>
    </div>
</div>

<!-- Status tabs -->
<div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap;">
    <?php
    $tabs = [
        ''          => ['label'=>'All',       'color'=>'#444',    'bg'=>'#F2F2F2'],
        'Confirmed' => ['label'=>'Attended',  'color'=>'#065F46', 'bg'=>'#D1FAE5'],
        'Cancelled' => ['label'=>'Cancelled', 'color'=>'#991B1B', 'bg'=>'#FEE2E2'],
    ];
    foreach ($tabs as $tabVal => $style):
        $active = ($filter === $tabVal);
        $count  = $tabVal === '' ? $total : ($counts[$tabVal] ?? 0);
    ?>
    <a href="?status=<?= $tabVal ?>"
       style="display:inline-flex;align-items:center;gap:7px;padding:8px 16px;border-radius:8px;
              text-decoration:none;font-size:13px;font-weight:500;border:1.5px solid;
              background:<?= $active ? $style['bg'] : 'white' ?>;
              color:<?= $active ? $style['color'] : '#888' ?>;
              border-color:<?= $active ? $style['color'] : '#e5e5e5' ?>;">
        <?= $style['label'] ?>
        <span style="background:<?= $style['bg'] ?>;color:<?= $style['color'] ?>;
                     padding:1px 7px;border-radius:10px;font-size:11px;">
            <?= $count ?>
        </span>
    </a>
    <?php endforeach; ?>
</div>

<!-- Search -->
<div class="flex items-center justify-between mb-4" style="flex-wrap:wrap;gap:10px;">
    <form class="search-bar" method="GET">
        <input type="hidden" name="status" value="<?= htmlspecialchars($filter) ?>">
        <div class="search-input-wrap">
            <i class="fas fa-search"></i>
            <input type="text" name="search" class="search-input"
                   placeholder="Search event or role…"
                   value="<?= htmlspecialchars($search) ?>">
        </div>
        <button type="submit" class="btn btn-outline"><i class="fas fa-filter"></i> Search</button>
        <?php if ($search): ?>
        <a href="?status=<?= $filter ?>" class="btn btn-outline"><i class="fas fa-xmark"></i> Clear</a>
        <?php endif; ?>
    </form>
    <button class="btn btn-outline" onclick="window.print()">
        <i class="fas fa-print"></i> Print
    </button>
</div>

<!-- Table -->
<div class="card">
    <div class="card-header">
        <span class="card-title">Attendance History
            <span style="font-weight:400;color:var(--gray-500);margin-left:6px;">(<?= $total ?> past events)</span>
        </span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Event</th>
                    <th>Location</th>
                    <th>Date</th>
                    <th>Shift</th>
                    <th>Hours</th>
                    <th>Role</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php $i = 1; while ($r = $records->fetch_assoc()):
                $hours = round($r['duration_mins'] / 60, 1);
            ?>
            <tr>
                <td class="text-muted"><?= $i++ ?></td>
                <td><strong><?= htmlspecialchars($r['event_name']) ?></strong></td>
                <td class="text-muted"><?= htmlspecialchars($r['location']) ?></td>
                <td><?= date('M d, Y', strtotime($r['event_date'])) ?></td>
                <td><?= date('h:i A', strtotime($r['start_time'])) ?> – <?= date('h:i A', strtotime($r['end_time'])) ?></td>
                <td><?= $hours ?>h</td>
                <td><?= htmlspecialchars($r['role_name']) ?></td>
                <td>
                    <?php if ($r['status'] === 'Confirmed'): ?>
                        <span class="badge badge-confirmed"><i class="fas fa-check"></i> Attended</span>
                    <?php elseif ($r['status'] === 'Cancelled'): ?>
                        <span class="badge badge-cancelled"><i class="fas fa-xmark"></i> Cancelled</span>
                    <?php else: ?>
                        <span class="badge badge-pending"><?= $r['status'] ?></span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php if ($total === 0): ?>
            <tr><td colspan="8" style="text-align:center;padding:40px;color:var(--gray-400);">
                <i class="fas fa-clipboard-user" style="font-size:32px;margin-bottom:10px;display:block;"></i>
                No past attendance records yet.
            </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>