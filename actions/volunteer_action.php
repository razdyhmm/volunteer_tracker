<?php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$user_id = $_GET['id'] ?? $_POST['id'] ?? '';

if (empty($action)) {
    header('Location: ' . BASE_URL . 'admin/volunteers.php');
    exit();
}

// Only require user_id for actions that need it
if (in_array($action, ['approve', 'reject', 'delete']) && empty($user_id)) {
    header('Location: ' . BASE_URL . 'admin/volunteers.php');
    exit();
}

$conn = getConnection();

switch ($action) {
    case 'add':
        $first_name      = $_POST['first_name'] ?? '';
        $last_name       = $_POST['last_name'] ?? '';
        $email           = $_POST['email'] ?? '';
        $phone           = $_POST['phone'] ?? '';
        $date_registered = $_POST['date_registered'] ?? date('Y-m-d');

        $stmt = $conn->prepare("INSERT INTO volunteers (first_name, last_name, email, phone, date_registered) VALUES (?,?,?,?,?)");
        $stmt->bind_param('sssss', $first_name, $last_name, $email, $phone, $date_registered);
        if ($stmt->execute()) {
            header('Location: ' . BASE_URL . 'admin/volunteers.php?msg=added');
        } else {
            header('Location: ' . BASE_URL . 'admin/volunteers.php?msg=error');
        }
        $stmt->close();
        break;

    case 'edit':
        $volunteer_id    = $_POST['volunteer_id'] ?? 0;
        $first_name      = $_POST['first_name'] ?? '';
        $last_name       = $_POST['last_name'] ?? '';
        $email           = $_POST['email'] ?? '';
        $phone           = $_POST['phone'] ?? '';
        $date_registered = $_POST['date_registered'] ?? date('Y-m-d');

        $stmt = $conn->prepare("UPDATE volunteers SET first_name=?, last_name=?, email=?, phone=?, date_registered=? WHERE volunteer_id=?");
        $stmt->bind_param('sssssi', $first_name, $last_name, $email, $phone, $date_registered, $volunteer_id);
        if ($stmt->execute()) {
            header('Location: ' . BASE_URL . 'admin/volunteers.php?msg=updated');
        } else {
            header('Location: ' . BASE_URL . 'admin/volunteers.php?msg=error');
        }
        $stmt->close();
        break;

    case 'approve':
        // Status column removed - volunteers are auto-approved on account creation
        header('Location: ' . BASE_URL . 'admin/volunteers.php?msg=approved');
        break;

    case 'reject':
        // Status column removed - use delete action instead
        header('Location: ' . BASE_URL . 'admin/volunteers.php?msg=rejected');
        break;

    case 'delete':
        // ID can be either volunteer_id or user_id
        // Try to determine which one it is
        $vol_id = null;
        $delete_user = false;
        
        if (!empty($user_id)) {
            // Check if it's a volunteer_id first
            $check_vol = $conn->prepare("SELECT volunteer_id FROM volunteers WHERE volunteer_id = ?");
            $check_vol->bind_param('i', $user_id);
            $check_vol->execute();
            $vol_check = $check_vol->get_result()->fetch_assoc();
            $check_vol->close();
            
            if ($vol_check) {
                // It's a volunteer_id
                $vol_id = $user_id;
            } else {
                // Try as user_id
                $check_user = $conn->prepare("SELECT v.volunteer_id FROM volunteers v JOIN users u ON v.email = u.email WHERE u.id = ?");
                $check_user->bind_param('i', $user_id);
                $check_user->execute();
                $user_check = $check_user->get_result()->fetch_assoc();
                $check_user->close();
                
                if ($user_check) {
                    $vol_id = $user_check['volunteer_id'];
                    $delete_user = true;
                }
            }
        }
        
        // Delete assignments first (if volunteer exists)
        if ($vol_id) {
            $del_assign = $conn->prepare("DELETE FROM assignments WHERE volunteer_id = ?");
            $del_assign->bind_param('i', $vol_id);
            $del_assign->execute();
            $del_assign->close();
            
            // Then delete volunteer record
            $del_vol = $conn->prepare("DELETE FROM volunteers WHERE volunteer_id = ?");
            $del_vol->bind_param('i', $vol_id);
            $del_vol->execute();
            $del_vol->close();
        }
        
        // Finally delete user (if it was passed as user_id)
        if ($delete_user) {
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param('i', $user_id);
            $stmt->execute();
            $stmt->close();
        }
        
        header('Location: ' . BASE_URL . 'admin/volunteers.php?msg=deleted');
        break;
        break;

    default:
        header('Location: ' . BASE_URL . 'admin/volunteers.php');
        exit();
}

$conn->close();
?>
