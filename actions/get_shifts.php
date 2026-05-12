<?php
// actions/get_shifts.php
// Returns available shifts for an event as JSON (used by volunteer events page)
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireVolunteer();

header('Content-Type: application/json');

$event_id = (int)($_GET['event_id'] ?? 0);
if (!$event_id) { 
    echo json_encode(['error' => 'No event_id provided']); 
    exit(); 
}

$conn = getConnection();

// Check if shifts exist for this event
$check = $conn->query("SELECT COUNT(*) as cnt FROM shifts WHERE event_id = $event_id");
$check_result = $check->fetch_assoc();

if ($check_result['cnt'] == 0) {
    echo json_encode(['error' => 'No shifts found for this event']);
    $conn->close();
    exit();
}

$stmt = $conn->prepare("
    SELECT
        s.shift_id,
        s.start_time,
        s.end_time,
        s.slots_available,
        COALESCE(filled.cnt, 0) AS filled_count,
        (s.slots_available - COALESCE(filled.cnt, 0)) AS open
    FROM shifts s
    LEFT JOIN (
        SELECT shift_id, COUNT(*) AS cnt
        FROM assignments
        WHERE status = 'Confirmed'
        GROUP BY shift_id
    ) filled ON s.shift_id = filled.shift_id
    WHERE s.event_id = ?
    ORDER BY s.start_time
");

if (!$stmt) {
    echo json_encode(['error' => 'Query prepare failed: ' . $conn->error]);
    $conn->close();
    exit();
}

$stmt->bind_param('i', $event_id);
if (!$stmt->execute()) {
    echo json_encode(['error' => 'Query execute failed: ' . $stmt->error]);
    $stmt->close();
    $conn->close();
    exit();
}

$result = $stmt->get_result();

$shifts = [];
while ($r = $result->fetch_assoc()) {
    $shifts[] = [
        'shift_id' => $r['shift_id'],
        'label'    => date('h:i A', strtotime($r['start_time'])) . ' – ' . date('h:i A', strtotime($r['end_time'])),
        'open'     => $r['open'],
    ];
}

$stmt->close();
$conn->close();
echo json_encode($shifts);
?>