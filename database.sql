-- ============================================
-- CRUD System Database Schema
-- ============================================

CREATE DATABASE IF NOT EXISTS crud_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE crud_system;

-- ============================================
-- USERS TABLE
-- ============================================
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user', 'guest') DEFAULT 'guest',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- PRODUCTS TABLE
-- ============================================
DROP TABLE IF EXISTS products;

CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    quantity INT DEFAULT 0,
    category VARCHAR(100),
    created_by INT,
    is_deleted TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- AUDIT LOGS TABLE
-- ============================================
DROP TABLE IF EXISTS audit_logs;

CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- INSERT DEFAULT ADMIN USER
-- Password: admin123 (Use this to login)
-- ============================================
INSERT INTO users (name, email, password, role, is_active) VALUES 
('Administrator', 'admin@crud.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1);

-- ============================================
-- INSERT SAMPLE USERS
-- Passwords: user123 and guest123
-- ============================================
INSERT INTO users (name, email, password, role, is_active) VALUES 
('Regular User', 'user@crud.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 1),
('Guest User', 'guest@crud.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'guest', 1);

-- ============================================
-- INSERT SAMPLE PRODUCTS (Textile & Home Furnishing)
-- ============================================
INSERT INTO products (name, description, price, quantity, category, created_by, is_deleted) VALUES
('Cotton Bedsheet Set (Queen)', '100% pure cotton bedsheet with 2 pillowcases, floral design', 850.00, 15, 'Bedding', 1, 0),
('Knitted Throw Blanket', 'Soft chunky knit throw blanket, perfect for sofa or bed', 650.00, 20, 'Home Textile', 1, 0),
('Embroidered Table Runner', 'Hand-embroidered table runner with traditional design', 450.00, 25, 'Table Linens', 1, 0),
('Silk Pillowcases (Pair)', 'Pure silk pillowcases, hypoallergenic and smooth', 550.00, 30, 'Bedding', 1, 0),
('Bamboo Curtains (Set of 2)', 'Natural bamboo blinds, light filtering, eco-friendly', 1200.00, 10, 'Curtains', 2, 0),
('Linen Tablecloth', 'Premium linen tablecloth, machine washable', 750.00, 12, 'Table Linens', 2, 0),
('Decorative Cushion Covers (Set of 4)', 'Printed cushion covers, 18x18 inches, hidden zipper', 350.00, 40, 'Home Decor', 2, 0),
('Woven Area Rug (4x6 ft)', 'Hand-woven jute and cotton rug, durable and stylish', 1850.00, 8, 'Floor Coverings', 1, 0),
('Kitchen Towel Set (6 pcs)', 'Absorbent cotton kitchen towels, assorted colors', 280.00, 50, 'Kitchen Textile', 2, 0),
('Quilted Bedspread', 'Reversible quilted bedspread, king size', 1450.00, 15, 'Bedding', 1, 0),
('Velvet Sofa Cover', 'Stretchable velvet sofa cover, 3-seater', 899.00, 10, 'Home Furnishing', 1, 1); -- Soft deleted product

-- ============================================
-- INSERT SAMPLE AUDIT LOGS
-- ============================================
INSERT INTO audit_logs (user_id, action, ip_address, created_at) VALUES
(1, 'User Login', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 30 DAY)),
(1, 'Product Created: Laptop Dell XPS 13', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 29 DAY)),
(1, 'Product Created: Wireless Mouse', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 28 DAY)),
(2, 'User Login', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 25 DAY)),
(2, 'Product Updated: Monitor 27 inch', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 24 DAY)),
(1, 'Product Deleted: Bluetooth Speaker (Soft Delete)', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 20 DAY)),
(1, 'User Logout', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 15 DAY));
