-- AI Prompt Templates - Database Schema
-- Run: mysql -u root -pqwe123 blog_scraper < sql/add_ai_prompt_templates_table.sql

USE blog_scraper;

CREATE TABLE IF NOT EXISTS ai_prompt_templates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  description TEXT,
  prompt_text LONGTEXT NOT NULL,
  category VARCHAR(100) DEFAULT NULL, -- 'rewrite', 'seo', 'medical', 'detailed', 'custom'
  is_active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_category (category),
  INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default templates
INSERT INTO ai_prompt_templates (name, description, prompt_text, category) VALUES
('Prepiši tekst', 'Osnovni prompt za prepisivanje teksta', 'Prepiši sledeći tekst na prirodan način, sačuvavši smisao:', 'rewrite'),
('SEO optimizacija', 'Optimizacija za SEO sa ključnim rečima', 'Optimizuj sledeći tekst za SEO. Dodaj relevantne ključne reči prirodno u tekst, poboljšaj strukturu sa jasnim naslovima (H2, H3), i osiguraj da je tekst informativan i koristan za čitaoce. Sačuvaj originalni smisao i tačnost informacija.', 'seo'),
('Medicinski format', 'Profesionalan medicinski format', 'Prepiši sledeći medicinski tekst na profesionalan i tačan način. Koristi medicinsku terminologiju gde je to prikladno, ali osiguraj da je tekst razumljiv. Sačuvaj tačnost medicinskih informacija, statistika i činjenica. Ne dodavaj informacije koje nisu u originalnom tekstu.', 'medical'),
('Detaljna verzija', 'Proširena verzija sa više detalja', 'Prepiši sledeći tekst proširujući ga sa dodatnim relevantnim informacijama, primerima i objašnjenjima. Zadrži originalni smisao i strukturu, ali dodaj više detalja i konteksta gde je to prikladno. Osiguraj da je tekst informativan i koristan za čitaoce.', 'detailed')
ON DUPLICATE KEY UPDATE name = VALUES(name);
