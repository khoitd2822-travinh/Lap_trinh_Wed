<?php
// Kiểm thử kịch bản dự phòng độc lập, không gọi Gemini hoặc gửi email.
function config(string $key, $default = null) {
    return [
        'contact.hours' => '10:00 - 22:00 (mỗi ngày)',
        'contact.address' => '123 Đường ABC',
        'contact.phone' => '0900 000 000',
    ][$key] ?? $default;
}
class MenuItem {
    public static bool $fail = false;
    public static array $items = [
        ['name' => 'Salad rau củ', 'price' => 40000, 'is_vegetarian' => 1],
        ['name' => 'Bò lúc lắc', 'price' => 95000, 'is_vegetarian' => 0],
    ];
    public static function allAvailable(): array { if (self::$fail) throw new RuntimeException('private database error'); return self::$items; }
}
class Promotion {
    public static array $items = [
        ['code' => 'TEST10', 'title' => 'Giảm 10%', 'discount_type' => 'percent', 'discount_value' => 10, 'min_order' => 50000],
        ['code' => 'TEST20K', 'title' => 'Giảm 20.000đ', 'discount_type' => 'amount', 'discount_value' => 20000, 'min_order' => 0],
    ];
    public static function active(): array { return self::$items; }
}
function check(bool $ok, string $message): void {
    if (!$ok) throw new RuntimeException($message);
    echo "PASS: {$message}\n";
}
require __DIR__ . '/../models/ChatFallback.php';

$called = false;
$missing = ChatFallback::resolve('Mấy giờ mở cửa và địa chỉ ở đâu?', 'vi', '', function () use (&$called) {
    $called = true;
    return ['ok' => true, 'reply' => 'Không được gọi'];
});
check(!$called && $missing['source'] === 'fallback', 'missing API key skips provider and uses fallback');
check(str_contains($missing['reply'], '10:00 - 22:00') && str_contains($missing['reply'], '123 Đường ABC'), 'fallback reads configured hours and address');

$failed = ChatFallback::resolve('Có món chay nào?', 'vi', 'fake-test-key', fn() => ['ok' => false, 'error' => 'secret provider detail']);
check($failed['source'] === 'fallback' && str_contains($failed['reply'], 'Salad rau củ') && str_contains($failed['reply'], '40.000đ'), 'provider failure uses vegetarian menu data');
check(!str_contains($failed['reply'], 'Bò lúc lắc') && !str_contains($failed['reply'], 'secret provider detail'), 'fallback excludes non-vegetarian items and provider details');

$exception = ChatFallback::resolve('Khuyến mãi hiện có?', 'vi', 'fake-test-key', function () { throw new RuntimeException('private detail'); });
check($exception['source'] === 'fallback' && str_contains($exception['reply'], 'TEST10') && str_contains($exception['reply'], 'TEST20K') && !str_contains($exception['reply'], 'private detail'), 'provider exception uses active promotions without exposing errors');
check(str_contains($exception['reply'], '10%') && str_contains($exception['reply'], '50.000đ'), 'promotion values and minimum order are preserved');

$emptyModel = ChatFallback::resolve('Thực đơn có gì?', 'vi', 'fake-test-key', fn() => ['ok' => true, 'reply' => '   ']);
check($emptyModel['source'] === 'fallback' && str_contains($emptyModel['reply'], 'Bò lúc lắc'), 'empty model response uses menu fallback');
$success = ChatFallback::resolve('Xin chào', 'vi', 'fake-test-key', fn() => ['ok' => true, 'reply' => 'Chào bạn!']);
check($success['source'] === 'model' && $success['reply'] === 'Chào bạn!', 'healthy model response is preserved');
$unknown = ChatFallback::resolve('Một câu hỏi không xác định', 'vi', '', fn() => []);
check(str_contains($unknown['reply'], 'Gặp nhân viên') && !str_contains($unknown['reply'], 'API key'), 'unknown question gets honest fixed guidance');
$vegan = ChatFallback::resolve('Có món thuần chay không?', 'vi', '', fn() => []);
check(str_contains($vegan['reply'], 'xác minh thành phần') && !str_contains($vegan['reply'], 'Salad rau củ'), 'vegan and allergy questions are referred to staff');
$english = ChatFallback::resolve('What are your opening hours and address?', 'en', '', fn() => []);
check(str_contains($english['reply'], 'Opening hours:') && str_contains($english['reply'], 'Address:'), 'English fallback includes hours and address');
MenuItem::$items = [];
Promotion::$items = [];
check(str_contains(ChatFallback::reply('Có món chay không?', 'vi'), 'chưa có món') && str_contains(ChatFallback::reply('Khuyến mãi?', 'vi'), 'chưa có khuyến mãi'), 'empty menu and promotions are handled');
MenuItem::$fail = true;
$dataError = ChatFallback::resolve('Thực đơn có gì?', 'vi', '', fn() => []);
check($dataError['source'] === 'fallback' && str_contains($dataError['reply'], 'liên hệ nhân viên') && !str_contains($dataError['reply'], 'private database error'), 'restaurant data errors use safe guidance without leaking details');
