<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

$conn   = getConnection();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {

    case 'add':
        $event_id = (int)$_POST['event_id'];
        $start    = $_POST['start_time'];
        $end      = $_POST['end_time'];
        $slots    = (int)$_POST['slots_available'];

        $stmt = $conn->prepare("INSERT INTO shifts (event_id, start_time, end_time, slots_available) VALUES (?,?,?,?)");
        $stmt->bind_param('issi', $event_id, $start, $end, $slots);
        $stmt->execute();
        $stmt->close();
        header('Location: ../admin/shifts.php?msg=added');
        break;

    case 'edit':
        $id       = (int)$_POST['shift_id'];
        $event_id = (int)$_POST['event_id'];
        $start    = $_POST['start_time'];
        $end      = $_POST['end_time'];
        $slots    = (int)$_POST['slots_available'];

        $stmt = $conn->prepare("UPDATE shifts SET event_id=?, start_time=?, end_time=?, slots_available=? WHERE shift_id=?");
        $stmt->bind_param('issii', $event_id, $start, $end, $slots, $id);
        $stmt->execute();
        $stmt->close();
        header('Location: ../admin/shifts.php?msg=updated');
        break;

    case 'delete':
        $id   = (int)$_GET['id'];
        $stmt = $conn->prepare("DELETE FROM shifts WHERE shift_id=?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        header('Location: ../admin/shifts.php?msg=deleted');
        break;

    default:
        header('Location: ../admin/shifts.php');
}

$conn->close();
exit();
?>