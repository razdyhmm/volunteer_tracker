<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

$conn   = getConnection();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {

    case 'add':
        $vol_id   = (int)$_POST['volunteer_id'];
        $shift_id = (int)$_POST['shift_id'];
        $role_id  = (int)$_POST['role_id'];
        $status   = $_POST['status'] ?? 'Pending';

        $stmt = $conn->prepare("INSERT INTO assignments (volunteer_id, shift_id, role_id, status) VALUES (?,?,?,?)");
        $stmt->bind_param('iiis', $vol_id, $shift_id, $role_id, $status);
        $stmt->execute();
        $stmt->close();
        header('Location: ../admin/assignments.php?msg=added');
        break;

    case 'confirm':
        $id   = (int)$_GET['id'];
        $stmt = $conn->prepare("UPDATE assignments SET status='Confirmed' WHERE assignment_id=?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        header('Location: ../admin/assignments.php?msg=updated');
        break;

    case 'cancel':
        $id   = (int)$_GET['id'];
        $stmt = $conn->prepare("UPDATE assignments SET status='Cancelled' WHERE assignment_id=?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        header('Location: ../admin/assignments.php?msg=updated');
        break;

    case 'delete':
        $id   = (int)$_GET['id'];
        $stmt = $conn->prepare("DELETE FROM assignments WHERE assignment_id=?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        header('Location: ../admin/assignments.php?msg=deleted');
        break;

    default:
        header('Location: ../admin/assignments.php');
}

$conn->close();
exit();
?>