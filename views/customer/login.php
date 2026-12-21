<div class="container py-5" style="max-width: 460px;">
    <h2 class="section-title">Đăng nhập</h2>

    <?php if ($errors): ?>
        <div class="alert alert-danger"><ul class="mb-0">
            <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>

    <form method="post" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input type="email" class="form-control" id="email" name="email" value="<?= e($old['email']) ?>" required autofocus>
        </div>
        <div class="mb-3">
            <label class="form-label" for="password">Mật khẩu</label>
            <input type="password" class="form-control" id="password" name="password" required>
        </div>
        <button class="btn btn-warning w-100">Đăng nhập</button>
    </form>

    <p class="mt-3 mb-1 small"><a href="<?= url('forgot.php') ?>">Quên mật khẩu?</a></p>
    <p class="small">Chưa có tài khoản? <a href="<?= url('register.php') ?>">Đăng ký</a></p>
</div>