# Workflow Engine Refaktorisanje - Dokumentacija

## Šta smo uradili

Implementirali smo kompletan sistem za upravljanje workflow koracima sa fleksibilnom konfiguracijom input/output field-ova i AI prompt template-ima.

## Glavne izmene

### 1. Backend Refaktorisanje

#### 1.1. `AiGenerateStep` (src/Workflow/Steps/AiGenerateStep.php)

**Šta radi:**
- Generiše AI verziju teksta koristeći OpenAI API
- Podržava konfiguraciju input/output field-ova
- Podržava AI prompt template-e iz baze podataka

**Nove funkcionalnosti:**
- **`input_field`**: Određuje iz kog context field-a uzima tekst (default: `cleaned_html`)
  - Opcije: `raw_html`, `cleaned_html`, `processed_content`, `final_html`
- **`output_field`**: Određuje gde će se sačuvati rezultat (default: `processed_content`)
  - Opcije: `processed_content`, `ai_generated_content`, `final_html`
- **`prompt_template_id`**: ID prompt template-a iz baze (prioritet)
- **`prompt`**: Direktan prompt tekst (fallback ako nema template)
- **`model`**: Override AI model (opciono)

**Prioritet prompt-a:**
1. Prompt template iz baze (`prompt_template_id`)
2. Direktan prompt iz config-a (`prompt`)
3. Source prompt iz source konfiguracije
4. Default prompt: "Prepiši sledeći tekst na prirodan način, sačuvavši smisao:"

#### 1.2. `AiSeoCheckStep` (src/Workflow/Steps/AiSeoCheckStep.php)

**Šta radi:**
- Proverava i optimizuje SEO elemente članka
- Generiše meta title, meta description, slug, excerpt, final HTML

**Nove funkcionalnosti:**
- **`input_field`**: Određuje iz kog context field-a uzima tekst (default: `processed_content`)
  - Opcije: `processed_content`, `cleaned_html`, `raw_html`, `final_html`
- **`prompt_template_id`**: ID prompt template-a iz baze (prioritet)
- **`prompt`**: Direktan prompt tekst (fallback ako nema template)
- **`model`**: Override AI model (opciono)

**Prioritet prompt-a:**
1. Prompt template iz baze (`prompt_template_id`)
2. Direktan prompt iz config-a (`prompt`)
3. Default SEO prompt (hardcoded)

#### 1.3. `SaveStep` (src/Workflow/Steps/SaveStep.php)

**Šta radi:**
- Čuva podatke u bazu podataka

**Nove funkcionalnosti:**
- **`field`**: Koje polje u bazi da se sačuva (default: `raw_html`)
- **`source_field`**: Iz kog context field-a uzima vrednost (default: `field` vrednost)
  - Opcije: `raw_html`, `cleaned_html`, `processed_content`, `ai_generated_content`, `seo_optimized_html`, `final_html`, `raw_text`

**Logika:**
- Prvo pokušava da uzme vrednost iz `context[$sourceField]`
- Ako ne postoji, koristi staru logiku za fallback

### 2. Frontend Refaktorisanje

#### 2.1. UI Ažuriranja (public/workflow-builder.php)

**Za `ai_generate` korak:**
- **Input Field** select: bira iz kog context field-a uzima tekst
- **Output Field** select: bira gde će se sačuvati rezultat
- **AI Model** select: override model (opciono)
- **AI Prompt Template** select: bira template iz baze
- **Custom Prompt** textarea: direktan prompt tekst (fallback)

**Za `ai_seo_check` korak:**
- **Input Field** select: bira iz kog context field-a uzima tekst
- **AI Model** select: override model (opciono)
- **AI Prompt Template** select: bira template iz baze
- **Custom Prompt** textarea: direktan prompt tekst (fallback)

**Za `save` korak:**
- **Field** select: bira koje polje u bazi da se sačuva
- **Source Field** select: bira iz kog context field-a uzima vrednost

#### 2.2. JavaScript Funkcije

**`addStep(step)`:**
- Inicijalizuje default vrednosti za sve tipove koraka:
  - `ai_generate`: `input_field: 'cleaned_html'`, `output_field: 'processed_content'`
  - `ai_seo_check`: `input_field: 'processed_content'`
  - `save`: `field: 'raw_html'`, `source_field: 'raw_html'`

**`loadPromptTemplateFromDb(templateId, step)`:**
- Učitava prompt template iz baze
- Postavlja `prompt_template_id` u step config
- Postavlja `prompt` za preview

**`loadWorkflow()`:**
- Učitava workflow iz baze
- Inicijalizuje default vrednosti za sve korake
- Merge-uje sa postojećim config-om

## Kako radi

### Primer Workflow-a

```
1. Fetch Content (fetch)
   → Output: raw_html, raw_text

2. Sanitize HTML (sanitize)
   → Input: raw_html
   → Output: cleaned_html

3. AI Generate (ai_generate)
   → Input Field: cleaned_html
   → Output Field: processed_content
   → Prompt Template: "Prepiši tekst"
   → Output: processed_content

4. Save (save)
   → Field: processed_content
   → Source Field: processed_content
   → Sačuva processed_content u bazu

5. AI SEO Check (ai_seo_check)
   → Input Field: processed_content
   → Prompt Template: "SEO optimizacija"
   → Output: final_html, meta_title, meta_description, slug, excerpt

6. Save (save)
   → Field: processed_content
   → Source Field: final_html
   → Sačuva final_html u processed_content
```

### Context Flow

Workflow Engine prenosi context između koraka:

```php
$context = [
    'article_id' => 123,
    'article' => [...],
    'raw_html' => '<html>...</html>',
    'raw_text' => 'Plain text...',
    'cleaned_html' => '<p>Cleaned...</p>',
    'processed_content' => '<p>AI generated...</p>',
    'final_html' => '<h1>SEO optimized...</h1>',
    // ... ostali field-ovi
];
```

Svaki korak:
1. Uzima podatke iz `context[$inputField]`
2. Obradi podatke
3. Vraća rezultat u `context[$outputField]`

### Prompt Template Prioritet

Za AI korake, prompt se određuje ovim redosledom:

1. **Prompt Template iz baze** (`prompt_template_id`)
   - Ako je postavljen `prompt_template_id`, učitava se template iz `ai_prompt_templates` tabele
   - Koristi se `prompt_text` iz template-a

2. **Direktan Prompt** (`prompt`)
   - Ako nema template-a, koristi se direktan prompt tekst iz config-a

3. **Source Prompt**
   - Ako nema ni template-a ni direktnog prompt-a, koristi se `ai_prompt` iz source konfiguracije

4. **Default Prompt**
   - Ako ništa od navedenog ne postoji, koristi se hardcoded default prompt

## Kompatibilnost

### Backward Compatibility

- Postojeći workflow-i će raditi sa starim default vrednostima
- Ako `input_field` nije postavljen, koristi se stara logika
- Ako `output_field` nije postavljen, koristi se default `processed_content`
- Ako `prompt_template_id` nije postavljen, koristi se direktan `prompt` ili source prompt

### Migracija

Nema potrebe za migracijom baze podataka. Svi postojeći workflow-i će raditi bez izmena.

## Testiranje

### Test Scenariji

1. **AI Generate sa Template-om:**
   - Kreiraj workflow sa `ai_generate` korakom
   - Izaberi prompt template iz dropdown-a
   - Proveri da se `prompt_template_id` postavlja u config
   - Izvrši workflow i proveri da se koristi template prompt

2. **AI Generate sa Custom Prompt-om:**
   - Kreiraj workflow sa `ai_generate` korakom
   - Unesi custom prompt u textarea
   - Proveri da se koristi custom prompt umesto template-a

3. **Sekvencijalni AI Koraci:**
   - Kreiraj workflow: `fetch` → `sanitize` → `ai_generate` → `ai_seo_check`
   - Proveri da `ai_seo_check` uzima input iz `processed_content` (output `ai_generate` koraka)

4. **Save sa Source Field:**
   - Kreiraj workflow sa `save` korakom
   - Postavi `source_field` na `final_html`
   - Proveri da se čuva `final_html` u `field` polje

## Koraci za korišćenje

### 1. Kreiranje Workflow-a

1. Otvori `workflow-builder.php`
2. Unesi naziv i opis workflow-a
3. Dodaj korake klikom na "Dodaj" pored dostupnih koraka
4. Konfiguriši svaki korak:
   - **AI koraci**: Izaberi input/output field, model, prompt template
   - **Save koraci**: Izaberi field i source field
5. Podesi redosled koraka (↑ ↓)
6. Sačuvaj workflow

### 2. Konfigurisanje AI Koraka

**Za `ai_generate`:**
- **Input Field**: Izaberi iz kog context field-a uzima tekst
  - `cleaned_html`: Očišćen HTML (preporučeno)
  - `raw_html`: Originalni HTML
  - `processed_content`: Prethodno AI generisan tekst
- **Output Field**: Izaberi gde će se sačuvati rezultat
  - `processed_content`: Standardno polje za AI generisan sadržaj
  - `ai_generated_content`: Alternativno polje
- **Prompt Template**: Izaberi template iz dropdown-a ili unesi custom prompt

**Za `ai_seo_check`:**
- **Input Field**: Izaberi iz kog context field-a uzima tekst
  - `processed_content`: AI generisan tekst (preporučeno)
  - `cleaned_html`: Očišćen HTML
- **Prompt Template**: Izaberi SEO template ili unesi custom prompt

### 3. Izvršavanje Workflow-a

1. Otvori članak u `process.php` ili `show-source.php`
2. Klikni na "⚙️ Workflow" dugme
3. Izaberi workflow template
4. Workflow će se izvršiti sekvencijalno, korak po korak
5. Rezultati će biti sačuvani u bazu

## Tehnički Detalji

### Context Field-ovi

Dostupni context field-ovi:
- `raw_html`: Originalni HTML sa stranice
- `raw_text`: Plain text verzija
- `cleaned_html`: Očišćen HTML (nakon sanitize koraka)
- `processed_content`: AI generisan sadržaj
- `ai_generated_content`: Alternativno polje za AI generisan sadržaj
- `final_html`: SEO optimizovan HTML
- `seo_optimized_html`: Alternativno polje za SEO optimizovan HTML

### Database Polja

Polja u `job_articles` tabeli:
- `raw_html`: Originalni HTML
- `raw_text`: Plain text
- `processed_content`: AI generisan sadržaj
- `meta_title`: SEO meta title
- `meta_description`: SEO meta description
- `slug`: SEO slug
- `excerpt`: SEO excerpt

## Zaključak

Refaktorisanje je omogućilo:
- ✅ Fleksibilnu konfiguraciju input/output field-ova
- ✅ Integraciju sa AI prompt template-ima iz baze
- ✅ Sekvencijalno izvršavanje AI koraka
- ✅ Backward kompatibilnost sa postojećim workflow-ima
- ✅ Jednostavno dodavanje novih koraka u workflow

Sistem je sada spreman za produkciju i može se lako proširivati sa novim tipovima koraka.
