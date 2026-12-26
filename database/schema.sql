-- Ko-UKM Online Store: tables and sample products. Contains no customers, orders or admin accounts.
CREATE DATABASE IF NOT EXISTS ko_ukm CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ko_ukm;

CREATE TABLE `admins` (
  `admin_id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_name` varchar(100) NOT NULL,
  `admin_email` varchar(150) NOT NULL,
  `admin_pass` varchar(255) NOT NULL,
  PRIMARY KEY (`admin_id`),
  UNIQUE KEY `admin_email` (`admin_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `categories` (
  `cat_id` int(11) NOT NULL AUTO_INCREMENT,
  `cat_title` varchar(100) NOT NULL,
  PRIMARY KEY (`cat_id`),
  UNIQUE KEY `cat_title` (`cat_title`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `customers` (
  `customer_id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_name` varchar(100) NOT NULL,
  `customer_email` varchar(150) NOT NULL,
  `customer_pass` varchar(255) NOT NULL,
  `customer_contact` varchar(20) DEFAULT NULL,
  `customer_address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`customer_id`),
  UNIQUE KEY `customer_email` (`customer_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `products` (
  `product_id` int(11) NOT NULL AUTO_INCREMENT,
  `cat_id` int(11) NOT NULL,
  `product_title` varchar(200) NOT NULL,
  `product_image` varchar(255) DEFAULT 'default.png',
  `product_price` decimal(10,2) NOT NULL,
  `product_desc` text DEFAULT NULL,
  `product_keywords` varchar(255) DEFAULT NULL,
  `product_stock` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`product_id`),
  KEY `cat_id` (`cat_id`),
  CONSTRAINT `products_ibfk_1` FOREIGN KEY (`cat_id`) REFERENCES `categories` (`cat_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `orders` (
  `order_id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `order_amount` int(11) NOT NULL DEFAULT 1 COMMENT 'Quantity',
  `unit_price` decimal(10,2) NOT NULL COMMENT 'Price of one item when it was ordered',
  `order_status` enum('pending','confirmed','completed','cancelled') DEFAULT 'pending',
  `order_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `transaction_ref` varchar(50) DEFAULT NULL COMMENT 'Shared reference number for one checkout (billExternalReferenceNo)',
  `bill_code` varchar(50) DEFAULT NULL COMMENT 'ToyyibPay BillCode returned by createBill API',
  `payment_ref_no` varchar(50) DEFAULT NULL COMMENT 'ToyyibPay refno once payment is completed',
  PRIMARY KEY (`order_id`),
  KEY `customer_id` (`customer_id`),
  KEY `product_id` (`product_id`),
  KEY `idx_transaction_ref` (`transaction_ref`),
  KEY `idx_bill_code` (`bill_code`),
  CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE CASCADE,
  CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO categories (cat_id, cat_title) VALUES
  (1, 'Stationery'), (2, 'Food & Beverages'), (3, 'Apparel'),
  (4, 'Books & References'), (5, 'Electronics'), (6, 'Health & Wellness');

INSERT INTO products (cat_id, product_title, product_image, product_price, product_desc, product_keywords, product_stock) VALUES
  (1, 'Colour Pen Set (3 pcs)', 'pens.jpg', 4.00, 'Blue, green and red pens with clip-on caps.', 'pen,stationery,writing', 200),
  (2, 'Mineral Water 500ml', 'water.jpg', 1.50, 'One 500ml bottle of mineral water.', 'water,drink,beverage', 80),
  (2, 'Instant Noodle Assorted', 'noodles.jpg', 2.50, 'Assorted flavours of instant noodle. Photo shows a serving suggestion.', 'food,noodle,instant', 150),
  (3, 'Plain T-Shirt (Size M)', 'tshirt.jpg', 35.00, 'Plain white cotton T-shirt, size M.', 'tshirt,apparel,white', 50),
  (3, 'Yellow Cap', 'cap.jpg', 25.00, 'Plain yellow cap, one size fits all.', 'cap,hat,apparel,yellow', 60),
  (4, 'Second-Hand Book Set', 'book.jpg', 45.00, 'A set of used hardback books.', 'book,used,reading', 30),
  (5, 'USB-C Cable 1m', 'cable.jpg', 12.00, 'White USB-C charging cable, 1 metre.', 'usb,cable,electronics', 120),
  (6, 'Hand Sanitiser 500ml', 'sanitiser.jpg', 12.90, 'Hand sanitiser in a 500ml pump bottle.', 'sanitiser,health,hygiene', 5);
