<?php
// actions/volunteer_apply_action.php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireVolunteer();

$conn   = getConnection();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {

    case 'apply':
        $vol_id   = (int)$_POST['volunteer_id'];
        $shift_id = (int)$_POST['shift_id'];
        $role_id  = (int)$_POST['role_id'];
        $event_id = (int)$_POST['event_id'];

        // Check for duplicate application in same event
        $dup = $conn->prepare("
            SELECT a.assignment_id FROM assignments a
            JOIN shifts sh ON a.shift_id = sh.shift_id
            WHERE a.volunteer_id = ? AND sh.event_id = ?
            LIMIT 1
        ");
        $dup->bind_param('ii', $vol_id, $event_id);
        $dup->execute();
        if ($dup->get_result()->num_rows > 0) {
            header('Location: ../volunteer/events.php?msg=duplicate');
            exit();
        }

        // Check if shift still has slots
        $slots = $conn->prepare("
            SELECT s.slots_available,
                   IFNULL(COUNT(a.assignment_id), 0) AS filled
            FROM shifts s
            LEFT JOIN assignments a ON s.shift_id = a.shift_id AND a.status = 'Confirmed'
            WHERE s.shift_id = ?
            GROUP BY s.shift_id
        ");
        $slots->bind_param('i', $shift_id);
        $slots->execute();
        $slot_data = $slots->get_result()->fetch_assoc();

        if (!$slot_data || ($slot_data['slots_available'] - $slot_data['filled']) <= 0) {
            header('Location: ../volunteer/events.php?msg=full');
            exit();
        }

        // Insert application as Pending
        $stmt = $conn->prepare("INSERT INTO assignments (volunteer_id, shift_id, role_id, status) VALUES (?,?,?,'Pending')");
        $stmt->bind_param('iii', $vol_id, $shift_id, $role_id);
        $stmt->execute();
        $stmt->close();
        header('Location: ../volunteer/events.php?msg=applied');
        break;

    case 'cancel':
        $id     = (int)$_GET['id'];
        $vol_id = (int)$_GET['volunteer_id'];

        // Only allow cancelling own assignments
        $stmt = $conn->prepare("UPDATE assignments SET status='Cancelled' WHERE assignment_id=? AND volunteer_id=?");
        $stmt->bind_param('ii', $id, $vol_id);
        $stmt->execute();
        $stmt->close();
        header('Location: ../volunteer/my_schedule.php?msg=cancelled');
        break;

    default:
        header('Location: ../volunteer/events.php');
}

$conn->close();
exit();
?>