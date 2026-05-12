<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireVolunteer();

$pageTitle = 'My Schedule';
$user = getCurrentUser();
$conn = getConnection();

// Get volunteer record
$user_result = $conn->query("SELECT email FROM users WHERE id = " . $user['id'])->fetch_assoc();
$vol = $conn->query("SELECT * FROM volunteers WHERE email = '" . $conn->real_escape_string($user_result['email']) . "' LIMIT 1")->fetch_assoc();
$vol_id = $vol['volunteer_id'] ?? 0;

$msg    = $_GET['msg'] ?? '';
$filter = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');

$where  = "WHERE a.volunteer_id = $vol_id";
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
        r.role_name
    FROM assignments a
    JOIN shifts sh ON a.shift_id  = sh.shift_id
    JOIN events e  ON sh.event_id = e.event_id
    JOIN roles r   ON a.role_id   = r.role_id
    $where
    ORDER BY e.event_date DESC, sh.start_time ASC
";

$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$assignments = $stmt->get_result();
$total       = $assignments->num_rows;

// Count per status for tabs
$counts = [];
foreach (['Confirmed','Pending','Cancelled'] as $s) {
    $counts[$s] = $conn->query("SELECT COUNT(*) AS c FROM assignments WHERE volunteer_id=$vol_id AND status='$s'")->fetch_assoc()['c'];
}

$conn->close();
include '../includes/volunteer_sidebar.php';
?>

<?php if ($msg === 'cancelled'): echo '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Assignment cancelled successfully.</div>'; endif; ?>

<!-- Status tabs -->
<div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap;">
    <?php
    $tabs = [
        ''          => ['label'=>'All',       'color'=>'#444',    'bg'=>'#F2F2F2'],
        'Confirmed' => ['label'=>'Confirmed', 'color'=>'#065F46', 'bg'=>'#D1FAE5'],
        'Pending'   => ['label'=>'Pending',   'color'=>'#92400E', 'bg'=>'#FEF3C7'],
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
</div>

<!-- Table -->
<div class="card">
    <div class="card-header">
        <span class="card-title">My Assignments
            <span style="font-weight:400;color:var(--gray-500);margin-left:6px;">(<?= $total ?> records)</span>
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
                    <th>Role</th>
                    <th>Applied At</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php $i = 1; while ($r = $assignments->fetch_assoc()):
                $isPast      = strtotime($r['event_date']) < strtotime('today');
                $canCancel   = !$isPast && in_array($r['status'], ['Pending', 'Confirmed']);
            ?>
            <tr>
                <td class="text-muted"><?= $i++ ?></td>
                <td><strong><?= htmlspecialchars($r['event_name']) ?></strong></td>
                <td class="text-muted"><?= htmlspecialchars($r['location']) ?></td>
                <td><?= date('M d, Y', strtotime($r['event_date'])) ?></td>
                <td><?= date('h:i A', strtotime($r['start_time'])) ?> – <?= date('h:i A', strtotime($r['end_time'])) ?></td>
                <td><?= htmlspecialchars($r['role_name']) ?></td>
                <td class="text-muted"><?= date('M d, Y', strtotime($r['assigned_at'])) ?></td>
                <td><span class="badge badge-<?= strtolower($r['status']) ?>"><?= $r['status'] ?></span></td>
                <td>
                    <?php if ($canCancel): ?>
                    <a href="../actions/volunteer_apply_action.php?action=cancel&id=<?= $r['assignment_id'] ?>&volunteer_id=<?= $vol_id ?>"
                       class="btn btn-danger btn-sm"
                       onclick="return confirm('Cancel this assignment?')">
                        <i class="fas fa-xmark"></i> Cancel
                    </a>
                    <?php elseif ($isPast): ?>
                        <span class="text-muted">—</span>
                    <?php else: ?>
                        <span class="text-muted">—</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php if ($total === 0): ?>
            <tr><td colspan="9" style="text-align:center;padding:40px;color:var(--gray-400);">
                <i class="fas fa-calendar-check" style="font-size:32px;margin-bottom:10px;display:block;"></i>
                No assignments found. <a href="events.php" style="color:var(--red);">Browse events to apply!</a>
            </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>