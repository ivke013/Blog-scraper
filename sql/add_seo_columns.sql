-- SEO polja i status za job_articles (Generate flow)
-- Pokreni: mysql -u root -p blog_scraper < sql/add_seo_columns.sql

USE blog_scraper;

ALTER TABLE job_articles ADD COLUMN meta_title VARCHAR(70) DEFAULT NULL;
ALTER TABLE job_articles ADD COLUMN meta_description VARCHAR(170) DEFAULT NULL;
ALTER TABLE job_articles ADD COLUMN slug VARCHAR(255) DEFAULT NULL;
ALTER TABLE job_articles ADD COLUMN image_seo JSON DEFAULT NULL;
ALTER TABLE job_articles ADD COLUMN article_status VARCHAR(50) DEFAULT NULL;
