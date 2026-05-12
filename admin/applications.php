<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

$pageTitle = 'Applications';
$conn = getConnection();

$msg    = $_GET['msg'] ?? '';
$filter = $_GET['status'] ?? 'Pending';
$search = trim($_GET['search'] ?? '');

// Sidebar badge count
$pending_applications = $conn->query("SELECT COUNT(*) AS c FROM assignments WHERE status='Pending'")->fetch_assoc()['c'];

$where  = "WHERE 1=1";
$params = [];
$types  = '';

if ($filter !== '') {
    $where   .= " AND a.status = ?";
    $params[] = $filter;
    $types   .= 's';
}
if ($search !== '') {
    $where   .= " AND (CONCAT(v.first_name,' ',v.last_name) LIKE ? OR e.event_name LIKE ?)";
    $s        = "%$search%";
    $params[] = $s;
    $params[] = $s;
    $types   .= 'ss';
}

// ========================================
// SQL FEATURE: MULTIPLE JOINS (5 tables) + SEARCH FILTER
// Tables: assignments, volunteers, shifts, events, roles
// ========================================
// Applications are assignments with status Pending (volunteer-applied)
// We join with users table to see if this is a volunteer-applied or admin-assigned
$sql = "
    SELECT
        a.assignment_id,
        a.status,
        a.assigned_at,
        CONCAT(v.first_name,' ',v.last_name) AS volunteer_name,
        v.email,
        v.phone,
        e.event_name,
        e.event_date,
        e.location,
        sh.start_time,
        sh.end_time,
        r.role_name
    FROM assignments a
    JOIN volunteers v  ON a.volunteer_id = v.volunteer_id
    JOIN shifts sh     ON a.shift_id     = sh.shift_id
    JOIN events e      ON sh.event_id    = e.event_id
    JOIN roles r       ON a.role_id      = r.role_id
    $where
    ORDER BY a.assigned_at DESC
";

$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$applications = $stmt->get_result();
$total        = $applications->num_rows;

// Count per status for tab badges
$counts = [];
foreach (['Pending','Confirmed','Cancelled'] as $s) {
    $counts[$s] = $conn->query("
        SELECT COUNT(*) AS c FROM assignments WHERE status='$s'
    ")->fetch_assoc()['c'];
}

$conn->close();
include '../includes/sidebar.php';
?>

<?php if ($msg === 'approved'):  echo '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Application approved!</div>'; endif; ?>
<?php if ($msg === 'rejected'):  echo '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Application rejected.</div>'; endif; ?>
<?php if ($msg === 'deleted'):   echo '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Application deleted.</div>'; endif; ?>

<!-- Status Tabs -->
<div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap;">
    <?php
    $tabs = [
        'Pending'   => ['color' => '#92400E', 'bg' => '#FEF3C7'],
        'Confirmed' => ['color' => '#065F46', 'bg' => '#D1FAE5'],
        'Cancelled' => ['color' => '#991B1B', 'bg' => '#FEE2E2'],
    ];
    foreach ($tabs as $tabStatus => $style):
        $active = ($filter === $tabStatus);
    ?>
    <a href="?status=<?= $tabStatus ?>"
       style="display:inline-flex;align-items:center;gap:7px;padding:8px 16px;border-radius:8px;
              text-decoration:none;font-size:13px;font-weight:500;border:1.5px solid;
              background:<?= $active ? $style['bg'] : 'white' ?>;
              color:<?= $active ? $style['color'] : '#888' ?>;
              border-color:<?= $active ? $style['color'] : '#e5e5e5' ?>;">
        <?= $tabStatus ?>
        <span style="background:<?= $style['bg'] ?>;color:<?= $style['color'] ?>;
                     padding:1px 7px;border-radius:10px;font-size:11px;">
            <?= $counts[$tabStatus] ?>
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
                   placeholder="Search volunteer or event…"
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
        <span class="card-title">
            <?= $filter ?> Applications
            <span style="font-weight:400;color:var(--gray-500);margin-left:6px;">(<?= $total ?> records)</span>
        </span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Volunteer</th>
                    <th>Event</th>
                    <th>Shift</th>
                    <th>Role</th>
                    <th>Applied At</th>
                    <th>Status</th>
                    <?php if ($filter === 'Pending'): ?>
                    <th>Actions</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php $i = 1; while ($r = $applications->fetch_assoc()): ?>
            <tr>
                <td class="text-muted"><?= $i++ ?></td>
                <td>
                    <strong><?= htmlspecialchars($r['volunteer_name']) ?></strong><br>
                    <span class="text-muted"><?= htmlspecialchars($r['email']) ?></span><br>
                    <span class="text-muted"><?= htmlspecialchars($r['phone']) ?></span>
                </td>
                <td>
                    <strong><?= htmlspecialchars($r['event_name']) ?></strong><br>
                    <span class="text-muted"><?= date('M d, Y', strtotime($r['event_date'])) ?></span><br>
                    <span class="text-muted"><?= htmlspecialchars($r['location']) ?></span>
                </td>
                <td>
                    <?= date('h:i A', strtotime($r['start_time'])) ?><br>
                    <span class="text-muted">to <?= date('h:i A', strtotime($r['end_time'])) ?></span>
                </td>
                <td><?= htmlspecialchars($r['role_name']) ?></td>
                <td class="text-muted"><?= date('M d, Y g:i A', strtotime($r['assigned_at'])) ?></td>
                <td><span class="badge badge-<?= strtolower($r['status']) ?>"><?= $r['status'] ?></span></td>
                <?php if ($filter === 'Pending'): ?>
                <td>
                    <div class="flex gap-2">
                        <a href="../actions/assignment_action.php?action=confirm&id=<?= $r['assignment_id'] ?>&redirect=applications"
                           class="btn btn-success btn-sm">
                            <i class="fas fa-check"></i> Approve
                        </a>
                        <a href="../actions/assignment_action.php?action=cancel&id=<?= $r['assignment_id'] ?>&redirect=applications"
                           class="btn btn-danger btn-sm"
                           onclick="return confirm('Reject this application?')">
                            <i class="fas fa-xmark"></i> Reject
                        </a>
                    </div>
                </td>
                <?php endif; ?>
            </tr>
            <?php endwhile; ?>
            <?php if ($total === 0): ?>
            <tr><td colspan="8" style="text-align:center;padding:40px;color:var(--gray-400);">
                <i class="fas fa-inbox" style="font-size:32px;margin-bottom:10px;display:block;"></i>
                No <?= strtolower($filter) ?> applications.
            </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>