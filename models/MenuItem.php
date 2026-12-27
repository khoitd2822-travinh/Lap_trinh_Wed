<?php
class MenuItem
{
    /** Các món nổi bật ở trang chủ. */
    public static function featured(int $limit = 6): array
    {
        $sql = 'SELECT m.*, c.name AS category_name
                FROM menu_items m
                JOIN categories c ON c.id = m.category_id
                WHERE m.is_available = 1 AND m.is_featured = 1
                ORDER BY m.id DESC
                LIMIT :lim';
        $stmt = db()->prepare($sql);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Tất cả món đang bán, dùng cho trang thực đơn. */
    public static function allAvailable(): array
    {
        $sql = 'SELECT m.*, c.name AS category_name
                FROM menu_items m
                JOIN categories c ON c.id = m.category_id
                WHERE m.is_available = 1
                ORDER BY c.id, m.name';
        return db()->query($sql)->fetchAll();
    }

        /** Lấy danh sách danh mục để đưa vào ô chọn. */
    public static function categories(): array
    {
        return db()->query('SELECT id, name FROM categories ORDER BY id')->fetchAll();
    }

    /** Tìm món đang bán theo tên và danh mục (0 = tất cả). */
    public static function search(string $keyword, int $categoryId): array
    {
        $sql = 'SELECT m.*, c.name AS category_name
                FROM menu_items m
                JOIN categories c ON c.id = m.category_id
                WHERE m.is_available = 1 AND m.name LIKE :kw';
        // Dấu % nghĩa là tên món chỉ cần chứa từ khóa
        $params = ['kw' => '%' . $keyword . '%'];

        // Chỉ lọc danh mục khi người dùng có chọn
        if ($categoryId > 0) {
            $sql .= ' AND m.category_id = :cat';
            $params['cat'] = $categoryId;
        }

        // prepare + execute giúp chống SQL injection
        $stmt = db()->prepare($sql . ' ORDER BY c.id, m.name');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

        /** Lấy 1 món đang bán theo id, không có thì trả về null. */
    public static function find(int $id): ?array
    {
        $sql = 'SELECT m.*, c.name AS category_name
                FROM menu_items m
                JOIN categories c ON c.id = m.category_id
                WHERE m.id = :id AND m.is_available = 1';
        $stmt = db()->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

        /** Lấy tất cả món, kể cả món đã ẩn (cho admin). */
    public static function allForAdmin(): array
    {
        $sql = 'SELECT m.*, c.name AS category_name
                FROM menu_items m
                JOIN categories c ON c.id = m.category_id
                ORDER BY m.id DESC';
        return db()->query($sql)->fetchAll();
    }

    /** Thêm món mới. */
    public static function create(string $name, int $categoryId, float $price, string $description): void
    {
        $sql = 'INSERT INTO menu_items (name, category_id, price, description)
                VALUES (?, ?, ?, ?)';
        db()->prepare($sql)->execute([$name, $categoryId, $price, $description]);
    }

    /** Đổi trạng thái: đang bán <-> đã ẩn. */
    public static function toggle(int $id): void
    {
        db()->prepare('UPDATE menu_items SET is_available = 1 - is_available WHERE id = ?')
            ->execute([$id]);
    }

        /** Bật/tắt trạng thái nổi bật của món. */
    public static function toggleFeatured(int $id): void
    {
        db()->prepare('UPDATE menu_items SET is_featured = 1 - is_featured WHERE id = ?')->execute([$id]);
    }

        /** Lấy 1 món để sửa, kể cả món đã ẩn. */
    public static function findForAdmin(int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM menu_items WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Cập nhật món. $image = null thì giữ ảnh cũ. */
    public static function update(int $id, string $name, int $cat, float $price, string $desc, ?string $image): void
    {
        db()->prepare('UPDATE menu_items SET name = ?, category_id = ?, price = ?,
            description = ?, image_url = COALESCE(?, image_url) WHERE id = ?')
            ->execute([$name, $cat, $price, $desc, $image, $id]);
    }

        /** Lấy tất cả món, kể cả món hết, cho trang thực đơn của khách. */
    public static function allForCustomer(): array
    {
        $sql = 'SELECT m.*, c.name AS category_name
                FROM menu_items m
                JOIN categories c ON c.id = m.category_id
                ORDER BY c.sort_order, c.id, m.name';
        return db()->query($sql)->fetchAll();
    }
}