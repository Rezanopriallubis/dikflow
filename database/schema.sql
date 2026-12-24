-- Dikflow - skema database (MySQL/MariaDB). Impor lewat phpMyAdmin ke database Dikflow.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','viewer') NOT NULL DEFAULT 'admin',
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS journals (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ojs_context_id INT NOT NULL UNIQUE,
  name VARCHAR(255) NOT NULL,
  issn VARCHAR(20) NULL,
  loa_prefix VARCHAR(30) NOT NULL DEFAULT 'LOA'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS manuscripts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ojs_submission_id INT NOT NULL UNIQUE,
  journal_id INT UNSIGNED NOT NULL,
  title TEXT NOT NULL,
  authors_json TEXT NOT NULL,
  corr_name VARCHAR(255) NOT NULL,
  corr_email VARCHAR(190) NOT NULL DEFAULT '',
  accepted_at DATETIME NOT NULL,
  ojs_decision_id INT NOT NULL,
  status ENUM('diterima','invoice_terkirim','lunas','loa_terkirim','dibatalkan') NOT NULL DEFAULT 'diterima',
  note TEXT NULL,
  synced_at DATETIME NOT NULL,
  INDEX (status), INDEX (accepted_at),
  FOREIGN KEY (journal_id) REFERENCES journals(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS invoices (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  manuscript_id INT UNSIGNED NOT NULL UNIQUE,
  invoice_no VARCHAR(60) NOT NULL UNIQUE,
  token CHAR(48) NOT NULL UNIQUE,
  amount DECIMAL(12,0) NOT NULL,
  snapshot_json MEDIUMTEXT NOT NULL,
  issued_at DATETIME NOT NULL,
  issued_by INT UNSIGNED NOT NULL,
  status ENUM('terbit','lunas','batal') NOT NULL DEFAULT 'terbit',
  FOREIGN KEY (manuscript_id) REFERENCES manuscripts(id),
  FOREIGN KEY (issued_by) REFERENCES admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_id INT UNSIGNED NOT NULL UNIQUE,
  paid_at DATE NOT NULL,
  method VARCHAR(60) NOT NULL,
  payer_name VARCHAR(255) NOT NULL,
  amount_paid DECIMAL(12,0) NOT NULL,
  proof_url VARCHAR(500) NULL,
  note TEXT NULL,
  receipt_no VARCHAR(60) NOT NULL UNIQUE,
  receipt_token CHAR(48) NOT NULL UNIQUE,
  receipt_snapshot_json MEDIUMTEXT NOT NULL,
  validated_by INT UNSIGNED NOT NULL,
  validated_at DATETIME NOT NULL,
  FOREIGN KEY (invoice_id) REFERENCES invoices(id),
  FOREIGN KEY (validated_by) REFERENCES admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS loas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  manuscript_id INT UNSIGNED NOT NULL UNIQUE,
  loa_no VARCHAR(80) NOT NULL UNIQUE,
  token CHAR(48) NOT NULL UNIQUE,
  verify_code CHAR(16) NOT NULL UNIQUE,
  snapshot_json MEDIUMTEXT NOT NULL,
  issued_at DATETIME NOT NULL,
  issued_by INT UNSIGNED NOT NULL,
  status ENUM('sah','dicabut') NOT NULL DEFAULT 'sah',
  revoked_reason VARCHAR(255) NULL,
  revoked_at DATETIME NULL,
  FOREIGN KEY (manuscript_id) REFERENCES manuscripts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS email_log (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  manuscript_id INT UNSIGNED NULL,
  type ENUM('invoice','kwitansi','loa','pengingat') NOT NULL,
  to_email VARCHAR(190) NOT NULL,
  subject VARCHAR(255) NOT NULL DEFAULT '',
  resend_id VARCHAR(64) NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'dikirim',
  error VARCHAR(255) NULL,
  sent_by INT UNSIGNED NULL,
  sent_at DATETIME NOT NULL,
  INDEX (manuscript_id), INDEX (resend_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS audit_log (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id INT UNSIGNED NULL,
  action VARCHAR(60) NOT NULL,
  entity VARCHAR(40) NOT NULL,
  entity_id INT UNSIGNED NOT NULL,
  detail_json TEXT NULL,
  created_at DATETIME NOT NULL,
  INDEX (entity, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sync_state (
  id TINYINT PRIMARY KEY,
  last_decision_id INT NOT NULL DEFAULT 0,
  last_synced_at DATETIME NULL,
  last_message VARCHAR(255) NULL,
  locked_until DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO sync_state (id, last_decision_id) VALUES (1, 0);

CREATE TABLE IF NOT EXISTS counters (
  name VARCHAR(80) PRIMARY KEY,
  value INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rate_limit (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  bucket VARCHAR(100) NOT NULL,
  created_at DATETIME NOT NULL,
  INDEX (bucket, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
