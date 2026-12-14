<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? config('app.name')) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= asset('css/style.css') ?>" rel="stylesheet">
</head>
<body>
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
                <li class="nav-item"><a class="nav-link" href="#">Thực đơn</a></li>
                <li class="nav-item"><a class="nav-link" href="#">Đặt bàn</a></li>
                <li class="nav-item"><a class="nav-link" href="#promotions">Khuyến mãi</a></li>
                <li class="nav-item"><a class="nav-link" href="#contact">Liên hệ</a></li>
            </ul>
            <div class="d-flex gap-2">
                <a class="btn btn-outline-light btn-sm" href="#">Đăng nhập</a>
                <a class="btn btn-warning btn-sm" href="#">Đăng ký</a>
            </div>
        </div>
    </div>
</nav>
<main>