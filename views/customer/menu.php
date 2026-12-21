<!-- Giao diện danh sách món -->
<!doctype html>
<html lang="vi">
<head><meta charset="utf-8"><title>Thực đơn</title></head>
<body>
    <h1>Thực đơn</h1>

    <!-- Tìm và lọc, không cần nút Tìm -->
    <input id="q" placeholder="Tìm tên món">
    <select id="cat">
        <option value="0">Tất cả</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option>
        <?php endforeach; ?>
    </select>

    <p id="empty" hidden>Không tìm thấy món nào.</p>

    <!-- Mỗi món kèm tên và mã danh mục để JavaScript lọc -->
    <?php foreach ($items as $item): ?>
        <div class="item" data-name="<?= e($item['name']) ?>" data-cat="<?= (int) $item['category_id'] ?>">
            <h3><a href="index.php?page=menu_detail&id=<?= (int) $item['id'] ?>"><?= e($item['name']) ?></a></h3>
            <p><?= e($item['category_name']) ?> - <?= number_format((float) $item['price'], 0, ',', '.') ?> đ</p>
        </div>
    <?php endforeach; ?>

    <script src="assets/js/menu.js"></script>
</body>
</html>