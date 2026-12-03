<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function baseUrl(): string {
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $pos = strpos($script, '/evoting/');
    if ($pos === false) {
        return '/evoting/';
    }
    return substr($script, 0, $pos + strlen('/evoting/'));
}

function e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(?string $token): bool {
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function requireAdmin(): void {
    if (empty($_SESSION['admin_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
        header('Location: ' . baseUrl() . 'login.php');
        exit;
    }
}

function requirePemilih(): void {
    if (empty($_SESSION['voter_id']) || ($_SESSION['role'] ?? '') !== 'pemilih') {
        header('Location: ' . baseUrl() . 'login.php');
        exit;
    }
}
