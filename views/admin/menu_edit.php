<!-- Giao diện sửa món -->
<!doctype html>
<html lang="vi">
<head><meta charset="utf-8"><title>Sửa món</title></head>
<body>
    <a href="index.php?page=admin_menu">← Quay lại</a>
    <h1>Sửa món</h1>
    <p><?= e($error) ?></p>

    <!-- enctype bắt buộc phải có để gửi được ảnh -->
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
        <p><input name="name" value="<?= e($item['name']) ?>" required></p>
        <p><select name="cat">
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= $c['id'] == $item['category_id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select></p>
        <p><input type="number" name="price" value="<?= (int) $item['price'] ?>" min="1000" required></p>
        <p><textarea name="description"><?= e($item['description'] ?? '') ?></textarea></p>
        <p><input type="file" name="image" accept="image/*"></p>
        <button>Lưu</button>
    </form>
</body>
</html>