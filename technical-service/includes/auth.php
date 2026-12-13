<?php

const ROLES = [
    'admin' => 'Admin',
    'technician' => 'Technician',
    'staff' => 'Service Staff',
];

function current_user()
{
    $id = $_SESSION['user_id'] ?? null;
    if (!$id) return null;

    foreach (all_users() as $u) {
        if ($u['id'] === $id && $u['active']) return $u;
    }

    unset($_SESSION['user_id']);
    return null;
}

function login(string $username, string $password)
{
    foreach (all_users() as $u) {
        // passwords are stored as hash, password_verify checks it
        if (strtolower($u['username']) === strtolower($username)
            && $u['active']
            && password_verify($password, $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $u['id'];
            return $u;
        }
    }
    return null;
}

function require_login(array $roles = []): array
{
    $user = current_user();
    if (!$user) {
        redirect('login.php');
    }
    if ($roles && !in_array($user['role'], $roles)) {
        flash('You don\'t have access to that page.', 'error');
        redirect('index.php');
    }
    return $user;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function check_csrf(): void
{
    if (!hash_equals(csrf_token(), $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Invalid request, please refresh the page and try again.');
    }
}
