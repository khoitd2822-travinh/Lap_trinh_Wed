<?php
// Run inside the web container; uses and drops only its own randomly named test database.
$name = 'chat_workflow_test_' . bin2hex(random_bytes(6));
$root = new PDO('mysql:host=db;charset=utf8mb4', 'root', 'root', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
if (!preg_match('/^chat_workflow_test_[a-f0-9]{12}$/', $name)) throw new RuntimeException('Invalid test database name');
$root->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4");
try {
    $testPdo = new PDO("mysql:host=db;dbname=$name;charset=utf8mb4", 'root', 'root', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
    function db(): PDO { global $testPdo; return $testPdo; }
    function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); echo "PASS: $message\n"; }
    function config(string $key, $default = null) {
        if ($key === 'mail') return ['mode' => 'smtp', 'host' => 'fake', 'username' => 'fake', 'password' => 'fake'];
        if ($key === 'contact.hours') return '10:00 - 22:00 (mỗi ngày)';
        return $default;
    }
    function e($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
    function mail_send_smtp(array $cfg, string $to, string $subject, string $body): array { global $testMail, $testMailCount; $testMailCount = ($testMailCount ?? 0) + 1; $testMail = ['to' => $to, 'body' => $body]; return ['ok' => true]; }
    $testPdo->exec("CREATE TABLE users (id INT UNSIGNED PRIMARY KEY, full_name VARCHAR(100), email VARCHAR(120)) ENGINE=InnoDB");
    $testPdo->exec("CREATE TABLE chat_sessions (id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT, user_id INT UNSIGNED NULL, session_token CHAR(32) UNIQUE, language VARCHAR(2), handed_to_staff TINYINT DEFAULT 0, status VARCHAR(20) DEFAULT 'open') ENGINE=InnoDB");
    $testPdo->exec("CREATE TABLE chat_messages (id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT, session_id INT UNSIGNED, sender VARCHAR(20), content TEXT, created_at DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");
    $testPdo->exec("CREATE TABLE dining_tables (id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT, name VARCHAR(30), area VARCHAR(50), capacity INT, status VARCHAR(20)) ENGINE=InnoDB");
    $testPdo->exec("CREATE TABLE reservations (id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT, user_id INT UNSIGNED NULL, table_id INT UNSIGNED NOT NULL, guest_name VARCHAR(100), guest_phone VARCHAR(20), guest_email VARCHAR(120), party_size INT, reserved_at DATETIME, note VARCHAR(255), status VARCHAR(20), source VARCHAR(20), created_at DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");
    $testPdo->exec("CREATE TABLE categories (id INT PRIMARY KEY, name VARCHAR(50)) ENGINE=InnoDB");
    $testPdo->exec("CREATE TABLE menu_items (id INT PRIMARY KEY, category_id INT, name VARCHAR(100), price DECIMAL(10,0), is_available TINYINT, is_vegetarian TINYINT) ENGINE=InnoDB");
    $testPdo->exec("CREATE TABLE promotions (id INT PRIMARY KEY, code VARCHAR(30), title VARCHAR(100), discount_type VARCHAR(20), discount_value DECIMAL(10,0), min_order DECIMAL(10,0), start_date DATE, end_date DATE, is_active TINYINT, usage_limit INT NULL, used_count INT) ENGINE=InnoDB");
    $testPdo->exec("INSERT INTO categories VALUES (1,'Món chay')");
    $testPdo->exec("INSERT INTO menu_items VALUES (1,1,'Salad kiểm thử',40000,1,1),(2,1,'Món đã ẩn',50000,0,1)");
    $testPdo->exec("INSERT INTO promotions VALUES (1,'TEST10','Ưu đãi kiểm thử','percent',10,50000,DATE_SUB(CURDATE(), INTERVAL 1 DAY),DATE_ADD(CURDATE(), INTERVAL 1 DAY),1,NULL,0)");
    $testPdo->exec(file_get_contents(__DIR__ . '/../database/migrations/20261224_chat_reservations.sql'));
    $testPdo->exec(file_get_contents(__DIR__ . '/../database/migrations/20261224_claim_verification_owner.sql'));
    $testPdo->exec("INSERT INTO users VALUES (1,'Test A','a@example.test'),(2,'Test B','b@example.test')");
    $testPdo->exec("INSERT INTO dining_tables(name,area,capacity,status) VALUES ('T1','A',4,'available'),('T2','A',4,'available'),('T3','A',4,'available'),('T4','A',4,'available'),('T8','A',8,'available')");
    require_once __DIR__ . '/../models/Chat.php';
    require_once __DIR__ . '/../models/Reservation.php';
    require_once __DIR__ . '/../models/BookingDraft.php';
    require_once __DIR__ . '/../models/BookingCollection.php';
    require_once __DIR__ . '/../models/ReservationClaim.php';
    require_once __DIR__ . '/../models/MenuItem.php';
    require_once __DIR__ . '/../models/Promotion.php';
    require_once __DIR__ . '/../models/ChatFallback.php';
    $_SESSION = [];
    $guest = Chat::getOrCreateSession(null);
    $_SESSION['pending_guest_chat_token'] = $guest['session_token'];
    check(!Chat::hasPendingGuestMessages(), 'empty guest conversation does not trigger a sync offer');
    Chat::addMessage((int) $guest['id'], 'customer', 'guest private');
    check(Chat::hasPendingGuestMessages(), 'guest conversation with messages can be offered for sync');
    unset($_SESSION['pending_guest_chat_token']);
    $day = new DateTimeImmutable('+3 days', new DateTimeZone('Asia/Ho_Chi_Minh'));
    $at = $day->setTime(12, 0)->format('Y-m-d H:i:s');
    $seven = $day->setTime(7, 0)->format('Y-m-d H:i:s');
    $open = $day->setTime(10, 0)->format('Y-m-d H:i:s');
    $last = $day->setTime(21, 59)->format('Y-m-d H:i:s');
    $close = $day->setTime(22, 0)->format('Y-m-d H:i:s');
    $webTime = $day->modify('+5 days')->setTime(12, 0)->format('Y-m-d H:i:s');
    $web = Reservation::createFromWeb(null, 'Khách web', '0907654321', 'web@example.test', 8, $webTime);
    check($web['ok'] && $web['reservation']['status'] === 'pending' && $web['claim_code'] === null, 'web guest booking is pending without a chat claim');
    $webId = $web['reservation']['id'];
    $webRow = $testPdo->query("SELECT source FROM reservations WHERE id=" . (int) $webId)->fetch();
    check($webRow['source'] === 'web', 'web booking is recorded with web source');
    $webWorkflow = $testPdo->query("SELECT COUNT(*) FROM reservation_chat_workflow WHERE reservation_id=" . (int) $webId)->fetchColumn();
    check((int) $webWorkflow === 0, 'web booking does not create a chat workflow');
    $webConflict = Reservation::createFromChatbot(null, 'Khách bot', '0907654322', 'bot@example.test', 8, $webTime, '', (int) $guest['id']);
    check(!$webConflict['ok'] && $webConflict['code'] === 'no_table', 'chatbot respects a web booking for the same table and time');
    check(Reservation::review($webId, 2, true, '')['ok'], 'staff can review a web booking without a chat session');
    $invalidWeb = Reservation::createFromWeb(null, 'Khách web', '0907654321', null, 2, $webTime);
    check(!$invalidWeb['ok'] && $invalidWeb['code'] === 'invalid_email', 'web booking uses shared validation');
    check(Reservation::availability(8, $at)['available'], 'eight guests fit exactly at an available eight-seat table');
    $table8 = (int) $testPdo->query("SELECT id FROM dining_tables WHERE name='T8'")->fetchColumn();
    $testPdo->prepare("INSERT INTO reservations (table_id,guest_name,guest_phone,party_size,reserved_at,status,source) VALUES (?, 'Test', '0901234567', 8, ?, 'pending', 'staff')")->execute([$table8, $at]);
    $conflict = Reservation::availability(8, $at);
    check($conflict['ok'] && !$conflict['available'] && $conflict['code'] === 'time_conflict', 'eight-seat table conflict is not described as exceeded capacity');
    $conflictingDraft = BookingDraft::save(['guest_name' => 'Khách', 'guest_phone' => '0901234567', 'guest_email' => 'guest@example.test', 'party_size' => 8, 'reserved_at' => $at], null, null, (int) $guest['id']);
    check(!$conflictingDraft['ok'] && $conflictingDraft['code'] === 'time_conflict', 'draft is not offered for a conflicting eight-seat table');
    $tooLarge = Reservation::availability(9, $at);
    check($tooLarge['ok'] && !$tooLarge['available'] && $tooLarge['code'] === 'no_suitable_capacity', 'oversized group distinguished from a time conflict');
    $variants = [
        '8 khách 12h ngày ' . $day->format('d/m/Y'),
        '8 người 12:00 ' . $day->format('d/m/Y'),
        '12h ngày ' . $day->format('d/m/Y') . ' cho 8 khách',
        '8 12h ngày ' . $day->format('d/m/Y'),
        '19h ngày ' . $day->format('d/m/Y'),
        'Tôi muốn đặt bàn',
    ];
    foreach ($variants as $variant) check(BookingCollection::isBookingIntent($variant), 'booking intent recognized: ' . $variant);
    check(!BookingCollection::isBookingIntent('Nhà hàng mở cửa lúc 19h ngày ' . $day->format('d/m/Y') . ' không?'), 'opening-hours question is not treated as a booking');
    check(BookingCollection::isAvailabilityQuestion('rồi có được hay không') && BookingCollection::isAvailabilityQuestion('còn bàn không ạ?'), 'follow-up availability questions recognized');
    check(BookingCollection::hasAnySlotSignal('8 khách được không') && !BookingCollection::hasSlotSignals('8 khách được không'), 'single-field correction is distinguished from a plain follow-up');
    $oldHistory = [
        ['sender' => 'customer', 'content' => '8 khách 12h ngày ' . $day->format('d/m/Y')],
        ['sender' => 'bot', 'content' => 'Đang kiểm tra'],
        ['sender' => 'customer', 'content' => 'rồi có được hay không'],
    ];
    $recovered = BookingCollection::recoverPreviousSlot($oldHistory, null, null, (int) $guest['id']);
    check(($recovered['party_size'] ?? 0) === 8 && ($recovered['reserved_at'] ?? '') === $at, 'follow-up recovers the immediately preceding customer slot');
    $repeatedHistory = $oldHistory;
    $repeatedHistory[] = ['sender' => 'bot', 'content' => 'Xin chờ'];
    $repeatedHistory[] = ['sender' => 'customer', 'content' => 'rồi được không'];
    $recoveredAgain = BookingCollection::recoverPreviousSlot($repeatedHistory, null, null, (int) $guest['id']);
    check(($recoveredAgain['reserved_at'] ?? '') === $at, 'recovery skips repeated availability follow-ups');
    $followup = BookingCollection::respond($recovered, null, 'vi', true);
    check(str_contains($followup['reply'], 'không còn bàn phù hợp') && !str_contains($followup['reply'], 'đang kiểm tra'), 'follow-up returns actual conflict rather than promising a later check');
    $unrelatedHistory = [
        ['sender' => 'customer', 'content' => '8 khách 12h ngày ' . $day->format('d/m/Y')],
        ['sender' => 'customer', 'content' => 'Tôi muốn xem món chay'],
        ['sender' => 'customer', 'content' => 'rồi có được hay không'],
    ];
    check(BookingCollection::recoverPreviousSlot($unrelatedHistory, null, null, (int) $guest['id']) === null, 'recovery does not reuse an older slot across an unrelated customer turn');
    $availableState = BookingCollection::start(null, null, (int) $guest['id']);
    $availableState = BookingCollection::apply($availableState, '8 khách 19h ngày ' . $day->format('d/m/Y'));
    $availableState['last_asked'] = 'name';
    $unchanged = BookingCollection::apply($availableState, 'rồi có được hay không');
    check(empty($unchanged['guest_name']), 'availability follow-up is not mistaken for the guest name');
    $updatedParty = BookingCollection::apply($availableState, '4 khách được không');
    check((int) $updatedParty['party_size'] === 4 && $updatedParty['reserved_at'] === $availableState['reserved_at'], 'availability question with a new guest count updates the count before checking');
    $availableReply = BookingCollection::respond($unchanged, null, 'vi', true);
    check(str_contains($availableReply['reply'], 'có bàn phù hợp') && str_contains($availableReply['reply'], 'chưa được giữ'), 'available result explicitly states the table is not held');
    $state = BookingCollection::start(null, null, (int) $guest['id']);
    $separate = $state;
    $separate['last_asked'] = 'party_size';
    $separate = BookingCollection::apply($separate, '8');
    check(($separate['party_size'] ?? 0) === 8, 'bare guest count is understood when asked');
    $separate['last_asked'] = 'identity';
    $separate = BookingCollection::apply($separate, 'Nghĩa Tin Bò Biết Bay');
    check(($separate['guest_name'] ?? '') === 'Nghĩa Tin Bò Biết Bay', 'name can be provided separately from phone');
    $separate = BookingCollection::apply($separate, 'ngày mai lúc 19h');
    $tomorrow = (new DateTimeImmutable('tomorrow', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
    check(($separate['reserved_at'] ?? '') === $tomorrow . ' 19:00:00', 'tomorrow and explicit time are interpreted in Vietnam time');
    $state = BookingCollection::apply($state, '8 19h ngày ' . $day->format('d/m/Y'));
    check(($state['party_size'] ?? 0) === 8 && ($state['reserved_at'] ?? '') === $day->setTime(19, 0)->format('Y-m-d H:i:s'), 'guest count and arrival time captured together');
    $ambiguous = BookingCollection::apply($state, 'đổi sang 7h');
    check(empty($ambiguous['reserved_at']) && empty($ambiguous['booking_time']), 'ambiguous seven o’clock does not reuse the old time');
    $question = BookingCollection::respond($state, null, 'vi');
    check(str_contains($question['reply'], 'email'), 'collection asks for missing email first');
    $state = BookingCollection::current(null, (int) $guest['id']);
    $state = BookingCollection::apply($state, 'guest@example.test');
    $question = BookingCollection::respond($state, null, 'vi');
    check(str_contains($question['reply'], 'họ tên') && !str_contains($question['reply'], 'số lượng khách'), 'supplied time and party size are not requested again');
    $state = BookingCollection::current(null, (int) $guest['id']);
    $state = BookingCollection::apply($state, 'Nghĩa Tin Bò Biết Bay 0123456789');
    $result = BookingCollection::respond($state, null, 'vi');
    check(($result['booking_preview']['guest_name'] ?? '') === 'Nghĩa Tin Bò Biết Bay' && (int) ($result['booking_preview']['party_size'] ?? 0) === 8 && ($result['booking_preview']['reserved_at'] ?? '') === $day->setTime(19, 0)->format('Y-m-d H:i:s'), 'multi-turn details produce correct preview without creating a reservation');
    check(Reservation::validateBooking('Bò Biết Bay', '0901234567', 'guest@example.test', 2, $open)['ok'], 'opening time accepted');
    check(Reservation::validateBooking('Bò Biết Bay', '0901234567', 'guest@example.test', 2, $last)['ok'], 'time just before closing accepted without invented cutoff');
    check(!Reservation::validateBooking('Bò Biết Bay', '0901234567', 'guest@example.test', 2, $close)['ok'], 'closing time rejected');
    $early = Reservation::createFromChatbot(null, 'Bò Biết Bay', '0901234567', 'guest@example.test', 2, $seven, '', (int) $guest['id']);
    check(!$early['ok'] && $early['code'] === 'outside_hours', 'seven in the morning rejected before creating booking');
    $fields = ['guest_name' => 'Bò Biết Bay', 'guest_phone' => '0901234567', 'guest_email' => 'guest@example.test', 'party_size' => 2, 'reserved_at' => $at];
    $saved = BookingDraft::save($fields, null, null, (int) $guest['id']);
    check($saved['ok'] && $saved['draft']['guest_name'] === 'Bò Biết Bay', 'guest name preserved as booking data');
    $original = $saved['draft'];
    $stale = BookingDraft::markForReview(null, (int) $guest['id']);
    check($stale['needs_review'] && !BookingDraft::matches($stale, $original['revision']), 'new message invalidates old draft revision');
    $fields['reserved_at'] = $seven;
    $invalidEdit = BookingDraft::save($fields, null, null, (int) $guest['id']);
    check(!$invalidEdit['ok'] && BookingDraft::current(null, (int) $guest['id'])['needs_review'], 'invalid edit keeps previous draft blocked');
    $fields['reserved_at'] = $open;
    $edited = BookingDraft::save($fields, null, null, (int) $guest['id']);
    check($edited['ok'] && !$edited['draft']['needs_review'] && $edited['draft']['guest_name'] === 'Bò Biết Bay' && BookingDraft::matches($edited['draft'], $edited['draft']['revision']), 'valid edit creates a fresh confirmable draft');
    $accountData = ['full_name' => 'Tên tài khoản', 'phone' => '0901234567', 'email' => 'account@example.test'];
    $accountDraft = BookingDraft::save($fields, $accountData, 1, (int) $guest['id']);
    check($accountDraft['ok'] && $accountDraft['draft']['guest_name'] === 'Tên tài khoản' && $accountDraft['draft']['guest_email'] === 'account@example.test', 'signed-in guest identity comes from account, not edit input');
    $missingEmail = Reservation::createFromChatbot(null, 'Khach', '0901234567', null, 2, $at, '', (int) $guest['id']);
    check(!$missingEmail['ok'] && $missingEmail['code'] === 'invalid_email', 'guest booking requires an email address');
    $_SESSION['pending_guest_chat_token'] = $guest['session_token'];
    check(!Chat::hasPendingGuestClaim(), 'no QR offer for a conversation without a booking');
    $guestBooking = Reservation::createFromChatbot(null, 'Khach', '0901234567', 'guest@example.test', 2, $at, '', (int) $guest['id']);
    check($guestBooking['ok'] && $guestBooking['reservation']['status'] === 'pending' && strlen($guestBooking['claim_code']) === 48, 'guest booking is pending and has claim code');
    check(Chat::hasPendingGuestClaim(), 'active guest booking enables QR sync offer');
    unset($_SESSION['pending_guest_chat_token']);
    $accountChat = Chat::getOrCreateSession(1);
    check(!empty($_SESSION['pending_guest_chat_token']) && (int) $accountChat['id'] !== (int) $guest['id'], 'guest conversation not automatically attached');
    check(Chat::timeline(1, (int) $accountChat['id']) === [], 'account cannot see guest chat before consent');
    check(Chat::attachPendingGuest(1), 'guest conversation can be attached after consent');
    check(count(Chat::timeline(1, (int) $accountChat['id'])) === 1, 'attached conversation visible to account');
    $start = ReservationClaim::start($guestBooking['claim_code'], 1);
    check($start['ok'] && $testMail['to'] === 'guest@example.test', 'verification sent only to original email');
    $resume = ReservationClaim::start($guestBooking['claim_code'], 1);
    check($resume['ok'] && !empty($resume['reused']) && $testMailCount === 1, 'returning to sync reuses unexpired verification without another email');
    preg_match('/<strong>([0-9]{6})<\/strong>/', $testMail['body'], $matches);
    $otp = $matches[1] ?? '';
    check($otp !== '' && !ReservationClaim::verify($otp, 2)['ok'], 'verification bound to requesting account');
    $wrongOtp = $otp === '000000' ? '111111' : '000000';
    check(!ReservationClaim::verify($wrongOtp, 1)['ok'], 'wrong verification code rejected');
    check(ReservationClaim::verify($otp, 1)['ok'], 'correct code binds guest booking');
    check(!ReservationClaim::verify($otp, 1)['ok'], 'claim code cannot be reused');
    $review = Reservation::review($guestBooking['reservation']['id'], 2, false, 'Không còn phục vụ');
    check($review['ok'] && str_contains($review['message'], 'Không còn phục vụ'), 'rejection records reason and notifies chat');
    $accountBooking = Reservation::createFromChatbot(1, 'Test A', '0901234567', 'a@example.test', 2, $at, '', (int) $accountChat['id']);
    check($accountBooking['ok'] && $accountBooking['reservation']['status'] === 'confirmed', 'account booking automatically confirmed');
    $near = (new DateTimeImmutable($at))->modify('+1 hour')->format('Y-m-d H:i:s');
    $second = Reservation::createFromChatbot(1, 'Test A', '0901234567', 'a@example.test', 2, $near, '', (int) $accountChat['id']);
    check($second['ok'] && $second['overlap'] && $second['reservation']['status'] === 'pending', 'nearby second booking requires staff review');
    check(!Reservation::review($accountBooking['reservation']['id'], 2, false, '', true)['ok'], 'staff cancellation requires reason');
    $cancel = Reservation::review($accountBooking['reservation']['id'], 2, false, 'Khách đã xác minh yêu cầu hủy', true);
    check($cancel['ok'] && str_contains($cancel['message'], 'được nhân viên hủy'), 'verified staff cancellation records reason and notifies chat');
    check(count(Chat::timeline(2, (int) $accountChat['id'])) === 0, 'other account cannot read chat');
    $_SESSION = [];
    $otherGuest = Chat::getOrCreateSession(null);
    Chat::addMessage((int) $otherGuest['id'], 'customer', 'another guest conversation');
    $completedBooking = Reservation::createFromChatbot(null, 'Khách khác', '0901234568', 'another@example.test', 2, $day->setTime(16, 0)->format('Y-m-d H:i:s'), '', (int) $otherGuest['id']);
    check($completedBooking['ok'], 'additional guest booking created in isolated test database');
    $_SESSION['pending_guest_chat_token'] = $otherGuest['session_token'];
    $testPdo->prepare("UPDATE reservations SET status='completed' WHERE id=?")->execute([$completedBooking['reservation']['id']]);
    check(!Chat::hasPendingGuestClaim(), 'completed booking no longer offers QR sync');
    check(!ReservationClaim::start($completedBooking['claim_code'], 1)['ok'], 'completed booking QR cannot start verification');
    $_SESSION = [];
    $fallbackSession = Chat::getOrCreateSession(null);
    $question = 'Nhà hàng có món chay nào?';
    Chat::addMessage((int) $fallbackSession['id'], 'customer', $question);
    $fallback = ChatFallback::resolve($question, 'vi', '', fn() => ['ok' => true, 'reply' => 'not called']);
    Chat::addMessage((int) $fallbackSession['id'], 'bot', $fallback['reply']);
    $fallbackHistory = Chat::history((int) $fallbackSession['id'], 10);
    check(count($fallbackHistory) === 2 && $fallbackHistory[0]['content'] === $question && $fallbackHistory[1]['sender'] === 'bot' && str_contains($fallbackHistory[1]['content'], 'Salad kiểm thử') && !str_contains($fallbackHistory[1]['content'], 'Món đã ẩn'), 'fallback and customer message persist using available menu data');
    $failed = ChatFallback::resolve('Có khuyến mãi gì?', 'vi', 'fake-test-key', fn() => ['ok' => false, 'error' => 'private provider error']);
    Chat::addMessage((int) $fallbackSession['id'], 'customer', 'Có khuyến mãi gì?');
    Chat::addMessage((int) $fallbackSession['id'], 'bot', $failed['reply']);
    $fallbackHistory = Chat::history((int) $fallbackSession['id'], 10);
    check(count($fallbackHistory) === 4 && str_contains($fallbackHistory[3]['content'], 'TEST10') && !str_contains($fallbackHistory[3]['content'], 'private provider error'), 'provider-error fallback persists without leaking technical details');
} finally {
    $root->exec("DROP DATABASE `$name`");
}
