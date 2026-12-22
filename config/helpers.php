<?php
function config(string $key, $default = null)
{
    static $cfg = null;
    if ($cfg === null) {
        $file = BASE_PATH . '/config/config.php';
        if (!file_exists($file)) {
            http_response_code(500);
            exit('Chưa có file config/config.php. Hãy copy config/config.example.php thành config/config.php.');
        }
        $cfg = require $file;
    }
    $val = $cfg;
    foreach (explode('.', $key) as $part) {
        if (!is_array($val) || !array_key_exists($part, $val)) {
            return $default;
        }
        $val = $val[$part];
    }
    return $val;
}

/** Escape khi in dữ liệu ra HTML (chống XSS). LUÔN dùng hàm này. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return rtrim(config('app.base_url', ''), '/') . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function format_price($amount): string
{
    return number_format((float) $amount, 0, ',', '.') . ' đ';
}

/** Hiển thị một view trong layout chung (header + footer). */
function render(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require BASE_PATH . '/views/layouts/header.php';
    require BASE_PATH . '/views/' . $view . '.php';
    require BASE_PATH . '/views/layouts/footer.php';
}

/** Trả về đường dẫn ảnh: nhận tên file ("bo-luc-lac.jpg") hoặc link đầy đủ (https://...). */
function image_src(?string $path): string
{
    if (!$path) {
        return '';
    }
    if (preg_match('#^(https?:)?//#', $path)) {
        return $path;
    }
    return asset('images/' . ltrim($path, '/'));
}