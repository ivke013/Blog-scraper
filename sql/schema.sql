-- Blog Scraper - Local database schema
-- Run: mysql -u root -pqwe123 < sql/schema.sql

CREATE DATABASE IF NOT EXISTS blog_scraper CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE blog_scraper;

-- Sources (one PHP class per source)
CREATE TABLE sources (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  base_url VARCHAR(500) NOT NULL,
  category_url VARCHAR(500) DEFAULT NULL,
  parser_class VARCHAR(100) NOT NULL,
  config JSON DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Already scraped URLs (anti-duplicate)
CREATE TABLE scraped_urls (
  id INT AUTO_INCREMENT PRIMARY KEY,
  source_id INT NOT NULL,
  url VARCHAR(1000) NOT NULL,
  scraped_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_source_url (source_id, url(500)),
  FOREIGN KEY (source_id) REFERENCES sources(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Job = one scan/run
CREATE TABLE jobs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  source_id INT NOT NULL,
  status ENUM('pending','scanning','scanned','processing','done','failed') DEFAULT 'pending',
  category_url VARCHAR(500) NOT NULL,
  category_name VARCHAR(255) DEFAULT NULL,
  articles_count INT DEFAULT NULL,
  has_pagination TINYINT(1) DEFAULT NULL,
  pagination_info JSON DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (source_id) REFERENCES sources(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Articles from a job
CREATE TABLE job_articles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  job_id INT NOT NULL,
  source_id INT NOT NULL,
  url VARCHAR(1000) NOT NULL,
  title VARCHAR(500) DEFAULT NULL,
  excerpt TEXT,
  raw_html LONGTEXT,
  raw_text TEXT,
  processed_content LONGTEXT,
  wp_post_id INT DEFAULT NULL,
  sort_order INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
  FOREIGN KEY (source_id) REFERENCES sources(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
