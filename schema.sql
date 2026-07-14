-- DELL Trucks (Coursework Simulation) — MySQL Schema
-- Run this once in phpMyAdmin (cPanel) to create the database tables.

CREATE TABLE IF NOT EXISTS users (
  id VARCHAR(40) PRIMARY KEY,
  phone VARCHAR(20) UNIQUE NOT NULL,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  balance DECIMAL(14,2) NOT NULL DEFAULT 0,
  invested DECIMAL(14,2) NOT NULL DEFAULT 0,
  daily_earnings DECIMAL(14,2) NOT NULL DEFAULT 0,
  referral_code VARCHAR(20) UNIQUE NOT NULL,
  referral_earnings DECIMAL(14,2) NOT NULL DEFAULT 0,
  referred_by VARCHAR(40) NULL,
  last_claim DATE NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  joined DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (referred_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS shares (
  id VARCHAR(40) PRIMARY KEY,
  user_id VARCHAR(40) NOT NULL,
  name VARCHAR(100) NOT NULL,
  price DECIMAL(14,2) NOT NULL,
  purchased_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_paid DATETIME NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS transactions (
  id VARCHAR(40) PRIMARY KEY,
  user_id VARCHAR(40) NOT NULL,
  type ENUM('deposit','withdrawal','share','claim','profit','referral') NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  tax DECIMAL(14,2) NULL,
  net DECIMAL(14,2) NULL,
  ref_code VARCHAR(100) NULL,
  phone VARCHAR(20) NULL,
  status ENUM('pending','approved','rejected','completed') NOT NULL DEFAULT 'pending',
  note VARCHAR(255) NULL,
  beneficiary_id VARCHAR(40) NULL,
  original_amount DECIMAL(14,2) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admin_notifs (
  id VARCHAR(40) PRIMARY KEY,
  icon VARCHAR(10) NOT NULL,
  title VARCHAR(150) NOT NULL,
  sub TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS settings (
  setting_key VARCHAR(50) PRIMARY KEY,
  setting_value VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

INSERT INTO settings (setting_key, setting_value) VALUES
  ('deposit_code', 'DELL-2026'),
  ('telegram_link', 'https://t.me/')
ON DUPLICATE KEY UPDATE setting_key=setting_key;

-- Default admin account. password_hash is left blank on purpose — run
-- setup_admin.php once in your browser after importing this schema to set
-- the real admin password (it uses PHP's own password_hash() so the hash is
-- guaranteed correct). Delete setup_admin.php afterward.
INSERT INTO users (id, phone, name, email, password_hash, referral_code, role)
VALUES ('admin001', '0000000000', 'Admin', 'admin@dell.rw',
  '', 'ADMIN00', 'admin')
ON DUPLICATE KEY UPDATE id=id;
