<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireVolunteer();

$pageTitle = 'Browse Events';
$user = getCurrentUser();
$conn = getConnection();

// Get volunteer record
$user_result = $conn->query("SELECT email FROM users WHERE id = " . $user['id'])->fetch_assoc();
$vol = $conn->query("SELECT * FROM volunteers WHERE email = '" . $conn->real_escape_string($user_result['email']) . "' LIMIT 1")->fetch_assoc();
$vol_id = $vol['volunteer_id'] ?? 0;

$msg    = $_GET['msg'] ?? '';
$search = trim($_GET['search'] ?? '');

$where  = "WHERE e.status = 'Active' AND e.event_date >= CURDATE()";
$params = [];
$types  = '';

if ($search !== '') {
    $where   .= " AND (e.event_name LIKE ? OR e.location LIKE ?)";
    $s        = "%$search%";
    $params   = [$s, $s];
    $types    = 'ss';
}

$sql = "
    SELECT
        e.event_id, e.event_name, e.event_date, e.location, e.status,
        COUNT(DISTINCT s.shift_id) AS total_shifts,
        SUM(s.slots_available) AS total_slots,
        COUNT(DISTINCT CASE WHEN a.status='Confirmed' THEN a.assignment_id END) AS filled_slots
    FROM events e
    LEFT JOIN shifts s      ON e.event_id = s.event_id
    LEFT JOIN assignments a ON s.shift_id  = a.shift_id
    $where
    GROUP BY e.event_id
    ORDER BY e.event_date ASC
";

$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$events = $stmt->get_result();

// Get roles for the apply modal
$roles_list = $conn->query("SELECT role_id, role_name FROM roles ORDER BY role_name");

$conn->close();
include '../includes/volunteer_sidebar.php';
?>

<?php if ($msg === 'applied'):    echo '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Application submitted! Waiting for admin approval.</div>'; endif; ?>
<?php if ($msg === 'cancelled'):  echo '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Application cancelled.</div>'; endif; ?>
<?php if ($msg === 'duplicate'):  echo '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> You already applied to a shift in this event.</div>'; endif; ?>
<?php if ($msg === 'full'):       echo '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> Sorry, that shift is already full.</div>'; endif; ?>

<!-- Search -->
<div class="flex items-center justify-between mb-4" style="flex-wrap:wrap;gap:10px;">
    <form class="search-bar" method="GET">
        <div class="search-input-wrap">
            <i class="fas fa-search"></i>
            <input type="text" name="search" class="search-input"
                   placeholder="Search event or location…"
                   value="<?= htmlspecialchars($search) ?>">
        </div>
        <button type="submit" class="btn btn-outline"><i class="fas fa-filter"></i> Search</button>
        <?php if ($search): ?>
        <a href="events.php" class="btn btn-outline"><i class="fas fa-xmark"></i> Clear</a>
        <?php endif; ?>
    </form>
</div>

<!-- Event cards -->
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:18px;">

<?php while ($e = $events->fetch_assoc()):
    $open = ($e['total_slots'] ?? 0) - ($e['filled_slots'] ?? 0);
    $full = $open <= 0;
?>
<div class="card" style="display:flex;flex-direction:column;">

    <!-- Top color bar -->
    <div style="height:5px;background:<?= $full ? '#E5E5E5' : 'var(--red)' ?>;border-radius:14px 14px 0 0;"></div>

    <div style="padding:20px;flex:1;display:flex;flex-direction:column;gap:12px;">

        <!-- Event name + status -->
        <div class="flex items-center justify-between">
            <span class="badge badge-<?= $full ? 'completed' : 'active' ?>">
                <?= $full ? 'Full' : 'Open' ?>
            </span>
            <span class="text-muted"><?= date('M d, Y', strtotime($e['event_date'])) ?></span>
        </div>

        <div>
            <h3 style="font-size:15px;font-weight:600;color:var(--gray-800);margin-bottom:4px;">
                <?= htmlspecialchars($e['event_name']) ?>
            </h3>
            <p class="text-muted"><i class="fas fa-location-dot"></i> <?= htmlspecialchars($e['location']) ?></p>
        </div>

        <!-- Stats row -->
        <div style="display:flex;gap:16px;font-size:12px;color:var(--gray-500);">
            <span><i class="fas fa-clock"></i> <?= $e['total_shifts'] ?> shift<?= $e['total_shifts'] != 1 ? 's' : '' ?></span>
            <span><i class="fas fa-users"></i> <?= $e['filled_slots'] ?>/<?= $e['total_slots'] ?? 0 ?> filled</span>
            <span><i class="fas fa-door-open"></i> <?= max(0, $open) ?> open</span>
        </div>

        <!-- Apply button -->
        <div style="margin-top:auto;padding-top:12px;border-top:1px solid var(--gray-200);">
            <?php if ($full): ?>
                <button class="btn btn-outline" style="width:100%;justify-content:center;" disabled>
                    <i class="fas fa-lock"></i> No Slots Available
                </button>
            <?php else: ?>
                <button class="btn btn-primary" style="width:100%;justify-content:center;"
                    onclick="openApply(<?= $e['event_id'] ?>, '<?= htmlspecialchars(addslashes($e['event_name'])) ?>', '<?= date('M d, Y', strtotime($e['event_date'])) ?>')">
                    <i class="fas fa-hand-raised"></i> Apply to This Event
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endwhile; ?>

</div>

<!-- APPLY MODAL -->
<div class="modal-overlay" id="applyModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.4);z-index:999;align-items:center;justify-content:center;">
    <div style="background:white;border-radius:16px;width:460px;max-width:95vw;box-shadow:0 8px 32px rgba(0,0,0,0.12);">
        <div style="padding:20px 24px 16px;border-bottom:1px solid var(--gray-200);display:flex;align-items:center;justify-content:space-between;">
            <span style="font-size:15px;font-weight:500;">
                <i class="fas fa-hand-raised" style="color:var(--red);margin-right:8px;"></i>
                Apply to Event
            </span>
            <button onclick="closeApply()" style="background:none;border:none;cursor:pointer;font-size:18px;color:var(--gray-400);">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <form method="POST" action="../actions/volunteer_apply_action.php">
            <input type="hidden" name="action" value="apply">
            <input type="hidden" name="volunteer_id" value="<?= $vol_id ?>">
            <input type="hidden" name="event_id" id="apply_event_id">
            <div style="padding:20px 24px;">
                <div style="background:var(--red-light);border-radius:10px;padding:14px 16px;margin-bottom:18px;">
                    <p style="font-size:13px;font-weight:600;color:var(--red);" id="apply_event_name"></p>
                    <p style="font-size:12px;color:var(--gray-500);margin-top:2px;" id="apply_event_date"></p>
                </div>
                <div class="form-group">
                    <label class="form-label">Select Shift *</label>
                    <select name="shift_id" id="apply_shift" class="form-control" required>
                        <option value="">— Loading shifts… —</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Select Role *</label>
                    <select name="role_id" class="form-control" required>
                        <option value="">— Select Role —</option>
                        <?php
                        // Re-fetch roles since result was consumed
                        $conn2 = getConnection();
                        $rl    = $conn2->query("SELECT role_id, role_name FROM roles ORDER BY role_name");
                        while ($r = $rl->fetch_assoc()):
                        ?>
                        <option value="<?= $r['role_id'] ?>"><?= htmlspecialchars($r['role_name']) ?></option>
                        <?php endwhile; $conn2->close(); ?>
                    </select>
                </div>
                <p style="font-size:12px;color:var(--gray-500);">
                    <i class="fas fa-info-circle"></i>
                    Your application will be reviewed by the admin before confirmation.
                </p>
            </div>
            <div style="padding:14px 24px 20px;display:flex;gap:10px;justify-content:flex-end;">
                <button type="button" class="btn btn-outline" onclick="closeApply()">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Submit Application</button>
            </div>
        </form>
    </div>
</div>

<script>
function openApply(eventId, eventName, eventDate) {
    document.getElementById('apply_event_id').value  = eventId;
    document.getElementById('apply_event_name').textContent = eventName;
    document.getElementById('apply_event_date').textContent = eventDate;

    // Load shifts for this event via fetch
    const shiftSelect = document.getElementById('apply_shift');
    shiftSelect.innerHTML = '<option>Loading…</option>';

    fetch(`../actions/get_shifts.php?event_id=${eventId}`)
        .then(r => r.json())
        .then(shifts => {
            shiftSelect.innerHTML = '<option value="">— Select Shift —</option>';
            shifts.forEach(s => {
                shiftSelect.innerHTML += `<option value="${s.shift_id}">${s.label} (${s.open} slots open)</option>`;
            });
        });

    document.getElementById('applyModal').style.display = 'flex';
}

function closeApply() {
    document.getElementById('applyModal').style.display = 'none';
}

document.getElementById('applyModal').addEventListener('click', e => {
    if (e.target === document.getElementById('applyModal')) closeApply();
});
</script>

<?php include '../includes/footer.php'; ?>