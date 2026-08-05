-- ============================================================
-- Inventory Management System - Database Schema
-- MySQL / XAMPP
-- Import this file via phpMyAdmin or:
--   mysql -u root -p < database/schema.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS inventory_system
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE inventory_system;

-- ------------------------------------------------------------
-- Users
-- ------------------------------------------------------------
CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','clerk','manager') NOT NULL DEFAULT 'clerk',
  status TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = active, 0 = inactive',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Categories
-- ------------------------------------------------------------
CREATE TABLE categories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  description TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Suppliers
-- ------------------------------------------------------------
CREATE TABLE suppliers (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  supplier_name VARCHAR(100) NOT NULL,
  contact_person VARCHAR(100) NULL,
  phone VARCHAR(30) NULL,
  email VARCHAR(100) NULL,
  address VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_suppliers_name (supplier_name)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Products
-- ------------------------------------------------------------
CREATE TABLE products (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_code VARCHAR(50) NOT NULL,
  product_name VARCHAR(100) NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  supplier_id INT UNSIGNED NULL,
  buying_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  selling_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  quantity INT NOT NULL DEFAULT 0,
  reorder_level INT NOT NULL DEFAULT 5,
  description TEXT NULL,
  date_added DATE NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_products_code (product_code),
  KEY idx_products_category (category_id),
  KEY idx_products_supplier (supplier_id),
  KEY idx_products_name (product_name),
  CONSTRAINT fk_products_category FOREIGN KEY (category_id)
    REFERENCES categories (id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_products_supplier FOREIGN KEY (supplier_id)
    REFERENCES suppliers (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Stock-In
-- ------------------------------------------------------------
CREATE TABLE stock_in (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id INT UNSIGNED NOT NULL,
  quantity_received INT NOT NULL,
  supplier_id INT UNSIGNED NULL,
  received_by INT UNSIGNED NOT NULL,
  date_received DATE NOT NULL,
  reference_no VARCHAR(50) NULL,
  notes VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_stockin_product (product_id),
  KEY idx_stockin_supplier (supplier_id),
  KEY idx_stockin_received_by (received_by),
  CONSTRAINT fk_stockin_product FOREIGN KEY (product_id)
    REFERENCES products (id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_stockin_supplier FOREIGN KEY (supplier_id)
    REFERENCES suppliers (id) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_stockin_user FOREIGN KEY (received_by)
    REFERENCES users (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Stock-Out
-- ------------------------------------------------------------
CREATE TABLE stock_out (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id INT UNSIGNED NOT NULL,
  quantity_issued INT NOT NULL,
  issued_to VARCHAR(100) NULL,
  issued_by INT UNSIGNED NOT NULL,
  date_issued DATE NOT NULL,
  reference_no VARCHAR(50) NULL,
  notes VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_stockout_product (product_id),
  KEY idx_stockout_issued_by (issued_by),
  CONSTRAINT fk_stockout_product FOREIGN KEY (product_id)
    REFERENCES products (id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_stockout_user FOREIGN KEY (issued_by)
    REFERENCES users (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Transactions (unified stock movement history for reports)
-- ------------------------------------------------------------
CREATE TABLE transactions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id INT UNSIGNED NOT NULL,
  transaction_type ENUM('in','out') NOT NULL,
  quantity INT NOT NULL,
  unit_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  reference_no VARCHAR(50) NULL,
  user_id INT UNSIGNED NOT NULL,
  transaction_date DATE NOT NULL,
  notes VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tx_product (product_id),
  KEY idx_tx_type (transaction_type),
  KEY idx_tx_date (transaction_date),
  KEY idx_tx_user (user_id),
  CONSTRAINT fk_tx_product FOREIGN KEY (product_id)
    REFERENCES products (id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_tx_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Audit Logs
-- ------------------------------------------------------------
CREATE TABLE audit_logs (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NULL,
  action VARCHAR(100) NOT NULL,
  details VARCHAR(500) NULL,
  ip_address VARCHAR(45) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_audit_user (user_id),
  KEY idx_audit_created (created_at),
  CONSTRAINT fk_audit_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- Seed data
-- ============================================================
-- NOTE: Default users (admin / manager / clerk, password "password123")
-- are created by install.php because they need real bcrypt hashes.

INSERT INTO categories (name, description) VALUES
('Groceries', 'Food and household consumables'),
('Beverages', 'Drinks, juices, sodas and water'),
('Electronics', 'Electrical and electronic items'),
('Stationery', 'Office and school supplies'),
('Cleaning Supplies', 'Detergents and cleaning products');

INSERT INTO suppliers (supplier_name, contact_person, phone, email, address) VALUES
('FreshFarm Distributors', 'John Okello', '+256-700-111-222', 'sales@freshfarm.example', 'Kampala Road, Kampala'),
('City Beverages Ltd', 'Sarah Namutebi', '+256-772-333-444', 'orders@citybev.example', 'Ntinda, Kampala'),
('TechWare Uganda', 'David Kato', '+256-701-555-666', 'info@techware.example', 'Kira Road, Kampala');

INSERT INTO products (product_code, product_name, category_id, supplier_id, buying_price, selling_price, quantity, reorder_level, description, date_added) VALUES
('PRD-0001', 'Rice 1kg', 1, 1, 3500.00, 4500.00, 120, 20, 'Long grain rice, 1kg pack', CURDATE()),
('PRD-0002', 'Cooking Oil 2L', 1, 1, 15000.00, 18000.00, 45, 10, 'Vegetable cooking oil, 2 litre bottle', CURDATE()),
('PRD-0003', 'Mineral Water 500ml', 2, 2, 800.00, 1500.00, 300, 50, 'Bottled drinking water', CURDATE()),
('PRD-0004', 'Soda 300ml', 2, 2, 1200.00, 2000.00, 8, 24, 'Carbonated soft drink', CURDATE()),
('PRD-0005', 'Rechargeable Torch', 3, 3, 12000.00, 20000.00, 15, 5, 'LED rechargeable torch light', CURDATE()),
('PRD-0006', 'Exercise Books (Pk 10)', 4, NULL, 6000.00, 9000.00, 60, 15, 'Pack of 10 exercise books', CURDATE()),
('PRD-0007', 'Liquid Detergent 1L', 5, 1, 9000.00, 12000.00, 30, 10, 'Multi-purpose liquid soap', CURDATE());
