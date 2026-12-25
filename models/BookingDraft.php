<?php
/** Bản nháp chỉ thuộc phiên hiện tại; mỗi lần thay đổi phải xác nhận lại. */
class BookingDraft
{
    public static function current(?int $userId, int $sessionId): ?array
    {
        $draft = $_SESSION['pending_booking'] ?? null;
        if (!is_array($draft) || ($draft['user_id'] ?? null) !== $userId || (int) ($draft['session_id'] ?? 0) !== $sessionId) return null;
        if (empty($draft['revision'])) {
            $draft['revision'] = bin2hex(random_bytes(16));
            $draft['needs_review'] = true;
            $_SESSION['pending_booking'] = $draft;
        }
        return $draft;
    }

    public static function markForReview(?int $userId, int $sessionId): ?array
    {
        $draft = self::current($userId, $sessionId);
        if (!$draft) return null;
        $draft['revision'] = bin2hex(random_bytes(16));
        $draft['needs_review'] = true;
        return $_SESSION['pending_booking'] = $draft;
    }

    public static function save(array $input, ?array $user, ?int $userId, int $sessionId): array
    {
        $draft = [
            'guest_name' => $user ? (string) $user['full_name'] : trim((string) ($input['guest_name'] ?? '')),
            'guest_phone' => $user ? trim((string) ($user['phone'] ?? '')) : trim((string) ($input['guest_phone'] ?? '')),
            'guest_email' => $user ? (string) $user['email'] : trim((string) ($input['guest_email'] ?? '')),
            'party_size' => (int) ($input['party_size'] ?? 0),
            'reserved_at' => str_replace('T', ' ', trim((string) ($input['reserved_at'] ?? ''))),
            'note' => mb_substr(trim((string) ($input['note'] ?? '')), 0, 255, 'UTF-8'),
            'user_id' => $userId,
            'session_id' => $sessionId,
        ];
        if ($user && $draft['guest_phone'] === '') return ['ok' => false, 'error' => 'Vui lòng cập nhật số điện thoại trong hồ sơ trước khi đặt bàn.'];
        $validation = Reservation::validateBooking($draft['guest_name'], $draft['guest_phone'], $draft['guest_email'], $draft['party_size'], $draft['reserved_at']);
        if (!$validation['ok']) return $validation;
        $availability = Reservation::availability($draft['party_size'], $draft['reserved_at']);
        if (!$availability['ok'] || !$availability['available']) {
            return ['ok' => false, 'code' => $availability['code'] ?? 'no_table', 'error' => $availability['error']];
        }
        $draft['reserved_at'] = $validation['datetime']->format('Y-m-d H:i:s');
        $draft['revision'] = bin2hex(random_bytes(16));
        $draft['needs_review'] = false;
        $_SESSION['pending_booking'] = $draft;
        return ['ok' => true, 'draft' => $draft];
    }

    public static function matches(?array $draft, mixed $revision): bool
    {
        return $draft !== null && is_string($revision) && isset($draft['revision'])
            && hash_equals($draft['revision'], $revision);
    }
}
