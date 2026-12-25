<?php
/**
 * Helper gửi email thông báo (hỗ trợ cả SMTP thật lẫn ghi log local khi chưa cấu hình SMTP).
 * Không cần cài Composer/PHPMailer.
 */

function mail_read_response($socket): string
{
    $response = '';
    while ($line = fgets($socket, 515)) {
        $response .= $line;
        if (isset($line[3]) && $line[3] === ' ') {
            break;
        }
    }
    return $response;
}

function mail_send_command($socket, string $cmd, array $expectedCodes): array
{
    fwrite($socket, $cmd . "\r\n");
    $resp = mail_read_response($socket);
    $code = (int) substr($resp, 0, 3);
    if (!in_array($code, $expectedCodes, true)) {
        return ['ok' => false, 'error' => trim($resp)];
    }
    return ['ok' => true, 'response' => $resp];
}

/** Ghi email ra file logs/mail.log để dễ kiểm tra khi demo. */
function mail_log(string $to, string $subject, string $htmlBody, string $status): void
{
    $dir = BASE_PATH . '/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $entry = sprintf(
        "[%s] STATUS=%s | TO=%s | SUBJECT=%s\n%s\n%s\n\n",
        date('Y-m-d H:i:s'),
        $status,
        $to,
        $subject,
        trim(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</li>'], "\n", $htmlBody))),
        str_repeat('-', 60)
    );
    @file_put_contents($dir . '/mail.log', $entry, FILE_APPEND | LOCK_EX);
}

/** Gửi email qua SMTP (STARTTLS/SSL) bằng socket chuẩn của PHP. */
function mail_send_smtp(array $cfg, string $to, string $subject, string $htmlBody): array
{
    $host = (string) ($cfg['host'] ?? '');
    $port = (int) ($cfg['port'] ?? 587);
    $enc  = strtolower((string) ($cfg['encryption'] ?? 'tls'));
    $user = trim((string) ($cfg['username'] ?? ''));
    $pass = preg_replace('/\s+/', '', (string) ($cfg['password'] ?? ''));
    $fromEmail = trim((string) ($cfg['from_email'] ?? $user));
    $fromName  = (string) ($cfg['from_name'] ?? config('app.name', 'Nhà hàng Hương Việt'));

    $remote = ($enc === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
    $socket = @stream_socket_client($remote, $errno, $errstr, 12);
    if (!$socket) {
        return ['ok' => false, 'error' => "Không kết nối được SMTP ($errstr)"];
    }
    stream_set_timeout($socket, 12);

    $greeting = mail_read_response($socket);
    if ((int) substr($greeting, 0, 3) !== 220) {
        fclose($socket);
        return ['ok' => false, 'error' => 'SMTP từ chối kết nối: ' . trim($greeting)];
    }

    $heloHost = gethostname() ?: 'localhost';
    $r = mail_send_command($socket, "EHLO {$heloHost}", [250]);
    if (!$r['ok']) {
        fclose($socket);
        return $r;
    }

    if ($enc === 'tls') {
        $r = mail_send_command($socket, 'STARTTLS', [220]);
        if (!$r['ok']) {
            fclose($socket);
            return $r;
        }
        $crypto = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        if (!$crypto) {
            fclose($socket);
            return ['ok' => false, 'error' => 'Không bật được mã hóa TLS.'];
        }
        $r = mail_send_command($socket, "EHLO {$heloHost}", [250]);
        if (!$r['ok']) {
            fclose($socket);
            return $r;
        }
    }

    if ($user !== '' && $pass !== '') {
        $r = mail_send_command($socket, 'AUTH LOGIN', [334]);
        if (!$r['ok']) { fclose($socket); return $r; }
        $r = mail_send_command($socket, base64_encode($user), [334]);
        if (!$r['ok']) { fclose($socket); return $r; }
        $r = mail_send_command($socket, base64_encode($pass), [235]);
        if (!$r['ok']) { fclose($socket); return $r; }
    }

    $r = mail_send_command($socket, "MAIL FROM:<{$fromEmail}>", [250]);
    if (!$r['ok']) { fclose($socket); return $r; }

    $r = mail_send_command($socket, "RCPT TO:<{$to}>", [250, 251]);
    if (!$r['ok']) { fclose($socket); return $r; }

    $r = mail_send_command($socket, 'DATA', [354]);
    if (!$r['ok']) { fclose($socket); return $r; }

    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $encodedFrom    = '=?UTF-8?B?' . base64_encode($fromName) . '?=';

    $headers = [
        "From: {$encodedFrom} <{$fromEmail}>",
        "To: <{$to}>",
        "Subject: {$encodedSubject}",
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'Date: ' . date('r'),
    ];
    $safeBody = str_replace("\r\n.", "\r\n..", str_replace(["\r\n", "\r", "\n"], "\r\n", $htmlBody));
    $payload = implode("\r\n", $headers) . "\r\n\r\n" . $safeBody . "\r\n.";

    $r = mail_send_command($socket, $payload, [250]);
    mail_send_command($socket, 'QUIT', [221]);
    fclose($socket);

    return $r['ok'] ? ['ok' => true] : $r;
}

/** Hàm gửi email dùng chung toàn hệ thống. */
function send_email(string $to, string $subject, string $htmlBody): array
{
    $to = trim($to);
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Địa chỉ email không hợp lệ.'];
    }

    $cfg  = config('mail', []);
    $mode = strtolower((string) ($cfg['mode'] ?? 'log'));

    if ($mode === 'smtp' && !empty($cfg['host']) && !empty($cfg['username']) && !empty($cfg['password'])) {
        $result = mail_send_smtp($cfg, $to, $subject, $htmlBody);
        mail_log($to, $subject, $htmlBody, $result['ok'] ? 'SMTP_SENT' : ('SMTP_ERROR: ' . $result['error']));
        return $result;
    }

    // Mặc định ghi vào logs/mail.log nếu chưa bật SMTP thật
    mail_log($to, $subject, $htmlBody, 'LOGGED_ONLY');
    return ['ok' => true, 'mode' => 'log'];
}

/** Gửi thông báo khi có đơn đặt bàn mới từ chatbot. */
function notify_reservation_created(array $reservation, ?string $guestEmail = null, string $lang = 'vi'): array
{
    $appName = e(config('app.name', 'Nhà hàng Hương Việt'));
    $adminEmail = (string) config('mail.admin_email', config('contact.email', ''));

    $adminSent = false;
    $guestSent = false;
    // 1. Báo cho quản lý nhà hàng
    if ($adminEmail !== '') {
        $subject = "[{$appName}] Đặt bàn mới #{$reservation['id']} từ Chatbot";
        $body = "<h3>Có yêu cầu đặt bàn mới từ Chatbot</h3>"
              . "<ul>"
              . "<li><strong>Mã đặt bàn:</strong> #{$reservation['id']}</li>"
              . "<li><strong>Khách hàng:</strong> " . e($reservation['guest_name']) . "</li>"
              . "<li><strong>Email:</strong> " . e($guestEmail ?: 'Không cung cấp') . "</li>"
              . "<li><strong>Số điện thoại:</strong> " . e($reservation['guest_phone']) . "</li>"
              . "<li><strong>Bàn dự kiến:</strong> " . e($reservation['table_name']) . " (" . e($reservation['table_area']) . ")</li>"
              . "<li><strong>Số lượng khách:</strong> " . (int) $reservation['party_size'] . "</li>"
              . "<li><strong>Thời gian:</strong> " . e($reservation['reserved_at']) . "</li>"
              . "</ul>"
              . '<p>' . ($reservation['status'] === 'confirmed' ? 'Đơn đã được hệ thống tự xác nhận.' : 'Vui lòng vào trang quản trị để xác minh và xử lý đơn.') . '</p>';
        $result = send_email($adminEmail, $subject, $body);
        $adminSent = $result['ok'] && ($result['mode'] ?? '') !== 'log';
    }

    // 2. Gửi xác nhận cho khách nếu khách có cung cấp email
    if ($guestEmail !== null && trim($guestEmail) !== '') {
        if ($lang === 'en') {
            $subject = "[{$appName}] Reservation Received (#{$reservation['id']})";
            $body = "<h3>Thank you for booking with {$appName}!</h3>"
                  . '<p>' . ($reservation['status'] === 'confirmed' ? 'Your reservation has been confirmed:' : 'Your request is pending staff confirmation:') . '</p>'
                  . "<ul>"
                  . "<li><strong>Code:</strong> #{$reservation['id']}</li>"
                  . "<li><strong>Table:</strong> " . e($reservation['table_name']) . " (" . e($reservation['table_area']) . ")</li>"
                  . "<li><strong>Guests:</strong> " . (int) $reservation['party_size'] . "</li>"
                  . "<li><strong>Time:</strong> " . e($reservation['reserved_at']) . "</li>"
                  . "</ul>";
        } else {
            $subject = "[{$appName}] Xác nhận tiếp nhận đặt bàn #{$reservation['id']}";
            $body = "<h3>Cảm ơn bạn đã đặt bàn tại {$appName}!</h3>"
                  . '<p>' . ($reservation['status'] === 'confirmed' ? 'Đơn đặt bàn của bạn đã được xác nhận:' : 'Chúng tôi đã tiếp nhận yêu cầu đặt bàn, đang chờ nhân viên xác nhận:') . '</p>'
                  . "<ul>"
                  . "<li><strong>Mã đặt bàn:</strong> #{$reservation['id']}</li>"
                  . "<li><strong>Bàn dự kiến:</strong> " . e($reservation['table_name']) . " (" . e($reservation['table_area']) . ")</li>"
                  . "<li><strong>Số khách:</strong> " . (int) $reservation['party_size'] . " người</li>"
                  . "<li><strong>Thời gian:</strong> " . e($reservation['reserved_at']) . "</li>"
                  . "</ul>";
        }
        $result = send_email($guestEmail, $subject, $body);
        $guestSent = $result['ok'] && ($result['mode'] ?? '') !== 'log';
    }
    return ['admin_sent' => $adminSent, 'guest_sent' => $guestSent];
}

/** Gửi thông báo khi khách đổi lịch đặt bàn qua chatbot. */
function notify_reservation_rescheduled(array $reservation, string $oldTime, ?string $guestEmail = null, string $lang = 'vi'): void
{
    $appName = e(config('app.name', 'Nhà hàng Hương Việt'));
    $adminEmail = (string) config('mail.admin_email', config('contact.email', ''));

    if ($adminEmail !== '') {
        $subject = "[{$appName}] Đổi lịch đặt bàn #{$reservation['id']} từ Chatbot";
        $body = "<h3>Khách hàng vừa đổi lịch đặt bàn qua Chatbot</h3>"
              . "<ul>"
              . "<li><strong>Mã đặt bàn:</strong> #{$reservation['id']}</li>"
              . "<li><strong>Khách hàng:</strong> " . e($reservation['guest_name']) . " (" . e($reservation['guest_phone']) . ")</li>"
              . "<li><strong>Thời gian cũ:</strong> " . e($oldTime) . "</li>"
              . "<li><strong>Thời gian mới:</strong> " . e($reservation['reserved_at']) . "</li>"
              . "<li><strong>Bàn dự kiến mới:</strong> " . e($reservation['table_name']) . " (" . e($reservation['table_area']) . ")</li>"
              . "<li><strong>Số khách:</strong> " . (int) $reservation['party_size'] . "</li>"
              . "</ul>";
        send_email($adminEmail, $subject, $body);
    }

    if ($guestEmail !== null && trim($guestEmail) !== '') {
        $subject = $lang === 'en'
            ? "[{$appName}] Reservation Updated (#{$reservation['id']})"
            : "[{$appName}] Xác nhận đổi lịch đặt bàn #{$reservation['id']}";
        $body = $lang === 'en'
            ? "<h3>Your reservation has been updated</h3>"
              . "<p>Booking <strong>#{$reservation['id']}</strong> moved from " . e($oldTime)
              . " to <strong>" . e($reservation['reserved_at']) . "</strong> (Table " . e($reservation['table_name'])
              . ", " . (int) $reservation['party_size'] . " guests).</p>"
            : "<h3>Yêu cầu đổi lịch đặt bàn đã được cập nhật</h3>"
              . "<p>Đơn <strong>#{$reservation['id']}</strong> đã đổi từ " . e($oldTime)
              . " sang <strong>" . e($reservation['reserved_at']) . "</strong> (Bàn " . e($reservation['table_name'])
              . ", " . (int) $reservation['party_size'] . " khách).</p>";
        send_email($guestEmail, $subject, $body);
    }
}

/** Gửi thông báo khi khách hủy đặt bàn qua chatbot. */
function notify_reservation_cancelled(array $reservation, ?string $guestEmail = null, string $lang = 'vi'): void
{
    $appName = e(config('app.name', 'Nhà hàng Hương Việt'));
    $adminEmail = (string) config('mail.admin_email', config('contact.email', ''));

    if ($adminEmail !== '') {
        $subject = "[{$appName}] Hủy đặt bàn #{$reservation['id']} từ Chatbot";
        $body = "<h3>Khách hàng vừa hủy đặt bàn qua Chatbot</h3>"
              . "<ul>"
              . "<li><strong>Mã đặt bàn:</strong> #{$reservation['id']}</li>"
              . "<li><strong>Khách hàng:</strong> " . e($reservation['guest_name']) . " (" . e($reservation['guest_phone']) . ")</li>"
              . "<li><strong>Bàn đã trả:</strong> " . e($reservation['table_name']) . " (" . e($reservation['table_area']) . ")</li>"
              . "<li><strong>Số khách:</strong> " . (int) $reservation['party_size'] . "</li>"
              . "<li><strong>Thời gian đã hủy:</strong> " . e($reservation['reserved_at']) . "</li>"
              . "</ul>";
        send_email($adminEmail, $subject, $body);
    }

    if ($guestEmail !== null && trim($guestEmail) !== '') {
        $subject = $lang === 'en'
            ? "[{$appName}] Reservation Cancelled (#{$reservation['id']})"
            : "[{$appName}] Xác nhận hủy đặt bàn #{$reservation['id']}";
        $body = $lang === 'en'
            ? "<h3>Your reservation has been cancelled</h3>"
              . "<p>Booking <strong>#{$reservation['id']}</strong> on " . e($reservation['reserved_at']) . " has been cancelled.</p>"
            : "<h3>Đặt bàn của bạn đã được hủy</h3>"
              . "<p>Đơn đặt bàn <strong>#{$reservation['id']}</strong> lúc " . e($reservation['reserved_at']) . " đã được hủy thành công.</p>";
        send_email($guestEmail, $subject, $body);
    }
}

/** Gửi thông báo khi khách yêu cầu chuyển sang nhân viên hỗ trợ trực tiếp. */
function notify_staff_handoff(int $sessionId, string $lastMessage, ?array $user = null, string $lang = 'vi', ?string $contactEmail = null, ?string $contactPhone = null): array
{
    $appName = e(config('app.name', 'Nhà hàng Hương Việt'));
    $adminEmail = (string) config('mail.admin_email', config('contact.email', ''));
    if ($adminEmail === '') {
        return ['ok' => false, 'error' => 'Chưa cấu hình email nhân viên.'];
    }

    $who = $user ? ($user['full_name'] . ' (' . $user['email'] . ')') : 'Khách vãng lai';
    $subject = "[{$appName}] Khách cần nhân viên hỗ trợ (Phiên #{$sessionId})";
    $body = "<h3>Yêu cầu gặp nhân viên từ Chatbot</h3>"
          . "<ul>"
          . "<li><strong>Phiên chat:</strong> #{$sessionId}</li>"
          . "<li><strong>Khách hàng:</strong> " . e($who) . "</li>"
          . "<li><strong>Email liên hệ:</strong> " . e($contactEmail ?: 'Không cung cấp') . "</li>"
          . "<li><strong>Số điện thoại:</strong> " . e($contactPhone ?: 'Không cung cấp') . "</li>"
          . "<li><strong>Ngôn ngữ:</strong> " . strtoupper(e($lang)) . "</li>"
          . "<li><strong>Tin nhắn gần nhất:</strong> " . e($lastMessage) . "</li>"
          . "</ul>"
          . "<p>Vui lòng liên hệ khách qua thông tin trên. Phiên chat: <code>index.php?page=admin_chat&amp;session={$sessionId}</code>.</p>";
    return send_email($adminEmail, $subject, $body);
}
