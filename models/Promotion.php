<?php
class Promotion
{
    /** Khuyến mãi đang còn hiệu lực. */
    public static function active(): array
    {
        $sql = 'SELECT * FROM promotions
                WHERE is_active = 1
                  AND CURDATE() BETWEEN start_date AND end_date
                  AND (usage_limit IS NULL OR used_count < usage_limit)
                ORDER BY end_date ASC';
        return db()->query($sql)->fetchAll();
    }
}