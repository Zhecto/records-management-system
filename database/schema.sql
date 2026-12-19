CREATE DATABASE records_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE records_db;

CREATE TABLE users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  first_name    VARCHAR(60)  NOT NULL,
  middle_name   VARCHAR(60)  NULL,
  last_name     VARCHAR(60)  NOT NULL,
  suffix        VARCHAR(10)  NULL,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('admin','records_officer','staff') NOT NULL DEFAULT 'staff',
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
  id   INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE records (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  reference_no     VARCHAR(30)  NOT NULL UNIQUE,
  type             ENUM('incoming','outgoing') NOT NULL,
  subject          VARCHAR(255) NOT NULL,
  sender_recipient VARCHAR(150) NOT NULL,
  date_received    DATE NOT NULL,
  category_id      INT NOT NULL,
  status           ENUM('received','for_action','in_progress','completed','archived')
                   NOT NULL DEFAULT 'received',
  created_by       INT NOT NULL,
  created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id),
  FOREIGN KEY (created_by)  REFERENCES users(id),
  INDEX idx_status (status),
  INDEX idx_date (date_received),
  FULLTEXT idx_search (subject, sender_recipient)
) ENGINE=InnoDB;

CREATE TABLE attachments (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  record_id     INT NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  stored_name   VARCHAR(100) NOT NULL UNIQUE,
  file_type     VARCHAR(100) NOT NULL,
  file_size     INT UNSIGNED NOT NULL,
  file_hash     CHAR(64) NOT NULL,
  uploaded_by   INT NOT NULL,
  uploaded_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (record_id)   REFERENCES records(id) ON DELETE CASCADE,
  FOREIGN KEY (uploaded_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE record_actions (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  record_id  INT NOT NULL,
  action     VARCHAR(100) NOT NULL,
  remarks    TEXT,
  acted_by   INT NOT NULL,
  acted_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (record_id) REFERENCES records(id) ON DELETE CASCADE,
  FOREIGN KEY (acted_by)  REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE access_logs (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  user_id       INT NOT NULL,
  attachment_id INT NOT NULL,
  accessed_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (attachment_id) REFERENCES attachments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reference_counters (
  type        ENUM('incoming','outgoing') NOT NULL,
  year        SMALLINT NOT NULL,
  last_number INT NOT NULL DEFAULT 0,
  PRIMARY KEY (type, year)
) ENGINE=InnoDB;

INSERT INTO categories (name) VALUES
 ('Letter'),('Memorandum'),('Resolution'),('Ordinance'),('Request'),('Report');

ALTER TABLE records ADD INDEX idx_created (created_at);

ALTER TABLE users
  ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0 AFTER is_active;

CREATE TABLE user_audit (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  actor_id       INT NOT NULL,
  target_user_id INT NULL,
  action         VARCHAR(100) NOT NULL,
  details        VARCHAR(255) NULL,
  created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (actor_id)       REFERENCES users(id),
  FOREIGN KEY (target_user_id) REFERENCES users(id)
) ENGINE=InnoDB;