-- Krishna Shopping - Complete Database Schema & Seed Data
-- Select your target database before importing (e.g., `railway` on Railway or `krishna_shopping` locally).

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Admins Table
DROP TABLE IF EXISTS `admins`;
CREATE TABLE `admins` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `role` VARCHAR(30) DEFAULT 'admin',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Users Table
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `status` ENUM('active', 'blocked') DEFAULT 'active',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Categories Table
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(120) NOT NULL UNIQUE,
  `description` TEXT DEFAULT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `icon` VARCHAR(50) DEFAULT 'fa-tags',
  `is_featured` TINYINT(1) DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Products Table
DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL UNIQUE,
  `short_description` VARCHAR(500) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `discount_price` DECIMAL(10,2) DEFAULT NULL,
  `stock_quantity` INT NOT NULL DEFAULT 0,
  `sku` VARCHAR(50) DEFAULT NULL,
  `featured_image` VARCHAR(255) DEFAULT NULL,
  `is_featured` TINYINT(1) DEFAULT 0,
  `is_trending` TINYINT(1) DEFAULT 0,
  `is_bestseller` TINYINT(1) DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Product Images Table
DROP TABLE IF EXISTS `product_images`;
CREATE TABLE `product_images` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT NOT NULL,
  `image_url` VARCHAR(255) NOT NULL,
  `sort_order` INT DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Addresses Table
DROP TABLE IF EXISTS `addresses`;
CREATE TABLE `addresses` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `address_line1` VARCHAR(255) NOT NULL,
  `address_line2` VARCHAR(255) DEFAULT NULL,
  `city` VARCHAR(100) NOT NULL,
  `state` VARCHAR(100) NOT NULL,
  `postal_code` VARCHAR(20) NOT NULL,
  `country` VARCHAR(100) DEFAULT 'India',
  `address_type` ENUM('Home', 'Work', 'Other') DEFAULT 'Home',
  `is_default` TINYINT(1) DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Orders Table
DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_number` VARCHAR(50) NOT NULL UNIQUE,
  `user_id` INT NOT NULL,
  `shipping_address_id` INT DEFAULT NULL,
  `address_snapshot` TEXT NOT NULL,
  `subtotal` DECIMAL(10,2) NOT NULL,
  `discount_amount` DECIMAL(10,2) DEFAULT 0.00,
  `shipping_fee` DECIMAL(10,2) DEFAULT 0.00,
  `tax_amount` DECIMAL(10,2) DEFAULT 0.00,
  `grand_total` DECIMAL(10,2) NOT NULL,
  `coupon_code` VARCHAR(50) DEFAULT NULL,
  `order_status` ENUM('Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled') DEFAULT 'Pending',
  `payment_method` VARCHAR(50) DEFAULT 'Cash on Delivery',
  `payment_status` ENUM('Pending', 'Paid', 'Failed', 'Refunded') DEFAULT 'Pending',
  `notes` TEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Order Items Table
DROP TABLE IF EXISTS `order_items`;
CREATE TABLE `order_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `product_id` INT DEFAULT NULL,
  `product_name` VARCHAR(255) NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `quantity` INT NOT NULL,
  `total_price` DECIMAL(10,2) NOT NULL,
  `product_image` VARCHAR(255) DEFAULT NULL,
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Cart Table
DROP TABLE IF EXISTS `cart`;
CREATE TABLE `cart` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT DEFAULT NULL,
  `session_id` VARCHAR(100) DEFAULT NULL,
  `product_id` INT NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Wishlist Table
DROP TABLE IF EXISTS `wishlist`;
CREATE TABLE `wishlist` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `product_id` INT NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_user_product` (`user_id`, `product_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Payments Table
DROP TABLE IF EXISTS `payments`;
CREATE TABLE `payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `transaction_id` VARCHAR(100) DEFAULT NULL,
  `payment_method` VARCHAR(50) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `payment_status` VARCHAR(30) DEFAULT 'Pending',
  `payment_details` TEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Reviews Table
DROP TABLE IF EXISTS `reviews`;
CREATE TABLE `reviews` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `rating` INT NOT NULL CHECK (`rating` BETWEEN 1 AND 5),
  `title` VARCHAR(150) DEFAULT NULL,
  `comment` TEXT NOT NULL,
  `status` ENUM('pending', 'approved', 'rejected') DEFAULT 'approved',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Coupons Table
DROP TABLE IF EXISTS `coupons`;
CREATE TABLE `coupons` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(50) NOT NULL UNIQUE,
  `discount_type` ENUM('percentage', 'fixed') NOT NULL DEFAULT 'percentage',
  `discount_value` DECIMAL(10,2) NOT NULL,
  `min_order_amount` DECIMAL(10,2) DEFAULT 0.00,
  `max_discount` DECIMAL(10,2) DEFAULT NULL,
  `valid_from` DATE DEFAULT NULL,
  `valid_to` DATE DEFAULT NULL,
  `usage_limit` INT DEFAULT 1000,
  `times_used` INT DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================================
-- INITIAL SEED DATA
-- ========================================================================

-- Insert Admin (Password: Admin@12345)
INSERT INTO `admins` (`id`, `username`, `email`, `password`, `full_name`, `role`) VALUES
(1, 'admin', 'admin@krishnashopping.com', '$2y$10$c29rvN6V3hQGg0cNhyqVIOtCnv93LTbERc17EgCwXvX6FcvlabEAq', 'System Administrator', 'superadmin');

-- Insert Demo Customer (Password: Customer@12345)
INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `status`) VALUES
(1, 'Krishna Jariwala', 'krishna@example.com', '$2y$10$lwxdLsnjj38KQF/CEHT1v.hwwV5xsSg8rSqspdiATQI5YhY8VpZD.', '9876543210', 'active'),
(2, 'Rahul Sharma', 'rahul@example.com', '$2y$10$lwxdLsnjj38KQF/CEHT1v.hwwV5xsSg8rSqspdiATQI5YhY8VpZD.', '9822334455', 'active');

-- Insert Customer Address
INSERT INTO `addresses` (`id`, `user_id`, `full_name`, `phone`, `address_line1`, `address_line2`, `city`, `state`, `postal_code`, `country`, `address_type`, `is_default`) VALUES
(1, 1, 'Krishna Jariwala', '9876543210', 'Flat 402, Shree Ram Heights', 'Near Ring Road', 'Surat', 'Gujarat', '395001', 'India', 'Home', 1),
(2, 1, 'Krishna Jariwala', '9876543210', 'Tech Hub Tower B, 6th Floor', 'GIDC Electronic Zone', 'Surat', 'Gujarat', '395007', 'India', 'Work', 0);

-- Insert Categories
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `image`, `icon`, `is_featured`) VALUES
(1, 'Smartphones & Accessories', 'smartphones-accessories', 'Latest 5G smartphones, chargers, cases and accessories', 'cat_smartphones.svg', 'fa-mobile-screen-button', 1),
(2, 'Laptops & Computers', 'laptops-computers', 'High performance laptops, desktops, and computing gear', 'cat_laptops.svg', 'fa-laptop', 1),
(3, 'Audio & Headphones', 'audio-headphones', 'Noise cancelling headphones, true wireless earbuds & soundbars', 'cat_audio.svg', 'fa-headphones', 1),
(4, 'Fashion & Apparel', 'fashion-apparel', 'Trendy menswear, womenswear, footwear, and designer clothing', 'cat_fashion.svg', 'fa-shirt', 1),
(5, 'Smart Watches & Wearables', 'smart-watches', 'Fitness trackers, smart watches and wearable health monitors', 'cat_watches.svg', 'fa-clock', 1),
(6, 'Home & Kitchen Appliances', 'home-kitchen', 'Smart home electronics, kitchen appliances, and modern cookery', 'cat_home.svg', 'fa-couch', 1),
(7, 'Cameras & Photography', 'cameras-photography', 'Mirrorless DSLRs, action cams, tripods, and studio lenses', 'cat_cameras.svg', 'fa-camera', 1),
(8, 'Books & Learning', 'books-learning', 'Bestsellers, fiction, career development and technology books', 'cat_books.svg', 'fa-book-open', 1);

-- Insert Products
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `discount_price`, `stock_quantity`, `sku`, `featured_image`, `is_featured`, `is_trending`, `is_bestseller`, `is_active`) VALUES
(1, 1, 'Apple iPhone 15 Pro Max (256 GB) - Natural Titanium', 'iphone-15-pro-max-256gb', 'Forged in titanium and featuring the groundbreaking A17 Pro chip, customizable Action button, and 5x optical zoom camera system.', 'iPhone 15 Pro Max has a strong and light aerospace-grade titanium design with a textured matte-glass back. It also features a Ceramic Shield front that is tougher than any smartphone glass. Splash, water, and dust resistant. Powered by the A17 Pro game-changing chip with pro-class GPU.', 159900.00, 144900.00, 25, 'IPH15PM-NAT-256', 'prod_iphone15pro.svg', 1, 1, 1, 1),

(2, 1, 'Samsung Galaxy S24 Ultra 5G (Titanium Gray, 12GB RAM, 256GB)', 'samsung-galaxy-s24-ultra-5g', 'Galaxy AI powered flagship with 200MP camera, built-in S Pen, and Snapdragon 8 Gen 3 for Galaxy.', 'Meet Galaxy S24 Ultra, the ultimate form of Galaxy Ultra with a new titanium exterior and a 6.8-inch flat display. Built with Corning Gorilla Armor to protect your screen from scratches and keep your device looking beautiful longer.', 134999.00, 124999.00, 18, 'SGS24U-TGR-256', 'prod_s24ultra.svg', 1, 1, 1, 1),

(3, 1, 'OnePlus 12 5G (Silky Black, 16GB RAM, 512GB Storage)', 'oneplus-12-5g-silky-black', 'Snapdragon 8 Gen 3, 4th Gen Hasselblad Camera, and 100W SUPERVOOC charging with 5400 mAh battery.', 'The OnePlus 12 defines the gold standard for all-around flagship performance. Combining cutting-edge hardware with hyper-smooth software optimizations, the OnePlus 12 delivers flagship elegance.', 69999.00, 64999.00, 30, 'OP12-SB-512', 'prod_oneplus12.svg', 1, 1, 0, 1),

(4, 2, 'Apple MacBook Air M2 (13.6-inch, 8GB Unified Memory, 256GB SSD)', 'macbook-air-m2-midnight', 'Supercharged by M2 chip. Up to 18 hours of battery life. Liquid Retina display with 500 nits brightness.', 'Redesigned around the next-generation M2 chip, MacBook Air is strikingly thin and brings exceptional speed and power efficiency within its durable all-aluminum enclosure. Ultra-capable and lightweight at just 1.24 kg.', 99900.00, 89900.00, 15, 'MBA-M2-MID-256', 'prod_macbookair.svg', 1, 1, 1, 1),

(5, 2, 'Dell XPS 15 9530 (Intel Core i7-13700H, 16GB, 1TB SSD, RTX 4050)', 'dell-xps-15-intel-i7-rtx4050', '15.6-inch OLED InfinityEdge display with high performance Intel 13th Gen processor and discrete NVIDIA graphics.', 'Stunning 3.5K OLED touch display brings breathtaking color and sharp details. Crafted with precision-cut aluminum and carbon-fiber palm rest for supreme durability and luxurious tactile comfort.', 174990.00, 159990.00, 8, 'DELL-XPS15-9530', 'prod_dellxps.svg', 0, 1, 0, 1),

(6, 3, 'Sony WH-1000XM5 Wireless Industry Leading Noise Canceling Headphones', 'sony-wh-1000xm5-noise-cancelling-headphones', 'Auto NC Optimizer, 30-hour battery life, ultra-comfortable lightweight design, and crystal-clear hands-free calls.', 'Our industry-leading noise cancellation takes its biggest step forward. With two processors and eight microphones, noise cancellation is more effective than ever on high and mid frequency sounds.', 34990.00, 27990.00, 42, 'SONY-WH1000XM5-BLK', 'prod_sonyxm5.svg', 1, 1, 1, 1),

(7, 3, 'Apple AirPods Pro (2nd Generation) with MagSafe Case (USB-C)', 'airpods-pro-2nd-gen-usbc', 'Up to 2x more Active Noise Cancellation, Adaptive Audio, and Personalized Spatial Audio with dynamic head tracking.', 'The Apple-designed H2 chip pushes advanced audio performance even further, resulting in smarter noise cancellation and more immersive sound. Low-distortion custom driver delivers crisp highs and deep bass.', 24900.00, 20990.00, 50, 'APP-2ND-USBC', 'prod_airpodspro.svg', 1, 1, 1, 1),

(8, 4, 'Men\'s Tailored Italian Slim-Fit Pure Cotton Navy Blazer', 'mens-italian-slim-fit-navy-blazer', 'Single-breasted 2-button formal and semi-casual blazer made from breathable combed cotton fabric.', 'Elevate your wardrobe with this sharply tailored Italian-style single-breasted blazer. Features notch lapels, flap pockets, double back vents, and silky inner lining for maximum all-day comfort.', 5999.00, 2999.00, 35, 'BLZ-MEN-NAVY-M', 'prod_blazer.svg', 1, 0, 1, 1),

(9, 4, 'Women\'s Royal Embroidered Anarkali Kurta & Dupatta Set', 'womens-royal-embroidered-anarkali-set', 'Pure Georgette with intricate gold Zari embroidery, matching churidar, and embellished sheer dupatta.', 'Exude timeless royal grace at weddings, festivals, and celebrations. Crafted from flowing lightweight georgette with artisan embroidery across neckline and flare border.', 4499.00, 2199.00, 28, 'KUR-WOM-EMB-L', 'prod_anarkali.svg', 1, 1, 0, 1),

(10, 4, 'Nike Air Max 270 React Men\'s Running & Lifestyle Shoes', 'nike-air-max-270-react-shoes', 'Max Air 270 heel unit delivers unrivaled, all-day comfort with dual-density foam midsole.', 'The Nike Air Max 270 delivers visible bounce with every step. Updated with vibrant color pops and soft, lightweight fabric that lets your foot breathe naturally during high-impact movement.', 12995.00, 9995.00, 20, 'NIKE-AM270-WHT-9', 'prod_nike270.svg', 0, 1, 1, 1),

(11, 5, 'Apple Watch Ultra 2 (GPS + Cellular, 49mm Titanium Case)', 'apple-watch-ultra-2-gps-cellular', 'The most rugged and capable Apple Watch. Engineered for outdoor adventures and extreme endurance athletics.', 'Powered by the S9 SiP, with a magical new double tap gesture and brightest Apple display ever at 3000 nits. Up to 36 hours of regular battery life and 72 hours in Low Power Mode.', 89900.00, 79900.00, 12, 'AW-ULTRA2-49MM', 'prod_applewatch.svg', 1, 1, 1, 1),

(12, 6, 'Instant Pot Duo 7-in-1 Multi-Use Programmable Electric Pressure Cooker (6 Qt)', 'instant-pot-duo-7-in-1-electric-pressure-cooker', 'Replaces 7 appliances: Pressure cooker, slow cooker, rice cooker, steamer, saute pan, yogurt maker, and warmer.', 'Cook delicious, wholesome meals up to 70% faster than traditional cooking methods. Over 10 built-in safety features including overheat protection and safety lock lid.', 10999.00, 7499.00, 22, 'IPOT-DUO-6QT', 'prod_instantpot.svg', 0, 0, 1, 1),

(13, 6, 'Philips Smart Air Purifier Series 1000i with HEPA Filter', 'philips-smart-air-purifier-series-1000i', 'Purifies rooms up to 380 sq ft. Removes 99.97% of airborne pollutants, allergens, and PM2.5 in under 10 minutes.', 'Equipped with NanoProtect HEPA filtration, smart air quality sensors, real-time digital PM2.5 display, and mobile app connectivity for intelligent automated indoor purification.', 13995.00, 9999.00, 16, 'PHI-AP1000I-WHT', 'prod_airpurifier.svg', 0, 1, 0, 1),

(14, 7, 'Canon EOS R50 Mirrorless Camera with RF-S 18-45mm IS STM Lens', 'canon-eos-r50-mirrorless-camera', '24.2 MP APS-C sensor, 4K uncropped 30p video, Dual Pixel CMOS AF II with subject detection.', 'Compact, lightweight, and intuitive mirrorless camera built for content creators, vloggers, and photographers. Effortlessly captures vibrant stills and ultra-sharp 4K footage.', 68995.00, 57990.00, 10, 'CAN-EOS-R50-KIT', 'prod_canoneos.svg', 1, 0, 1, 1),

(15, 8, 'Atomic Habits: An Easy & Proven Way to Build Good Habits by James Clear', 'atomic-habits-james-clear', 'The definitive, #1 New York Times bestseller on habit formation, productivity, and personal transformation.', 'No matter your goals, Atomic Habits offers a proven framework for improving every day. James Clear reveals practical strategies that teach you how to form good habits, break bad ones, and master tiny behaviors that lead to remarkable results.', 799.00, 499.00, 150, 'BK-ATOMIC-HABITS', 'prod_atomichabits.svg', 1, 1, 1, 1);

-- Insert Product Gallery Images
INSERT INTO `product_images` (`product_id`, `image_url`, `sort_order`) VALUES
(1, 'prod_iphone15pro.svg', 1),
(1, 'prod_iphone15pro_side.svg', 2),
(1, 'prod_iphone15pro_camera.svg', 3),
(2, 'prod_s24ultra.svg', 1),
(2, 'prod_s24ultra_spen.svg', 2),
(4, 'prod_macbookair.svg', 1),
(4, 'prod_macbookair_open.svg', 2),
(6, 'prod_sonyxm5.svg', 1),
(6, 'prod_sonyxm5_case.svg', 2);

-- Insert Coupons
INSERT INTO `coupons` (`id`, `code`, `discount_type`, `discount_value`, `min_order_amount`, `max_discount`, `valid_from`, `valid_to`, `usage_limit`, `times_used`, `is_active`) VALUES
(1, 'KRISHNA10', 'percentage', 10.00, 999.00, 1500.00, '2025-01-01', '2030-12-31', 1000, 12, 1),
(2, 'WELCOME50', 'fixed', 50.00, 499.00, 50.00, '2025-01-01', '2030-12-31', 500, 45, 1),
(3, 'FESTIVE20', 'percentage', 20.00, 1999.00, 3000.00, '2025-01-01', '2030-12-31', 200, 5, 1);

-- Insert Sample Reviews
INSERT INTO `reviews` (`product_id`, `user_id`, `rating`, `title`, `comment`, `status`) VALUES
(1, 1, 5, 'Unbelievable Camera and Build Quality!', 'The natural titanium finish feels so premium and surprisingly light in hand. Battery easily lasts 1.5 days. Night mode photography is unmatched.', 'approved'),
(1, 2, 5, 'Best iPhone yet', 'Upgraded from 12 Pro. The 120Hz display, Action button and USB-C speed are total game changers. Shipping was fast too!', 'approved'),
(2, 2, 5, 'Screen and S-Pen are phenomenal', 'Anti-reflective display works like magic outdoors in direct sunlight. Samsung AI note summary saves me hours every week.', 'approved'),
(4, 1, 5, 'Silent, powerful and lasts all day', 'I do full stack programming and photo editing. Zero fan noise, lightning fast build times, and the battery simply refuses to die.', 'approved'),
(6, 1, 4, 'Supreme sound and noise cancellation', 'Takes away all office chat and airplane drone noise. Soft earcups are very comfortable for 6+ hour listening sessions.', 'approved'),
(15, 1, 5, 'Life Changing Book', 'Every chapter has actionable insights. Changed how I structure my morning routine and focus on deep work.', 'approved');

-- Insert Initial Demo Order
INSERT INTO `orders` (`id`, `order_number`, `user_id`, `shipping_address_id`, `address_snapshot`, `subtotal`, `discount_amount`, `shipping_fee`, `tax_amount`, `grand_total`, `coupon_code`, `order_status`, `payment_method`, `payment_status`, `notes`) VALUES
(1, 'ORD-20261120-1001', 1, 1, 'Krishna Jariwala | Phone: 9876543210 | Flat 402, Shree Ram Heights, Near Ring Road, Surat, Gujarat - 395001, India', 27990.00, 1500.00, 0.00, 0.00, 26490.00, 'KRISHNA10', 'Delivered', 'Cash on Delivery', 'Paid', 'Deliver between 10am and 4pm.'),
(2, 'ORD-20261121-1002', 1, 1, 'Krishna Jariwala | Phone: 9876543210 | Flat 402, Shree Ram Heights, Near Ring Road, Surat, Gujarat - 395001, India', 499.00, 50.00, 49.00, 0.00, 498.00, 'WELCOME50', 'Shipped', 'Credit/Debit Card', 'Paid', 'Express Delivery');

-- Insert Order Items for Demo Orders
INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `product_name`, `price`, `quantity`, `total_price`, `product_image`) VALUES
(1, 1, 6, 'Sony WH-1000XM5 Wireless Industry Leading Noise Canceling Headphones', 27990.00, 1, 27990.00, 'prod_sonyxm5.svg'),
(2, 2, 15, 'Atomic Habits: An Easy & Proven Way to Build Good Habits by James Clear', 499.00, 1, 499.00, 'prod_atomichabits.svg');

-- Insert Demo Payments
INSERT INTO `payments` (`id`, `order_id`, `transaction_id`, `payment_method`, `amount`, `payment_status`, `payment_details`) VALUES
(1, 1, 'TXN-COD-998811', 'Cash on Delivery', 26490.00, 'Paid', 'Collected in cash upon doorstep delivery'),
(2, 2, 'TXN-CARD-443322', 'Credit/Debit Card', 498.00, 'Paid', 'Visa ending in 4242 | Auth Code: 88712');

SET FOREIGN_KEY_CHECKS = 1;
