-- Consequences minimal schema
CREATE TABLE IF NOT EXISTS kids (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  token VARCHAR(64) UNIQUE NOT NULL,
  created_at DATETIME NOT NULL
);

CREATE TABLE IF NOT EXISTS carers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  email VARCHAR(255),
  password_hash VARCHAR(255),
  is_primary TINYINT(1) DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS kid_carers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kid_id INT NOT NULL,
  carer_id INT NOT NULL,
  role VARCHAR(50) DEFAULT 'carer',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (kid_id) REFERENCES kids(id) ON DELETE CASCADE,
  FOREIGN KEY (carer_id) REFERENCES carers(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS actions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kid_id INT NOT NULL,
  carer_id INT,
  title TEXT,
  positive TEXT,
  negative TEXT,
  end_date DATE NULL,
  ongoing TINYINT(1) DEFAULT 0,
  stars_value INT DEFAULT 0,
  auto_result ENUM('none','pass','fail') DEFAULT 'none',
  status ENUM('active','passed','failed') DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  FOREIGN KEY (kid_id) REFERENCES kids(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS stars (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kid_id INT NOT NULL,
  carer_id INT,
  value INT NOT NULL,
  reason TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS chats (
  id INT AUTO_INCREMENT PRIMARY KEY,
  action_id INT NOT NULL,
  carer_id INT NOT NULL,
  message TEXT,
  attachment VARCHAR(255),
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (action_id) REFERENCES actions(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS invites (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kid_id INT,
  carer_email VARCHAR(255),
  token VARCHAR(64),
  used TINYINT(1) DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS star_targets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kid_id INT NOT NULL,
  stars_required INT NOT NULL,
  reward TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (kid_id) REFERENCES kids(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS action_feedback (
  id INT AUTO_INCREMENT PRIMARY KEY,
  action_id INT NOT NULL,
  kid_id INT,
  feedback ENUM('pass','fail') NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (action_id) REFERENCES actions(id) ON DELETE CASCADE
);

-- Per-action consequence levels (ordered). Example: Really bad, Bad, Somewhat Good, Really Good
CREATE TABLE IF NOT EXISTS action_levels (
  id INT AUTO_INCREMENT PRIMARY KEY,
  action_id INT NOT NULL,
  label VARCHAR(255) NOT NULL,
  delta_stars INT DEFAULT 0,
  description TEXT,
  position INT DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (action_id) REFERENCES actions(id) ON DELETE CASCADE
);

-- If you already have an actions table, add this table and use API to create levels. No ALTER to actions required.

-- To add password support to existing DB run:
-- ALTER TABLE carers ADD COLUMN password_hash VARCHAR(255);

-- Password reset tokens
CREATE TABLE IF NOT EXISTS password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  carer_id INT NOT NULL,
  token VARCHAR(128) NOT NULL,
  expires_at DATETIME NOT NULL,
  used TINYINT(1) DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (carer_id) REFERENCES carers(id) ON DELETE CASCADE
);

-- Email queue table for background sending
CREATE TABLE IF NOT EXISTS email_queue (
  id INT AUTO_INCREMENT PRIMARY KEY,
  to_email VARCHAR(255) NOT NULL,
  subject VARCHAR(255) NOT NULL,
  body TEXT NOT NULL,
  alt_body TEXT NULL,
  headers TEXT NULL,
  attempts INT DEFAULT 0,
  last_error TEXT NULL,
  status ENUM('pending','sent','failed') DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL
);

-- Example for existing DBs:
-- CREATE TABLE password_resets (id INT AUTO_INCREMENT PRIMARY KEY, carer_id INT NOT NULL, token VARCHAR(128) NOT NULL, expires_at DATETIME NOT NULL, used TINYINT(1) DEFAULT 0, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP);

