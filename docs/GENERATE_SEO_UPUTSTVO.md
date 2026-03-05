# Uputstvo: Generate (SEO) u ekranu za obradu članka

## Šta je implementirano

- **Dugme "Generiši"** na stranici Process (`process.php?article_id=...`) sada:
  1. Uzima sadržaj iz **levog** editora (očišćen HTML).
  2. Poziva OpenAI API (Chat Completions, JSON output) sa promptom za medicinski/SEO urednika.
  3. Dobijeni rezultat (finalni HTML + meta polja) upisuje u **desni** editor i u **SEO meta** polja, i **snima u bazu** (final_html → `processed_content`, meta polja, status `seo_ready`).
  4. Tokom poziva dugme je onemogućeno i prikazuje se "Generišem…"; posle uspeha "Generisano".

- **Dva Save-a**: "Sačuvaj očišćenu" (levi panel → `raw_html`), "Sačuvaj AI verziju" (desni panel + SEO meta → `processed_content` i meta kolone).

---

## Preduslovi

1. **Baza**  
   Pokreni migraciju da dodaš nove kolone u `job_articles`:
   ```bash
   mysql -u root -p blog_scraper < sql/add_seo_columns.sql
   ```
   Ako koristiš XAMPP: otvori phpMyAdmin, izaberi bazu `blog_scraper`, SQL tab, nalepi sadržaj iz `sql/add_seo_columns.sql` i izvrši.

2. **OpenAI API ključ**  
   U `config/ai.php` postavi validan `api_key`. Model se automatski bira (npr. `gpt-4.1-mini` ili `gpt-4o-mini` u zavisnosti od podešavanja).

---

## Korak po korak (korisnik)

1. Otvori članak za obradu:  
   `http://localhost/blog-scraper/public/process.php?article_id=ID`
2. **Levi panel**  
   - Ako nema sadržaja: "Preuzmi sadržaj", pa "Očisti" (opciono "Sačuvaj očišćenu").
   - Sadržaj mora biti očišćen HTML (bez banera/skripti); dovoljno su p/h/figure/list.
3. Klikni **"Generiši"**  
   - Dugme se onemogući, pojavi "Generišem…".  
   - Poziva se OpenAI; rezultat se upisuje u desni editor i u SEO meta (meta naslov, meta opis, slug, excerpt, slika filename/alt).  
   - U bazi se snimaju `processed_content`, `meta_title`, `meta_description`, `slug`, `image_seo`, `excerpt` i `article_status = seo_ready`.  
   - Zatim "Generisano" i dugme se ponovo omogući.
4. Po želji izmeni desni HTML ili SEO meta i klikni **"Sačuvaj AI verziju"** da ponovo snimiš sve u bazu.
5. Kada je sve spremno, **"Upisi u WP"** šalje članak u WordPress (postojeći publish flow).

---

## Šta AI vraća (JSON)

- `final_html` – finalni HTML članak (jedan H1, H2/H3, FAQ sekcija "Česta pitanja", bez &lt;hr&gt; i podvlačenja).
- `meta_title` – do ~60 znakova.
- `meta_description` – do ~160 znakova.
- `slug` – latinica, mala slova, crte.
- `image_seo` – `{ "filename": "...", "alt": "..." }`.
- `excerpt` – 2–3 rečenice.

Pravila (u promptu): srpski jezik, bez izmišljanja statistika/studija, bez "garantuje"/"100%", medicinski neutralno, SEO struktura i FAQ.

---

## Retry i greške

- **429 (Too Many Requests)** ili **5xx**: automatski retry 3 puta sa pauzama 1 s, 2 s, 4 s.
- **401 / 403 / 400**: nema retry; u UI se prikaže stvarna poruka greške od API-ja (npr. "Invalid API key", "Invalid model").

---

## Fajlovi (referenca)

| Fajl | Namena |
|------|--------|
| `sql/add_seo_columns.sql` | Migracija: meta_title, meta_description, slug, image_seo, article_status |
| `src/Api/ProcessController.php` | `generateSeoArticle()`, poziv OpenAI, retry, parsiranje JSON |
| `src/Api/ArticlesController.php` | `updateSeo()`, `updateArticleSeo()`, `deriveStatus()` za seo_ready |
| `public/api/generate_seo.php` | Endpoint: POST article_id + html + title → Generate + snimanje u bazu |
| `public/api/update_article.php` | Pri "Sačuvaj AI verziju" prima i content i meta polja |
| `public/process.php` | UI: Generiši (loader), SEO meta kartica, učitavanje/popunjavanje meta |

---

## Model

U kodu se koristi Chat Completions sa `response_format: { type: "json_object" }`. Model se uzima iz `config/ai.php` (`model`); ako u nazivu ima "gpt-4.1", koristi se `gpt-4.1-mini`, inače `gpt-4o-mini`. Za druge modele izmeni `ProcessController::generateSeoArticle()`.
