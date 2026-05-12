<?php
require_once 'config/database.php';

$conn = getConnection();

// Create volunteer user account
$name = 'Test Volunteer';
$email = 'volunteer@test.com';
$password_hash = password_hash('password', PASSWORD_BCRYPT);
$role = 'volunteer';
$status = 'approved';

$stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
$stmt->bind_param('ssss', $name, $email, $password_hash, $role);

if ($stmt->execute()) {
    $user_id = $conn->insert_id;
    echo "✓ Volunteer user created!\n";
    echo "Email: $email\n";
    echo "Password: password\n";
    echo "Status: approved\n\n";
    
    // Create volunteer profile
    $first_name = 'Test';
    $last_name = 'Volunteer';
    $phone = '555-0100';
    $date_registered = date('Y-m-d');
    
    $stmt2 = $conn->prepare("INSERT INTO volunteers (first_name, last_name, email, phone, date_registered) VALUES (?, ?, ?, ?, ?)");
    $stmt2->bind_param('sssss', $first_name, $last_name, $email, $phone, $date_registered);
    
    if ($stmt2->execute()) {
        echo "✓ Volunteer profile created!\n";
    } else {
        echo "✗ Profile error: " . $stmt2->error . "\n";
    }
    $stmt2->close();
} else {
    echo "✗ User error: " . $stmt->error . "\n";
}

$stmt->close();
$conn->close();
?>
