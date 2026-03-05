-- Workflow Engine - Database Schema
-- Run: mysql -u root -pqwe123 blog_scraper < sql/add_workflow_tables.sql

USE blog_scraper;

-- Workflow templates (može biti globalan ili per-source)
CREATE TABLE IF NOT EXISTS workflow_templates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  source_id INT NULL, -- NULL = global template, može se koristiti za bilo koji source
  description TEXT,
  steps JSON NOT NULL, -- Array of step definitions
  is_active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (source_id) REFERENCES sources(id) ON DELETE CASCADE,
  INDEX idx_source_id (source_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Workflow execution history (za praćenje izvršavanja)
CREATE TABLE IF NOT EXISTS workflow_executions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  article_id INT NOT NULL,
  workflow_template_id INT NOT NULL,
  status ENUM('pending','running','completed','failed','cancelled') DEFAULT 'pending',
  current_step INT DEFAULT 0,
  step_results JSON, -- Rezultati svakog koraka {step_id: {status, output, error}}
  error_message TEXT,
  started_at TIMESTAMP NULL,
  completed_at TIMESTAMP NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (article_id) REFERENCES job_articles(id) ON DELETE CASCADE,
  FOREIGN KEY (workflow_template_id) REFERENCES workflow_templates(id) ON DELETE CASCADE,
  INDEX idx_article_id (article_id),
  INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dodaj workflow_template_id kolonu u sources tabelu (ako ne postoji)
SET @dbname = DATABASE();
SET @tablename = 'sources';
SET @columnname = 'workflow_template_id';
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (TABLE_SCHEMA = @dbname)
      AND (TABLE_NAME = @tablename)
      AND (COLUMN_NAME = @columnname)
  ) > 0,
  'SELECT 1',
  CONCAT('ALTER TABLE ', @tablename, ' ADD COLUMN ', @columnname, ' INT NULL')
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Dodaj foreign key (ako ne postoji)
SET @fkname = 'fk_source_workflow';
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
    WHERE
      (TABLE_SCHEMA = @dbname)
      AND (TABLE_NAME = @tablename)
      AND (CONSTRAINT_NAME = @fkname)
  ) > 0,
  'SELECT 1',
  CONCAT('ALTER TABLE ', @tablename, ' ADD CONSTRAINT ', @fkname, ' FOREIGN KEY (workflow_template_id) REFERENCES workflow_templates(id) ON DELETE SET NULL')
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Insert default workflow template
INSERT INTO workflow_templates (name, description, steps, is_active) VALUES
('Default Workflow', 'Osnovni workflow za obradu članaka', 
JSON_ARRAY(
  JSON_OBJECT('id', 'fetch_content', 'name', 'Preuzmi tekst', 'type', 'fetch', 'order', 1, 'config', JSON_OBJECT()),
  JSON_OBJECT('id', 'clean_html', 'name', 'Očisti HTML', 'type', 'sanitize', 'order', 2, 'config', JSON_OBJECT()),
  JSON_OBJECT('id', 'save_filtered', 'name', 'Sačuvaj filtrirani tekst', 'type', 'save', 'order', 3, 'config', JSON_OBJECT('field', 'raw_html')),
  JSON_OBJECT('id', 'generate_ai', 'name', 'Generiši AI', 'type', 'ai_generate', 'order', 4, 'config', JSON_OBJECT()),
  JSON_OBJECT('id', 'save_ai', 'name', 'Sačuvaj AI verziju', 'type', 'save', 'order', 5, 'config', JSON_OBJECT('field', 'processed_content'))
), 1)
ON DUPLICATE KEY UPDATE name = VALUES(name);
