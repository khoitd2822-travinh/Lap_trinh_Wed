<?php
class Promotion
{
    /** Khuyến mãi đang còn hiệu lực. */
    public static function active(): array
    {
        return db()->query('SELECT * FROM promotions
            WHERE is_active = 1 AND CURDATE() BETWEEN start_date AND end_date
              AND (usage_limit IS NULL OR used_count < usage_limit)
            ORDER BY end_date')->fetchAll();
    }

    /** Tìm mã còn hiệu lực, không có thì trả về null. */
    public static function findValid(string $code): ?array
    {
        foreach (self::active() as $promo) {
            if ($promo['code'] === $code) return $promo;
        }
        return null;
    }
        /** Tất cả mã (cho admin). */
    public static function all(): array
    {
        return db()->query('SELECT * FROM promotions ORDER BY id DESC')->fetchAll();
    }

    /** Thêm mã mới. */
    public static function create(array $data): void
    {
        db()->prepare('INSERT INTO promotions (code, title, discount_type, discount_value,
            min_order, start_date, end_date, usage_limit) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')->execute($data);
    }

    /** Bật/tắt mã. */
    public static function toggle(int $id): void
    {
        db()->prepare('UPDATE promotions SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
    }
}