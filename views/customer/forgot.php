<div class="container py-5" style="max-width: 460px;">
    <h2 class="section-title">Quên mật khẩu</h2>

    <?php if ($errors): ?>
        <div class="alert alert-danger"><ul class="mb-0">
            <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>

    <?php if ($debugLink): ?>
        <div class="alert alert-secondary small">
            <strong>[Chế độ dev]</strong> Chưa có gửi email, dùng link này để đặt lại mật khẩu (hiệu lực 30 phút):<br>
            <a href="<?= e($debugLink) ?>"><?= e($debugLink) ?></a>
        </div>
    <?php endif; ?>

    <form method="post" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label" for="email">Email đã đăng ký</label>
            <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>" required autofocus>
        </div>
        <button class="btn btn-warning w-100">Gửi hướng dẫn</button>
    </form>

    <p class="mt-3 small"><a href="<?= url('login.php') ?>">Quay lại đăng nhập</a></p>
</div>