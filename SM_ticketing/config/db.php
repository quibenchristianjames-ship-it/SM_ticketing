<?php
class Database {
    private $conn;

    public function __construct() {
        $host = '127.0.0.1';
        $user = 'root';
        $pass = '';
        $dbName = 'sm_ticketing';

        $this->conn = new mysqli($host, $user, $pass);
        if ($this->conn->connect_error) {
            die('Database connection failed: ' . $this->conn->connect_error);
        }

        $this->conn->query("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $this->conn->select_db($dbName);
        $this->conn->set_charset('utf8mb4');

        $this->initSchema();
    }

    public function getConnection() {
        return $this->conn;
    }

    private function ensureColumnExists($table, $column, $definition) {
        $result = $this->conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
        if ($result && $result->num_rows === 0) {
            $this->conn->query("ALTER TABLE `$table` ADD COLUMN $definition");
        }
    }

    public function initSchema() {
        $this->conn->query("CREATE TABLE IF NOT EXISTS `users` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `username` VARCHAR(100) NOT NULL UNIQUE,
            `password` VARCHAR(255) NOT NULL,
            `role` VARCHAR(20) NOT NULL DEFAULT 'user',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->ensureColumnExists('users', 'first_name', '`first_name` VARCHAR(100) DEFAULT NULL');
        $this->ensureColumnExists('users', 'last_name', '`last_name` VARCHAR(100) DEFAULT NULL');

        $this->conn->query("CREATE TABLE IF NOT EXISTS `events` (
            `id` VARCHAR(50) PRIMARY KEY,
            `title` VARCHAR(255) NOT NULL,
            `venue` VARCHAR(255) NOT NULL,
            `date` DATE NOT NULL,
            `layout` VARCHAR(100) DEFAULT NULL,
            `image_path` VARCHAR(255) DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->ensureColumnExists('events', 'image_path', '`image_path` VARCHAR(255) DEFAULT NULL AFTER `layout`');

        $this->conn->query("CREATE TABLE IF NOT EXISTS `event_ticket_tiers` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `event_id` VARCHAR(50) NOT NULL,
            `tier_name` VARCHAR(100) NOT NULL,
            `price` DECIMAL(10, 2) NOT NULL,
            `ticket_limit` INT NOT NULL DEFAULT 0,
            `sold_count` INT NOT NULL DEFAULT 0,
            FOREIGN KEY (`event_id`) REFERENCES `events`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->ensureColumnExists('event_ticket_tiers', 'ticket_limit', '`ticket_limit` INT NOT NULL DEFAULT 0');
        $this->ensureColumnExists('event_ticket_tiers', 'sold_count', '`sold_count` INT NOT NULL DEFAULT 0');

        $this->conn->query("CREATE TABLE IF NOT EXISTS `inventory_allocations` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `event_name` VARCHAR(255) NOT NULL,
            `online_inventory` INT DEFAULT 0,
            `physical_inventory` INT DEFAULT 0,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->conn->query("CREATE TABLE IF NOT EXISTS `voucher_campaigns` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `campaign_name` VARCHAR(255) NOT NULL,
            `code_prefix` VARCHAR(10) NOT NULL,
            `quantity` INT NOT NULL,
            `generated_codes` TEXT NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->conn->query("CREATE TABLE IF NOT EXISTS `sales_reports` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `event_title` VARCHAR(255) NOT NULL,
            `total_sales` DECIMAL(12, 2) NOT NULL,
            `commission_rate` DECIMAL(5, 2) NOT NULL,
            `promoter_share` DECIMAL(12, 2) NOT NULL,
            `generated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->conn->query("CREATE TABLE IF NOT EXISTS `orders` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT DEFAULT NULL,
            `order_id` VARCHAR(50) DEFAULT NULL,
            `username` VARCHAR(100) DEFAULT NULL,
            `event_id` VARCHAR(50) DEFAULT NULL,
            `event_title` VARCHAR(255) NOT NULL,
            `event_venue` VARCHAR(255) DEFAULT NULL,
            `event_date` VARCHAR(255) DEFAULT NULL,
            `event_time` VARCHAR(50) DEFAULT NULL,
            `tiers_summary` TEXT DEFAULT NULL,
            `grand_total` DECIMAL(12,2) NOT NULL DEFAULT 0,
            `status` VARCHAR(50) DEFAULT 'PENDING',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->ensureColumnExists('orders', 'order_id', '`order_id` VARCHAR(50) DEFAULT NULL');
        $this->ensureColumnExists('orders', 'username', '`username` VARCHAR(100) DEFAULT NULL');
        $this->ensureColumnExists('orders', 'event_id', '`event_id` VARCHAR(50) DEFAULT NULL');
        $this->ensureColumnExists('orders', 'event_title', '`event_title` VARCHAR(255) DEFAULT NULL');
        $this->ensureColumnExists('orders', 'event_venue', '`event_venue` VARCHAR(255) DEFAULT NULL');
        $this->ensureColumnExists('orders', 'event_date', '`event_date` VARCHAR(255) DEFAULT NULL');
        $this->ensureColumnExists('orders', 'event_time', '`event_time` VARCHAR(50) DEFAULT NULL');
        $this->ensureColumnExists('orders', 'tiers_summary', '`tiers_summary` TEXT DEFAULT NULL');
        $this->ensureColumnExists('orders', 'grand_total', '`grand_total` DECIMAL(12,2) NOT NULL DEFAULT 0');
        $this->ensureColumnExists('orders', 'status', '`status` VARCHAR(50) DEFAULT \'PENDING\'');

        $stmt = $this->conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
        if ($stmt) {
            $adminUser = 'admin';
            $stmt->bind_param('s', $adminUser);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows === 0) {
                $stmt->close();
                $defaultPass = password_hash('admin123', PASSWORD_BCRYPT);
                $insert = $this->conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'admin')");
                if ($insert) {
                    $insert->bind_param('ss', $adminUser, $defaultPass);
                    $insert->execute();
                    $insert->close();
                }
            } else {
                $stmt->close();
            }
        }
    }
}
?>