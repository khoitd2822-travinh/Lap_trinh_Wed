<?php
/** Kịch bản dự phòng không phụ thuộc vào mô hình ngôn ngữ. */
class ChatFallback
{
    /** $provider trả về ['ok' => bool, 'reply' => string]; chỉ gọi khi có key. */
    public static function resolve(string $message, string $lang, string $apiKey, callable $provider): array
    {
        if (trim($apiKey) !== '') {
            try {
                $result = $provider();
                if (is_array($result) && !empty($result['ok']) && is_string($result['reply'] ?? null) && trim($result['reply']) !== '') {
                    return ['source' => 'model', 'reply' => trim($result['reply'])];
                }
            } catch (Throwable $ex) {
                // Không đưa exception, khóa API hoặc nội dung kỹ thuật vào cuộc trò chuyện.
            }
        }
        try {
            $reply = self::reply($message, $lang);
        } catch (Throwable $ex) {
            // Nếu không đọc được dữ liệu nhà hàng, không tự đoán thông tin.
            $reply = $lang === 'en'
                ? 'The assistant and restaurant data are temporarily unavailable. Please contact our staff.'
                : 'Trợ lý và dữ liệu nhà hàng đang tạm thời không truy cập được. Bạn vui lòng liên hệ nhân viên nhé.';
        }
        return ['source' => 'fallback', 'reply' => $reply];
    }

    public static function reply(string $message, string $lang = 'vi'): string
    {
        $en = $lang === 'en';
        $text = mb_strtolower(trim($message), 'UTF-8');
        $parts = [];
        $hours = preg_match('/mở\s*cửa|đóng\s*cửa|giờ\s*(?:hoạt\s*động|làm\s*việc|mở|đóng)|mấy\s*giờ|opening\s*hours|open(?:ing)?\s*(?:hours?|time)|close(?:s|d|ing)?\s*(?:hours?|time)|when\s*(?:do|does).{0,30}(?:open|close)/iu', $text);
        $address = preg_match('/địa\s*chỉ|ở\s*đâu|ở\s*chỗ\s*nào|đường\s*nào|address|location|where\s*(?:is|are)/iu', $text);
        $promotion = preg_match('/khuyến\s*mãi|ưu\s*đãi|mã\s*giảm|voucher|discount|promotion|special\s*offer/iu', $text);
        $vegetarian = preg_match('/chay|vegetarian/iu', $text);
        $dietSafety = preg_match('/thuần\s*chay|dị\s*ứng|allerg|vegan/iu', $text);
        $menu = preg_match('/thực\s*đơn|món|ăn\s*gì|menu|dishes|food/iu', $text);
        $contact = preg_match('/số\s*điện\s*thoại|liên\s*hệ|phone\s*number|contact/iu', $text);

        if ($hours) {
            $value = trim((string) config('contact.hours', ''));
            $parts[] = $value !== '' ? ($en ? 'Opening hours: ' : 'Giờ mở cửa: ') . $value
                : ($en ? 'Opening hours are not available. Please contact our staff.' : 'Chưa có thông tin giờ mở cửa. Bạn vui lòng liên hệ nhân viên.');
        }
        if ($address) {
            $value = trim((string) config('contact.address', ''));
            $parts[] = $value !== '' ? ($en ? 'Address: ' : 'Địa chỉ: ') . $value
                : ($en ? 'The address is not available. Please contact our staff.' : 'Chưa có thông tin địa chỉ. Bạn vui lòng liên hệ nhân viên.');
        }
        if ($dietSafety) {
            $parts[] = $en ? 'Please ask our staff to verify ingredients and allergens before ordering.'
                : 'Bạn vui lòng hỏi nhân viên để xác minh thành phần và chất gây dị ứng trước khi gọi món nhé.';
        } elseif ($vegetarian || $menu) {
            $items = MenuItem::allAvailable();
            if ($vegetarian) $items = array_values(array_filter($items, static fn($item) => !empty($item['is_vegetarian'])));
            if (!$items) {
                $parts[] = $vegetarian
                    ? ($en ? 'No available items are currently marked vegetarian.' : 'Hiện chưa có món nào đang bán được đánh dấu là món chay.')
                    : ($en ? 'There are no available menu items right now.' : 'Hiện chưa có món nào đang bán trong thực đơn.');
            } else {
                $heading = $vegetarian
                    ? ($en ? 'Items currently marked vegetarian:' : 'Các mục đang được đánh dấu chay trong thực đơn:')
                    : ($en ? 'Some available menu items:' : 'Một số món đang bán:');
                $lines = [];
                foreach (array_slice($items, 0, 8) as $item) {
                    $lines[] = '- ' . (string) $item['name'] . ': ' . number_format((float) $item['price'], 0, ',', '.') . 'đ';
                }
                $parts[] = $heading . "\n" . implode("\n", $lines)
                    . (count($items) > 8 ? ($en ? "\nShowing the first 8 items." : "\nMình đang hiển thị 8 mục đầu tiên.") : '');
            }
        }
        if ($promotion) {
            $promotions = Promotion::active();
            if (!$promotions) {
                $parts[] = $en ? 'There are no active promotions right now.' : 'Hiện chưa có khuyến mãi đang áp dụng.';
            } else {
                $lines = [];
                foreach (array_slice($promotions, 0, 8) as $promo) {
                    $discount = $promo['discount_type'] === 'percent'
                        ? rtrim(rtrim(number_format((float) $promo['discount_value'], 2, '.', ''), '0'), '.') . '%'
                        : number_format((float) $promo['discount_value'], 0, ',', '.') . 'đ';
                    $minimum = (float) ($promo['min_order'] ?? 0);
                    $lines[] = '- ' . (string) $promo['code'] . ': ' . (string) $promo['title']
                        . ($en ? ' (discount ' : ' (giảm ') . $discount
                        . ($minimum > 0 ? ($en ? ', minimum order ' : ', đơn tối thiểu ') . number_format($minimum, 0, ',', '.') . 'đ' : '') . ')';
                }
                $parts[] = ($en ? 'Active promotions:' : 'Khuyến mãi đang áp dụng:') . "\n" . implode("\n", $lines)
                    . (count($promotions) > 8 ? ($en ? "\nShowing the first 8 promotions." : "\nMình đang hiển thị 8 khuyến mãi đầu tiên.") : '');
            }
        }
        if ($contact) {
            $value = trim((string) config('contact.phone', ''));
            $parts[] = $value !== '' ? ($en ? 'Phone: ' : 'Số điện thoại: ') . $value
                : ($en ? 'The phone number is not available.' : 'Chưa có số điện thoại liên hệ trong hệ thống.');
        }

        $notice = $en ? 'The AI assistant is temporarily unavailable. I can still look up basic restaurant information.'
            : 'Trợ lý AI đang tạm gián đoạn; mình sẽ trả lời bằng thông tin sẵn có của nhà hàng nhé.';
        if (!$parts) {
            $parts[] = $en ? 'Please ask about opening hours, address, menu or promotions, or choose Talk to staff.'
                : 'Bạn có thể hỏi về giờ mở cửa, địa chỉ, thực đơn, khuyến mãi hoặc bấm Gặp nhân viên để được hỗ trợ.';
        }
        return $notice . "\n\n" . implode("\n\n", $parts);
    }
}
