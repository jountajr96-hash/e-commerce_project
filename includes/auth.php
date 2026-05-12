<?php
require_once __DIR__ . '/config.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function currentUserId() {
    return $_SESSION['user_id'] ?? null;
}

function currentUser() {
    global $pdo;
    if (!isLoggedIn()) return null;
    $stmt = $pdo->prepare("SELECT id, email, full_name, phone, address FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

function getUserRoles($userId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM user_roles WHERE user_id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function hasRole($role) {
    if (!isLoggedIn()) return false;
    $roles = getUserRoles($_SESSION['user_id']);
    foreach ($roles as $r) {
        if ($r['role'] === $role && $r['is_approved']) return true;
    }
    return false;
}

function isAdmin() {
    return hasRole('admin');
}

function requireLogin() {
    if (!isLoggedIn()) {
        redirect('auth.php');
    }
}

function requireRole($role) {
    requireLogin();
    if (!hasRole($role) && !isAdmin()) {
        die("Accès refusé. Rôle '$role' requis.");
    }
}