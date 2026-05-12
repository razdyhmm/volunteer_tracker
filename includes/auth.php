<?php

// includes/auth.php
// Session management and authentication helpers


session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'login.php');
        exit();
    }
}

function loginUser($user) {
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_role'] = $user['role'];
}

function logoutUser() {
    session_unset();
    session_destroy();
    header('Location: ' . BASE_URL . 'login.php');
    exit();
}

function getCurrentUser() {
    return [
        'id'   => $_SESSION['user_id']   ?? null,
        'name' => $_SESSION['user_name'] ?? 'Guest',
        'role' => $_SESSION['user_role'] ?? 'guest',
    ];
}

function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function isVolunteer() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'volunteer';
}

function requireAdmin() {
    if (!isAdmin()) {
        header('Location: ' . BASE_URL . 'login.php');
        exit();
    }
}

function requireVolunteer() {
    if (!isVolunteer()) {
        header('Location: ' . BASE_URL . 'login.php');
        exit();
    }
}
?>
