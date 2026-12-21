<?php
// Dùng chung header của nhóm
$pageTitle = $item['name'];
require __DIR__ . '/../layouts/header.php';
?>
<div class="container mt-4" style="max-width:720px">
    <a href="index.php?page=menu">← Quay lại thực đơn</a>

    <!-- Thông tin món -->
    <h1 class="section-title mt-3"><?= e($item['name']) ?></h1>
    <?php if (!empty($item['image_url'])): ?>
        <img src="<?= e($item['image_url']) ?>" class="img-fluid rounded mb-3" alt="<?= e($item['name']) ?>">
    <?php endif; ?>
    <p class="text-muted"><?= e($item['category_name']) ?></p>
    <p><?= e($item['description'] ?? '') ?></p>
    <p class="price"><?= format_price($item['price']) ?></p>

    <form method="post" action="index.php?page=cart">
        <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
        <button class="btn btn-warning" name="add" value="<?= (int) $item['id'] ?>">Thêm vào giỏ</button>
    </form>

    <!-- Đánh giá -->
    <h4 class="mt-4">Đánh giá (<?= (int) $item['rating_count'] ?>) - <?= number_format((float) $item['avg_rating'], 1) ?>/5 ⭐</h4>
    <?php if (isset($_GET['sent'])): ?>
        <div class="alert alert-success">Đã gửi, đánh giá sẽ hiện sau khi được duyệt.</div>
    <?php endif; ?>

    <?php if ($user): ?>
        <form method="post" action="index.php?page=menu_detail&id=<?= (int) $item['id'] ?>" class="d-flex gap-2 mb-3">
            <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
            <select name="rating" class="form-select w-auto">
                <?php for ($i = 5; $i >= 1; $i--): ?>
                    <option value="<?= $i ?>"><?= $i ?> sao</option>
                <?php endfor; ?>
            </select>
            <input name="comment" class="form-control" placeholder="Nhận xét">
            <button class="btn btn-warning">Gửi</button>
        </form>
    <?php else: ?>
        <p><a href="<?= url('login.php') ?>">Đăng nhập</a> để đánh giá món này.</p>
    <?php endif; ?>

    <?php foreach ($reviews as $r): ?>
        <p><strong><?= e($r['full_name']) ?></strong> (<?= (int) $r['rating'] ?> sao): <?= e($r['comment'] ?? '') ?></p>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>