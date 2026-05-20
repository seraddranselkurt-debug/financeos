-- ================================================
--  FinanceOS — Run this in phpMyAdmin first!
--  Step 1: Open phpMyAdmin
--  Step 2: Click "SQL" tab
--  Step 3: Paste this entire file & click "Go"
-- ================================================

CREATE DATABASE IF NOT EXISTS financeos
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE financeos;

-- USERS TABLE
CREATE TABLE IF NOT EXISTS users (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(100)    NOT NULL,
    email          VARCHAR(150)    NOT NULL UNIQUE,
    avatar         VARCHAR(255)    DEFAULT NULL,
    currency       VARCHAR(10)     DEFAULT 'PHP',
    monthly_income DECIMAL(15,2)   DEFAULT 0.00,
    created_at     TIMESTAMP       DEFAULT CURRENT_TIMESTAMP
);

-- OTP TABLE
CREATE TABLE IF NOT EXISTS otp_codes (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    email      VARCHAR(150) NOT NULL,
    code       VARCHAR(6)   NOT NULL,
    expires_at DATETIME     NOT NULL,
    used       TINYINT(1)   DEFAULT 0,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- TRANSACTIONS TABLE
CREATE TABLE IF NOT EXISTS transactions (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    user_id          INT             NOT NULL,
    type             ENUM('income','expense') NOT NULL,
    category         VARCHAR(50)     NOT NULL,
    description      VARCHAR(255)    NOT NULL,
    amount           DECIMAL(15,2)   NOT NULL,
    transaction_date DATE            NOT NULL,
    tags             VARCHAR(255)    DEFAULT NULL,
    created_at       TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- BUDGETS TABLE
CREATE TABLE IF NOT EXISTS budgets (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT           NOT NULL,
    category      VARCHAR(50)   NOT NULL,
    monthly_limit DECIMAL(15,2) NOT NULL,
    month_year    VARCHAR(7)    NOT NULL,
    created_at    TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- SAVINGS GOALS TABLE
CREATE TABLE IF NOT EXISTS goals (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT           NOT NULL,
    name          VARCHAR(100)  NOT NULL,
    target_amount DECIMAL(15,2) NOT NULL,
    saved_amount  DECIMAL(15,2) DEFAULT 0.00,
    color         VARCHAR(30)   DEFAULT '#7c6fff',
    created_at    TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- SUBSCRIPTIONS TABLE
CREATE TABLE IF NOT EXISTS subscriptions (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT           NOT NULL,
    name         VARCHAR(100)  NOT NULL,
    amount       DECIMAL(15,2) NOT NULL,
    cycle        ENUM('Weekly','Monthly','Yearly') DEFAULT 'Monthly',
    category     VARCHAR(50)   DEFAULT 'Other',
    next_billing DATE          NOT NULL,
    created_at   TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- BILLS TABLE
CREATE TABLE IF NOT EXISTS bills (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT           NOT NULL,
    name       VARCHAR(100)  NOT NULL,
    icon       VARCHAR(10)   DEFAULT '📄',
    amount     DECIMAL(15,2) NOT NULL,
    due_date   DATE          NOT NULL,
    status     ENUM('upcoming','due','overdue','paid') DEFAULT 'upcoming',
    created_at TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ================================================
--  SAMPLE DATA — demo@gmail.com (OTP: any 6 digits
--  once generated from the login page)
-- ================================================
INSERT INTO users (name, email, currency, monthly_income) VALUES
('Demo User', 'demo@gmail.com', 'PHP', 85000.00);

SET @uid = LAST_INSERT_ID();

INSERT INTO transactions (user_id, type, category, description, amount, transaction_date, tags) VALUES
(@uid,'income', 'Salary',        'Monthly Salary',      85000.00,'2025-01-01','work'),
(@uid,'expense','Food',          'Grocery Shopping',     3200.00, '2025-01-03','essentials'),
(@uid,'expense','Transport',     'Grab rides',           1500.00, '2025-01-05','commute'),
(@uid,'expense','Utilities',     'Meralco bill',         2800.00, '2025-01-07','bills'),
(@uid,'income', 'Freelance',     'Web design project',  15000.00, '2025-01-10','work'),
(@uid,'expense','Entertainment', 'Netflix + Spotify',     800.00, '2025-01-12','leisure'),
(@uid,'expense','Food',          'Jollibee dinner',       450.00, '2025-01-14','food'),
(@uid,'expense','Shopping',      'Lazada order',         2100.00, '2025-01-15','shopping'),
(@uid,'income', 'Bonus',         'Performance bonus',   20000.00, '2025-01-20','work'),
(@uid,'expense','Health',        'Checkup + meds',       1200.00, '2025-01-22','health');

INSERT INTO budgets (user_id, category, monthly_limit, month_year) VALUES
(@uid,'Food',         6000.00,'2025-01'),
(@uid,'Transport',    3000.00,'2025-01'),
(@uid,'Entertainment',2000.00,'2025-01'),
(@uid,'Shopping',     5000.00,'2025-01'),
(@uid,'Utilities',    3500.00,'2025-01'),
(@uid,'Health',       2000.00,'2025-01');

INSERT INTO goals (user_id, name, target_amount, saved_amount, color) VALUES
(@uid,'Emergency Fund',    100000.00, 42000.00,'#2dd4a0'),
(@uid,'Vacation - Boracay', 30000.00, 18500.00,'#4fc3f7'),
(@uid,'New Laptop',         55000.00, 22000.00,'#7c6fff'),
(@uid,'Car Downpayment',   200000.00, 35000.00,'#f5a623');

INSERT INTO subscriptions (user_id, name, amount, cycle, category, next_billing) VALUES
(@uid,'Netflix',      549.00,'Monthly','Entertainment','2025-02-01'),
(@uid,'Spotify',      159.00,'Monthly','Entertainment','2025-02-03'),
(@uid,'Microsoft 365',299.00,'Monthly','Productivity', '2025-02-10'),
(@uid,'Canva Pro',    599.00,'Yearly', 'Design',       '2025-06-15'),
(@uid,'Dropbox',      499.00,'Monthly','Storage',      '2025-02-18');

INSERT INTO bills (user_id, name, icon, amount, due_date, status) VALUES
(@uid,'Meralco',     '⚡',2800.00,'2025-01-28','due'),
(@uid,'PLDT Fiber',  '🌐',1599.00,'2025-01-30','due'),
(@uid,'Manila Water','💧', 420.00,'2025-02-05','upcoming'),
(@uid,'PhilHealth',  '🏥',1000.00,'2025-02-10','upcoming'),
(@uid,'Credit Card', '💳',8500.00,'2025-01-25','overdue');
