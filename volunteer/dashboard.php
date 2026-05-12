<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireVolunteer();

$pageTitle = 'My Dashboard';
$user = getCurrentUser();
$conn = getConnection();

// Get volunteer record
$vol = $conn->query("SELECT * FROM volunteers WHERE email = '" . $conn->real_escape_string($user['name'] == 'Guest' ? '' : $_SESSION['user_id']) . "' LIMIT 1")->fetch_assoc();

// If email not found, try by user table
if (!$vol) {
    $user_result = $conn->query("SELECT email FROM users WHERE id = " . $user['id'])->fetch_assoc();
    if ($user_result) {
        $vol = $conn->query("SELECT * FROM volunteers WHERE email = '" . $conn->real_escape_string($user_result['email']) . "' LIMIT 1")->fetch_assoc();
    }
}

$vol_id = $vol['volunteer_id'] ?? 0;

// Stats
$total   = $conn->query("SELECT COUNT(*) AS c FROM assignments WHERE volunteer_id = $vol_id")->fetch_assoc()['c'];
$confirmed = $conn->query("SELECT COUNT(*) AS c FROM assignments WHERE volunteer_id = $vol_id AND status='Confirmed'")->fetch_assoc()['c'];
$pending   = $conn->query("SELECT COUNT(*) AS c FROM assignments WHERE volunteer_id = $vol_id AND status='Pending'")->fetch_assoc()['c'];
$events_attended = $conn->query("
    SELECT COUNT(DISTINCT sh.event_id) AS c
    FROM assignments a
    JOIN shifts sh ON a.shift_id = sh.shift_id
    WHERE a.volunteer_id = $vol_id AND a.status = 'Confirmed'
")->fetch_assoc()['c'];

// Upcoming confirmed assignments
$upcoming = $conn->query("
    SELECT e.event_name, e.event_date, e.location,
           sh.start_time, sh.end_time,
           r.role_name, a.status
    FROM assignments a
    JOIN shifts sh ON a.shift_id   = sh.shift_id
    JOIN events e  ON sh.event_id  = e.event_id
    JOIN roles r   ON a.role_id    = r.role_id
    WHERE a.volunteer_id = $vol_id
      AND e.event_date >= CURDATE()
      AND a.status IN ('Confirmed', 'Pending')
    ORDER BY e.event_date ASC
    LIMIT 5
");

// Recent activity
$recent = $conn->query("
    SELECT e.event_name, e.event_date, r.role_name, a.status, a.assigned_at
    FROM assignments a
    JOIN shifts sh ON a.shift_id  = sh.shift_id
    JOIN events e  ON sh.event_id = e.event_id
    JOIN roles r   ON a.role_id   = r.role_id
    WHERE a.volunteer_id = $vol_id
    ORDER BY a.assigned_at DESC
    LIMIT 6
");

$conn->close();
include '../includes/volunteer_sidebar.php';
?>

<!-- Welcome banner -->
<div style="background:linear-gradient(135deg, var(--red) 0%, var(--red-dark) 100%);
            border-radius:16px;padding:28px 32px;margin-bottom:24px;
            display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;">
    <div>
        <p style="color:rgba(255,255,255,0.75);font-size:13px;margin-bottom:4px;">Welcome back,</p>
        <h2 style="color:white;font-family:'Playfair Display',serif;font-size:1.6rem;">
            <?= htmlspecialchars($vol['first_name'] . ' ' . $vol['last_name']) ?>
        </h2>
        <p style="color:rgba(255,255,255,0.7);font-size:13px;margin-top:6px;">
            <i class="fas fa-calendar-check"></i>
            Volunteer since <?= date('F Y', strtotime($vol['date_registered'])) ?>
        </p>
    </div>
    <a href="events.php" class="btn" style="background:white;color:var(--red);font-weight:600;">
        <i class="fas fa-search"></i> Browse Events
    </a>
</div>

<!-- Stat cards -->
<div class="stat-grid" style="margin-bottom:24px;">
    <div class="stat-card">
        <div class="stat-top"><div class="stat-icon si-red"><i class="fas fa-clipboard-list"></i></div></div>
        <div class="stat-num"><?= $total ?></div>
        <div class="stat-lbl">Total Applications</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><div class="stat-icon si-green"><i class="fas fa-circle-check"></i></div></div>
        <div class="stat-num"><?= $confirmed ?></div>
        <div class="stat-lbl">Confirmed</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><div class="stat-icon si-amber"><i class="fas fa-hourglass-half"></i></div></div>
        <div class="stat-num"><?= $pending ?></div>
        <div class="stat-lbl">Pending</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><div class="stat-icon si-red"><i class="fas fa-calendar-days"></i></div></div>
        <div class="stat-num"><?= $events_attended ?></div>
        <div class="stat-lbl">Events Attended</div>
    </div>
</div>

<!-- Two col -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;">

    <!-- Upcoming -->
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-calendar-days" style="color:var(--red);margin-right:7px;"></i>Upcoming Schedule</span>
            <a href="my_schedule.php" class="btn btn-outline btn-sm">View All</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Event</th><th>Date</th><th>Shift</th><th>Role</th><th>Status</th></tr>
                </thead>
                <tbody>
                <?php while ($r = $upcoming->fetch_assoc()): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($r['event_name']) ?></strong><br>
                        <span class="text-muted"><?= htmlspecialchars($r['location']) ?></span></td>
                    <td><?= date('M d, Y', strtotime($r['event_date'])) ?></td>
                    <td class="text-muted"><?= date('h:i A', strtotime($r['start_time'])) ?></td>
                    <td><?= htmlspecialchars($r['role_name']) ?></td>
                    <td><span class="badge badge-<?= strtolower($r['status']) ?>"><?= $r['status'] ?></span></td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recent activity -->
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-clock" style="color:var(--red);margin-right:7px;"></i>Recent Activity</span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Event</th><th>Date</th><th>Role</th><th>Status</th></tr>
                </thead>
                <tbody>
                <?php while ($r = $recent->fetch_assoc()): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($r['event_name']) ?></strong></td>
                    <td class="text-muted"><?= date('M d, Y', strtotime($r['event_date'])) ?></td>
                    <td><?= htmlspecialchars($r['role_name']) ?></td>
                    <td><span class="badge badge-<?= strtolower($r['status']) ?>"><?= $r['status'] ?></span></td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php include '../includes/footer.php'; ?>