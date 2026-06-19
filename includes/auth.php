<?php
session_start();

function isLoggedIn() {
    return isset($_SESSION['user']);
}

function getCurrentUser() {
    return $_SESSION['user'] ?? null;
}

function hasRole($role) {
    $user = getCurrentUser();
    if (!$user) return false;
    if ($role === 'responsable') return $user['role'] === 'responsable';
    if ($role === 'professeur') return in_array($user['role'], ['responsable', 'professeur']);
    return true;
}

function login($username, $password) {
    $data = json_decode(file_get_contents(__DIR__ . '/../data/users.json'), true);
    foreach ($data['users'] as $user) {
        if ($user['username'] === $username && $user['password'] === $password) {
            $_SESSION['user'] = $user;
            return $user;
        }
    }
    return null;
}

function logout() {
    session_destroy();
}
?>
