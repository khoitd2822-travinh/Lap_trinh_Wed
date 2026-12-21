<?php
require_once BASE_PATH . '/models/User.php';

/* ---------- Thông báo nhanh (flash) ---------- */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message]; // success|warning|danger|info
}

function pull_flash(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Gọi ở đầu mọi xử lý POST. */
function csrf_verify(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('Phiên làm việc hết hạn hoặc yêu cầu không hợp lệ. Hãy quay lại và thử lại.');
    }
}

/* ---------- Người dùng hiện tại ---------- */
function current_user(): ?array
{
    static $loaded = false;
    static $user = null;
    if (!$loaded) {
        $loaded = true;
        $id = $_SESSION['user_id'] ?? null;
        if ($id) {
            $user = User::findById((int) $id);
            if (!$user || !$user['is_active']) {   // bị xóa hoặc bị khóa thì đăng xuất luôn
                unset($_SESSION['user_id']);
                $user = null;
            }
        }
    }
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function login_user(array $user): void
{
    session_regenerate_id(true);               // chống session fixation
    $_SESSION['user_id'] = (int) $user['id'];
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    session_start();                           // phiên mới để còn hiện thông báo
}

/* ---------- Phân quyền ---------- */
/** Trang làm việc theo vai trò. */
function role_home(string $role): string
{
    switch ($role) {
        case 'admin':   return '/admin/';
        case 'kitchen': return '/kitchen/';
        case 'cashier':
        case 'waiter':  return '/cashier/';
        default:        return '/';
    }
}

/** Bắt buộc đăng nhập. Trả về mảng người dùng. */
function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('warning', 'Vui lòng đăng nhập để tiếp tục.');
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '/';
        redirect('login.php');
    }
    return $user;
}

/** Bắt buộc có một trong các vai trò. Ví dụ: require_role('admin'); */
function require_role(string ...$roles): array
{
    $user = require_login();
    if (!in_array($user['role_code'], $roles, true)) {
        http_response_code(403);
        render('errors/403', ['pageTitle' => 'Không có quyền truy cập']);
        exit;
    }
    return $user;
}