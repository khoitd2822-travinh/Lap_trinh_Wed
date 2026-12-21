<?php
class Order
{
    /** Lưu đơn hàng và các món. Trả về mã đơn. */
    public static function create(array $info, array $lines, ?int $promoId): int
    {
        $pdo = db();
        $pdo->beginTransaction(); // lỗi giữa chừng thì không lưu gì
        try {
                        // Thêm cột table_id ở cuối (chỉ có giá trị khi ăn tại chỗ)
            $pdo->prepare('INSERT INTO orders (user_id, promotion_id, order_type, customer_name,
                customer_phone, delivery_address, subtotal, discount_amount, total, table_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute($info);
            $orderId = (int) $pdo->lastInsertId();

            $stmt = $pdo->prepare('INSERT INTO order_items (order_id, menu_item_id, quantity, unit_price)
                VALUES (?, ?, ?, ?)');
            foreach ($lines as $line) {
                $stmt->execute([$orderId, $line['item']['id'], $line['qty'], $line['item']['price']]);
            }

            // Tính 1 lượt dùng mã giảm giá
            if ($promoId) {
                $pdo->prepare('UPDATE promotions SET used_count = used_count + 1 WHERE id = ?')
                    ->execute([$promoId]);
            }
            $pdo->commit();
            return $orderId;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}