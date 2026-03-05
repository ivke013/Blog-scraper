-- Add category_name to jobs (e.g. "ortopedija")
-- Run: mysql -u root -pqwe123 blog_scraper < sql/add_category_name.sql
ALTER TABLE blog_scraper.jobs ADD COLUMN category_name VARCHAR(255) DEFAULT NULL AFTER category_url;
