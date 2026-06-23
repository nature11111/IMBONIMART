-- ============================================================
-- NatureMart E-Commerce Database Schema
-- Created: 2026 | Platform: MySQL 8+ | Charset: utf8mb4
-- ============================================================

CREATE DATABASE IF NOT EXISTS `naturemart`
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `naturemart`;

SET foreign_key_checks = 0;

-- ----------------------------
-- CATEGORIES
-- ----------------------------
CREATE TABLE IF NOT EXISTS `categories` (
    `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name`       VARCHAR(100) NOT NULL,
    `slug`       VARCHAR(100) UNIQUE NOT NULL,
    `icon`       VARCHAR(60)  DEFAULT 'fa-tag',
    `color`      VARCHAR(20)  DEFAULT '#1a56db',
    `parent_id`  INT UNSIGNED DEFAULT NULL,
    `sort_order` TINYINT      DEFAULT 0,
    `status`     TINYINT(1)   DEFAULT 1,
    `created_at` TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`parent_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ----------------------------
-- USERS
-- ----------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name`       VARCHAR(100)  NOT NULL,
    `email`      VARCHAR(150)  UNIQUE NOT NULL,
    `password`   VARCHAR(255)  NOT NULL,
    `phone`      VARCHAR(20)   DEFAULT NULL,
    `address`    TEXT          DEFAULT NULL,
    `city`       VARCHAR(100)  DEFAULT NULL,
    `avatar`     VARCHAR(255)  DEFAULT NULL,
    `role`       ENUM('customer','admin') DEFAULT 'customer',
    `status`     TINYINT(1)   DEFAULT 1,
    `created_at` TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------
-- PRODUCTS
-- ----------------------------
CREATE TABLE IF NOT EXISTS `products` (
    `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name`          VARCHAR(200)    NOT NULL,
    `slug`          VARCHAR(210)    UNIQUE NOT NULL,
    `sku`           VARCHAR(50)     DEFAULT NULL,
    `price`         DECIMAL(12,2)   NOT NULL,
    `sale_price`    DECIMAL(12,2)   DEFAULT NULL,
    `category_id`   INT UNSIGNED    DEFAULT NULL,
    `description`   TEXT            DEFAULT NULL,
    `short_desc`    VARCHAR(300)    DEFAULT NULL,
    `image`         VARCHAR(255)    DEFAULT 'placeholder.jpg',
    `stock`         INT             DEFAULT 0,
    `rating`        DECIMAL(3,2)    DEFAULT 0.00,
    `review_count`  INT             DEFAULT 0,
    `featured`      TINYINT(1)      DEFAULT 0,
    `is_new`        TINYINT(1)      DEFAULT 0,
    `status`        TINYINT(1)      DEFAULT 1,
    `created_at`    TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_category` (`category_id`),
    INDEX `idx_featured` (`featured`),
    INDEX `idx_status`   (`status`),
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ----------------------------
-- PRODUCT IMAGES (gallery)
-- ----------------------------
CREATE TABLE IF NOT EXISTS `product_images` (
    `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `product_id` INT UNSIGNED NOT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `sort_order` TINYINT DEFAULT 0,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------
-- ORDERS
-- ----------------------------
CREATE TABLE IF NOT EXISTS `orders` (
    `id`               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `customer_id`      INT UNSIGNED     DEFAULT NULL,
    `order_number`     VARCHAR(20)      UNIQUE NOT NULL,
    `subtotal`         DECIMAL(12,2)    NOT NULL,
    `shipping`         DECIMAL(12,2)    DEFAULT 0.00,
    `discount`         DECIMAL(12,2)    DEFAULT 0.00,
    `total`            DECIMAL(12,2)    NOT NULL,
    `coupon_code`      VARCHAR(50)      DEFAULT NULL,
    `payment_method`   VARCHAR(50)      DEFAULT NULL,
    `payment_status`   ENUM('pending','paid','failed','refunded') DEFAULT 'pending',
    `delivery_status`  ENUM('pending','processing','shipped','delivered','cancelled') DEFAULT 'pending',
    `shipping_name`    VARCHAR(100)     DEFAULT NULL,
    `shipping_phone`   VARCHAR(20)      DEFAULT NULL,
    `shipping_address` TEXT             DEFAULT NULL,
    `shipping_city`    VARCHAR(100)     DEFAULT NULL,
    `notes`            TEXT             DEFAULT NULL,
    `created_at`       TIMESTAMP        DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_customer` (`customer_id`),
    INDEX `idx_status`   (`delivery_status`),
    FOREIGN KEY (`customer_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ----------------------------
-- ORDER ITEMS
-- ----------------------------
CREATE TABLE IF NOT EXISTS `order_items` (
    `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id`   INT UNSIGNED   NOT NULL,
    `product_id` INT UNSIGNED   NOT NULL,
    `name`       VARCHAR(200)   NOT NULL,
    `image`      VARCHAR(255)   DEFAULT NULL,
    `quantity`   INT            NOT NULL,
    `price`      DECIMAL(12,2)  NOT NULL,
    FOREIGN KEY (`order_id`)   REFERENCES `orders`(`id`)   ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ----------------------------
-- CART
-- ----------------------------
CREATE TABLE IF NOT EXISTS `cart` (
    `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id`    INT UNSIGNED DEFAULT NULL,
    `session_id` VARCHAR(100) DEFAULT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `quantity`   INT          DEFAULT 1,
    `created_at` TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_item` (`user_id`, `product_id`),
    FOREIGN KEY (`user_id`)    REFERENCES `users`(`id`)    ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------
-- WISHLIST
-- ----------------------------
CREATE TABLE IF NOT EXISTS `wishlist` (
    `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id`    INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_wish` (`user_id`, `product_id`),
    FOREIGN KEY (`user_id`)    REFERENCES `users`(`id`)    ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------
-- REVIEWS
-- ----------------------------
CREATE TABLE IF NOT EXISTS `reviews` (
    `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id`    INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `rating`     TINYINT      NOT NULL CHECK (`rating` BETWEEN 1 AND 5),
    `comment`    TEXT         DEFAULT NULL,
    `status`     TINYINT(1)   DEFAULT 1,
    `created_at` TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_product` (`product_id`),
    FOREIGN KEY (`user_id`)    REFERENCES `users`(`id`)    ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------
-- COUPONS
-- ----------------------------
CREATE TABLE IF NOT EXISTS `coupons` (
    `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `code`        VARCHAR(50)   UNIQUE NOT NULL,
    `discount`    DECIMAL(10,2) NOT NULL,
    `type`        ENUM('fixed','percentage') DEFAULT 'fixed',
    `min_order`   DECIMAL(10,2) DEFAULT 0.00,
    `uses_limit`  INT           DEFAULT NULL,
    `uses_count`  INT           DEFAULT 0,
    `expires_at`  DATE          DEFAULT NULL,
    `status`      TINYINT(1)    DEFAULT 1,
    `created_at`  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------
-- PAYMENTS
-- ----------------------------
CREATE TABLE IF NOT EXISTS `payments` (
    `id`             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id`       INT UNSIGNED  NOT NULL,
    `method`         VARCHAR(50)   DEFAULT NULL,
    `amount`         DECIMAL(12,2) NOT NULL,
    `phone`          VARCHAR(20)   DEFAULT NULL,
    `transaction_id` VARCHAR(100)  DEFAULT NULL,
    `status`         ENUM('pending','success','failed') DEFAULT 'pending',
    `created_at`     TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------
-- SETTINGS
-- ----------------------------
CREATE TABLE IF NOT EXISTS `settings` (
    `id`    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `key`   VARCHAR(100) UNIQUE NOT NULL,
    `value` TEXT         DEFAULT NULL
) ENGINE=InnoDB;

SET foreign_key_checks = 1;

-- ============================================================
-- SEED DATA
-- ============================================================

INSERT INTO `categories` (`name`, `slug`, `icon`, `color`, `sort_order`) VALUES
('Cosmetics',       'cosmetics',       'fa-spa',          '#e91e8c', 1),
('Electronics',     'electronics',     'fa-microchip',    '#1a56db', 2),
('Home Essentials', 'home-essentials', 'fa-home',         '#10b981', 3),
('Fashion',         'fashion',         'fa-tshirt',       '#f59e0b', 4),
('Sports & Fitness','sports-fitness',  'fa-dumbbell',     '#ef4444', 5);

INSERT INTO `products` (`name`, `slug`, `price`, `sale_price`, `category_id`, `short_desc`, `description`, `image`, `stock`, `rating`, `review_count`, `featured`, `is_new`) VALUES
('Premium Face Cream SPF50',    'premium-face-cream-spf50',   19990, 15990, 1, 'Advanced daily moisturizing with SPF50 sun protection.',          'Hydrate and protect your skin with this advanced face cream. Formulated with hyaluronic acid, vitamin E, and SPF50 protection. Suitable for all skin types. Dermatologist tested.', 'face-cream.jpg',      50, 4.5, 128, 1, 0),
('Vitamin C Brightening Serum', 'vitamin-c-serum-30ml',       29000, NULL,  1, 'Brightening serum that fades dark spots and evens skin tone.',    'Our Vitamin C serum is packed with 20% pure ascorbic acid to brighten dull skin, reduce hyperpigmentation, and boost collagen production. 30ml bottle with dropper.', 'vitamin-c-serum.jpg', 35, 4.8, 256, 1, 1),
('Hydrating Lip Gloss Set',     'hydrating-lip-gloss-set',    12500, 9900,  1, 'Set of 8 hydrating lip glosses in stunning shades.',              'Keep your lips moisturized and beautiful with our hydrating lip gloss set. Contains shea butter, vitamin E, and natural fruit extracts. 8 gorgeous shades included.', 'lip-gloss.jpg',       100,4.6, 87,  0, 0),
('Perfume Floral Essence 50ml', 'perfume-floral-essence-50ml',45000, NULL,  1, 'Luxurious floral perfume with long-lasting 12-hour fragrance.',   'Inspired by French perfumery, this floral essence blends rose, jasmine, and white musk for an elegant scent. 50ml Eau de Parfum. Lasts up to 12 hours.', 'perfume.jpg',         20, 4.7, 63,  1, 0),
('Wireless Headphones Pro X',   'wireless-headphones-pro-x',  89000, 69000, 2, '30hr battery, Active Noise Cancellation, premium sound.',         'Immerse yourself in music with our Pro X headphones. Features 40mm dynamic drivers, ANC, 30-hour battery life, and foldable design. Compatible with all Bluetooth devices.', 'headphones.jpg',      25, 4.7, 89,  1, 0),
('Smart Watch Series 7',        'smart-watch-series-7',       149000,129000,2, 'Health tracking, GPS, 7-day battery, waterproof IP68.',           'Your complete health companion. Tracks heart rate, SpO2, sleep, and 15+ sports modes. Built-in GPS, IP68 waterproof, 7-day battery. Compatible with iOS and Android.', 'smartwatch.jpg',      15, 4.6, 203, 1, 1),
('USB-C Fast Charger 65W',      'usb-c-fast-charger-65w',     18000, NULL,  2, 'GaN technology, charges laptop and phone simultaneously.',        'Next-generation GaN technology delivers 65W of power in a compact design. Charge your laptop, phone, and tablet simultaneously. Universal compatibility. Foldable plug.', 'charger.jpg',         80, 4.4, 45,  0, 0),
('Bluetooth Speaker 360°',      'bluetooth-speaker-360',      45000, 38000, 2, 'Waterproof IPX7, 20hr playtime, 360° surround sound.',            'Take your music anywhere with IPX7 waterproof protection. 360° surround sound, 20-hour playtime, and built-in speakerphone. Compact design, pairs with 2 devices simultaneously.', 'speaker.jpg',         40, 4.4, 67,  0, 1),
('LED Desk Lamp Smart',         'led-desk-lamp-smart',        24000, 19900, 3, '5 brightness levels, USB-C charging port, touch control.',       'Protect your eyes with flicker-free LED technology. 5 brightness levels and 3 color temperatures. Built-in USB-C charging port. Touch sensitive control panel. Memory function.', 'lamp.jpg',            60, 4.3, 45,  0, 0),
('Non-stick Cookware Set 5pc',  'non-stick-cookware-set-5pc', 55000, 45000, 3, 'PFOA-free granite coating, 5-piece set, induction compatible.',   'Professional-grade 5-piece cookware set with PFOA-free granite non-stick coating. Includes 3 frying pans, saucepan, and stockpot. Induction, gas, and electric compatible. Dishwasher safe.', 'pans.jpg', 20, 4.5, 92, 1, 0),
('Scented Candle Gift Set',     'scented-candle-gift-set',    15000, NULL,  3, 'Set of 6 luxury soy wax candles in hand-poured glass jars.',     'Transform your home with our luxury scented candle collection. 6 unique fragrances: Lavender, Vanilla, Sandalwood, Ocean Breeze, Rose Garden, and Cedar. 40-hour burn time each.', 'candles.jpg', 75, 4.6, 134, 0, 0),
('Foam Yoga Mat 6mm',           'foam-yoga-mat-6mm',          18500, NULL,  5, 'Non-slip, eco-friendly, with carrying strap.',                   'Premium TPE eco-friendly yoga mat with double-layer anti-slip surface. 6mm thickness for joint protection. Includes carrying strap. 183 x 61cm. Available in multiple colors.', 'yoga-mat.jpg',        45, 4.3, 38,  0, 1);

INSERT INTO `coupons` (`code`, `discount`, `type`, `min_order`, `expires_at`) VALUES
('WELCOME20', 20, 'percentage', 50000, '2026-12-31'),
('SAVE5000',  5000, 'fixed',   30000, '2026-12-31'),
('NOVA10',    10, 'percentage', 20000, '2026-09-30');

INSERT INTO `settings` (`key`, `value`) VALUES
('site_name',       'NatureMart'),
('site_email',      'info@naturemart.rw'),
('site_phone',      '+250788000000'),
('site_address',    'KG 15 Ave, Kigali, Rwanda'),
('currency',        'RWF'),
('shipping_cost',   '2000'),
('free_shipping_min','100000'),
('whatsapp',        '+250788000000'),
('momo_number',     '+250788000000'),
('airtel_number',   '+250730000000');

-- NOTE: Admin user is created via setup.php (bcrypt hashing requires PHP)
