<div class="container py-5" style="max-width: 520px;">
    <h2 class="section-title">Đăng ký tài khoản</h2>

    <?php if ($errors): ?>
        <div class="alert alert-danger"><ul class="mb-0">
            <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>

    <form method="post" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label" for="full_name">Họ và tên</label>
            <input type="text" class="form-control" id="full_name" name="full_name" value="<?= e($old['full_name']) ?>" required autofocus>
        </div>
        <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input type="email" class="form-control" id="email" name="email" value="<?= e($old['email']) ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label" for="phone">Số điện thoại (không bắt buộc)</label>
            <input type="tel" class="form-control" id="phone" name="phone" value="<?= e($old['phone']) ?>">
        </div>
        <div class="mb-3">
            <label class="form-label" for="password">Mật khẩu (từ 6 ký tự)</label>
            <input type="password" class="form-control" id="password" name="password" required>
        </div>
        <div class="mb-3">
            <label class="form-label" for="password_confirm">Nhập lại mật khẩu</label>
            <input type="password" class="form-control" id="password_confirm" name="password_confirm" required>
        </div>
        <button class="btn btn-warning w-100">Đăng ký</button>
    </form>

    <p class="mt-3 small">Đã có tài khoản? <a href="<?= url('login.php') ?>">Đăng nhập</a></p>
</div>