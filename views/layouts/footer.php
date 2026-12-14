</main>

<footer id="contact" class="site-footer py-5 mt-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4">
                <h5><?= e(config('app.name')) ?></h5>
                <p class="mb-0">Món ngon mỗi ngày, đặt bàn nhanh, tư vấn tận tình.</p>
            </div>
            <div class="col-md-4">
                <h6>Liên hệ</h6>
                <p class="mb-1"><?= e(config('contact.address')) ?></p>
                <p class="mb-1">Điện thoại: <?= e(config('contact.phone')) ?></p>
                <p class="mb-0">Email: <?= e(config('contact.email')) ?></p>
            </div>
            <div class="col-md-4">
                <h6>Giờ mở cửa</h6>
                <p class="mb-0"><?= e(config('contact.hours')) ?></p>
            </div>
        </div>
        <hr class="border-secondary">
        <p class="text-center small mb-0">&copy; <?= date('Y') ?> <?= e(config('app.name')) ?>. Đồ án môn Lập trình Web.</p>
    </div>
</footer>

<!-- Bong bóng chatbot (khung giữ chỗ, nối với bot sau) -->
<button id="chat-toggle" class="chat-toggle" type="button" aria-label="Mở khung chat">💬</button>
<div id="chat-panel" class="chat-panel d-none">
    <div class="chat-header">Trợ lý nhà hàng
        <button id="chat-close" type="button" class="btn-close btn-close-white btn-sm" aria-label="Đóng"></button>
    </div>
    <div class="chat-body">
        <p class="text-muted small mb-0">Trợ lý ảo sẽ sớm ra mắt.</p>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/main.js') ?>"></script>
</body>
</html>