-- License Management System Database Schema
-- Created for MySQL/MariaDB

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id CHAR(36) PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'accounts', 'user') NOT NULL DEFAULT 'user',
    permissions JSON DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_email (email),
    INDEX idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Currencies table
CREATE TABLE IF NOT EXISTS currencies (
    id CHAR(36) PRIMARY KEY DEFAULT (UUID()),
    code VARCHAR(10) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    symbol VARCHAR(10) NOT NULL,
    exchange_rate_to_inr DECIMAL(10,4) NOT NULL DEFAULT 1.0000,
    is_default BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_currencies_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Clients table
CREATE TABLE IF NOT EXISTS clients (
    id CHAR(36) PRIMARY KEY,
    user_id CHAR(36) NOT NULL,
    name VARCHAR(255) NOT NULL,
    contact_person VARCHAR(255),
    email VARCHAR(255),
    phone VARCHAR(50),
    address TEXT,
    company_name VARCHAR(255),
    gst_treatment VARCHAR(100),
    source_of_supply VARCHAR(100),
    gst VARCHAR(50),
    pan VARCHAR(50),
    currency_id CHAR(36),
    document_path VARCHAR(500),
    status VARCHAR(50) DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_clients_user_id (user_id),
    INDEX idx_clients_email (email),
    INDEX idx_clients_status (status),
    INDEX idx_clients_currency_id (currency_id),
    FOREIGN KEY (currency_id) REFERENCES currencies(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vendors table
CREATE TABLE IF NOT EXISTS vendors (
    id CHAR(36) PRIMARY KEY,
    user_id CHAR(36),
    name VARCHAR(255) NOT NULL,
    contact_person VARCHAR(255),
    email VARCHAR(255),
    phone VARCHAR(50),
    address TEXT,
    company_name VARCHAR(255),
    gst_treatment VARCHAR(100),
    source_of_supply VARCHAR(100),
    gst VARCHAR(50),
    currency_id CHAR(36),
    mode_of_payment VARCHAR(100),
    amount DECIMAL(15,2),
    quantity INT,
    document_path VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_vendors_name (name),
    INDEX idx_vendors_email (email),
    INDEX idx_vendors_currency_id (currency_id),
    FOREIGN KEY (currency_id) REFERENCES currencies(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- License Purchases table
CREATE TABLE IF NOT EXISTS license_purchases (
    id CHAR(36) PRIMARY KEY,
    user_id CHAR(36) NOT NULL,
    client_id CHAR(36),
    tool_name VARCHAR(255) NOT NULL,
    make VARCHAR(255),
    model VARCHAR(255),
    version VARCHAR(100),
    vendor VARCHAR(255),
    cost_per_user DECIMAL(15,2),
    quantity INT DEFAULT 1,
    purchased_quantity INT,
    total_cost DECIMAL(15,2),
    total_cost_inr DECIMAL(15,2),
    purchase_date DATE,
    expiration_date DATE,
    invoice_no VARCHAR(100),
    serial_no VARCHAR(255),
    bill_path VARCHAR(500),
    currency_code VARCHAR(10),
    original_amount DECIMAL(15,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_license_user_id (user_id),
    INDEX idx_license_client_id (client_id),
    INDEX idx_license_expiration (expiration_date),
    INDEX idx_license_tool_name (tool_name),
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sessions table
CREATE TABLE IF NOT EXISTS sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id CHAR(36) NOT NULL,
    token VARCHAR(64) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NOT NULL,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_token (token),
    INDEX idx_user_id (user_id),
    INDEX idx_expires_at (expires_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Company Settings table
CREATE TABLE IF NOT EXISTS company_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_name VARCHAR(255),
    company_email VARCHAR(255),
    company_phone VARCHAR(50),
    company_address TEXT,
    company_logo_path VARCHAR(500),
    company_website VARCHAR(255),
    company_gst VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Email Notification Log table
CREATE TABLE IF NOT EXISTS email_notification_log (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    license_id CHAR(36) NOT NULL,
    recipient_email VARCHAR(255) NOT NULL,
    days_until_expiry INT(11) NOT NULL,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_license_id (license_id),
    INDEX idx_recipient_email (recipient_email),
    INDEX idx_sent_at (sent_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Notification Settings table
CREATE TABLE IF NOT EXISTS notification_settings (
    id CHAR(36) PRIMARY KEY,
    user_id CHAR(36) UNIQUE,
    notify_45_days TINYINT(1) DEFAULT 1,
    notify_30_days TINYINT(1) DEFAULT 1,
    notify_15_days TINYINT(1) DEFAULT 1,
    notify_7_days TINYINT(1) DEFAULT 1,
    notify_5_days TINYINT(1) DEFAULT 1,
    notify_1_day TINYINT(1) DEFAULT 1,
    notify_0_days TINYINT(1) DEFAULT 1,
    email_notifications_enabled TINYINT(1) DEFAULT 1,
    notification_time TIME DEFAULT '09:00:00',
    timezone VARCHAR(50) DEFAULT 'UTC',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_notification_settings_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default currencies
INSERT INTO currencies (id, code, name, symbol, exchange_rate_to_inr, is_default) VALUES
(UUID(), 'INR', 'Indian Rupee', '₹', 1.0000, TRUE),
(UUID(), 'USD', 'US Dollar', '$', 83.0000, FALSE),
(UUID(), 'EUR', 'Euro', '€', 90.0000, FALSE),
(UUID(), 'GBP', 'British Pound', '£', 105.0000, FALSE)
ON DUPLICATE KEY UPDATE code=code;

-- Insert default admin user (password: admin123)
INSERT INTO users (id, email, password, role) VALUES
(UUID(), 'rohan.bhosale@cybaemtech.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin')
ON DUPLICATE KEY UPDATE email=email;
