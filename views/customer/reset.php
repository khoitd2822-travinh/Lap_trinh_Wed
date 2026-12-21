<div class="container py-5" style="max-width: 460px;">
    <h2 class="section-title">Đặt lại mật khẩu</h2>

    <?php if (!$valid): ?>
        <div class="alert alert-danger">Link không hợp lệ hoặc đã hết hạn.</div>
        <a href="<?= url('forgot.php') ?>" class="btn btn-warning">Yêu cầu link mới</a>
    <?php else: ?>
        <?php if ($errors): ?>
            <div class="alert alert-danger"><ul class="mb-0">
                <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
            </ul></div>
        <?php endif; ?>

        <form method="post" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <div class="mb-3">
                <label class="form-label" for="password">Mật khẩu mới (từ 6 ký tự)</label>
                <input type="password" class="form-control" id="password" name="password" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password_confirm">Nhập lại mật khẩu mới</label>
                <input type="password" class="form-control" id="password_confirm" name="password_confirm" required>
            </div>
            <button class="btn btn-warning w-100">Đổi mật khẩu</button>
        </form>
    <?php endif; ?>
</div>