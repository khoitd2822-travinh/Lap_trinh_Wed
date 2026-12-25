<?php
/** Các thông tin đặt bàn đang thu thập, chưa phải đơn hoặc bản nháp xác nhận. */
class BookingCollection
{
    private const FIELDS = ['guest_name', 'guest_phone', 'guest_email', 'party_size', 'reserved_at'];

    public static function current(?int $userId, int $sessionId): ?array
    {
        $state = $_SESSION['booking_collection'] ?? null;
        return is_array($state) && ($state['user_id'] ?? null) === $userId && (int) ($state['session_id'] ?? 0) === $sessionId ? $state : null;
    }

    public static function start(?array $user, ?int $userId, int $sessionId): array
    {
        $state = ['user_id' => $userId, 'session_id' => $sessionId, 'last_asked' => ''];
        if ($user) {
            $state['guest_name'] = (string) $user['full_name'];
            $state['guest_phone'] = (string) ($user['phone'] ?? '');
            $state['guest_email'] = (string) $user['email'];
        }
        return $_SESSION['booking_collection'] = $state;
    }

    /** Khôi phục lượt khách gần nhất có thông tin, bỏ qua câu hỏi nối tiếp thuần túy. */
    public static function recoverPreviousSlot(array $history, ?array $user, ?int $userId, int $sessionId): ?array
    {
        $currentSkipped = false;
        foreach (array_reverse($history) as $entry) {
            if (($entry['sender'] ?? '') !== 'customer') continue;
            if (!$currentSkipped) {
                $currentSkipped = true;
                continue;
            }
            $previous = (string) ($entry['content'] ?? '');
            if (self::isOtherTopic($previous)) return null;
            if (self::isAvailabilityQuestion($previous) && !self::hasAnySlotSignal($previous)) continue;
            if (!self::hasSlotSignals($previous)) return null;
            return self::apply(self::start($user, $userId, $sessionId), $previous);
        }
        return null;
    }

    public static function isBookingIntent(string $message): bool
    {
        if (preg_match('/đặt\s*bàn|giữ\s*bàn|còn\s*bàn|còn\s*chỗ|bàn\s*trống|book\s*(?:a\s*)?table|reserv(?:e|ation)/iu', $message)) return true;
        return !self::isOtherTopic($message) && self::hasSlotSignals($message);
    }

    /** Có ít nhất hai dấu hiệu đặt bàn độc lập, không phụ thuộc thứ tự diễn đạt. */
    public static function hasSlotSignals(string $message): bool
    {
        return self::slotSignalCount($message) >= 2;
    }

    public static function hasAnySlotSignal(string $message): bool
    {
        return self::slotSignalCount($message) > 0;
    }

    private static function slotSignalCount(string $message): int
    {
        $party = (bool) preg_match('/(?<!\d)\d{1,2}\s*(?:khách|người|guests?|people|persons?)(?!\pL)|^\s*\d{1,2}\s+(?=\d{1,2}\s*(?:h|giờ|:))/iu', $message);
        $time = (bool) preg_match('/(?<![\d\/])\d{1,2}\s*(?:h|giờ|:)\s*\d{0,2}/iu', $message);
        $date = (bool) preg_match('/(?<!\d)(?:\d{1,2}[\/\-]\d{1,2}(?:[\/\-]\d{4})?|\d{4}-\d{2}-\d{2})(?!\d)|ngày\s*(?:mai|kia)|hôm\s*nay|tomorrow|today/iu', $message);
        return (int) $party + (int) $time + (int) $date;
    }

    /** Chỉ xem câu hỏi chung là hỏi lịch khi đã có ngữ cảnh đặt bàn. */
    public static function isAvailabilityQuestion(string $message): bool
    {
        return (bool) preg_match('/còn\s*(?:bàn|chỗ)|bàn\s*trống|có\s*được\s*(?:hay\s*)?không|được\s*(?:hay\s*)?(?:không|chưa)|kiểm\s*tra\s*(?:bàn|chỗ)|available\s*(?:table|seat)|is\s*(?:it|there)\s*available/iu', $message);
    }

    public static function isOtherTopic(string $message): bool
    {
        return (bool) preg_match('/gặp\s*nhân\s*viên|talk\s*to\s*staff|nhân\s*viên\s*liên\s*hệ|thực\s*đơn|tư\s*vấn\s*món|món\s*(?:chay|gì|ngon|nổi\s*bật)|khuyến\s*mãi|promotions?|địa\s*chỉ|mở\s*cửa/iu', $message);
    }

    /** Đọc các thông tin rõ ràng khách vừa cung cấp; không đoán giờ mơ hồ hoặc năm quá khứ. */
    public static function apply(array $state, string $message, array $proposed = []): array
    {
        $text = trim($message);
        if (self::isAvailabilityQuestion($text) && !self::hasAnySlotSignal($text)) return $_SESSION['booking_collection'] = $state;
        $lockedContact = ($state['user_id'] ?? null) !== null ? array_intersect_key($state, array_flip(['guest_name', 'guest_phone', 'guest_email'])) : null;
        $withoutEmail = $text;
        $seenEmail = false;
        if (preg_match('/[\pL\pN.!#$%&\x27*+\/=?^_`{|}~-]+@[\pL\pN.-]+\.[\pL]{2,}/u', $text, $m)) {
            $withoutEmail = str_replace($m[0], ' ', $text);
            if (filter_var($m[0], FILTER_VALIDATE_EMAIL)) {
                $state['guest_email'] = $m[0];
                $seenEmail = true;
            }
        }
        $withoutPhone = $withoutEmail;
        $seenPhone = false;
        if (preg_match('/(?<![\d\/])(?:\+?\d[\d .()-]{6,20}\d)(?![\d\/])/u', $withoutEmail, $m)) {
            $digits = preg_replace('/\D+/', '', $m[0]);
            if (strlen($digits) >= 8 && strlen($digits) <= 15) {
                $state['guest_phone'] = trim($m[0]);
                $withoutPhone = str_replace($m[0], ' ', $withoutEmail);
                $seenPhone = true;
            }
        }
        if (preg_match('/(?<!\d)(\d{1,2})\s*(?:khách|người|guests?|people|persons?)(?!\pL)/iu', $text, $m)
            || preg_match('/^\s*(\d{1,2})\s+(?=\d{1,2}\s*(?:h|giờ|:))/iu', $text, $m)) {
            $state['party_size'] = (int) $m[1];
        } elseif (($state['last_asked'] ?? '') === 'party_size' && preg_match('/^\s*(\d{1,2})\s*$/u', $text, $m)) {
            $state['party_size'] = (int) $m[1];
        }
        $name = null;
        if (preg_match('/(?:tên\s*(?:tôi|mình|em|anh|chị)?\s*(?:là|:)|(?:my\s+name\s+is))\s*([^,;\n]+)/iu', $withoutPhone, $m)) {
            $name = trim($m[1]);
        } elseif (($state['last_asked'] ?? '') === 'identity' && $seenPhone) {
            $name = trim(preg_replace('/\b(?:sđt|sdt|điện thoại|phone|email)\b\s*[:=-]?/iu', ' ', $withoutPhone), " \t\n\r\0\x0B,;:-");
        } elseif (in_array($state['last_asked'] ?? '', ['name', 'identity'], true) && !$seenEmail && !$seenPhone) {
            $name = trim($text, " \t\n\r\0\x0B,;:-");
        }
        if ($name !== null && $name !== '' && !preg_match('/\d|@/u', $name)) {
            $state['guest_name'] = $name;
        }

        $date = null;
        $tz = new DateTimeZone('Asia/Ho_Chi_Minh');
        $now = new DateTimeImmutable('now', $tz);
        if (preg_match('/(?<!\d)(\d{4})-(\d{2})-(\d{2})(?!\d)/u', $text, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            $date = $m[0];
        } elseif (preg_match('/(?<!\d)(\d{1,2})[\/\-](\d{1,2})(?:[\/\-](\d{4}))?(?!\d)/u', $text, $m)) {
            $year = !empty($m[3]) ? (int) $m[3] : (int) $now->format('Y');
            if (checkdate((int) $m[2], (int) $m[1], $year)) $date = sprintf('%04d-%02d-%02d', $year, $m[2], $m[1]);
        } elseif (preg_match('/\b(?:ngày\s*kia|day\s*after\s*tomorrow)\b/iu', $text)) {
            $date = $now->modify('+2 days')->format('Y-m-d');
        } elseif (preg_match('/\b(?:ngày\s*mai|tomorrow)\b/iu', $text)) {
            $date = $now->modify('+1 day')->format('Y-m-d');
        } elseif (preg_match('/\b(?:hôm\s*nay|today)\b/iu', $text)) {
            $date = $now->format('Y-m-d');
        }
        $hour = null;
        $hasTime = (bool) preg_match('/(?<![\d\/])(\d{1,2})\s*(?:h|giờ|:)\s*(\d{1,2})?\s*(sáng|trưa|chiều|tối|am|pm)?/iu', $text, $m);
        if ($hasTime) {
            $h = (int) $m[1];
            $minute = isset($m[2]) && $m[2] !== '' ? (int) $m[2] : 0;
            $period = mb_strtolower($m[3] ?? '', 'UTF-8');
            if ($h >= 1 && $h <= 11 && in_array($period, ['chiều', 'tối', 'pm'], true)) $h += 12;
            if ($h === 12 && in_array($period, ['sáng', 'am'], true)) $h = 0;
            if ($h <= 23 && $minute <= 59 && !($h >= 1 && $h <= 11 && $period === '')) $hour = sprintf('%02d:%02d:00', $h, $minute);
        }
        if ($hasTime && $hour === null) unset($state['booking_time'], $state['reserved_at']);
        if ($date !== null) $state['booking_date'] = $date;
        if ($hour !== null) $state['booking_time'] = $hour;
        if ($date !== null || $hour !== null) {
            unset($state['reserved_at']);
            if (!empty($state['booking_date']) && !empty($state['booking_time'])) $state['reserved_at'] = $state['booking_date'] . ' ' . $state['booking_time'];
        }

        // Gemini chỉ đề xuất trường còn thiếu; dữ liệu rõ ràng và thông tin đã lưu không bị ghi đè.
        foreach (self::FIELDS as $field) {
            if (!empty($state[$field]) || !isset($proposed[$field]) || !is_scalar($proposed[$field])) continue;
            $value = trim((string) $proposed[$field]);
            if ($value === '' || $value === '0') continue;
            if ($field === 'guest_email' && (!$seenEmail || !filter_var($value, FILTER_VALIDATE_EMAIL))) continue;
            if ($field === 'guest_phone' && !$seenPhone) continue;
            if ($field === 'guest_name' && ($state['last_asked'] ?? '') !== 'identity' && !preg_match('/tên|name/iu', $text)) continue;
            if ($field === 'party_size' && !preg_match('/khách|người|guests?|people|^\s*\d{1,2}\s+\d{1,2}\s*(?:h|:)/iu', $text)) continue;
            if ($field === 'reserved_at' && ($date === null || $hour === null)) continue;
            $state[$field] = $field === 'party_size' ? (int) $value : $value;
        }
        if ($lockedContact !== null) $state = array_replace($state, $lockedContact);
        return $_SESSION['booking_collection'] = $state;
    }

    public static function forget(): void
    {
        unset($_SESSION['booking_collection']);
    }

    /** Chỉ server quyết định hỏi tiếp, tình trạng bàn và tạo bản nháp. */
    public static function respond(array $state, ?array $user, string $lang, bool $availabilityQuestion = false): array
    {
        if ($user) {
            $state['guest_name'] = (string) $user['full_name'];
            $state['guest_phone'] = (string) ($user['phone'] ?? '');
            $state['guest_email'] = (string) $user['email'];
        }
        $en = $lang === 'en';
        $party = (int) ($state['party_size'] ?? 0);
        $time = (string) ($state['reserved_at'] ?? '');
        if ($availabilityQuestion && ($party < 1 || $time === '')) {
            $state['last_asked'] = $party < 1 ? 'party_size' : 'time';
            $_SESSION['booking_collection'] = $state;
            $reply = $party < 1 && $time === '' ? 'Bạn cho mình số khách và ngày giờ đến để kiểm tra bàn nhé.'
                : ($party < 1 ? 'Bạn cho mình số khách để kiểm tra bàn nhé.' : 'Bạn cho mình ngày và giờ đến để kiểm tra bàn nhé.');
            return ['reply' => $reply, 'booking_preview' => null];
        }
        $availabilityNotice = '';
        if ($party > 0 && $time !== '') {
            $availability = Reservation::availability($party, $time);
            if (!$availability['ok'] || !$availability['available']) {
                $state['last_asked'] = 'time';
                $_SESSION['booking_collection'] = $state;
                return ['reply' => $availability['error'], 'booking_preview' => null];
            }
            if ($availabilityQuestion) {
                $availabilityNotice = 'Hiện có bàn phù hợp với số khách và thời gian bạn chọn. Đây là kết quả tại thời điểm kiểm tra, bàn chưa được giữ. ';
            }
        } elseif ($party > 20) {
            $state['last_asked'] = 'party_size';
            $_SESSION['booking_collection'] = $state;
            return ['reply' => 'Số lượng khách phải từ 1 đến 20 người. Vui lòng cho mình số lượng phù hợp.', 'booking_preview' => null];
        }
        if (empty($state['guest_email'])) {
            $state['last_asked'] = 'email';
            $reply = $en ? 'Please provide an email address for your reservation.' : 'Bạn vui lòng cho mình email để nhà hàng liên hệ và hỗ trợ nhận lại đơn nhé.';
        } elseif (empty($state['guest_name']) || empty($state['guest_phone'])) {
            if ($user && empty($state['guest_phone'])) {
                $state['last_asked'] = 'phone';
                $reply = 'Vui lòng cập nhật số điện thoại trong hồ sơ trước khi đặt bàn.';
            } elseif (empty($state['guest_name']) && empty($state['guest_phone'])) {
                $state['last_asked'] = 'identity';
                $reply = $en ? 'Please provide your name and phone number.' : 'Bạn vui lòng cho mình họ tên và số điện thoại để nhà hàng liên hệ nhé.';
            } elseif (empty($state['guest_name'])) {
                $state['last_asked'] = 'name';
                $reply = $en ? 'Please provide your name.' : 'Bạn vui lòng cho mình họ tên nhé.';
            } else {
                $state['last_asked'] = 'phone';
                $reply = $en ? 'Please provide your phone number.' : 'Bạn vui lòng cho mình số điện thoại nhé.';
            }
        } elseif ($party < 1) {
            $state['last_asked'] = 'party_size';
            $reply = $en ? 'How many guests will be joining?' : 'Bạn cho mình biết số lượng khách nhé.';
        } elseif ($time === '') {
            $state['last_asked'] = 'time';
            $reply = $en ? 'Please provide your arrival date and time, including AM or PM.' : 'Bạn cho mình biết ngày và giờ đến, kèm sáng hoặc tối nếu giờ chưa rõ nhé.';
        } else {
            $saved = BookingDraft::save($state, $user, $state['user_id'], (int) $state['session_id']);
            if (!$saved['ok']) {
                $state['last_asked'] = '';
                $_SESSION['booking_collection'] = $state;
                return ['reply' => $saved['error'], 'booking_preview' => null];
            }
            self::forget();
            return ['reply' => $en ? 'Please review and confirm. Your request has not been created yet.' : $availabilityNotice . 'Vui lòng kiểm tra thông tin và bấm xác nhận bên dưới. Yêu cầu chưa được tạo.', 'booking_preview' => $saved['draft']];
        }
        $_SESSION['booking_collection'] = $state;
        return ['reply' => $availabilityNotice . $reply, 'booking_preview' => null];
    }
}
