<?php
// Thử chính API trong môi trường tạm, giả lập provider và dữ liệu; không sửa config hay gửi yêu cầu bên ngoài.
$base = sys_get_temp_dir() . '/chat_fallback_api_' . bin2hex(random_bytes(8));
$prefix = realpath(sys_get_temp_dir()) . DIRECTORY_SEPARATOR . 'chat_fallback_api_';
if (!str_starts_with($base, $prefix)) throw new RuntimeException('Đường dẫn test không hợp lệ.');
mkdir($base, 0700);
try {
    foreach (['api', 'models', 'config'] as $directory) mkdir($base . '/' . $directory, 0700);
    $api = file_get_contents(__DIR__ . '/../api/chat.php');
    $stubProvider = <<<'PHP'
function call_gemini_api(string $apiKey, string $model, string $systemPrompt, array $history): array
{
    return getenv('CHAT_TEST_MODE') === 'healthy'
        ? ['ok' => true, 'reply' => 'Model operational.']
        : ['ok' => false, 'error' => 'PRIVATE_TEST_PROVIDER_ERROR'];
}

PHP;
    $api = preg_replace('/function call_gemini_api\(.*?\n}\s*(?=\/\*\* Tạo system prompt)/s', $stubProvider, $api, 1, $replacements);
    if ($replacements !== 1) throw new RuntimeException('Không thể cài provider giả trong bản API test.');
    file_put_contents($base . '/api/chat.php', $api);
    copy(__DIR__ . '/../models/ChatFallback.php', $base . '/models/ChatFallback.php');
    $init = <<<'PHP'
<?php
define('BASE_PATH', dirname(__DIR__));
function config(string $key, $default = null) {
    $values = [
        'chatbot.api_key' => getenv('CHAT_TEST_MODE') === 'missing' ? '' : 'fake-test-key',
        'chatbot.model' => 'fake-model',
        'app.debug' => false,
        'app.name' => 'Nhà hàng kiểm thử',
        'contact.hours' => '10:00 - 22:00 (mỗi ngày)',
        'contact.address' => '123 Đường thử',
        'contact.phone' => '0900 000 000',
    ];
    return $values[$key] ?? $default;
}
function current_user(): ?array { return null; }
function csrf_token(): string { return 'test-csrf'; }
PHP;
    file_put_contents($base . '/config/init.php', $init);
    file_put_contents($base . '/config/mailer.php', '<?php');
    $stubs = <<<'PHP'
<?php
class Chat {
    public static function getOrCreateSession(?int $id, string $lang = 'vi'): array { return ['id' => 1, 'language' => $lang, 'handed_to_staff' => 0, 'status' => 'open']; }
    public static function setLanguage(int $id, string $lang): void {}
    public static function addMessage(int $id, string $sender, string $content): void { file_put_contents(getenv('CHAT_TEST_LOG'), json_encode(['sender' => $sender, 'content' => $content], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND); }
    public static function history(int $id, int $limit): array { return [['sender' => 'customer', 'content' => $_POST['message']]]; }
}
class MenuItem { public static function allAvailable(): array { return [['name' => 'Salad thử', 'price' => 40000, 'is_vegetarian' => 1, 'is_featured' => 0, 'category_name' => 'Chay', 'description' => '']]; } }
class Promotion { public static function active(): array { return []; } }
class Reservation { public static function tables(): array { return []; } }
class BookingDraft {
    public static function current(?int $uid, int $sid): ?array { return null; }
    public static function markForReview(?int $uid, int $sid): ?array { return null; }
}
class BookingCollection {
    public static function current(?int $uid, int $sid): ?array { return null; }
    public static function isAvailabilityQuestion(string $message): bool { return false; }
    public static function hasAnySlotSignal(string $message): bool { return false; }
    public static function isBookingIntent(string $message): bool { return false; }
}
class ReservationClaim {}
PHP;
    file_put_contents($base . '/models/Chat.php', $stubs);
    foreach (['MenuItem', 'Promotion', 'Reservation', 'BookingDraft', 'BookingCollection', 'ReservationClaim'] as $name) {
        file_put_contents($base . '/models/' . $name . '.php', '<?php');
    }
    foreach (['missing', 'failed', 'healthy'] as $mode) {
        $log = $base . '/' . $mode . '.jsonl';
        $post = ['action' => 'send', 'message' => 'Nhà hàng mở cửa mấy giờ?', 'lang' => 'vi', 'csrf' => 'test-csrf'];
        $program = 'putenv(' . var_export('CHAT_TEST_MODE=' . $mode, true) . ');'
            . 'putenv(' . var_export('CHAT_TEST_LOG=' . $log, true) . ');'
            . '$_SERVER["REQUEST_METHOD"]="POST"; $_SESSION=[]; $_POST=' . var_export($post, true) . ';'
            . 'require ' . var_export($base . '/api/chat.php', true) . ';';
        $process = proc_open([PHP_BINARY, '-r', $program], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($process)) throw new RuntimeException('Không chạy được API fixture.');
        $output = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exit = proc_close($process);
        $response = json_decode($output, true);
        if ($exit !== 0 || !is_array($response) || empty($response['ok'])) throw new RuntimeException("API fixture {$mode} thất bại: {$error} {$output}");
        $saved = array_map(static fn($line) => json_decode($line, true), file($log, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
        if (count($saved) !== 2 || $saved[0]['sender'] !== 'customer' || $saved[1]['sender'] !== 'bot' || $saved[1]['content'] !== $response['reply']) {
            throw new RuntimeException("API fixture {$mode} không lưu đúng hai tin nhắn.");
        }
        if ($mode !== 'healthy' && (($response['source'] ?? '') !== 'fallback' || !str_contains($response['reply'], '10:00 - 22:00') || str_contains($response['reply'], 'PRIVATE_TEST_PROVIDER_ERROR'))) {
            throw new RuntimeException("API fixture {$mode} không dùng fallback an toàn.");
        }
        if ($mode === 'healthy' && $response['reply'] !== 'Model operational.') throw new RuntimeException('Phản hồi mô hình bình thường bị thay đổi.');
        echo "PASS: API {$mode} trả lời và lưu cả tin khách lẫn bot\n";
    }
} finally {
    $resolved = realpath($base);
    if ($resolved !== false && str_starts_with($resolved, $prefix)) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($resolved, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($files as $file) {
            if ($file->isDir()) rmdir($file->getPathname());
            else unlink($file->getPathname());
        }
        rmdir($resolved);
    }
}
