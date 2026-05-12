<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

$pageTitle = 'Events';
$conn = getConnection();

$pending_applications = $conn->query("SELECT COUNT(*) AS c FROM assignments WHERE status='Pending'")->fetch_assoc()['c'];
$msg    = $_GET['msg'] ?? '';
$search = trim($_GET['search'] ?? '');
$filter = $_GET['status'] ?? '';

$where  = "WHERE 1=1";
$params = [];
$types  = '';

if ($search !== '') {
    $where  .= " AND (e.event_name LIKE ? OR e.location LIKE ?)";
    $s       = "%$search%";
    $params  = [$s, $s];
    $types   = 'ss';
}
if ($filter !== '') {
    $where  .= " AND e.status = ?";
    $params[] = $filter;
    $types   .= 's';
}

// ========================================
// SQL FEATURE: AGGREGATION (COUNT, SUM) + LEFT JOINS + GROUP BY
// Tables: events, shifts, assignments
// Functions: COUNT(DISTINCT), SUM(), CASE WHEN
// ========================================
$sql = "
    SELECT e.*,
           COUNT(DISTINCT s.shift_id) AS total_shifts,
           SUM(s.slots_available) AS total_slots,
           COUNT(DISTINCT CASE WHEN a.status='Confirmed' THEN a.assignment_id END) AS confirmed_vols
    FROM events e
    LEFT JOIN shifts s ON e.event_id = s.event_id
    LEFT JOIN assignments a ON s.shift_id = a.shift_id
    $where
    GROUP BY e.event_id
    ORDER BY e.event_date DESC
";

$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$events = $stmt->get_result();
$total  = $events->num_rows;

$conn->close();
include '../includes/sidebar.php';
?>

<?php if ($msg === 'added'):   echo '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Event added successfully!</div>'; endif; ?>
<?php if ($msg === 'updated'): echo '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Event updated successfully!</div>'; endif; ?>
<?php if ($msg === 'deleted'): echo '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Event deleted.</div>'; endif; ?>
<?php if ($msg === 'error'):   echo '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> An error occurred. Please try again.</div>'; endif; ?>

<!-- Header row -->
<div class="flex items-center justify-between mb-4" style="flex-wrap:wrap;gap:10px;">
    <form class="search-bar" method="GET">
        <div class="search-input-wrap">
            <i class="fas fa-search"></i>
            <input type="text" name="search" class="search-input"
                   placeholder="Search event name or location…"
                   value="<?= htmlspecialchars($search) ?>">
        </div>
        <select name="status" class="form-control" style="width:auto;padding:8px 12px;" onchange="this.form.submit()">
            <option value="">All Status</option>
            <option value="Active"    <?= $filter==='Active'    ? 'selected':'' ?>>Active</option>
            <option value="Completed" <?= $filter==='Completed' ? 'selected':'' ?>>Completed</option>
            <option value="Cancelled" <?= $filter==='Cancelled' ? 'selected':'' ?>>Cancelled</option>
        </select>
        <button type="submit" class="btn btn-outline"><i class="fas fa-filter"></i> Filter</button>
        <?php if ($search || $filter): ?>
        <a href="events.php" class="btn btn-outline"><i class="fas fa-xmark"></i> Clear</a>
        <?php endif; ?>
    </form>
    <button class="btn btn-primary" onclick="openModal('addModal')">
        <i class="fas fa-plus"></i> Add Event
    </button>
</div>

<!-- Table card -->
<div class="card">
    <div class="card-header">
        <span class="card-title">All Events
            <span style="font-weight:400;color:var(--gray-500);margin-left:6px;">(<?= $total ?> records)</span>
        </span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Event Name</th>
                    <th>Location</th>
                    <th>Date</th>
                    <th>Shifts</th>
                    <th>Slots</th>
                    <th>Confirmed</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php $i = 1; while ($r = $events->fetch_assoc()): ?>
            <tr>
                <td class="text-muted"><?= $i++ ?></td>
                <td><strong><?= htmlspecialchars($r['event_name']) ?></strong></td>
                <td><?= htmlspecialchars($r['location']) ?></td>
                <td><?= date('M d, Y', strtotime($r['event_date'])) ?></td>
                <td><?= $r['total_shifts'] ?></td>
                <td><?= $r['total_slots'] ?? 0 ?></td>
                <td><span class="badge badge-confirmed"><?= $r['confirmed_vols'] ?></span></td>
                <td><span class="badge badge-<?= strtolower($r['status']) ?>"><?= $r['status'] ?></span></td>
                <td>
                    <div class="flex gap-2">
                        <a href="shifts.php?event_id=<?= $r['event_id'] ?>" class="btn btn-outline btn-sm" title="Manage Shifts">
                            <i class="fas fa-clock"></i>
                        </a>
                        <button class="btn btn-outline btn-sm btn-icon"
                            data-event="<?= htmlspecialchars(json_encode($r), ENT_QUOTES, 'UTF-8') ?>"
                            onclick="openEdit(JSON.parse(this.getAttribute('data-event')))"
                            title="Edit"><i class="fas fa-pen"></i></button>
                        <a href="../actions/event_action.php?action=delete&id=<?= $r['event_id'] ?>"
                           class="btn btn-danger btn-sm btn-icon"
                           onclick="return confirm('Delete this event? All shifts and assignments will also be removed.')"
                           title="Delete"><i class="fas fa-trash"></i></a>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php if ($total === 0): ?>
            <tr><td colspan="9" style="text-align:center;padding:32px;color:var(--gray-400);">
                <i class="fas fa-calendar-days" style="font-size:28px;margin-bottom:8px;display:block;"></i>
                No events found.
            </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
.modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.45); z-index:999; align-items:center; justify-content:center; }
.modal-overlay.open { display:flex; }
.modal { background:white; border-radius:12px; box-shadow:0 10px 40px rgba(0,0,0,0.2); width:90%; max-width:500px; max-height:90vh; overflow-y:auto; }
.modal-header { display:flex; align-items:center; justify-content:space-between; padding:24px; border-bottom:1px solid #E5E5E5; }
.modal-title { font-size:18px; font-weight:600; color:#1E1E1E; }
.modal-close { background:none; border:none; font-size:20px; cursor:pointer; color:#888; }
.modal-body { padding:24px; }
.modal-footer { display:flex; gap:12px; justify-content:flex-end; padding:24px; border-top:1px solid #E5E5E5; background:#F8F7F7; }
</style>

<!-- ADD MODAL -->
<div class="modal-overlay" id="addModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title"><i class="fas fa-calendar-plus" style="color:var(--red);margin-right:8px;"></i>Add Event</span>
            <button class="modal-close" onclick="closeModal('addModal')"><i class="fas fa-xmark"></i></button>
        </div>
        <form method="POST" action="../actions/event_action.php">
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Event Name *</label>
                    <input type="text" name="event_name" class="form-control" required placeholder="e.g. Blood Donation Drive">
                </div>
                <div class="form-group">
                    <label class="form-label">Location</label>
                    <input type="text" name="location" class="form-control" placeholder="e.g. SM City CDO">
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Event Date *</label>
                        <input type="date" name="event_date" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-control">
                            <option value="Active">Active</option>
                            <option value="Completed">Completed</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Add Event</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="editModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title"><i class="fas fa-pen" style="color:var(--red);margin-right:8px;"></i>Edit Event</span>
            <button class="modal-close" onclick="closeModal('editModal')"><i class="fas fa-xmark"></i></button>
        </div>
        <form method="POST" action="../actions/event_action.php">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="event_id" id="edit_id">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Event Name *</label>
                    <input type="text" name="event_name" id="edit_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Location</label>
                    <input type="text" name="location" id="edit_loc" class="form-control">
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Event Date *</label>
                        <input type="date" name="event_date" id="edit_date" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" id="edit_status" class="form-control">
                            <option value="Active">Active</option>
                            <option value="Completed">Completed</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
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
    document.getElementById('edit_id').value     = data.event_id;
    document.getElementById('edit_name').value   = data.event_name;
    document.getElementById('edit_loc').value    = data.location;
    document.getElementById('edit_date').value   = data.event_date;
    document.getElementById('edit_status').value = data.status;
    openModal('editModal');
}

document.querySelectorAll('.modal-overlay').forEach(o => {
    o.addEventListener('click', e => { if (e.target === o) o.classList.remove('open'); });
});
</script>

<?php include '../includes/footer.php'; ?>