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

<!-- Bong bóng chatbot - Nhà hàng Hương Việt -->
<button id="chat-toggle" class="chat-toggle" type="button" aria-label="Mở khung chat">💬</button>
<div id="chat-panel" class="chat-panel d-none" data-api-url="<?= e(url('api/chat.php')) ?>" data-csrf="<?= e(csrf_token()) ?>" data-signed-in="<?= current_user() ? '1' : '0' ?>" data-contact-email="<?= e(current_user()['email'] ?? '') ?>" data-contact-phone="<?= e(current_user()['phone'] ?? '') ?>">
    <div class="chat-header">
        <span id="chat-title">Trợ lý Hương Việt</span>
        <div class="d-flex align-items-center gap-2">
            <button id="chat-lang" type="button" class="chat-lang-btn">EN</button>
            <button id="chat-close" type="button" class="btn-close btn-close-white btn-sm" aria-label="Đóng"></button>
        </div>
    </div>

    <div id="chat-body" class="chat-body">
        <button id="chat-older" type="button" class="chat-quick-btn d-none">Xem tin cũ hơn</button>
        <div class="chat-msg bot" id="chat-welcome">
            Xin chào! Mình là trợ lý ảo của <strong>Nhà hàng Hương Việt</strong>. Mình có thể giúp gì cho bạn hôm nay?
        </div>
        <div class="chat-quick-replies" id="chat-quick-replies">
            <button type="button" class="chat-quick-btn" data-text="Tư vấn món ngon">Tư vấn món</button>
            <button type="button" class="chat-quick-btn" data-text="Món chay có gì?">Món chay</button>
            <button type="button" class="chat-quick-btn" data-text="Tôi muốn đặt bàn">Đặt bàn</button>
            <button type="button" class="chat-quick-btn" data-text="Gặp nhân viên">Gặp nhân viên</button>
        </div>
    </div>

    <form id="chat-form" class="chat-footer">
        <input id="chat-input" type="text" placeholder="Nhập tin nhắn..." autocomplete="off">
        <button id="chat-send" type="submit">Gửi</button>
    </form>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/main.js') ?>"></script>
<script src="<?= asset('js/qrcode.js') ?>"></script>
<script src="<?= e(asset('vendor/jsqr/dist/jsQR.js') . '?v=' . filemtime(BASE_PATH . '/assets/vendor/jsqr/dist/jsQR.js')) ?>"></script>
<script src="<?= e(asset('js/qr-image.js') . '?v=' . filemtime(BASE_PATH . '/assets/js/qr-image.js')) ?>"></script>
<script src="<?= e(asset('js/chatbot.js') . '?v=' . filemtime(BASE_PATH . '/assets/js/chatbot.js')) ?>"></script>
</body>
</html>
