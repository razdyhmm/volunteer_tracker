<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

$pageTitle = 'Assignments';
$conn = getConnection();

$pending_applications = $conn->query("SELECT COUNT(*) AS c FROM assignments WHERE status='Pending'")->fetch_assoc()['c'];
$msg    = $_GET['msg'] ?? '';
$search = trim($_GET['search'] ?? '');
$filter = $_GET['status'] ?? '';

$where  = "WHERE 1=1";
$params = [];
$types  = '';

if ($search !== '') {
    $where   .= " AND (CONCAT(v.first_name,' ',v.last_name) LIKE ? OR e.event_name LIKE ? OR r.role_name LIKE ?)";
    $s        = "%$search%";
    $params   = [$s, $s, $s];
    $types    = 'sss';
}
if ($filter !== '') {
    $where   .= " AND a.status = ?";
    $params[] = $filter;
    $types   .= 's';
}

// ========================================
// SQL FEATURE: MULTIPLE JOINS (5 tables) + SEARCH FILTER
// Tables: assignments, volunteers, shifts, events, roles
// Functions: CONCAT() for combining names
// ========================================
$sql = "
    SELECT a.*,
           CONCAT(v.first_name,' ',v.last_name) AS volunteer_name,
           v.email,
           e.event_name, e.event_date,
           sh.start_time, sh.end_time,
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
$assignments = $stmt->get_result();
$total       = $assignments->num_rows;

// Data for add modal dropdowns - fetch into arrays
$volunteers_data = [];
$volunteers_result = $conn->query("SELECT volunteer_id, first_name, last_name FROM volunteers ORDER BY first_name");
while ($row = $volunteers_result->fetch_assoc()) {
    $volunteers_data[] = $row;
}

$shifts_data = [];
$shifts_result = $conn->query("
    SELECT s.shift_id, e.event_name, e.event_date, s.start_time, s.end_time
    FROM shifts s
    JOIN events e ON s.event_id = e.event_id
    WHERE e.status = 'Active'
    ORDER BY e.event_date, s.start_time
");
while ($row = $shifts_result->fetch_assoc()) {
    $shifts_data[] = $row;
}

$roles_data = [];
$roles_result = $conn->query("SELECT role_id, role_name FROM roles ORDER BY role_name");
while ($row = $roles_result->fetch_assoc()) {
    $roles_data[] = $row;
}

$conn->close();
include '../includes/sidebar.php';
?>

<?php if ($msg === 'added'):   echo '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Assignment added!</div>'; endif; ?>
<?php if ($msg === 'updated'): echo '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Assignment updated!</div>'; endif; ?>
<?php if ($msg === 'deleted'): echo '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Assignment deleted.</div>'; endif; ?>

<!-- Header row -->
<div class="flex items-center justify-between mb-4" style="flex-wrap:wrap;gap:10px;">
    <form class="search-bar" method="GET">
        <div class="search-input-wrap">
            <i class="fas fa-search"></i>
            <input type="text" name="search" class="search-input"
                   placeholder="Search volunteer, event, role…"
                   value="<?= htmlspecialchars($search) ?>">
        </div>
        <select name="status" class="form-control" style="width:auto;padding:8px 12px;" onchange="this.form.submit()">
            <option value="">All Status</option>
            <option value="Confirmed" <?= $filter==='Confirmed' ? 'selected':'' ?>>Confirmed</option>
            <option value="Pending"   <?= $filter==='Pending'   ? 'selected':'' ?>>Pending</option>
            <option value="Cancelled" <?= $filter==='Cancelled' ? 'selected':'' ?>>Cancelled</option>
        </select>
        <button type="submit" class="btn btn-outline"><i class="fas fa-filter"></i> Filter</button>
        <?php if ($search || $filter): ?>
        <a href="assignments.php" class="btn btn-outline"><i class="fas fa-xmark"></i> Clear</a>
        <?php endif; ?>
    </form>
    <button class="btn btn-primary" onclick="openModal('addModal')">
        <i class="fas fa-plus"></i> Assign Volunteer
    </button>
</div>

<!-- Table -->
<div class="card">
    <div class="card-header">
        <span class="card-title">All Assignments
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
                    <th>Assigned At</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php $i = 1; while ($r = $assignments->fetch_assoc()): ?>
            <tr>
                <td class="text-muted"><?= $i++ ?></td>
                <td>
                    <strong><?= htmlspecialchars($r['volunteer_name']) ?></strong><br>
                    <span class="text-muted"><?= htmlspecialchars($r['email']) ?></span>
                </td>
                <td>
                    <?= htmlspecialchars($r['event_name']) ?><br>
                    <span class="text-muted"><?= date('M d, Y', strtotime($r['event_date'])) ?></span>
                </td>
                <td><?= date('h:i A', strtotime($r['start_time'])) ?> – <?= date('h:i A', strtotime($r['end_time'])) ?></td>
                <td><?= htmlspecialchars($r['role_name']) ?></td>
                <td class="text-muted"><?= date('M d, Y', strtotime($r['assigned_at'])) ?></td>
                <td><span class="badge badge-<?= strtolower($r['status']) ?>"><?= $r['status'] ?></span></td>
                <td>
                    <div class="flex gap-2">
                        <!-- Quick status update buttons -->
                        <?php if ($r['status'] !== 'Confirmed'): ?>
                        <a href="../actions/assignment_action.php?action=confirm&id=<?= $r['assignment_id'] ?>"
                           class="btn btn-success btn-sm" title="Confirm">
                            <i class="fas fa-check"></i>
                        </a>
                        <?php endif; ?>
                        <?php if ($r['status'] !== 'Cancelled'): ?>
                        <a href="../actions/assignment_action.php?action=cancel&id=<?= $r['assignment_id'] ?>"
                           class="btn btn-danger btn-sm" title="Cancel"
                           onclick="return confirm('Cancel this assignment?')">
                            <i class="fas fa-xmark"></i>
                        </a>
                        <?php endif; ?>
                        <a href="../actions/assignment_action.php?action=delete&id=<?= $r['assignment_id'] ?>"
                           class="btn btn-outline btn-sm btn-icon"
                           onclick="return confirm('Delete this assignment?')"
                           title="Delete"><i class="fas fa-trash"></i></a>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php if ($total === 0): ?>
            <tr><td colspan="8" style="text-align:center;padding:32px;color:var(--gray-400);">
                <i class="fas fa-clipboard-list" style="font-size:28px;margin-bottom:8px;display:block;"></i>
                No assignments found.
            </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ADD MODAL -->
<div class="modal-overlay" id="addModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title"><i class="fas fa-user-check" style="color:var(--red);margin-right:8px;"></i>Assign Volunteer</span>
            <button class="modal-close" onclick="closeModal('addModal')"><i class="fas fa-xmark"></i></button>
        </div>
        <form method="POST" action="../actions/assignment_action.php">
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Volunteer *</label>
                    <select name="volunteer_id" class="form-control" required>
                        <option value="">— Select Volunteer —</option>
                        <?php foreach ($volunteers_data as $v): ?>
                        <option value="<?= $v['volunteer_id'] ?>">
                            <?= htmlspecialchars($v['first_name'] . ' ' . $v['last_name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Shift *</label>
                    <select name="shift_id" class="form-control" required>
                        <option value="">— Select Shift —</option>
                        <?php foreach ($shifts_data as $s): ?>
                        <option value="<?= $s['shift_id'] ?>">
                            <?= htmlspecialchars($s['event_name']) ?> —
                            <?= date('M d', strtotime($s['event_date'])) ?> |
                            <?= date('h:i A', strtotime($s['start_time'])) ?> – <?= date('h:i A', strtotime($s['end_time'])) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Role *</label>
                    <select name="role_id" class="form-control" required>
                        <option value="">— Select Role —</option>
                        <?php foreach ($roles_data as $rl): ?>
                        <option value="<?= $rl['role_id'] ?>"><?= htmlspecialchars($rl['role_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-control">
                        <option value="Confirmed">Confirmed</option>
                        <option value="Pending">Pending</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Assign</button>
            </div>
        </form>
    </div>
</div>

<style>
.modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.7); z-index:999; align-items:center; justify-content:center; }
.modal-overlay.open { display:flex; }
.modal { background:white; border-radius:12px; box-shadow:0 10px 40px rgba(0,0,0,0.2); width:90%; max-width:500px; max-height:90vh; overflow-y:auto; }
.modal-header { display:flex; align-items:center; justify-content:space-between; padding:24px; border-bottom:1px solid #E5E5E5; }
.modal-title { font-size:18px; font-weight:600; color:#1E1E1E; }
.modal-close { background:none; border:none; font-size:20px; cursor:pointer; color:#888; }
.modal-body { padding:24px; }
.modal-footer { display:flex; gap:12px; justify-content:flex-end; padding:24px; border-top:1px solid #E5E5E5; background:#F8F7F7; }
</style>

<script>
function openModal(id)  { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
document.querySelectorAll('.modal-overlay').forEach(o => {
    o.addEventListener('click', e => { if (e.target === o) o.classList.remove('open'); });
});
</script>

<?php include '../includes/footer.php'; ?>