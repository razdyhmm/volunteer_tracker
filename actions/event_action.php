<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$event_id = $_GET['id'] ?? $_POST['id'] ?? $_POST['event_id'] ?? '';

if (empty($action)) {
    header('Location: ' . BASE_URL . 'admin/events.php');
    exit();
}

// Only require event_id for edit/delete actions
if (in_array($action, ['edit', 'delete']) && empty($event_id)) {
    header('Location: ' . BASE_URL . 'admin/events.php');
    exit();
}

$conn = getConnection();

switch ($action) {
    case 'add':
        $event_name = $_POST['event_name'] ?? '';
        $location   = $_POST['location'] ?? '';
        $event_date = $_POST['event_date'] ?? '';
        $status     = $_POST['status'] ?? 'Active';

        $stmt = $conn->prepare("INSERT INTO events (event_name, location, event_date, status) VALUES (?,?,?,?)");
        $stmt->bind_param('ssss', $event_name, $location, $event_date, $status);
        if ($stmt->execute()) {
            header('Location: ' . BASE_URL . 'admin/events.php?msg=added');
        } else {
            header('Location: ' . BASE_URL . 'admin/events.php?msg=error');
        }
        $stmt->close();
        break;

    case 'edit':
        $event_id   = $_POST['event_id'] ?? 0;
        $event_name = $_POST['event_name'] ?? '';
        $location   = $_POST['location'] ?? '';
        $event_date = $_POST['event_date'] ?? '';
        $status     = $_POST['status'] ?? 'Active';

        $stmt = $conn->prepare("UPDATE events SET event_name=?, location=?, event_date=?, status=? WHERE event_id=?");
        $stmt->bind_param('ssssi', $event_name, $location, $event_date, $status, $event_id);
        if ($stmt->execute()) {
            header('Location: ' . BASE_URL . 'admin/events.php?msg=updated');
        } else {
            header('Location: ' . BASE_URL . 'admin/events.php?msg=error');
        }
        $stmt->close();
        break;

    case 'delete':
        // Delete assignments for all shifts in this event
        $conn->query("
            DELETE FROM assignments 
            WHERE shift_id IN (
                SELECT shift_id FROM shifts WHERE event_id = $event_id
            )
        ");
        
        // Delete all shifts for this event
        $conn->query("DELETE FROM shifts WHERE event_id = $event_id");
        
        // Delete the event
        $stmt = $conn->prepare("DELETE FROM events WHERE event_id = ?");
        $stmt->bind_param('i', $event_id);
        if ($stmt->execute()) {
            header('Location: ' . BASE_URL . 'admin/events.php?msg=deleted');
        } else {
            header('Location: ' . BASE_URL . 'admin/events.php?msg=error');
        }
        $stmt->close();
        break;

    default:
        header('Location: ' . BASE_URL . 'admin/events.php');
        exit();
}

$conn->close();
?>
