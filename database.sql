-- Trading AI Database Schema - Fixed for phpMyAdmin
-- ساختار پایگاه داده سیستم معاملاتی هوشمند

CREATE DATABASE IF NOT EXISTS `trading_ai` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `trading_ai`;

-- Users table
CREATE TABLE `users` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `username` VARCHAR(50) UNIQUE NOT NULL,
    `email` VARCHAR(100) UNIQUE NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `risk_tolerance` ENUM('conservative', 'moderate', 'aggressive') DEFAULT 'moderate',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Assets table
CREATE TABLE `assets` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `symbol` VARCHAR(20) UNIQUE NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `type` ENUM('crypto', 'commodity', 'stock', 'forex') NOT NULL,
    `blockchain` VARCHAR(50),
    `contract_address` VARCHAR(255),
    `current_price` DECIMAL(20,8) DEFAULT 0,
    `price_change_24h` DECIMAL(10,4) DEFAULT 0,
    `volume_24h` DECIMAL(20,2) DEFAULT 0,
    `market_cap` DECIMAL(20,2) DEFAULT 0,
    `last_updated` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `is_active` BOOLEAN DEFAULT TRUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Portfolios table
CREATE TABLE `portfolios` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `user_id` INT NOT NULL,
    `initial_capital` DECIMAL(15,2) NOT NULL,
    `current_capital` DECIMAL(15,2) NOT NULL,
    `available_cash` DECIMAL(15,2) NOT NULL,
    `total_invested` DECIMAL(15,2) DEFAULT 0,
    `total_return` DECIMAL(15,2) DEFAULT 0,
    `risk_tolerance` ENUM('conservative', 'moderate', 'aggressive') DEFAULT 'moderate',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Holdings table
CREATE TABLE `holdings` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `user_id` INT NOT NULL,
    `asset_id` INT NOT NULL,
    `quantity` DECIMAL(20,8) NOT NULL,
    `avg_price` DECIMAL(20,8) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Transactions table
CREATE TABLE `transactions` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `user_id` INT NOT NULL,
    `asset_id` INT NOT NULL,
    `type` ENUM('BUY', 'SELL') NOT NULL,
    `quantity` DECIMAL(20,8) NOT NULL,
    `price` DECIMAL(20,8) NOT NULL,
    `total_amount` DECIMAL(15,2) NOT NULL,
    `fees` DECIMAL(10,4) DEFAULT 0,
    `notes` TEXT,
    `timestamp` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Price history table
CREATE TABLE `price_history` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `asset_id` INT NOT NULL,
    `price` DECIMAL(20,8) NOT NULL,
    `volume` DECIMAL(20,2) DEFAULT 0,
    `market_cap` DECIMAL(20,2) DEFAULT 0,
    `timestamp` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `timeframe` ENUM('1m', '5m', '15m', '1h', '4h', '1d') DEFAULT '1d'
);

-- Trading signals table
CREATE TABLE `trading_signals` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `user_id` INT NOT NULL,
    `asset_id` INT NOT NULL,
    `signal_type` ENUM('BUY', 'SELL', 'HOLD') NOT NULL,
    `confidence` DECIMAL(5,2) NOT NULL,
    `entry_price` DECIMAL(20,8),
    `stop_loss` DECIMAL(20,8),
    `take_profit` DECIMAL(20,8),
    `timeframe` VARCHAR(10) NOT NULL,
    `source` ENUM('technical', 'ai', 'pattern', 'combined') NOT NULL,
    `status` ENUM('active', 'executed', 'expired', 'cancelled') DEFAULT 'active',
    `analysis_data` JSON,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `expires_at` TIMESTAMP NULL
);

-- Analysis results table
CREATE TABLE `analysis_results` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `asset_id` INT NOT NULL,
    `analysis_type` ENUM('technical', 'pattern', 'ai', 'risk') NOT NULL,
    `timeframe` VARCHAR(10) NOT NULL,
    `result_data` JSON NOT NULL,
    `confidence` DECIMAL(5,2),
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Portfolio performance history
CREATE TABLE `portfolio_performance` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `user_id` INT NOT NULL,
    `total_value` DECIMAL(15,2) NOT NULL,
    `daily_return` DECIMAL(10,4),
    `total_return` DECIMAL(10,4),
    `risk_score` DECIMAL(5,2),
    `sharpe_ratio` DECIMAL(8,4),
    `max_drawdown` DECIMAL(8,4),
    `date` DATE NOT NULL
);

-- AI recommendations table
CREATE TABLE `ai_recommendations` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `user_id` INT NOT NULL,
    `recommendation_type` ENUM('allocation', 'rebalance', 'signal', 'risk') NOT NULL,
    `content` JSON NOT NULL,
    `confidence` DECIMAL(5,2),
    `status` ENUM('pending', 'accepted', 'rejected', 'expired') DEFAULT 'pending',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `expires_at` TIMESTAMP NULL
);

-- Market data cache
CREATE TABLE `market_data_cache` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `cache_key` VARCHAR(255) UNIQUE NOT NULL,
    `data` JSON NOT NULL,
    `expires_at` TIMESTAMP NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- System logs
CREATE TABLE `system_logs` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `level` ENUM('DEBUG', 'INFO', 'WARNING', 'ERROR') NOT NULL,
    `message` TEXT NOT NULL,
    `context` JSON,
    `user_id` INT,
    `ip_address` VARCHAR(45),
    `user_agent` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Add foreign keys
ALTER TABLE `portfolios` 
ADD CONSTRAINT `fk_portfolios_user` 
FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE;

ALTER TABLE `holdings` 
ADD CONSTRAINT `fk_holdings_user` 
FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
ADD CONSTRAINT `fk_holdings_asset` 
FOREIGN KEY (`asset_id`) REFERENCES `assets`(`id`) ON DELETE CASCADE;

ALTER TABLE `transactions` 
ADD CONSTRAINT `fk_transactions_user` 
FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
ADD CONSTRAINT `fk_transactions_asset` 
FOREIGN KEY (`asset_id`) REFERENCES `assets`(`id`) ON DELETE CASCADE;

ALTER TABLE `price_history` 
ADD CONSTRAINT `fk_price_history_asset` 
FOREIGN KEY (`asset_id`) REFERENCES `assets`(`id`) ON DELETE CASCADE;

ALTER TABLE `trading_signals` 
ADD CONSTRAINT `fk_trading_signals_user` 
FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
ADD CONSTRAINT `fk_trading_signals_asset` 
FOREIGN KEY (`asset_id`) REFERENCES `assets`(`id`) ON DELETE CASCADE;

ALTER TABLE `analysis_results` 
ADD CONSTRAINT `fk_analysis_results_asset` 
FOREIGN KEY (`asset_id`) REFERENCES `assets`(`id`) ON DELETE CASCADE;

ALTER TABLE `portfolio_performance` 
ADD CONSTRAINT `fk_portfolio_performance_user` 
FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE;

ALTER TABLE `ai_recommendations` 
ADD CONSTRAINT `fk_ai_recommendations_user` 
FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE;

ALTER TABLE `system_logs` 
ADD CONSTRAINT `fk_system_logs_user` 
FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL;

-- Add indexes
ALTER TABLE `holdings` 
ADD UNIQUE KEY `unique_user_asset` (`user_id`, `asset_id`),
ADD INDEX `idx_user_id` (`user_id`),
ADD INDEX `idx_asset_id` (`asset_id`);

ALTER TABLE `portfolios` 
ADD INDEX `idx_user_id` (`user_id`);

ALTER TABLE `transactions` 
ADD INDEX `idx_user_id` (`user_id`),
ADD INDEX `idx_asset_id` (`asset_id`),
ADD INDEX `idx_timestamp` (`timestamp`);

ALTER TABLE `price_history` 
ADD INDEX `idx_asset_timeframe` (`asset_id`, `timeframe`),
ADD INDEX `idx_timestamp` (`timestamp`);

ALTER TABLE `trading_signals` 
ADD INDEX `idx_user_asset` (`user_id`, `asset_id`),
ADD INDEX `idx_status` (`status`),
ADD INDEX `idx_created_at` (`created_at`);

ALTER TABLE `analysis_results` 
ADD INDEX `idx_asset_type` (`asset_id`, `analysis_type`),
ADD INDEX `idx_timeframe` (`timeframe`),
ADD INDEX `idx_created_at` (`created_at`);

ALTER TABLE `portfolio_performance` 
ADD UNIQUE KEY `unique_user_date` (`user_id`, `date`),
ADD INDEX `idx_user_id` (`user_id`),
ADD INDEX `idx_date` (`date`);

ALTER TABLE `ai_recommendations` 
ADD INDEX `idx_user_type` (`user_id`, `recommendation_type`),
ADD INDEX `idx_status` (`status`),
ADD INDEX `idx_created_at` (`created_at`);

ALTER TABLE `market_data_cache` 
ADD INDEX `idx_cache_key` (`cache_key`),
ADD INDEX `idx_expires_at` (`expires_at`);

ALTER TABLE `system_logs` 
ADD INDEX `idx_level` (`level`),
ADD INDEX `idx_user_id` (`user_id`),
ADD INDEX `idx_created_at` (`created_at`);

-- Insert default data
INSERT INTO `users` (`username`, `email`, `password_hash`, `risk_tolerance`) VALUES 
('admin', 'admin@trading-ai.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'moderate');

INSERT INTO `assets` (`symbol`, `name`, `type`, `blockchain`, `contract_address`) VALUES 
('BTC', 'Bitcoin', 'crypto', 'Bitcoin', '0x0000000000000000000000000000000000000000'),
('ETH', 'Ethereum', 'crypto', 'Ethereum', '0x0000000000000000000000000000000000000000'),
('SOL', 'Solana', 'crypto', 'Solana', '0x0000000000000000000000000000000000000000'),
('XRP', 'Ripple', 'crypto', 'XRPL', '0x0000000000000000000000000000000000000000'),
('DOGE', 'Dogecoin', 'crypto', 'Dogechain', '0x0000000000000000000000000000000000000000'),
('XAU', 'Gold', 'commodity', NULL, NULL),
('XAG', 'Silver', 'commodity', NULL, NULL);

INSERT INTO `portfolios` (`user_id`, `initial_capital`, `current_capital`, `available_cash`, `risk_tolerance`) VALUES 
(1, 10000.00, 10000.00, 10000.00, 'moderate');