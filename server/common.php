<?php
require_once __DIR__ . '/database.php';

function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function start_session(): void {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

function current_user(): ?array {
    start_session();
    if (empty($_SESSION['isLogged']) || empty($_SESSION['username'])) {
        return null;
    }
    return ['username' => $_SESSION['username']];
}

function require_login(): array {
    $user = current_user();
    if (!$user) {
        header('Location: /login.php');
        exit;
    }
    return $user;
}

function get_user_record(PDO $db, string $username): ?array {
    $stmt = $db->prepare('SELECT id, username, email FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function post_value(string $name): string {
    return isset($_POST[$name]) && is_string($_POST[$name]) ? trim($_POST[$name]) : '';
}

function asset_css(): string {
    $local = __DIR__ . '/../dist/assets/style.css';
    return is_file($local) ? '/dist/assets/style.css' : '/assets/style.css';
}

function asset_url(string $path): string {
    $path = ltrim($path, '/');
    if ($path === '') return '';
    if (is_file(__DIR__ . '/../' . $path)) {
        return '/' . $path;
    }
    if (is_file(__DIR__ . '/../public/' . $path)) {
        return '/public/' . $path;
    }
    return '/' . $path;
}
