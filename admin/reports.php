<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

$pageTitle = 'Reports';
$conn = getConnection();

$pending_applications = $conn->query("SELECT COUNT(*) AS c FROM assignments WHERE status='Pending'")->fetch_assoc()['c'];

// ========================================
// REPORT 1: Overall Summary
// SQL FEATURE: AGGREGATION (COUNT, ROUND) + MULTIPLE JOINS (4 tables)
// Functions: COUNT(DISTINCT), CASE WHEN, NULLIF
// ========================================
$summary = $conn->query("
    SELECT
        COUNT(DISTINCT v.volunteer_id)                                          AS total_volunteers,
        COUNT(DISTINCT e.event_id)                                              AS total_events,
        COUNT(DISTINCT s.shift_id)                                              AS total_shifts,
        COUNT(DISTINCT a.assignment_id)                                         AS total_assignments,
        COUNT(DISTINCT CASE WHEN a.status='Confirmed' THEN a.assignment_id END) AS confirmed,
        COUNT(DISTINCT CASE WHEN a.status='Pending'   THEN a.assignment_id END) AS pending,
        COUNT(DISTINCT CASE WHEN a.status='Cancelled' THEN a.assignment_id END) AS cancelled,
        ROUND(COUNT(a.assignment_id) / NULLIF(COUNT(DISTINCT v.volunteer_id),0), 2) AS avg_assignments
    FROM volunteers v
    LEFT JOIN assignments a ON v.volunteer_id = a.volunteer_id
    LEFT JOIN shifts s      ON a.shift_id     = s.shift_id
    LEFT JOIN events e      ON s.event_id     = e.event_id
")->fetch_assoc();

// ========================================
// REPORT 2: Volunteer Activity
// SQL FEATURE: CTE (Common Table Expression) WITH clause + AGGREGATION + MULTIPLE JOINS
// CTE Name: volunteer_summary
// ========================================
$conn->query("SET SESSION group_concat_max_len = 10000");
$vol_activity = $conn->query("
    WITH volunteer_summary AS (
        SELECT
            a.volunteer_id,
            COUNT(a.assignment_id)                                              AS total_assignments,
            COUNT(CASE WHEN a.status='Confirmed' THEN 1 END)                   AS confirmed,
            COUNT(CASE WHEN a.status='Pending'   THEN 1 END)                   AS pending,
            COUNT(CASE WHEN a.status='Cancelled' THEN 1 END)                   AS cancelled,
            COUNT(DISTINCT sh.event_id)                                         AS events_attended,
            MAX(a.assigned_at)                                                  AS last_assigned
        FROM assignments a
        JOIN shifts sh ON a.shift_id = sh.shift_id
        GROUP BY a.volunteer_id
    )
    SELECT
        CONCAT(v.first_name,' ',v.last_name)  AS volunteer_name,
        v.email,
        vs.total_assignments,
        vs.confirmed,
        vs.pending,
        vs.cancelled,
        vs.events_attended,
        vs.last_assigned,
        CASE
            WHEN vs.confirmed >= 3 THEN 'High'
            WHEN vs.confirmed >= 1 THEN 'Moderate'
            ELSE 'Low'
        END AS activity_level
    FROM volunteer_summary vs
    JOIN volunteers v ON vs.volunteer_id = v.volunteer_id
    ORDER BY vs.confirmed DESC, vs.total_assignments DESC
");

// ========================================
// REPORT 3: Event Summary
// SQL FEATURE: AGGREGATION (COUNT, SUM) + MULTIPLE JOINS (3 tables) + GROUP BY
// Functions: COUNT(DISTINCT), SUM(), CASE WHEN
// ========================================
$event_summary = $conn->query("
    SELECT
        e.event_name,
        e.event_date,
        e.location,
        e.status,
        COUNT(DISTINCT s.shift_id)                                              AS total_shifts,
        SUM(s.slots_available)                                                  AS total_slots,
        COUNT(DISTINCT CASE WHEN a.status='Confirmed' THEN a.assignment_id END) AS confirmed,
        COUNT(DISTINCT CASE WHEN a.status='Pending'   THEN a.assignment_id END) AS pending,
        SUM(s.slots_available) - COUNT(DISTINCT CASE WHEN a.status='Confirmed' THEN a.assignment_id END) AS open_slots
    FROM events e
    LEFT JOIN shifts s      ON e.event_id  = s.event_id
    LEFT JOIN assignments a ON s.shift_id  = a.shift_id
    GROUP BY e.event_id, e.event_name, e.event_date, e.location, e.status
    ORDER BY e.event_date DESC
");

// ========================================
// REPORT 4: Role Popularity
// SQL FEATURE: AGGREGATION (COUNT, AVG) + MULTIPLE JOINS (3 tables) + GROUP BY
// Functions: COUNT(DISTINCT), AVG(), ROUND(), TIMESTAMPDIFF
// ========================================
$role_report = $conn->query("
    SELECT
        r.role_name,
        COUNT(a.assignment_id)                                                  AS times_assigned,
        COUNT(DISTINCT a.volunteer_id)                                          AS unique_volunteers,
        COUNT(DISTINCT sh.event_id)                                             AS events_covered,
        ROUND(AVG(TIMESTAMPDIFF(MINUTE, sh.start_time, sh.end_time) / 60), 1)  AS avg_shift_hours
    FROM roles r
    LEFT JOIN assignments a ON r.role_id   = a.role_id
    LEFT JOIN shifts sh     ON a.shift_id  = sh.shift_id
    GROUP BY r.role_id, r.role_name
    ORDER BY times_assigned DESC
");

// ========================================
// REPORT 5: Volunteers with Multiple Events
// SQL FEATURE: SUBQUERY in FROM clause + AGGREGATION + MULTIPLE JOINS
// Functions: COUNT(DISTINCT), GROUP_CONCAT, HAVING
// ========================================
$multi_event = $conn->query("
    SELECT
        CONCAT(v.first_name,' ',v.last_name) AS volunteer_name,
        v.email,
        sub.event_count,
        sub.role_list
    FROM volunteers v
    JOIN (
        SELECT
            a.volunteer_id,
            COUNT(DISTINCT sh.event_id)          AS event_count,
            GROUP_CONCAT(DISTINCT r.role_name ORDER BY r.role_name SEPARATOR ', ') AS role_list
        FROM assignments a
        JOIN shifts sh ON a.shift_id  = sh.shift_id
        JOIN roles r   ON a.role_id   = r.role_id
        WHERE a.status = 'Confirmed'
        GROUP BY a.volunteer_id
        HAVING COUNT(DISTINCT sh.event_id) > 1
    ) sub ON v.volunteer_id = sub.volunteer_id
    ORDER BY sub.event_count DESC
");

// ========================================
// REPORT 6: Shifts with Open Slots
// SQL FEATURE: SUBQUERY in FROM clause + AGGREGATION + MULTIPLE JOINS
// Functions: COUNT(), IFNULL, WHERE with subquery condition
// ========================================
$open_shifts = $conn->query("
    SELECT
        e.event_name,
        e.event_date,
        sh.start_time,
        sh.end_time,
        sh.slots_available,
        IFNULL(filled.filled_count, 0)                                          AS filled,
        sh.slots_available - IFNULL(filled.filled_count, 0)                     AS open_slots
    FROM shifts sh
    JOIN events e ON sh.event_id = e.event_id
    LEFT JOIN (
        SELECT shift_id, COUNT(*) AS filled_count
        FROM assignments
        WHERE status = 'Confirmed'
        GROUP BY shift_id
    ) filled ON sh.shift_id = filled.shift_id
    WHERE sh.slots_available > IFNULL(filled.filled_count, 0)
      AND e.status = 'Active'
    ORDER BY e.event_date, sh.start_time
");

$conn->close();
include '../includes/sidebar.php';
?>

<style>
.report-section { margin-bottom: 32px; }
.report-title {
    font-size: 14px; font-weight: 600;
    color: var(--gray-800);
    margin-bottom: 14px;
    display: flex; align-items: center; gap: 8px;
}
.report-title i { color: var(--red); }
.report-title small {
    font-size: 11px; font-weight: 400;
    color: var(--gray-500); margin-left: 4px;
}
.summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
    gap: 12px;
    margin-bottom: 32px;
}
.summary-card {
    background: white;
    border: 1px solid var(--gray-200);
    border-radius: 12px;
    padding: 18px 16px;
    text-align: center;
}
.summary-card .num {
    font-family: 'Playfair Display', serif;
    font-size: 2rem; color: var(--gray-800); line-height: 1;
}
.summary-card .lbl { font-size: 11px; color: var(--gray-500); margin-top: 5px; }
.summary-card .num.red { color: var(--red); }

.level-high     { background:#D1FAE5; color:#065F46; padding:2px 8px; border-radius:10px; font-size:11px; font-weight:500; }
.level-moderate { background:#FEF3C7; color:#92400E; padding:2px 8px; border-radius:10px; font-size:11px; font-weight:500; }
.level-low      { background:#F3F4F6; color:#6B7280; padding:2px 8px; border-radius:10px; font-size:11px; font-weight:500; }

.print-btn {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 7px 14px; border-radius: 7px;
    background: white; border: 1.5px solid var(--gray-200);
    font-size: 12px; font-weight: 500; cursor: pointer;
    color: var(--gray-700); text-decoration: none;
    transition: background 0.15s;
}
.print-btn:hover { background: var(--gray-100); }
</style>

<!-- Top bar -->
<div class="flex items-center justify-between mb-6">
    <p style="font-size:13px;color:var(--gray-500);">
        Generated on <?= date('F d, Y \a\t g:i A') ?>
    </p>
    <button class="print-btn" onclick="window.print()">
        <i class="fas fa-print"></i> Print Report
    </button>
</div>

<!-- ── REPORT 1: Overall Summary ── -->
<div class="report-section">
    <div class="report-title">
        <i class="fas fa-chart-pie"></i> Overall Summary
        <small>— COUNT, SUM, AVG aggregation functions</small>
    </div>
    <div class="summary-grid">
        <div class="summary-card">
            <div class="num"><?= $summary['total_volunteers'] ?></div>
            <div class="lbl">Total Volunteers</div>
        </div>
        <div class="summary-card">
            <div class="num"><?= $summary['total_events'] ?></div>
            <div class="lbl">Total Events</div>
        </div>
        <div class="summary-card">
            <div class="num"><?= $summary['total_shifts'] ?></div>
            <div class="lbl">Total Shifts</div>
        </div>
        <div class="summary-card">
            <div class="num"><?= $summary['total_assignments'] ?></div>
            <div class="lbl">Assignments</div>
        </div>
        <div class="summary-card">
            <div class="num" style="color:#065F46;"><?= $summary['confirmed'] ?></div>
            <div class="lbl">Confirmed</div>
        </div>
        <div class="summary-card">
            <div class="num" style="color:#92400E;"><?= $summary['pending'] ?></div>
            <div class="lbl">Pending</div>
        </div>
        <div class="summary-card">
            <div class="num" style="color:#991B1B;"><?= $summary['cancelled'] ?></div>
            <div class="lbl">Cancelled</div>
        </div>
        <div class="summary-card">
            <div class="num red"><?= $summary['avg_assignments'] ?></div>
            <div class="lbl">Avg Assignments / Volunteer</div>
        </div>
    </div>
</div>

<!-- ── REPORT 2: Volunteer Activity (CTE) ── -->
<div class="report-section">
    <div class="report-title">
        <i class="fas fa-users"></i> Volunteer Activity Report
        <small>— CTE (Common Table Expression)</small>
    </div>
    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Volunteer</th>
                        <th>Email</th>
                        <th>Total</th>
                        <th>Confirmed</th>
                        <th>Pending</th>
                        <th>Cancelled</th>
                        <th>Events</th>
                        <th>Last Assigned</th>
                        <th>Activity</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($r = $vol_activity->fetch_assoc()): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($r['volunteer_name']) ?></strong></td>
                    <td class="text-muted"><?= htmlspecialchars($r['email']) ?></td>
                    <td><?= $r['total_assignments'] ?></td>
                    <td><span class="badge badge-confirmed"><?= $r['confirmed'] ?></span></td>
                    <td><span class="badge badge-pending"><?= $r['pending'] ?></span></td>
                    <td><span class="badge badge-cancelled"><?= $r['cancelled'] ?></span></td>
                    <td><?= $r['events_attended'] ?></td>
                    <td class="text-muted"><?= $r['last_assigned'] ? date('M d, Y', strtotime($r['last_assigned'])) : '—' ?></td>
                    <td><span class="level-<?= strtolower($r['activity_level']) ?>"><?= $r['activity_level'] ?></span></td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ── REPORT 3: Event Summary ── -->
<div class="report-section">
    <div class="report-title">
        <i class="fas fa-calendar-days"></i> Event Summary
        <small>— JOIN (events + shifts + assignments) + Aggregation</small>
    </div>
    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Date</th>
                        <th>Location</th>
                        <th>Shifts</th>
                        <th>Total Slots</th>
                        <th>Confirmed</th>
                        <th>Pending</th>
                        <th>Open Slots</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($r = $event_summary->fetch_assoc()): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($r['event_name']) ?></strong></td>
                    <td><?= date('M d, Y', strtotime($r['event_date'])) ?></td>
                    <td class="text-muted"><?= htmlspecialchars($r['location']) ?></td>
                    <td><?= $r['total_shifts'] ?></td>
                    <td><?= $r['total_slots'] ?? 0 ?></td>
                    <td><span class="badge badge-confirmed"><?= $r['confirmed'] ?></span></td>
                    <td><span class="badge badge-pending"><?= $r['pending'] ?></span></td>
                    <td>
                        <?php if ($r['open_slots'] > 0): ?>
                            <span class="badge badge-pending"><?= $r['open_slots'] ?> open</span>
                        <?php else: ?>
                            <span class="badge badge-completed">Full</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge badge-<?= strtolower($r['status']) ?>"><?= $r['status'] ?></span></td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ── REPORT 4: Role Popularity ── -->
<div class="report-section">
    <div class="report-title">
        <i class="fas fa-star"></i> Role Popularity
        <small>— JOIN (roles + assignments + shifts) + COUNT, AVG</small>
    </div>
    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Role</th>
                        <th>Times Assigned</th>
                        <th>Unique Volunteers</th>
                        <th>Events Covered</th>
                        <th>Avg Shift Hours</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($r = $role_report->fetch_assoc()): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($r['role_name']) ?></strong></td>
                    <td><?= $r['times_assigned'] ?></td>
                    <td><?= $r['unique_volunteers'] ?></td>
                    <td><?= $r['events_covered'] ?></td>
                    <td><?= $r['avg_shift_hours'] ?>h</td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ── REPORT 5: Multi-Event Volunteers ── -->
<div class="report-section">
    <div class="report-title">
        <i class="fas fa-medal"></i> Volunteers in Multiple Events
        <small>— Subquery with HAVING</small>
    </div>
    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Volunteer</th>
                        <th>Email</th>
                        <th>Events Attended</th>
                        <th>Roles Performed</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $rows = $multi_event->fetch_all(MYSQLI_ASSOC);
                if (count($rows) === 0): ?>
                <tr><td colspan="4" style="text-align:center;padding:24px;color:var(--gray-400);">No volunteers with multiple events yet.</td></tr>
                <?php else: foreach ($rows as $r): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($r['volunteer_name']) ?></strong></td>
                    <td class="text-muted"><?= htmlspecialchars($r['email']) ?></td>
                    <td><span class="badge badge-confirmed"><?= $r['event_count'] ?> events</span></td>
                    <td class="text-muted"><?= htmlspecialchars($r['role_list']) ?></td>
                </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ── REPORT 6: Open Shifts ── -->
<div class="report-section">
    <div class="report-title">
        <i class="fas fa-clock"></i> Shifts with Open Slots
        <small>— Subquery in FROM clause</small>
    </div>
    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Date</th>
                        <th>Shift Time</th>
                        <th>Total Slots</th>
                        <th>Filled</th>
                        <th>Open</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $open_rows = $open_shifts->fetch_all(MYSQLI_ASSOC);
                if (count($open_rows) === 0): ?>
                <tr><td colspan="6" style="text-align:center;padding:24px;color:var(--gray-400);">All shifts are full!</td></tr>
                <?php else: foreach ($open_rows as $r): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($r['event_name']) ?></strong></td>
                    <td><?= date('M d, Y', strtotime($r['event_date'])) ?></td>
                    <td><?= date('h:i A', strtotime($r['start_time'])) ?> – <?= date('h:i A', strtotime($r['end_time'])) ?></td>
                    <td><?= $r['slots_available'] ?></td>
                    <td><span class="badge badge-confirmed"><?= $r['filled'] ?></span></td>
                    <td><span class="badge badge-pending"><?= $r['open_slots'] ?> open</span></td>
                </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>