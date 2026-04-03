-- ============================================================
-- KADILI HOTSPOT - Database Schema
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+03:00";

-- Users (Admins & Resellers)
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL UNIQUE,
  `phone` varchar(20) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','reseller') NOT NULL DEFAULT 'reseller',
  `status` enum('active','inactive','suspended') NOT NULL DEFAULT 'inactive',
  `wallet_balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `promo_code_used` varchar(50) DEFAULT NULL,
  `registration_fee_paid` tinyint(1) NOT NULL DEFAULT 0,
  `subscription_expires` date DEFAULT NULL,
  `otp_verified` tinyint(1) NOT NULL DEFAULT 0,
  `otp_code` varchar(10) DEFAULT NULL,
  `otp_expires` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Routers
CREATE TABLE IF NOT EXISTS `routers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `identity` varchar(100) DEFAULT NULL,
  `ip_address` varchar(50) NOT NULL,
  `api_port` int(5) NOT NULL DEFAULT 8728,
  `api_user` varchar(100) NOT NULL DEFAULT 'admin',
  `api_password` varchar(255) NOT NULL DEFAULT '',
  `vpn_type` enum('sstp','l2tp','none') NOT NULL DEFAULT 'none',
  `vpn_user` varchar(100) DEFAULT NULL,
  `vpn_password` varchar(255) DEFAULT NULL,
  `onboarding_step` tinyint(1) NOT NULL DEFAULT 0,
  `wan_interface` varchar(50) DEFAULT NULL,
  `lan_interfaces` text DEFAULT NULL,
  `bridge_name` varchar(50) DEFAULT 'bridge-hotspot',
  `gateway_ip` varchar(20) DEFAULT '10.10.10.1',
  `subnet` varchar(20) DEFAULT '10.10.10.0/24',
  `dns_name` varchar(100) DEFAULT 'wifi.kadili.net',
  `hotspot_deployed` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('online','offline','pending') NOT NULL DEFAULT 'pending',
  `subscription_status` enum('active','expired','trial') NOT NULL DEFAULT 'trial',
  `subscription_expires` date DEFAULT NULL,
  `last_seen` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Hotspot Profiles (Voucher Plans)
CREATE TABLE IF NOT EXISTS `hotspot_profiles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `router_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `display_name` varchar(100) NOT NULL,
  `duration_value` int(5) NOT NULL,
  `duration_unit` enum('minutes','hours','days') NOT NULL DEFAULT 'hours',
  `price` decimal(10,2) NOT NULL,
  `speed_up` varchar(20) DEFAULT '2M',
  `speed_down` varchar(20) DEFAULT '2M',
  `shared_users` int(3) DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `router_id` (`router_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Vouchers
CREATE TABLE IF NOT EXISTS `vouchers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `router_id` int(11) NOT NULL,
  `profile_id` int(11) NOT NULL,
  `code` varchar(20) NOT NULL UNIQUE,
  `username` varchar(50) NOT NULL,
  `password` varchar(50) NOT NULL,
  `status` enum('unused','active','expired','sold') NOT NULL DEFAULT 'unused',
  `type` enum('auto','manual','printed') NOT NULL DEFAULT 'auto',
  `buyer_phone` varchar(20) DEFAULT NULL,
  `buyer_name` varchar(100) DEFAULT NULL,
  `payment_method` enum('palmpesa','zenopay','manual') DEFAULT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `order_id` varchar(100) DEFAULT NULL,
  `activated_at` datetime DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `router_id` (`router_id`),
  KEY `profile_id` (`profile_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Transactions / Payments
CREATE TABLE IF NOT EXISTS `transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `router_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `voucher_id` int(11) DEFAULT NULL,
  `type` enum('voucher_sale','subscription','registration','wallet_topup','withdrawal') NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `gateway` enum('palmpesa','zenopay','manual','wallet') NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `order_id` varchar(100) DEFAULT NULL,
  `status` enum('pending','completed','failed','cancelled') NOT NULL DEFAULT 'pending',
  `raw_callback` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `router_id` (`router_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Promo Codes
CREATE TABLE IF NOT EXISTS `promo_codes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL UNIQUE,
  `type` enum('waive_registration','discount_percent','discount_fixed') NOT NULL DEFAULT 'waive_registration',
  `discount_value` decimal(10,2) NOT NULL DEFAULT 0.00,
  `max_uses` int(5) NOT NULL DEFAULT 1,
  `used_count` int(5) NOT NULL DEFAULT 0,
  `valid_from` date DEFAULT NULL,
  `valid_until` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Promo Code Usage Log
CREATE TABLE IF NOT EXISTS `promo_code_usage` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `promo_code_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `used_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- System Settings
CREATE TABLE IF NOT EXISTS `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL UNIQUE,
  `setting_value` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Bulk SMS Logs
CREATE TABLE IF NOT EXISTS `sms_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `recipient` varchar(20) NOT NULL,
  `message` text NOT NULL,
  `type` enum('otp','payment','alert','announcement','report') NOT NULL DEFAULT 'alert',
  `beem_request_id` varchar(50) DEFAULT NULL,
  `status` enum('sent','failed','pending') NOT NULL DEFAULT 'pending',
  `error_message` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- OTP Logs
CREATE TABLE IF NOT EXISTS `otp_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `phone` varchar(20) NOT NULL,
  `otp_code` varchar(10) NOT NULL,
  `beem_request_id` varchar(100) DEFAULT NULL,
  `status` enum('sent','verified','expired','failed') NOT NULL DEFAULT 'sent',
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Wallet Withdrawals
CREATE TABLE IF NOT EXISTS `withdrawals` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `fee` decimal(12,2) NOT NULL DEFAULT 0.00,
  `net_amount` decimal(12,2) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `method` enum('mpesa','tigopesa','airtel','halopesa') NOT NULL DEFAULT 'mpesa',
  `status` enum('pending','approved','rejected','paid') NOT NULL DEFAULT 'pending',
  `admin_note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Announcements
CREATE TABLE IF NOT EXISTS `announcements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `target` enum('all','resellers','admins') NOT NULL DEFAULT 'all',
  `send_sms` tinyint(1) NOT NULL DEFAULT 0,
  `sms_sent_count` int(5) NOT NULL DEFAULT 0,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Captive Portal OTP Sessions (for hotspot users)
CREATE TABLE IF NOT EXISTS `captive_otp_sessions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `router_id` int(11) NOT NULL,
  `mac_address` varchar(20) DEFAULT NULL,
  `phone` varchar(20) NOT NULL,
  `otp_code` varchar(10) NOT NULL,
  `verified` tinyint(1) NOT NULL DEFAULT 0,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Default Settings
-- ============================================================
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
-- Payment Gateways
('palmpesa_enabled', '0'),
('palmpesa_api_token', ''),
('palmpesa_callback_url', ''),
('zenopay_enabled', '0'),
('zenopay_api_key', ''),
('zenopay_callback_url', ''),
-- Beem SMS
('beem_sms_enabled', '0'),
('beem_sms_api_key', 'f8d1f94c2e0c105e'),
('beem_sms_secret_key', 'ODJmYTVkMWI5N2U3OTZmZWEzZWE3NjZlOWQ4OTBmOTExYjRiM2E0NGE2ZjA5ZGNkZWRiNjBmNDYxNmQxMmYwNA=='),
('beem_sms_sender_id', 'KadiliNet'),
-- Beem OTP
('beem_otp_enabled', '0'),
('beem_otp_api_key', 'e7290c98483303bf'),
('beem_otp_secret_key', 'NjFhNjNmMWVkNTFhODc0MTQzMzg5ZjdiY2FmZDY0MWQyMTljN2IyOWYxOTM3YmE1MzBmNDkzYWI2YzQ0ZDk2OQ=='),
-- Hotspot OTP Gate
('hotspot_otp_enabled', '0'),
-- Billing
('registration_fee', '150000'),
('monthly_fee', '12000'),
('withdrawal_min', '33000'),
('withdrawal_fee_percent', '10'),
-- System
('site_name', 'Kadili Hotspot'),
('site_url', 'https://kadilihotspot.ct.ws'),
('admin_email', 'kadiliy17@gmail.com'),
('admin_phone', '0618240534'),
('maintenance_mode', '0');

-- ============================================================
-- Default Admin User
-- ============================================================
INSERT INTO `users` (`name`, `email`, `phone`, `password`, `role`, `status`, `otp_verified`, `registration_fee_paid`) VALUES
('Admin', 'Kadiliy17@gmail.com', '0618240534', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active', 1, 1);
-- Default password: Kadili@123

-- ============================================================
-- Sample Promo Code (for business partners)
-- ============================================================
INSERT INTO `promo_codes` (`code`, `type`, `discount_value`, `max_uses`, `notes`) VALUES
('PARTNER2025', 'waive_registration', 150000.00, 100, 'Waives registration fee for business partners');
