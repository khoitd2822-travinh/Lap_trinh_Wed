<?php defined('BASE_PATH') or exit; ?>
<?php require BASE_PATH . '/views/layouts/admin_nav.php'; ?>
<link rel="stylesheet" href="<?= e(asset('css/tri-preview.css')) ?>">
<section class="container py-4" id="tri-demo" data-restaurant="<?= e(config('app.name')) ?>">
    <div class="tri-info">
        <span><strong>Tuần 1 · Mô phỏng</strong> &nbsp; Chỉ dùng dữ liệu mẫu trong thẻ này. Thao tác không ghi vào MySQL.</span>
        <a href="<?= e(url('index.php?page=admin_tables')) ?>">Quản lý bàn tuần 2 →</a>
    </div>
    <header><div class="wrap bar">
        <nav id="nav" aria-label="Chức năng mô phỏng"></nav>
        <button id="reset" class="reset" title="Khôi phục dữ liệu mẫu">Đặt lại mẫu</button>
    </div></header>
    <div class="wrap tri-main" id="app"></div>
    <div class="tri-note">Nhóm 3 &nbsp; / &nbsp; Đàm Thái Trí &nbsp; / &nbsp; Đặt bàn, đơn hàng, bếp và thu ngân</div>
    <dialog id="modal" aria-labelledby="heading"></dialog>
    <div id="toast" role="status"></div>
    <div id="paper"></div>
</section>
<script defer src="<?= e(asset('js/tri-preview.js')) ?>"></script>
