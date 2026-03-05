-- Settings tabela za globalne AI podešavanja
CREATE TABLE IF NOT EXISTS settings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  `key` VARCHAR(100) NOT NULL UNIQUE,
  `value` TEXT,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default settings
INSERT INTO settings (`key`, `value`) VALUES
  ('ai_api_key', ''),
  ('ai_model', 'gpt-4o-mini'),
  ('local_db_host', 'localhost'),
  ('local_db_name', 'blog_scraper'),
  ('local_db_username', 'root'),
  ('local_db_password', 'qwe123'),
  ('local_db_charset', 'utf8mb4')
ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
