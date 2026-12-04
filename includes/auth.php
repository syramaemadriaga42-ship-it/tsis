<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function base_url(string $path = ''): string {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $segments = array_values(array_filter(explode('/', $script)));
    // Detect project folder (first segment) when running under /<folder>/...
    $base = '';
    if (!empty($segments)) {
        $base = '/' . $segments[0];
    }
    $path = ltrim($path, '/');
    return $path ? $base . '/' . $path : ($base ? $base . '/' : '/');
}

function is_logged_in(): bool {
    return isset($_SESSION['user_id'], $_SESSION['role']);
}

function current_user(): ?array {
    if (!is_logged_in()) return null;
    return [
        'id' => $_SESSION['user_id'],
        'role' => $_SESSION['role'],
        'name' => $_SESSION['name'] ?? '',
        'email' => $_SESSION['email'] ?? '',
    ];
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: ' . base_url('index.php'));
        exit;
    }
}

function require_role(array $roles): void {
    require_login();
    if (!in_array($_SESSION['role'], $roles, true)) {
        http_response_code(403);
        $role = $_SESSION['role'];
        $target = base_url('index.php');
        if ($role === 'admin') $target = base_url('admin/dashboard.php');
        if ($role === 'trainer') $target = base_url('trainer/dashboard.php');
        if ($role === 'student') $target = base_url('student/dashboard.php');
        $_SESSION['flash_error'] = 'You do not have permission to access that page.';
        header('Location: ' . $target);
        exit;
    }
}

function sanitize(string $value): string {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function set_flash(string $key, string $message): void {
    $_SESSION[$key] = $message;
}

function get_flash(string $key): ?string {
    if (!empty($_SESSION[$key])) {
        $msg = $_SESSION[$key];
        unset($_SESSION[$key]);
        return $msg;
    }
    return null;
}

function redirect(string $path): void {
    header('Location: ' . base_url($path));
    exit;
}
