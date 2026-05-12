<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

$pageTitle = 'Dashboard';
$conn = getConnection();

// ========================================
// SQL FEATURE: AGGREGATION FUNCTION (COUNT)
// ========================================
$pending_applications = $conn->query("SELECT COUNT(*) AS c FROM assignments WHERE status='Pending'")->fetch_assoc()['c'];

// Stats
$stats = [
    'volunteers'     => $conn->query("SELECT COUNT(*) AS c FROM volunteers")->fetch_assoc()['c'],
    'events'         => $conn->query("SELECT COUNT(*) AS c FROM events")->fetch_assoc()['c'],
    'active'         => $conn->query("SELECT COUNT(*) AS c FROM events WHERE status='Active'")->fetch_assoc()['c'],
    'assignments'    => $conn->query("SELECT COUNT(*) AS c FROM assignments")->fetch_assoc()['c'],
    'confirmed'      => $conn->query("SELECT COUNT(*) AS c FROM assignments WHERE status='Confirmed'")->fetch_assoc()['c'],
    'pending_assign' => $conn->query("SELECT COUNT(*) AS c FROM assignments WHERE status='Pending'")->fetch_assoc()['c'],
];

// Chart 1: Assignments by status (donut)
$donut_data = [
    'Confirmed' => $conn->query("SELECT COUNT(*) AS c FROM assignments WHERE status='Confirmed'")->fetch_assoc()['c'],
    'Pending'   => $conn->query("SELECT COUNT(*) AS c FROM assignments WHERE status='Pending'")->fetch_assoc()['c'],
    'Cancelled' => $conn->query("SELECT COUNT(*) AS c FROM assignments WHERE status='Cancelled'")->fetch_assoc()['c'],
];

// ========================================
// SQL FEATURE: AGGREGATION + JOIN + GROUP BY
// Tables: events, shifts, assignments
// ========================================
// Chart 2: Volunteers per Event (bar) — top 6 events
$bar_result = $conn->query("
    SELECT e.event_name,
           COUNT(DISTINCT CASE WHEN a.status='Confirmed' THEN a.volunteer_id END) AS vol_count
    FROM events e
    LEFT JOIN shifts s ON e.event_id = s.event_id
    LEFT JOIN assignments a ON s.shift_id = a.shift_id
    GROUP BY e.event_id, e.event_name
    ORDER BY vol_count DESC
    LIMIT 6
");
$bar_labels = [];
$bar_values = [];
while ($r = $bar_result->fetch_assoc()) {
    $bar_labels[] = strlen($r['event_name']) > 18 ? substr($r['event_name'], 0, 18) . '…' : $r['event_name'];
    $bar_values[] = (int)$r['vol_count'];
}

// ========================================
// SQL FEATURE: AGGREGATION + DATE FUNCTIONS
// Function: COUNT() with GROUP BY and DATE_FORMAT
// ========================================
// Chart 3: Monthly Registrations (line) — last 6 months
$line_result = $conn->query("
    SELECT DATE_FORMAT(date_registered, '%b %Y') AS month_label,
           DATE_FORMAT(date_registered, '%Y-%m') AS month_key,
           COUNT(*) AS total
    FROM volunteers
    WHERE date_registered >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY month_key, month_label
    ORDER BY month_key ASC
");
$line_labels = [];
$line_values = [];
while ($r = $line_result->fetch_assoc()) {
    $line_labels[] = $r['month_label'];
    $line_values[] = (int)$r['total'];
}

// ========================================
// SQL FEATURE: AGGREGATION + MULTIPLE JOINS
// Tables: events, shifts, assignments
// Functions: COUNT(DISTINCT), CASE WHEN
// ========================================
// Upcoming events
$upcoming = $conn->query("
    SELECT e.event_name, e.event_date, e.location, e.status,
           COUNT(DISTINCT s.shift_id) AS total_shifts,
           COUNT(DISTINCT CASE WHEN a.status='Confirmed' THEN a.assignment_id END) AS confirmed_vols
    FROM events e
    LEFT JOIN shifts s ON e.event_id = s.event_id
    LEFT JOIN assignments a ON s.shift_id = a.shift_id
    WHERE e.event_date >= CURDATE()
    GROUP BY e.event_id
    ORDER BY e.event_date ASC
    LIMIT 5
");

// ========================================
// SQL FEATURE: MULTIPLE JOINS (4 tables)
// Tables: assignments, volunteers, shifts, events, roles
// ========================================
// Recent assignments
$recent = $conn->query("
    SELECT CONCAT(v.first_name,' ',v.last_name) AS volunteer,
           e.event_name, r.role_name, a.status
    FROM assignments a
    JOIN volunteers v ON a.volunteer_id = v.volunteer_id
    JOIN shifts sh    ON a.shift_id     = sh.shift_id
    JOIN events e     ON sh.event_id    = e.event_id
    JOIN roles r      ON a.role_id      = r.role_id
    ORDER BY a.assigned_at DESC
    LIMIT 6
");

// Recent registrations
$registrations = $conn->query("
    SELECT u.id, u.name, u.email, u.created_at, v.phone
    FROM users u
    LEFT JOIN volunteers v ON u.email = v.email
    WHERE u.role = 'volunteer'
    ORDER BY u.created_at DESC
    LIMIT 5
");
$reg_count = $registrations->num_rows;

$conn->close();
include '../includes/sidebar.php';
?>

<style>
.modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.45); z-index:999; align-items:center; justify-content:center; }
.modal-overlay.open { display:flex; }
.chart-card { background:white; border:1px solid var(--gray-200); border-radius:14px; box-shadow:var(--shadow-sm); padding:20px; }
.chart-card-title { font-size:13px; font-weight:500; color:var(--gray-800); margin-bottom:16px; display:flex; align-items:center; gap:7px; }
.chart-card-title i { color:var(--red); }
</style>

<!-- Welcome banner -->
<div style="background:linear-gradient(135deg, var(--red) 0%, var(--red-dark) 100%);
            border-radius:16px;padding:28px 32px;margin-bottom:24px;
            display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;">
    <div>
        <p style="color:rgba(255,255,255,0.75);font-size:13px;margin-bottom:4px;">Welcome back,</p>
        <h2 style="color:white;font-family:'Playfair Display',serif;font-size:1.6rem;margin:0;">
            <?= htmlspecialchars($user['name']) ?>
        </h2>
        <p style="color:rgba(255,255,255,0.7);font-size:13px;margin-top:6px;margin-bottom:0;">
            <i class="fas fa-shield"></i> Administrator
        </p>
    </div>
</div>

<!-- Stat Cards -->
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:24px;">
    <div class="stat-card">
        <div class="stat-top"><div class="stat-icon si-red"><i class="fas fa-users"></i></div></div>
        <div class="stat-num"><?= $stats['volunteers'] ?></div>
        <div class="stat-lbl">Total Volunteers</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><div class="stat-icon si-red"><i class="fas fa-calendar-days"></i></div></div>
        <div class="stat-num"><?= $stats['events'] ?></div>
        <div class="stat-lbl">Total Events</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><div class="stat-icon si-green"><i class="fas fa-circle-dot"></i></div></div>
        <div class="stat-num"><?= $stats['active'] ?></div>
        <div class="stat-lbl">Active Events</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><div class="stat-icon si-gray"><i class="fas fa-clipboard-list"></i></div></div>
        <div class="stat-num"><?= $stats['assignments'] ?></div>
        <div class="stat-lbl">Assignments</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><div class="stat-icon si-green"><i class="fas fa-circle-check"></i></div></div>
        <div class="stat-num"><?= $stats['confirmed'] ?></div>
        <div class="stat-lbl">Confirmed</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><div class="stat-icon si-amber"><i class="fas fa-hourglass-half"></i></div></div>
        <div class="stat-num"><?= $stats['pending_assign'] ?></div>
        <div class="stat-lbl">Pending</div>
    </div>
</div>

<!-- Charts Row -->
<div style="display:grid;grid-template-columns:1fr 1.6fr 1.6fr;gap:18px;margin-bottom:24px;">

    <!-- Donut: Assignments by Status -->
    <div class="chart-card">
        <div class="chart-card-title"><i class="fas fa-chart-pie"></i> Assignments by Status</div>
        <div style="position:relative;height:220px;display:flex;align-items:center;justify-content:center;">
            <canvas id="donutChart"></canvas>
        </div>
        <div style="display:flex;flex-direction:column;gap:6px;margin-top:14px;">
            <div style="display:flex;align-items:center;justify-content:space-between;font-size:12px;">
                <span style="display:flex;align-items:center;gap:6px;">
                    <span style="width:10px;height:10px;border-radius:50%;background:#10B981;display:inline-block;"></span> Confirmed
                </span>
                <strong><?= $donut_data['Confirmed'] ?></strong>
            </div>
            <div style="display:flex;align-items:center;justify-content:space-between;font-size:12px;">
                <span style="display:flex;align-items:center;gap:6px;">
                    <span style="width:10px;height:10px;border-radius:50%;background:#F59E0B;display:inline-block;"></span> Pending
                </span>
                <strong><?= $donut_data['Pending'] ?></strong>
            </div>
            <div style="display:flex;align-items:center;justify-content:space-between;font-size:12px;">
                <span style="display:flex;align-items:center;gap:6px;">
                    <span style="width:10px;height:10px;border-radius:50%;background:#C8102E;display:inline-block;"></span> Cancelled
                </span>
                <strong><?= $donut_data['Cancelled'] ?></strong>
            </div>
        </div>
    </div>

    <!-- Bar: Volunteers per Event -->
    <div class="chart-card">
        <div class="chart-card-title"><i class="fas fa-chart-bar"></i> Volunteers per Event</div>
        <div style="position:relative;height:260px;">
            <canvas id="barChart"></canvas>
        </div>
    </div>

    <!-- Line: Monthly Registrations -->
    <div class="chart-card">
        <div class="chart-card-title"><i class="fas fa-chart-line"></i> Monthly Registrations</div>
        <div style="position:relative;height:260px;">
            <canvas id="lineChart"></canvas>
        </div>
    </div>

</div>

<!-- Recent Registrations -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-header">
        <span class="card-title">
            <i class="fas fa-user-clock" style="color:var(--red);margin-right:7px;"></i>
            Recent Volunteer Registrations
            <?php if ($reg_count > 0): ?>
            <span style="background:var(--red);color:white;font-size:11px;padding:2px 8px;border-radius:10px;margin-left:8px;"><?= $reg_count ?></span>
            <?php endif; ?>
        </span>
        <a href="volunteers.php" class="btn btn-outline btn-sm">View All</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Name</th><th>Email</th><th>Phone</th><th>Registered At</th><th>Action</th></tr>
            </thead>
            <tbody>
            <?php while ($r = $registrations->fetch_assoc()): ?>
            <tr>
                <td><strong><?= htmlspecialchars($r['name']) ?></strong></td>
                <td><?= htmlspecialchars($r['email']) ?></td>
                <td><?= htmlspecialchars($r['phone'] ?? '—') ?></td>
                <td><?= date('M d, Y g:i A', strtotime($r['created_at'])) ?></td>
                <td>
                    <a href="volunteers.php" class="btn btn-outline btn-sm"><i class="fas fa-eye"></i> View</a>
                    <a href="../actions/volunteer_action.php?action=delete&id=<?= $r['id'] ?>"
                       class="btn btn-danger btn-sm"
                       onclick="return confirm('Remove this volunteer account?')">
                        <i class="fas fa-trash"></i> Remove
                    </a>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php if ($reg_count === 0): ?>
            <tr><td colspan="5" style="text-align:center;padding:24px;color:var(--gray-400);">No registrations yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Two column: Upcoming + Recent Assignments -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;">

    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-calendar-days" style="color:var(--red);margin-right:7px;"></i>Upcoming Events</span>
            <a href="events.php" class="btn btn-outline btn-sm">View All</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Event</th><th>Date</th><th>Shifts</th><th>Confirmed</th><th>Status</th></tr></thead>
                <tbody>
                <?php while ($r = $upcoming->fetch_assoc()): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($r['event_name']) ?></strong><br>
                        <span class="text-muted"><?= htmlspecialchars($r['location']) ?></span></td>
                    <td><?= date('M d, Y', strtotime($r['event_date'])) ?></td>
                    <td><?= $r['total_shifts'] ?></td>
                    <td><?= $r['confirmed_vols'] ?></td>
                    <td><span class="badge badge-<?= strtolower($r['status']) ?>"><?= $r['status'] ?></span></td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-clock" style="color:var(--red);margin-right:7px;"></i>Recent Assignments</span>
            <a href="assignments.php" class="btn btn-outline btn-sm">View All</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Volunteer</th><th>Event</th><th>Role</th><th>Status</th></tr></thead>
                <tbody>
                <?php while ($r = $recent->fetch_assoc()): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($r['volunteer']) ?></strong></td>
                    <td class="text-muted"><?= htmlspecialchars($r['event_name']) ?></td>
                    <td><?= htmlspecialchars($r['role_name']) ?></td>
                    <td><span class="badge badge-<?= strtolower($r['status']) ?>"><?= $r['status'] ?></span></td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Chart.js -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
const red    = '#C8102E';
const redLight = 'rgba(200,16,46,0.15)';

// ── DONUT CHART ──────────────────────────────
new Chart(document.getElementById('donutChart'), {
    type: 'doughnut',
    data: {
        labels: ['Confirmed', 'Pending', 'Cancelled'],
        datasets: [{
            data: [<?= $donut_data['Confirmed'] ?>, <?= $donut_data['Pending'] ?>, <?= $donut_data['Cancelled'] ?>],
            backgroundColor: ['#10B981', '#F59E0B', '#C8102E'],
            borderWidth: 2,
            borderColor: '#fff',
            hoverOffset: 6
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '68%',
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: ctx => ` ${ctx.label}: ${ctx.raw}`
                }
            }
        }
    }
});

// ── BAR CHART ────────────────────────────────
new Chart(document.getElementById('barChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($bar_labels) ?>,
        datasets: [{
            label: 'Confirmed Volunteers',
            data: <?= json_encode($bar_values) ?>,
            backgroundColor: 'rgba(200,16,46,0.8)',
            borderRadius: 6,
            borderSkipped: false,
            hoverBackgroundColor: '#9B0B22',
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: { callbacks: { label: ctx => ` ${ctx.raw} volunteers` } }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: { stepSize: 1, font: { size: 11 } },
                grid: { color: '#f0f0f0' }
            },
            x: {
                ticks: { font: { size: 10 } },
                grid: { display: false }
            }
        }
    }
});

// ── LINE CHART ───────────────────────────────
new Chart(document.getElementById('lineChart'), {
    type: 'line',
    data: {
        labels: <?= json_encode($line_labels) ?>,
        datasets: [{
            label: 'New Volunteers',
            data: <?= json_encode($line_values) ?>,
            borderColor: red,
            backgroundColor: redLight,
            borderWidth: 2.5,
            pointBackgroundColor: red,
            pointRadius: 5,
            pointHoverRadius: 7,
            fill: true,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: { callbacks: { label: ctx => ` ${ctx.raw} registrations` } }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: { stepSize: 1, font: { size: 11 } },
                grid: { color: '#f0f0f0' }
            },
            x: {
                ticks: { font: { size: 11 } },
                grid: { display: false }
            }
        }
    }
});
</script>

<?php include '../includes/footer.php'; ?>