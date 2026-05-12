<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

$pageTitle = 'Shifts';
$conn = getConnection();

$msg          = $_GET['msg'] ?? '';
$search       = trim($_GET['search'] ?? '');
$event_filter = (int)($_GET['event_id'] ?? 0);

$all_events = $conn->query("SELECT event_id, event_name, event_date FROM events ORDER BY event_date DESC");

$where  = "WHERE 1=1";
$params = [];
$types  = '';

if ($search !== '') {
    $where   .= " AND e.event_name LIKE ?";
    $params[] = "%$search%";
    $types   .= 's';
}
if ($event_filter > 0) {
    $where   .= " AND s.event_id = ?";
    $params[] = $event_filter;
    $types   .= 'i';
}

// ========================================
// SQL FEATURE: AGGREGATION + MULTIPLE JOINS + GROUP BY
// Tables: shifts, events, assignments
// Functions: COUNT(DISTINCT), CASE WHEN
// ========================================
$sql = "
    SELECT s.*,
           e.event_name, e.event_date, e.status AS event_status,
           COUNT(DISTINCT CASE WHEN a.status='Confirmed' THEN a.assignment_id END) AS confirmed_count,
           COUNT(DISTINCT a.assignment_id) AS total_assigned
    FROM shifts s
    JOIN events e ON s.event_id = e.event_id
    LEFT JOIN assignments a ON s.shift_id = a.shift_id
    $where
    GROUP BY s.shift_id
    ORDER BY e.event_date DESC, s.start_time ASC
";

$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$shifts = $stmt->get_result();
$total  = $shifts->num_rows;

$conn->close();
include '../includes/sidebar.php';
?>

<?php if ($msg === 'added'):   echo '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Shift added successfully!</div>'; endif; ?>
<?php if ($msg === 'updated'): echo '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Shift updated successfully!</div>'; endif; ?>
<?php if ($msg === 'deleted'): echo '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Shift deleted.</div>'; endif; ?>

<!-- Header row -->
<div class="flex items-center justify-between mb-4" style="flex-wrap:wrap;gap:10px;">
    <form class="search-bar" method="GET">
        <div class="search-input-wrap">
            <i class="fas fa-search"></i>
            <input type="text" name="search" class="search-input"
                   placeholder="Search event name…"
                   value="<?= htmlspecialchars($search) ?>">
        </div>
        <select name="event_id" class="form-control" style="width:auto;padding:8px 12px;">
            <option value="">All Events</option>
            <?php while ($e = $all_events->fetch_assoc()): ?>
            <option value="<?= $e['event_id'] ?>" <?= $event_filter == $e['event_id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($e['event_name']) ?> (<?= date('M d, Y', strtotime($e['event_date'])) ?>)
            </option>
            <?php endwhile; ?>
        </select>
        <button type="submit" class="btn btn-outline"><i class="fas fa-filter"></i> Filter</button>
        <?php if ($search || $event_filter): ?>
        <a href="shifts.php" class="btn btn-outline"><i class="fas fa-xmark"></i> Clear</a>
        <?php endif; ?>
    </form>
    <button class="btn btn-primary" onclick="openModal('addModal')">
        <i class="fas fa-plus"></i> Add Shift
    </button>
</div>

<!-- Table -->
<div class="card">
    <div class="card-header">
        <span class="card-title">All Shifts
            <span style="font-weight:400;color:var(--gray-500);margin-left:6px;">(<?= $total ?> records)</span>
        </span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Event</th>
                    <th>Date</th>
                    <th>Start Time</th>
                    <th>End Time</th>
                    <th>Duration</th>
                    <th>Slots</th>
                    <th>Filled</th>
                    <th>Open</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php $i = 1; while ($r = $shifts->fetch_assoc()):
                $start    = strtotime($r['start_time']);
                $end      = strtotime($r['end_time']);
                $duration = round(($end - $start) / 3600, 1);
                $open     = $r['slots_available'] - $r['confirmed_count'];
            ?>
            <tr>
                <td class="text-muted"><?= $i++ ?></td>
                <td>
                    <strong><?= htmlspecialchars($r['event_name']) ?></strong><br>
                    <span class="badge badge-<?= strtolower($r['event_status']) ?>" style="margin-top:3px;"><?= $r['event_status'] ?></span>
                </td>
                <td><?= date('M d, Y', strtotime($r['event_date'])) ?></td>
                <td><?= date('h:i A', $start) ?></td>
                <td><?= date('h:i A', $end) ?></td>
                <td><?= $duration ?>h</td>
                <td><?= $r['slots_available'] ?></td>
                <td><span class="badge badge-confirmed"><?= $r['confirmed_count'] ?></span></td>
                <td>
                    <?php if ($open > 0): ?>
                        <span class="badge badge-pending"><?= $open ?> open</span>
                    <?php else: ?>
                        <span class="badge badge-completed">Full</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="flex gap-2">
                        <button class="btn btn-outline btn-sm btn-icon"
                            onclick='openEdit(<?= json_encode($r) ?>)'
                            title="Edit"><i class="fas fa-pen"></i></button>
                        <a href="../actions/shifts_action.php?action=delete&id=<?= $r['shift_id'] ?>"
                           class="btn btn-danger btn-sm btn-icon"
                           onclick="return confirm('Delete this shift? All assignments in this shift will also be removed.')"
                           title="Delete"><i class="fas fa-trash"></i></a>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php if ($total === 0): ?>
            <tr><td colspan="10" style="text-align:center;padding:32px;color:var(--gray-400);">
                <i class="fas fa-clock" style="font-size:28px;margin-bottom:8px;display:block;"></i>
                No shifts found.
            </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
.modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.45); z-index:999; align-items:center; justify-content:center; }
.modal-overlay.open { display:flex; }
.modal { background:#ffffff !important; border-radius:16px; width:480px; max-width:95vw; max-height:90vh; overflow-y:auto; box-shadow:0 8px 32px rgba(0,0,0,0.15); }
.modal-header { padding:20px 24px 16px; border-bottom:1px solid #E8E8E8; display:flex; align-items:center; justify-content:space-between; }
.modal-body   { padding:20px 24px; background:#ffffff; }
.modal-footer { padding:14px 24px 20px; display:flex; gap:10px; justify-content:flex-end; background:#ffffff; border-radius:0 0 16px 16px; }
</style>

<!-- ADD MODAL -->
<div class="modal-overlay" id="addModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title"><i class="fas fa-clock" style="color:var(--red);margin-right:8px;"></i>Add Shift</span>
            <button class="modal-close" onclick="closeModal('addModal')"><i class="fas fa-xmark"></i></button>
        </div>
        <form method="POST" action="../actions/shifts_action.php">
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Event *</label>
                    <select name="event_id" class="form-control" required>
                        <option value="">— Select Event —</option>
                        <?php
                        $conn2 = getConnection();
                        $evs   = $conn2->query("SELECT event_id, event_name, event_date FROM events WHERE status='Active' ORDER BY event_date ASC");
                        while ($e = $evs->fetch_assoc()):
                        ?>
                        <option value="<?= $e['event_id'] ?>">
                            <?= htmlspecialchars($e['event_name']) ?> — <?= date('M d, Y', strtotime($e['event_date'])) ?>
                        </option>
                        <?php endwhile; $conn2->close(); ?>
                    </select>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <div class="form-group">
                        <label class="form-label">Start Time *</label>
                        <input type="time" name="start_time" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">End Time *</label>
                        <input type="time" name="end_time" class="form-control" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Slots Available *</label>
                    <input type="number" name="slots_available" class="form-control" min="1" value="5" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Add Shift</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="editModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title"><i class="fas fa-pen" style="color:var(--red);margin-right:8px;"></i>Edit Shift</span>
            <button class="modal-close" onclick="closeModal('editModal')"><i class="fas fa-xmark"></i></button>
        </div>
        <form method="POST" action="../actions/shifts_action.php">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="shift_id" id="edit_id">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Event</label>
                    <input type="text" id="edit_event_name" class="form-control" disabled>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <div class="form-group">
                        <label class="form-label">Start Time *</label>
                        <input type="time" name="start_time" id="edit_start" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">End Time *</label>
                        <input type="time" name="end_time" id="edit_end" class="form-control" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Slots Available *</label>
                    <input type="number" name="slots_available" id="edit_slots" class="form-control" min="1" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id)  { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

function openEdit(data) {
    document.getElementById('edit_id').value         = data.shift_id;
    document.getElementById('edit_event_name').value = data.event_name;
    document.getElementById('edit_start').value      = data.start_time;
    document.getElementById('edit_end').value        = data.end_time;
    document.getElementById('edit_slots').value      = data.slots_available;
    openModal('editModal');
}

document.querySelectorAll('.modal-overlay').forEach(o => {
    o.addEventListener('click', e => { if (e.target === o) o.classList.remove('open'); });
});
</script>

<?php include '../includes/footer.php'; ?>