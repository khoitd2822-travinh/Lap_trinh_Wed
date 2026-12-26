-- =====================================================
-- CSDL: Website quản lý nhà hàng tích hợp chatbot
-- MySQL 8 (chạy tự động khi dựng Docker lần đầu)
-- CHỈ BẠN A SỬA FILE NÀY. Cần thêm bảng/cột thì nhắn A.
-- =====================================================
SET NAMES utf8mb4;

DROP DATABASE IF EXISTS restaurant_db;
CREATE DATABASE restaurant_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE restaurant_db;

-- ---------- 1. Người dùng & phân quyền ----------
CREATE TABLE roles (
    id    TINYINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    code  VARCHAR(20) NOT NULL UNIQUE,      -- customer, waiter, cashier, kitchen, admin
    name  VARCHAR(50) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE users (
    id             INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    role_id        TINYINT UNSIGNED NOT NULL,
    full_name      VARCHAR(100) NOT NULL,
    email          VARCHAR(120) NOT NULL UNIQUE,
    phone          VARCHAR(20),
    password_hash  VARCHAR(255) NOT NULL,
    address        VARCHAR(255),
    loyalty_points INT UNSIGNED NOT NULL DEFAULT 0,
    is_active      TINYINT(1) NOT NULL DEFAULT 1,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB;

CREATE TABLE staff_shifts (
    id         INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    user_id    INT UNSIGNED NOT NULL,
    shift_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time   TIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- 2. Thực đơn ----------
CREATE TABLE categories (
    id         INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    name       VARCHAR(80) NOT NULL,
    slug       VARCHAR(120) NOT NULL UNIQUE,
    sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE menu_items (
    id            INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    category_id   INT UNSIGNED NOT NULL,
    name          VARCHAR(120) NOT NULL,
    description   TEXT,
    price         DECIMAL(10,0) NOT NULL CHECK (price >= 0),
    image_url     VARCHAR(255),
    is_vegetarian TINYINT(1) NOT NULL DEFAULT 0,
    is_available  TINYINT(1) NOT NULL DEFAULT 1,
    is_featured   TINYINT(1) NOT NULL DEFAULT 0,
    avg_rating    DECIMAL(3,2) NOT NULL DEFAULT 0,
    rating_count  INT UNSIGNED NOT NULL DEFAULT 0,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB;

-- ---------- 3. Kho nguyên liệu ----------
CREATE TABLE ingredients (
    id        INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    name      VARCHAR(100) NOT NULL,
    unit      VARCHAR(20) NOT NULL,
    stock_qty DECIMAL(10,2) NOT NULL DEFAULT 0,
    min_qty   DECIMAL(10,2) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE menu_item_ingredients (
    menu_item_id  INT UNSIGNED NOT NULL,
    ingredient_id INT UNSIGNED NOT NULL,
    qty_used      DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (menu_item_id, ingredient_id),
    FOREIGN KEY (menu_item_id)  REFERENCES menu_items(id) ON DELETE CASCADE,
    FOREIGN KEY (ingredient_id) REFERENCES ingredients(id)
) ENGINE=InnoDB;

CREATE TABLE inventory_transactions (
    id            INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    ingredient_id INT UNSIGNED NOT NULL,
    type          ENUM('in','out','adjust') NOT NULL,
    qty           DECIMAL(10,2) NOT NULL,
    note          VARCHAR(255),
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ingredient_id) REFERENCES ingredients(id)
) ENGINE=InnoDB;

-- ---------- 4. Bàn & đặt bàn ----------
CREATE TABLE dining_tables (
    id       INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    name     VARCHAR(30) NOT NULL UNIQUE,
    area     VARCHAR(50) NOT NULL,
    capacity TINYINT UNSIGNED NOT NULL,
    status   ENUM('available','occupied','reserved','maintenance') NOT NULL DEFAULT 'available'
) ENGINE=InnoDB;

CREATE TABLE reservations (
    id          INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    user_id     INT UNSIGNED NULL,
    table_id    INT UNSIGNED NOT NULL,
    guest_name  VARCHAR(100) NOT NULL,
    guest_phone VARCHAR(20) NOT NULL,
    guest_email VARCHAR(120),
    party_size  TINYINT UNSIGNED NOT NULL,
    reserved_at DATETIME NOT NULL,
    note        VARCHAR(255),
    status      ENUM('pending','confirmed','cancelled','completed','no_show') NOT NULL DEFAULT 'pending',
    source      ENUM('web','chatbot','staff') NOT NULL DEFAULT 'web',
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)  REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (table_id) REFERENCES dining_tables(id),
    INDEX idx_res_time (table_id, reserved_at)
) ENGINE=InnoDB;

-- ---------- 5. Khuyến mãi ----------
CREATE TABLE promotions (
    id             INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    code           VARCHAR(30) NOT NULL UNIQUE,
    title          VARCHAR(120) NOT NULL,
    description    VARCHAR(255),
    discount_type  ENUM('percent','amount') NOT NULL,
    discount_value DECIMAL(10,0) NOT NULL,
    min_order      DECIMAL(10,0) NOT NULL DEFAULT 0,
    start_date     DATE NOT NULL,
    end_date       DATE NOT NULL,
    usage_limit    INT UNSIGNED NULL,
    used_count     INT UNSIGNED NOT NULL DEFAULT 0,
    is_active      TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- ---------- 6. Đơn hàng & thanh toán ----------
CREATE TABLE orders (
    id               INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    user_id          INT UNSIGNED NULL,
    table_id         INT UNSIGNED NULL,
    promotion_id     INT UNSIGNED NULL,
    order_type       ENUM('dine_in','takeaway','delivery') NOT NULL,
    status           ENUM('pending','preparing','completed','paid','cancelled') NOT NULL DEFAULT 'pending',
    customer_name    VARCHAR(100),
    customer_phone   VARCHAR(20),
    delivery_address VARCHAR(255),
    note             VARCHAR(255),
    subtotal         DECIMAL(10,0) NOT NULL DEFAULT 0,
    discount_amount  DECIMAL(10,0) NOT NULL DEFAULT 0,
    total            DECIMAL(10,0) NOT NULL DEFAULT 0,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)      REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (table_id)     REFERENCES dining_tables(id) ON DELETE SET NULL,
    FOREIGN KEY (promotion_id) REFERENCES promotions(id) ON DELETE SET NULL,
    INDEX idx_orders_status (status, created_at)
) ENGINE=InnoDB;

CREATE TABLE order_items (
    id           INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    order_id     INT UNSIGNED NOT NULL,
    menu_item_id INT UNSIGNED NOT NULL,
    quantity     SMALLINT UNSIGNED NOT NULL CHECK (quantity > 0),
    unit_price   DECIMAL(10,0) NOT NULL,
    note         VARCHAR(255),
    item_status  ENUM('pending','cooking','done') NOT NULL DEFAULT 'pending',
    FOREIGN KEY (order_id)     REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (menu_item_id) REFERENCES menu_items(id)
) ENGINE=InnoDB;

-- Không tích hợp cổng thanh toán: thu ngân xác nhận thủ công
CREATE TABLE payments (
    id           INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    order_id     INT UNSIGNED NOT NULL UNIQUE,
    method       ENUM('cash','transfer','qr') NOT NULL,
    amount       DECIMAL(10,0) NOT NULL,
    confirmed_by INT UNSIGNED NOT NULL,
    paid_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id)     REFERENCES orders(id),
    FOREIGN KEY (confirmed_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- ---------- 7. Đánh giá ----------
CREATE TABLE reviews (
    id           INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    user_id      INT UNSIGNED NOT NULL,
    menu_item_id INT UNSIGNED NULL,
    rating       TINYINT UNSIGNED NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment      TEXT,
    image_url    VARCHAR(255),
    status       ENUM('pending','approved','hidden') NOT NULL DEFAULT 'pending',
    admin_reply  TEXT,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)      REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------- 8. Đặt lại mật khẩu ----------
CREATE TABLE password_resets (
    id         INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    user_id    INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at    DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- 9. Chatbot ----------
CREATE TABLE chat_sessions (
    id              INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    user_id         INT UNSIGNED NULL,
    session_token   CHAR(32) NOT NULL UNIQUE,
    language        ENUM('vi','en') NOT NULL DEFAULT 'vi',
    handed_to_staff TINYINT(1) NOT NULL DEFAULT 0,
    status          ENUM('open','closed') NOT NULL DEFAULT 'open',
    started_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE chat_messages (
    id         INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    session_id INT UNSIGNED NOT NULL,
    sender     ENUM('customer','bot','staff') NOT NULL,
    content    TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (session_id) REFERENCES chat_sessions(id) ON DELETE CASCADE,
    INDEX idx_chat_session (session_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE reservation_chat_workflow (
    reservation_id INT UNSIGNED NOT NULL PRIMARY KEY,
    chat_session_id INT UNSIGNED NOT NULL,
    claim_hash CHAR(64) NULL UNIQUE,
    claim_used_at DATETIME NULL,
    verification_hash VARCHAR(255) NULL,
    verification_expires_at DATETIME NULL,
    verification_attempts INT UNSIGNED NOT NULL DEFAULT 0,
    verification_sent_at DATETIME NULL,
    verification_user_id INT UNSIGNED NULL,
    rejection_reason VARCHAR(255) NULL,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    FOREIGN KEY (chat_session_id) REFERENCES chat_sessions(id) ON DELETE CASCADE,
    CONSTRAINT fk_claim_verification_user FOREIGN KEY (verification_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE reservation_action_log (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT UNSIGNED NOT NULL,
    actor_user_id INT UNSIGNED NULL,
    action_name VARCHAR(30) NOT NULL,
    old_status VARCHAR(30) NULL,
    new_status VARCHAR(30) NOT NULL,
    reason VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================
-- DỮ LIỆU MẪU
-- =====================================================
INSERT INTO roles (code, name) VALUES
    ('customer', 'Khách hàng'),
    ('waiter',   'Nhân viên phục vụ'),
    ('cashier',  'Thu ngân'),
    ('kitchen',  'Nhân viên bếp'),
    ('admin',    'Quản lý');

-- Tài khoản mẫu: tạo bằng lệnh database/create_user.php

INSERT INTO categories (name, slug, sort_order) VALUES
    ('Khai vị',     'khai-vi',     1),
    ('Món chính',   'mon-chinh',   2),
    ('Tráng miệng', 'trang-mieng', 3),
    ('Đồ uống',     'do-uong',     4);

INSERT INTO menu_items (category_id, name, description, price, image_url, is_vegetarian, is_featured) VALUES
    (1, 'Gỏi ngó sen tôm thịt',  'Ngó sen giòn, tôm, thịt ba rọi, nước mắm chua ngọt',       55000,  'goi-ngo-sen.jpg',        0, 1),
    (1, 'Chả giò rế',            'Chả giò cuốn bánh tráng rế giòn rụm, ăn kèm rau rừng',     45000,  'cha-gio-re.jpg',         0, 0),
    (1, 'Bánh xèo miền Tây',     'Bánh xèo vỏ giòn, nhân tôm thịt giá, cuốn rau sống',       85000,  'banh-xeo.jpg',           0, 1),
    (1, 'Bánh khọt',             'Bánh khọt tôm nước cốt dừa, chấm nước mắm chua ngọt',      60000,  'banh-khot.jpg',          0, 0),
    (2, 'Cá lóc nướng trui',     'Cá lóc nướng rơm, cuốn bánh tráng, rau sống, mắm nêm',     180000, 'ca-loc-nuong-trui.jpg',  0, 1),
    (2, 'Lẩu mắm',               'Lẩu mắm cá linh, tôm, mực, thịt heo, ăn cùng rau đồng',    250000, 'lau-mam.jpg',            0, 1),
    (2, 'Hủ tiếu Mỹ Tho',        'Nước dùng ngọt xương, tôm, thịt heo, gan',                 55000,  'hu-tieu-my-tho.jpg',     0, 0),
    (2, 'Cá kho tộ',             'Cá kho tộ đậm đà, ăn với cơm nóng',                        95000,  'ca-kho-to.jpg',          0, 0),
    (2, 'Kho quẹt chay',         'Kho quẹt nấm nước cốt dừa, ăn kèm rau củ luộc',            55000,  'kho-quet-chay.jpg',      1, 0),
    (3, 'Chè bưởi Bến Tre',      'Cùi bưởi giòn, đậu xanh, nước cốt dừa',                    35000,  'che-buoi.jpg',           1, 0),
    (3, 'Chè chuối nước cốt dừa','Chuối chín, bột báng, nước cốt dừa béo ngậy',              30000,  'che-chuoi.jpg',          1, 0),
    (4, 'Nước dừa xiêm',         'Nước dừa xiêm tươi mát',                                   30000,  'nuoc-dua.jpg',           1, 1),
    (4, 'Nước mía lau',          'Nước mía ép tươi, thêm tắc',                               20000,  'nuoc-mia.jpg',           1, 0),
    (4, 'Sinh tố sầu riêng',     'Sầu riêng béo ngậy, sữa đặc',                              45000,  'sinh-to-sau-rieng.jpg',  1, 1);
INSERT INTO dining_tables (name, area, capacity) VALUES
    ('B01', 'Tầng trệt', 2), ('B02', 'Tầng trệt', 4), ('B03', 'Tầng trệt', 4),
    ('B04', 'Tầng 1', 6),    ('B05', 'Tầng 1', 8),    ('B06', 'Sân vườn', 4);

INSERT INTO promotions (code, title, discount_type, discount_value, min_order, start_date, end_date, usage_limit) VALUES
    ('WELCOME10', 'Giảm 10% cho đơn đầu tiên',         'percent', 10,    100000, '2026-12-01', '2027-03-31', NULL),
    ('GIAM10',    'Giảm 10% cho đơn từ 50.000đ',       'percent', 10,    50000,  '2026-12-01', '2027-03-31', 100),
    ('TRU20K',    'Giảm 20.000đ cho đơn từ 100.000đ',  'amount',  20000, 100000, '2026-12-01', '2027-03-31', 50);


INSERT INTO ingredients (name, unit, stock_qty, min_qty) VALUES
    ('Cá lóc',        'kg',  15, 5),
    ('Tôm',           'kg',  8,  3),
    ('Thịt ba rọi',   'kg',  10, 3),
    ('Bột gạo',       'kg',  20, 5),
    ('Ngó sen',       'kg',  4,  2),
    ('Mắm cá linh',   'lít', 6,  2),
    ('Dừa xiêm',      'trái',60, 20),
    ('Gạo',           'kg',  50, 10);
