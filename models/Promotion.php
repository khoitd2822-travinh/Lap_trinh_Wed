<?php
class Promotion
{
    /** Khuyến mãi đang còn hiệu lực. */
    public static function active(): array
    {
        // Ngày để trống (NULL) nghĩa là không giới hạn thời gian
        $sql = 'SELECT * FROM promotions
                WHERE is_active = 1
                  AND (starts_at IS NULL OR starts_at <= NOW())
                  AND (ends_at IS NULL OR ends_at >= NOW())
                  AND (max_uses IS NULL OR used_count < max_uses)
                ORDER BY ends_at ASC';
        return db()->query($sql)->fetchAll();
    }
        /** Tìm mã còn hiệu lực, không có thì trả về null. */
    public static function findValid(string $code): ?array
    {
        $stmt = db()->prepare('SELECT * FROM promotions
            WHERE code = ? AND is_active = 1
              AND (starts_at IS NULL OR starts_at <= NOW())
              AND (ends_at IS NULL OR ends_at >= NOW())
              AND (max_uses IS NULL OR used_count < max_uses)');
        $stmt->execute([$code]);
        return $stmt->fetch() ?: null;
    }
        /** Tất cả mã, mới nhất trước (cho admin). */
    public static function all(): array
    {
        return db()->query('SELECT * FROM promotions ORDER BY id DESC')->fetchAll();
    }

    /** Thêm mã mới. */
    public static function create(array $data): void
    {
        db()->prepare('INSERT INTO promotions (code, discount_type, discount_value, min_order_amount, max_uses, ends_at)
            VALUES (?, ?, ?, ?, ?, ?)')->execute($data);
    }

    /** Bật/tắt mã. */
    public static function toggle(int $id): void
    {
        db()->prepare('UPDATE promotions SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
    }
}