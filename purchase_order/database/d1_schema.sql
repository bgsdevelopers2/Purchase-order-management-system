-- Cloudflare D1 (SQLite) Schema & Seed Data for Purchase Order Management System

CREATE TABLE IF NOT EXISTS `item_list` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `name` TEXT NOT NULL,
  `description` TEXT NOT NULL,
  `status` INTEGER NOT NULL DEFAULT 0,
  `date_created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT OR IGNORE INTO `item_list` (`id`, `name`, `description`, `status`, `date_created`) VALUES
(1, 'Item 1', 'Sample Item Only. Test 101', 1, '2021-09-08 10:17:19'),
(2, 'Item 102', 'Sample Only', 1, '2021-09-08 10:21:42'),
(3, 'Item 3', 'Sample product 103. 3x25 per boxes', 1, '2021-09-08 10:22:10');

CREATE TABLE IF NOT EXISTS `order_items` (
  `po_id` INTEGER NOT NULL,
  `item_id` INTEGER NOT NULL,
  `unit` TEXT NOT NULL,
  `unit_price` REAL NOT NULL,
  `quantity` REAL NOT NULL
);

CREATE INDEX IF NOT EXISTS `idx_order_items_po_id` ON `order_items` (`po_id`);
CREATE INDEX IF NOT EXISTS `idx_order_items_item_id` ON `order_items` (`item_id`);

INSERT INTO `order_items` (`po_id`, `item_id`, `unit`, `unit_price`, `quantity`)
SELECT 2, 1, 'pcs', 3788.99, 10
WHERE NOT EXISTS (SELECT 1 FROM `order_items` WHERE `po_id` = 2 AND `item_id` = 1);

INSERT INTO `order_items` (`po_id`, `item_id`, `unit`, `unit_price`, `quantity`)
SELECT 1, 1, 'boxes', 15000, 10
WHERE NOT EXISTS (SELECT 1 FROM `order_items` WHERE `po_id` = 1 AND `item_id` = 1);

INSERT INTO `order_items` (`po_id`, `item_id`, `unit`, `unit_price`, `quantity`)
SELECT 1, 2, 'pcs', 17999.9, 6
WHERE NOT EXISTS (SELECT 1 FROM `order_items` WHERE `po_id` = 1 AND `item_id` = 2);

CREATE TABLE IF NOT EXISTS `po_list` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `po_no` TEXT NOT NULL,
  `supplier_id` INTEGER NOT NULL,
  `discount_percentage` REAL NOT NULL DEFAULT 0,
  `discount_amount` REAL NOT NULL DEFAULT 0,
  `tax_percentage` REAL NOT NULL DEFAULT 0,
  `tax_amount` REAL NOT NULL DEFAULT 0,
  `notes` TEXT NOT NULL DEFAULT '',
  `status` INTEGER NOT NULL DEFAULT 0,
  `date_created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_updated` DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS `idx_po_list_supplier_id` ON `po_list` (`supplier_id`);

INSERT OR IGNORE INTO `po_list` (`id`, `po_no`, `supplier_id`, `discount_percentage`, `discount_amount`, `tax_percentage`, `tax_amount`, `notes`, `status`, `date_created`, `date_updated`) VALUES
(1, 'PO-94619964639', 1, 2, 5159.99, 12, 30959.9, 'Sample Purchase Order Only', 1, '2021-09-08 15:20:57', '2021-09-08 15:59:56'),
(2, 'PO-92093417806', 2, 1, 378.899, 12, 4546.79, 'Sample', 0, '2021-09-08 15:49:55', '2021-09-08 16:03:16');

CREATE TABLE IF NOT EXISTS `supplier_list` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `name` TEXT NOT NULL,
  `address` TEXT NOT NULL,
  `contact_person` TEXT NOT NULL,
  `contact` TEXT NOT NULL,
  `email` TEXT NOT NULL,
  `status` INTEGER NOT NULL DEFAULT 1,
  `date_created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT OR IGNORE INTO `supplier_list` (`id`, `name`, `address`, `contact_person`, `contact`, `email`, `status`, `date_created`) VALUES
(1, 'Supplier 101', 'Sample Address Only', 'George Wilson', '09123459879', 'supplier101@gmail.com', 1, '2021-09-08 09:46:45'),
(2, 'Supplier 102', 'Supplier 102 Address, 23rd St, Sample City, Test Province, ####', 'Samantha Lou', '09332145889', 'sLou@supplier102.com', 1, '2021-09-08 10:25:12');

CREATE TABLE IF NOT EXISTS `system_info` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `meta_field` TEXT NOT NULL,
  `meta_value` TEXT NOT NULL
);

INSERT OR IGNORE INTO `system_info` (`id`, `meta_field`, `meta_value`) VALUES
(1, 'name', 'Purchase Order Management System - PHP'),
(6, 'short_name', 'POMS-PHP'),
(11, 'logo', 'uploads/1631064180_sample_compaby_logo.jpg'),
(13, 'user_avatar', 'uploads/user_avatar.jpg'),
(14, 'cover', 'uploads/1631064360_sample_bg.jpg'),
(15, 'company_name', 'My Sample Company Co.'),
(16, 'company_email', 'info@sampleco.com'),
(17, 'company_address', 'Sample Address, 23rd St., Sample City, ####');

CREATE TABLE IF NOT EXISTS `users` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `firstname` TEXT NOT NULL,
  `lastname` TEXT NOT NULL,
  `username` TEXT NOT NULL,
  `password` TEXT NOT NULL,
  `avatar` TEXT DEFAULT NULL,
  `last_login` DATETIME DEFAULT NULL,
  `type` INTEGER NOT NULL DEFAULT 0,
  `date_added` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_updated` DATETIME DEFAULT NULL
);

INSERT OR IGNORE INTO `users` (`id`, `firstname`, `lastname`, `username`, `password`, `avatar`, `last_login`, `type`, `date_added`, `date_updated`) VALUES
(1, 'Adminstrator', 'Admin', 'admin', '0192023a7bbd73250516f069df18b500', 'uploads/1624240500_avatar.png', NULL, 1, '2021-01-20 14:02:37', '2021-06-21 09:55:07'),
(3, 'Mike ', 'Williams', 'mwilliams', 'a88df23ac492e6e2782df6586a0c645f', 'uploads/1630999200_avatar5.png', NULL, 2, '2021-09-07 15:20:40', NULL);
