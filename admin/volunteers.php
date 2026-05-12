<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

$pageTitle = 'Volunteers';
$conn = getConnection();

// Pending applications count for sidebar badge
$pending_applications = $conn->query("SELECT COUNT(*) AS c FROM assignments WHERE status='Pending'")->fetch_assoc()['c'];

// Handle messages
$msg = $_GET['msg'] ?? '';

// Search & filter
$search = trim($_GET['search'] ?? '');
$where  = "WHERE 1=1";
$params = [];
$types  = '';

if ($search !== '') {
    $where   .= " AND (v.first_name LIKE ? OR v.last_name LIKE ? OR v.email LIKE ? OR v.phone LIKE ?)";
    $s        = "%$search%";
    $params   = [$s, $s, $s, $s];
    $types    = 'ssss';
}

// ========================================
// SQL FEATURE: AGGREGATION + LEFT JOINS + GROUP BY
// Tables: volunteers, users, assignments
// Functions: COUNT(DISTINCT), CASE WHEN
// ========================================
$sql = "
    SELECT v.*,
           u.id AS user_id,
           COUNT(DISTINCT a.assignment_id) AS total_assignments,
           COUNT(DISTINCT CASE WHEN a.status='Confirmed' THEN a.assignment_id END) AS confirmed
    FROM volunteers v
    LEFT JOIN users u ON u.email = v.email
    LEFT JOIN assignments a ON v.volunteer_id = a.volunteer_id
    $where
    GROUP BY v.volunteer_id
    ORDER BY v.date_registered DESC
";

$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$volunteers = $stmt->get_result();
$total      = $volunteers->num_rows;

$conn->close();
include '../includes/sidebar.php';
?>

<?php if ($msg === 'added'):   echo '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Volunteer added successfully!</div>'; endif; ?>
<?php if ($msg === 'updated'): echo '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Volunteer updated successfully!</div>'; endif; ?>
<?php if ($msg === 'deleted'): echo '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Volunteer deleted.</div>'; endif; ?>

<!-- Header row -->
<div class="flex items-center justify-between mb-4">
    <form class="search-bar" method="GET">
        <div class="search-input-wrap">
            <i class="fas fa-search"></i>
            <input type="text" name="search" class="search-input"
                   placeholder="Search by name, email, phone…"
                   value="<?= htmlspecialchars($search) ?>">
        </div>
        <button type="submit" class="btn btn-outline"><i class="fas fa-filter"></i> Filter</button>
        <?php if ($search): ?>
        <a href="volunteers.php" class="btn btn-outline"><i class="fas fa-xmark"></i> Clear</a>
        <?php endif; ?>
    </form>
    <button class="btn btn-primary" onclick="openModal('addModal')">
        <i class="fas fa-plus"></i> Add Volunteer
    </button>
</div>

<!-- Table card -->
<div class="card">
    <div class="card-header">
        <span class="card-title">All Volunteers
            <span style="font-weight:400;color:var(--gray-500);margin-left:6px;">(<?= $total ?> records)</span>
        </span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Registered</th>
                    <th>Assignments</th>
                    <th>Confirmed</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php $i = 1; while ($r = $volunteers->fetch_assoc()): ?>
            <tr>
                <td class="text-muted"><?= $i++ ?></td>
                <td><strong><?= htmlspecialchars($r['first_name'] . ' ' . $r['last_name']) ?></strong></td>
                <td><?= htmlspecialchars($r['email']) ?></td>
                <td><?= htmlspecialchars($r['phone']) ?></td>
                <td><?= date('M d, Y', strtotime($r['date_registered'])) ?></td>
                <td><?= $r['total_assignments'] ?></td>
                <td><span class="badge badge-confirmed"><?= $r['confirmed'] ?></span></td>
                <td>
                    <div class="flex gap-2">
                        <button class="btn btn-outline btn-sm btn-icon"
                            onclick='openEdit(<?= json_encode($r) ?>)'
                            title="Edit"><i class="fas fa-pen"></i></button>
                        <a href="../actions/volunteer_action.php?action=delete&id=<?= $r['volunteer_id'] ?>"
                           class="btn btn-danger btn-sm btn-icon"
                           onclick="return confirm('Delete this volunteer?')"
                           title="Delete"><i class="fas fa-trash"></i></a>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php if ($total === 0): ?>
            <tr><td colspan="8" style="text-align:center;padding:32px;color:var(--gray-400);">
                <i class="fas fa-users" style="font-size:28px;margin-bottom:8px;display:block;"></i>
                No volunteers found.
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
            <span class="modal-title"><i class="fas fa-user-plus" style="color:var(--red);margin-right:8px;"></i>Add Volunteer</span>
            <button class="modal-close" onclick="closeModal('addModal')"><i class="fas fa-xmark"></i></button>
        </div>
        <form method="POST" action="../actions/volunteer_action.php">
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">First Name *</label>
                        <input type="text" name="first_name" class="form-control" required placeholder="Maria">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Last Name *</label>
                        <input type="text" name="last_name" class="form-control" required placeholder="Santos">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="form-control" required placeholder="maria@email.com">
                </div>
                <div class="form-group">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-control" placeholder="09XXXXXXXXX">
                </div>
                <div class="form-group">
                    <label class="form-label">Date Registered</label>
                    <input type="date" name="date_registered" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Add Volunteer</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="editModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title"><i class="fas fa-pen" style="color:var(--red);margin-right:8px;"></i>Edit Volunteer</span>
            <button class="modal-close" onclick="closeModal('editModal')"><i class="fas fa-xmark"></i></button>
        </div>
        <form method="POST" action="../actions/volunteer_action.php">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="volunteer_id" id="edit_id">
            <div class="modal-body">
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">First Name *</label>
                        <input type="text" name="first_name" id="edit_first" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Last Name *</label>
                        <input type="text" name="last_name" id="edit_last" class="form-control" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" id="edit_email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" id="edit_phone" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Date Registered</label>
                    <input type="date" name="date_registered" id="edit_date" class="form-control">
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
    document.getElementById('edit_id').value    = data.volunteer_id;
    document.getElementById('edit_first').value = data.first_name;
    document.getElementById('edit_last').value  = data.last_name;
    document.getElementById('edit_email').value = data.email;
    document.getElementById('edit_phone').value = data.phone;
    document.getElementById('edit_date').value  = data.date_registered;
    openModal('editModal');
}

// Close modal on outside click


document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', e => {
        if (e.target === overlay) overlay.classList.remove('open');
    });
});
</script>

<?php include '../includes/footer.php'; ?>