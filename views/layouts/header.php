<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? config('app.name')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= asset('css/style.css') ?>" rel="stylesheet">
    <link href="<?= asset('css/chatbot.css') ?>" rel="stylesheet">
    <?php if (!empty($bookingStyles)): ?>
        <link href="<?= e(asset('css/booking.css')) ?>" rel="stylesheet">
    <?php endif; ?>
</head>
<body>
<?php $navUser = current_user(); ?>
<nav class="navbar navbar-expand-lg navbar-dark site-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= url('/') ?>"><?= e(config('app.name')) ?></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Mở menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link" href="<?= url('/') ?>">Trang chủ</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= url('index.php?page=menu') ?>">Thực đơn</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= e(url('booking.php')) ?>">Đặt bàn</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= url('/') ?>#promotions">Khuyến mãi</a></li>
                <li class="nav-item"><a class="nav-link" href="#contact">Liên hệ</a></li>
                <?php if ($navUser && $navUser['role_code'] !== 'customer'): ?>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold text-warning" href="<?= url(role_home($navUser['role_code'])) ?>">Quản trị</a>
                    </li>
                <?php endif; ?>
            </ul>

            <?php if ($navUser): ?>
                <div class="dropdown">
                    <button class="btn btn-outline-light btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <?= e($navUser['full_name']) ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><span class="dropdown-item-text small text-muted"><?= e($navUser['role_name']) ?></span></li>
                        <li><a class="dropdown-item" href="<?= url('profile.php') ?>">Hồ sơ cá nhân</a></li>
                        <?php if ($navUser['role_code'] === 'admin'): ?>
                            <li><a class="dropdown-item" href="<?= url('admin/users.php') ?>">Quản lý người dùng</a></li>
                        <?php endif; ?>
                        <?php if ($navUser['role_code'] !== 'customer'): ?>
                            <li><a class="dropdown-item" href="<?= url(role_home($navUser['role_code'])) ?>">Trang làm việc</a></li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="post" action="<?= url('logout.php') ?>" class="px-3 pb-1">
                                <?= csrf_field() ?>
                                <button class="btn btn-sm btn-danger w-100">Đăng xuất</button>
                            </form>
                        </li>
                    </ul>
                </div>
            <?php else: ?>
                <div class="d-flex gap-2">
                    <a class="btn btn-outline-light btn-sm" href="<?= url('login.php') ?>">Đăng nhập</a>
                    <a class="btn btn-warning btn-sm" href="<?= url('register.php') ?>">Đăng ký</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</nav>
<main>

<?php foreach (pull_flash() as $f): ?>
    <div class="container mt-3">
        <div class="alert alert-<?= e($f['type']) ?> mb-0"><?= e($f['message']) ?></div>
    </div>
<?php endforeach; ?>