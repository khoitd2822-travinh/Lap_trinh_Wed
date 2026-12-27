<!-- Thanh menu dùng chung cho các trang admin -->
<nav style="background:#8f3f1f; padding:14px; margin-bottom:16px">
    <a href="<?= e(url('index.php')) ?>" style="color:#fff; margin-right:20px">Trang chủ</a>
    <a href="<?= e(url('index.php?page=admin_menu')) ?>" style="color:#fff; margin-right:20px">Quản lý món</a>
    <a href="<?= e(url('index.php?page=admin_tables')) ?>" style="color:#fff; margin-right:20px">Quản lý bàn</a>
    <a href="<?= e(url('admin/reservations.php')) ?>" style="color:#fff; margin-right:20px">Duyệt đặt bàn</a>
    <a href="<?= e(url('index.php?page=admin_inventory')) ?>" style="color:#fff; margin-right:20px">Kho</a>
    <a href="<?= e(url('index.php?page=admin_promo')) ?>" style="color:#fff; margin-right:20px">Khuyến mãi</a>
    <a href="<?= e(url('index.php?page=admin_reviews')) ?>" style="color:#fff; margin-right:20px">Đánh giá</a>
    <a href="<?= e(url('index.php?page=admin_chat')) ?>" style="color:#fff">Chat &amp; Đặt bàn</a>
</nav>