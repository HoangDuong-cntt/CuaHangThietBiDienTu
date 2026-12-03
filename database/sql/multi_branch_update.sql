-- Script SQL thuần đồng bộ cấu trúc Đa chi nhánh (Multi-Branch)
-- Tương đương 2 migration:
--   2026_12_03_000001_create_branches_and_branch_inventories_tables
--   2026_12_03_000002_add_branch_id_to_orders_table

CREATE TABLE IF NOT EXISTS `branches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `province` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ward` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `street_address` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `branches_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `branch_inventories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `branch_id` bigint unsigned NOT NULL,
  `product_variant_id` bigint unsigned NOT NULL,
  `stock_quantity` int unsigned NOT NULL DEFAULT '0',
  `low_stock_threshold` int unsigned NOT NULL DEFAULT '5',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `branch_inventories_branch_id_product_variant_id_unique` (`branch_id`, `product_variant_id`),
  KEY `branch_inventories_product_variant_id_foreign` (`product_variant_id`),
  CONSTRAINT `branch_inventories_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `branch_inventories_product_variant_id_foreign` FOREIGN KEY (`product_variant_id`) REFERENCES `product_variants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `orders`
  ADD COLUMN `branch_id` bigint unsigned NULL AFTER `coupon_id`,
  ADD CONSTRAINT `orders_branch_id_foreign` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL;

-- Khởi tạo chi nhánh mặc định ban đầu (nếu chưa có)
INSERT INTO `branches` (`code`, `name`, `phone`, `province`, `ward`, `street_address`, `is_default`, `is_active`, `created_at`, `updated_at`)
SELECT 'CN-MAIN', 'SmartTech D&D - Chi nhánh chính', '0901234567', 'Tỉnh Khánh Hòa', 'Phường Bắc Nha Trang', '02 Nguyễn Đình Chiểu', 1, 1, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `branches` WHERE `code` = 'CN-MAIN');

-- Đồng bộ tồn kho hiện tại của product_variants vào chi nhánh mặc định
INSERT INTO `branch_inventories` (`branch_id`, `product_variant_id`, `stock_quantity`, `low_stock_threshold`, `created_at`, `updated_at`)
SELECT b.id, pv.id, pv.stock_quantity, COALESCE(pv.low_stock_threshold, 5), NOW(), NOW()
FROM `product_variants` pv
CROSS JOIN `branches` b
WHERE b.code = 'CN-MAIN'
  AND NOT EXISTS (
    SELECT 1 FROM `branch_inventories` bi
    WHERE bi.branch_id = b.id AND bi.product_variant_id = pv.id
  );
