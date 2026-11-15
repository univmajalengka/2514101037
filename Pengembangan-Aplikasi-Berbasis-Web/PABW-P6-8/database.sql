
CREATE DATABASE IF NOT EXISTS norwin_pos;
USE norwin_pos;

-- 1. TABEL KATEGORI
CREATE TABLE categories (
    id_category INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. TABEL PRODUK
CREATE TABLE products (
    id_product INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    product_name VARCHAR(150) NOT NULL,
    sku VARCHAR(50) UNIQUE,
    price DECIMAL(12,2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    description TEXT,
    image VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (category_id)
        REFERENCES categories(id_category)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 3. TABEL TRANSAKSI
CREATE TABLE transactions (
    id_transaction INT AUTO_INCREMENT PRIMARY KEY,
    invoice_number VARCHAR(50) NOT NULL UNIQUE,
    subtotal DECIMAL(12,2) NOT NULL,
    discount DECIMAL(12,2) NOT NULL DEFAULT 0,
    total_payment DECIMAL(12,2) NOT NULL,
    payment_amount DECIMAL(12,2) NOT NULL,
    change_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
    payment_method ENUM('Cash', 'QRIS', 'Transfer') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 4. TABEL DETAIL TRANSAKSI
CREATE TABLE transaction_details (
    id_detail INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT NOT NULL,
    product_id INT NULL,
    product_name VARCHAR(150) NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    quantity INT NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,

    FOREIGN KEY (transaction_id)
        REFERENCES transactions(id_transaction)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    FOREIGN KEY (product_id)
        REFERENCES products(id_product)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- DATA KATEGORI
INSERT INTO categories (category_name) VALUES
('Makanan'),
('Minuman'),
('Elektronik'),
('Perlengkapan');

-- DATA PRODUK
INSERT INTO products
(category_id, product_name, sku, price, stock)
VALUES
(1, 'Roti Cokelat', 'NRW-001', 12000, 30),
(1, 'Biskuit Premium', 'NRW-002', 18000, 25),
(1, 'Keripik Kentang', 'NRW-003', 15000, 40),
(2, 'Air Mineral', 'NRW-004', 5000, 50),
(2, 'Kopi Susu', 'NRW-005', 18000, 30),
(2, 'Teh Lemon', 'NRW-006', 10000, 35),
(3, 'Earphone', 'NRW-007', 75000, 15),
(3, 'Mouse Wireless', 'NRW-008', 120000, 10),
(4, 'Buku Catatan', 'NRW-009', 12000, 40),
(4, 'Pulpen Gel', 'NRW-010', 7000, 60);
