<?php
// actions/profile_action.php
require_once '../config/app.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
requireVolunteer();

$conn   = getConnection();
$action = $_POST['action'] ?? '';

switch ($action) {

    case 'update_profile':
        $vol_id       = (int)$_POST['volunteer_id'];
        $user_id      = (int)$_POST['user_id'];
        $first_name   = trim($_POST['first_name']);
        $last_name    = trim($_POST['last_name']);
        $email        = trim($_POST['email']);
        $phone        = trim($_POST['phone'] ?? '');
        $display_name = trim($_POST['display_name']);

        // Update volunteers table
        $stmt = $conn->prepare("UPDATE volunteers SET first_name=?, last_name=?, email=?, phone=? WHERE volunteer_id=?");
        $stmt->bind_param('ssssi', $first_name, $last_name, $email, $phone, $vol_id);
        $stmt->execute();
        $stmt->close();

        // Update users table
        $stmt2 = $conn->prepare("UPDATE users SET name=?, email=? WHERE id=?");
        $stmt2->bind_param('ssi', $display_name, $email, $user_id);
        $stmt2->execute();
        $stmt2->close();

        // Update session name
        $_SESSION['user_name'] = $display_name;

        header('Location: ../volunteer/profile.php?msg=updated');
        break;

    case 'change_password':
        $user_id          = (int)$_POST['user_id'];
        $current_password = $_POST['current_password'];
        $new_password     = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        // Check new passwords match
        if ($new_password !== $confirm_password) {
            header('Location: ../volunteer/profile.php?msg=pw_match');
            exit();
        }

        // Get current hashed password
        $stmt = $conn->prepare("SELECT password FROM users WHERE id=?");
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row || !password_verify($current_password, $row['password'])) {
            header('Location: ../volunteer/profile.php?msg=pw_error');
            exit();
        }

        // Update password
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt2  = $conn->prepare("UPDATE users SET password=? WHERE id=?");
        $stmt2->bind_param('si', $hashed, $user_id);
        $stmt2->execute();
        $stmt2->close();

        header('Location: ../volunteer/profile.php?msg=pw_ok');
        break;

    default:
        header('Location: ../volunteer/profile.php');
}

$conn->close();
exit();
?>