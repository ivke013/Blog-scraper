<?php
$jobId = isset($_GET['job_id']) ? (int) $_GET['job_id'] : null;
$articleId = isset($_GET['article_id']) ? (int) $_GET['article_id'] : null;
?>
<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Process - Blog Scraper</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css" rel="stylesheet">
    <style>
        .note-editor .note-editing-area { min-height: 65vh; }
        .process-panel .note-editor { border: 1px solid #dee2e6; border-radius: 0.375rem; }
    </style>
</head>
<body>
    <div class="container-fluid py-3">
        <h5>Process - Original (levo) / AI output (desno)</h5>
        <div class="row g-2">
            <div class="col-md-6 process-panel">
                <label class="form-label">Originalni sadržaj (HTML) — Očisti menja samo ovaj panel</label>
                <div id="originalEditor"></div>
                <div class="mt-2">
                    <button id="btnFetchContent" class="btn btn-sm btn-outline-secondary">Ponovo preuzmi sa linka</button>
                    <button id="btnSanitize" class="btn btn-sm btn-outline-primary">Očisti</button>
                    <button id="btnSaveOriginal" class="btn btn-sm btn-success">Sačuvaj očišćenu</button>
                </div>
            </div>
            <div class="col-md-6 process-panel">
                <label class="form-label">AI generisana verzija (HTML) — popunjava se kada stisneš Generiši</label>
                <div id="processedEditor"></div>
                <textarea id="processedContentHidden" style="display:none; width:0; height:0;" aria-hidden="true"></textarea>
                <div class="mt-2 mb-2">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <label class="form-label mb-0 small">AI Model:</label>
                        <select id="aiModelSelect" class="form-select form-select-sm" style="width: auto;">
                            <option value="gpt-4o-mini">gpt-4o-mini</option>
                            <option value="gpt-4o">gpt-4o</option>
                            <option value="gpt-4-turbo">gpt-4-turbo</option>
                            <option value="gpt-4">gpt-4</option>
                            <option value="gpt-3.5-turbo">gpt-3.5-turbo</option>
                            <option value="gpt-4.1-mini">gpt-4.1-mini</option>
                            <option value="gpt-4.1">gpt-4.1</option>
                        </select>
                    </div>
                    <div>
                        <button id="btnGenerate" class="btn btn-primary">Generiši</button>
                        <button id="btnPreviewPrompt" class="btn btn-outline-secondary btn-sm">👁️ Preview Prompt</button>
                        <button id="btnRegenerate" class="btn btn-outline-primary">Ponovo generiši</button>
                        <span id="generateLoader" class="ms-2 text-muted" style="display:none;">Generišem…</span>
                        <span id="generateDone" class="ms-2 text-success" style="display:none;">Generisano</span>
                    </div>
                    <div class="mt-2">
                        <button id="btnSave" class="btn btn-success">Sačuvaj AI verziju</button>
                        <button id="btnPublish" class="btn btn-warning" style="display:none">Upisi u WP</button>
                    </div>
                </div>
                <div class="card mt-2">
                    <div class="card-header py-1"><strong>SEO meta</strong></div>
                    <div class="card-body py-2 small">
                        <div class="mb-1">
                            <label class="form-label mb-0">Meta naslov</label>
                            <input type="text" id="metaTitle" class="form-control form-control-sm" maxlength="70" placeholder="~60 znakova">
                        </div>
                        <div class="mb-1">
                            <label class="form-label mb-0">Meta opis</label>
                            <textarea id="metaDescription" class="form-control form-control-sm" rows="2" maxlength="170" placeholder="~160 znakova"></textarea>
                        </div>
                        <div class="mb-1">
                            <label class="form-label mb-0">Slug</label>
                            <input type="text" id="metaSlug" class="form-control form-control-sm" placeholder="latinica-mala-slova">
                        </div>
                        <div class="mb-1">
                            <label class="form-label mb-0">Excerpt</label>
                            <textarea id="metaExcerpt" class="form-control form-control-sm" rows="2" placeholder="2–3 rečenice"></textarea>
                        </div>
                        <div class="row g-1">
                            <div class="col-6">
                                <label class="form-label mb-0">Slika (filename)</label>
                                <input type="text" id="imageFilename" class="form-control form-control-sm" placeholder="naziv-fajla.jpg">
                            </div>
                            <div class="col-6">
                                <label class="form-label mb-0">Alt tekst</label>
                                <input type="text" id="imageAlt" class="form-control form-control-sm" placeholder="alt za sliku">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card mt-2">
                    <div class="card-header py-1"><strong>SEO alat</strong></div>
                    <div class="card-body py-2 small" id="seoToolStats">
                        <div class="row g-2 mb-1">
                            <div class="col-6"><span class="text-muted">Broj reči (tekst):</span> <strong id="seoWordCount">0</strong></div>
                            <div class="col-6"><span class="text-muted">Broj znakova (tekst):</span> <strong id="seoCharCount">0</strong></div>
                        </div>
                        <div class="row g-2 mb-1">
                            <div class="col-6"><span class="text-muted">Vreme čitanja (~200 reči/min):</span> <strong id="seoReadTime">0 min</strong></div>
                            <div class="col-6"><span class="text-muted">H1 / H2 / H3:</span> <strong id="seoHeadings">0 / 0 / 0</strong></div>
                        </div>
                        <div class="row g-2 mb-1">
                            <div class="col-6"><span class="text-muted">Meta naslov:</span> <strong id="seoMetaTitleLen">0</strong>/60 znakova</div>
                            <div class="col-6"><span class="text-muted">Meta opis:</span> <strong id="seoMetaDescLen">0</strong>/160 znakova</div>
                        </div>
                        <div class="row g-2">
                            <div class="col-12"><span class="text-muted">Slug:</span> <strong id="seoSlugLen">0</strong> znakova</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Prompt Preview Modal -->
    <div class="modal fade" id="promptPreviewModal" tabindex="-1" aria-labelledby="promptPreviewModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="promptPreviewModalLabel">Prompt Preview</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">System Prompt (koristi se za SEO generisanje):</label>
                        <div class="bg-light rounded p-3 font-monospace small" style="white-space: pre-wrap;" id="promptPreviewSystem"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Source AI Prompt (iz source konfiguracije, ako postoji):</label>
                        <div class="bg-light rounded p-3 font-monospace small" style="white-space: pre-wrap;" id="promptPreviewSource"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Primer kako će izgledati sa sadržajem:</label>
                        <div class="bg-warning bg-opacity-10 rounded p-3 font-monospace small" style="white-space: pre-wrap;" id="promptPreviewExample"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Zatvori</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.js"></script>
    <script>
        const jobId = <?= json_encode($jobId) ?>;
        const articleId = <?= json_encode($articleId) ?>;
        const API = 'api';

        let editorOriginal, editorProcessed;
        window.__processedContent = '';
        let currentArticle = null;

        function escapeHtml(s) {
            const d = document.createElement('div');
            d.textContent = s;
            return d.innerHTML;
        }

        function ensureH1(html, title) {
            if (!title || !html || (typeof html === 'string' && html.indexOf('<h1') !== -1)) return html;
            return '<h1>' + escapeHtml(title) + '</h1>\n' + html;
        }

        async function fetchApi(path, opts = {}) {
            const r = await fetch(API + path, {
                ...opts,
                headers: { 'Content-Type': 'application/json', ...opts.headers },
                cache: opts.cache !== undefined ? opts.cache : 'default'
            });
            const data = await r.json();
            if (!r.ok) throw new Error(data.error || r.statusText);
            return data;
        }

        function getOriginalContent() {
            try {
                const $ed = $('#originalEditor');
                let code = $ed.summernote('code');
                if (code === undefined || code === null || String(code).trim() === '') {
                    const inner = $ed.find('.note-editable').html();
                    code = (inner !== undefined && inner !== null) ? inner : '';
                }
                return String(code || '').trim();
            } catch (e) {
                return '';
            }
        }
        function getProcessedContent() {
            if (window.__processedContent) return String(window.__processedContent).trim();
            var sel = document.querySelector('#processedEditor .note-editable') ||
                      document.querySelector('#processedEditor .note-editing-area [contenteditable="true"]') ||
                      document.querySelector('#processedEditor .note-editing-area > div');
            if (sel && sel.innerHTML) return String(sel.innerHTML).trim();
            var fromHidden = document.getElementById('processedContentHidden');
            if (fromHidden && fromHidden.value) return String(fromHidden.value).trim();
            try {
                var code = $('#processedEditor').summernote('code');
                return (code != null && code !== '') ? String(code).trim() : '';
            } catch (e) {
                return '';
            }
        }
        function setOriginalContent(html) {
            $('#originalEditor').summernote('code', html || '');
        }
        function setProcessedContent(html) {
            window.__processedContent = html || '';
            var h = document.getElementById('processedContentHidden');
            if (h) h.value = html || '';
            $('#processedEditor').summernote('code', html || '');
            updateSeoTool();
        }

        function updateSeoTool() {
            var html = getProcessedContent();
            var text = (html || '').replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
            var words = text ? text.split(/\s+/).filter(Boolean).length : 0;
            var chars = text.length;
            var readMin = words > 0 ? Math.max(1, Math.round(words / 200)) : 0;
            var h1 = (html.match(/<h1[\s>]/gi) || []).length;
            var h2 = (html.match(/<h2[\s>]/gi) || []).length;
            var h3 = (html.match(/<h3[\s>]/gi) || []).length;
            var metaTitle = (document.getElementById('metaTitle') && document.getElementById('metaTitle').value) || '';
            var metaDesc = (document.getElementById('metaDescription') && document.getElementById('metaDescription').value) || '';
            var slug = (document.getElementById('metaSlug') && document.getElementById('metaSlug').value) || '';
            setEl('seoWordCount', words);
            setEl('seoCharCount', chars);
            setEl('seoReadTime', readMin + ' min');
            setEl('seoHeadings', h1 + ' / ' + h2 + ' / ' + h3);
            setEl('seoMetaTitleLen', metaTitle.length);
            setEl('seoMetaDescLen', metaDesc.length);
            setEl('seoSlugLen', slug.length);
        }
        function setEl(id, val) {
            var el = document.getElementById(id);
            if (el) el.textContent = val;
        }

        async function loadArticle() {
            if (!articleId) {
                if (jobId) {
                    const list = await fetchApi('/articles.php?job_id=' + jobId);
                    if (list.length) {
                        window.location.href = 'process.php?article_id=' + list[0].id;
                        return;
                    }
                }
                setOriginalContent('<p>Izaberi article_id ili job_id u URL-u.</p>');
                return;
            }
            const a = await fetchApi('/articles.php?id=' + articleId + '&_=' + Date.now(), { cache: 'no-store' });
            currentArticle = a; // Store article for prompt preview
            let html = (a.raw_html || a.raw_text || '').trim() ? (a.raw_html || a.raw_text) : 'Nema sadržaja. Klikni Preuzmi.';
            html = ensureH1(html, a.title);
            setOriginalContent(html);
            setProcessedContent(a.processed_content || '');
            document.getElementById('metaTitle').value = a.meta_title || '';
            document.getElementById('metaDescription').value = a.meta_description || '';
            document.getElementById('metaSlug').value = a.slug || '';
            document.getElementById('metaExcerpt').value = a.excerpt || '';
            var img = {};
            if (a.image_seo) {
                try { img = typeof a.image_seo === 'string' ? JSON.parse(a.image_seo) : a.image_seo; } catch (e) {}
            }
            document.getElementById('imageFilename').value = img.filename || '';
            document.getElementById('imageAlt').value = img.alt || '';
            
            // Load AI model from settings
            try {
                const settings = await fetchApi('/settings.php');
                const modelSelect = document.getElementById('aiModelSelect');
                if (modelSelect && settings.ai_model) {
                    modelSelect.value = settings.ai_model;
                }
            } catch (e) {
                console.error('Error loading settings:', e);
            }
            
            document.getElementById('btnPublish').style.display = (a.processed_content || '').trim() ? 'inline-block' : 'none';
            updateSeoTool();
        }

        $(function () {
            editorOriginal = $('#originalEditor').summernote({
                height: 450,
                toolbar: [
                    ['style', ['style']],
                    ['font', ['bold', 'italic', 'underline']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['insert', ['link', 'picture']],
                    ['view', ['codeview']]
                ],
                placeholder: 'Originalni HTML...'
            });
            editorProcessed = $('#processedEditor').summernote({
                height: 450,
                toolbar: [
                    ['style', ['style']],
                    ['font', ['bold', 'italic', 'underline']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['insert', ['link', 'picture']],
                    ['view', ['codeview']]
                ],
                placeholder: 'AI generisana verzija — klikni Generiši.',
                callbacks: {
                    onChange: function (contents) {
                        window.__processedContent = contents || '';
                        var h = document.getElementById('processedContentHidden');
                        if (h) h.value = contents || '';
                        updateSeoTool();
                    }
                }
            });

            document.getElementById('btnSanitize').addEventListener('click', async () => {
                const html = getOriginalContent();
                if (!html || !html.trim() || html.indexOf('Nema sadržaja') !== -1) {
                    alert('Nema sadržaja za čišćenje. Preuzmi sadržaj.');
                    return;
                }
                try {
                    const r = await fetchApi('/sanitize_html.php', {
                        method: 'POST',
                        body: JSON.stringify({ html: html, article_id: articleId })
                    });
                    setOriginalContent(r.html);
                } catch (e) {
                    alert(e.message);
                }
            });

            document.getElementById('btnSaveOriginal').addEventListener('click', async () => {
                if (!articleId) {
                    alert('Nema article_id.');
                    return;
                }
                const rawHtml = getOriginalContent();
                if (!rawHtml || !rawHtml.trim() || rawHtml.indexOf('Nema sadržaja') !== -1) {
                    alert('Levi editor je prazan. Preuzmi sadržaj pa Očisti.');
                    return;
                }
                try {
                    await fetchApi('/update_article.php', {
                        method: 'POST',
                        body: JSON.stringify({ article_id: articleId, raw_html: rawHtml })
                    });
                    alert('Očišćena verzija sačuvana.');
                } catch (e) {
                    alert(e.message);
                }
            });

            document.getElementById('btnFetchContent').addEventListener('click', async () => {
                if (!articleId) {
                    alert('Nema article_id.');
                    return;
                }
                const btn = document.getElementById('btnFetchContent');
                btn.disabled = true;
                btn.textContent = 'Preuzimam...';
                try {
                    const a = await fetchApi('/articles.php?id=' + articleId + '&action=fetch_content');
                    let html = a.raw_html || a.raw_text || 'Nema sadržaja.';
                    html = ensureH1(html, a.title);
                    setOriginalContent(html);
                    alert('Sadržaj preuzet sa linka.');
                } catch (e) {
                    alert(e.message);
                } finally {
                    btn.disabled = false;
                    btn.textContent = 'Ponovo preuzmi sa linka';
                }
            });

            async function generateAiContent() {
                const html = getOriginalContent();
                if (!html || !html.trim()) {
                    alert('Levi editor je prazan. Preuzmi sadržaj i Očisti pre Generiši.');
                    return;
                }
                var btn = document.getElementById('btnGenerate');
                var btnRegen = document.getElementById('btnRegenerate');
                var loader = document.getElementById('generateLoader');
                var done = document.getElementById('generateDone');
                btn.disabled = true;
                if (btnRegen) btnRegen.disabled = true;
                loader.style.display = 'inline';
                done.style.display = 'none';
                try {
                    var title = '';
                    var firstH1 = html.match(/<h1[^>]*>([\s\S]*?)<\/h1>/i);
                    if (firstH1) title = firstH1[1].replace(/<[^>]+>/g, '').trim();
                    const modelSelect = document.getElementById('aiModelSelect');
                    const selectedModel = modelSelect ? modelSelect.value : null;
                    const r = await fetchApi('/generate_seo.php', {
                        method: 'POST',
                        body: JSON.stringify({
                            article_id: articleId,
                            html: html,
                            title: title,
                            model: selectedModel
                        })
                    });
                    setProcessedContent(r.final_html || '');
                    loader.textContent = 'Generišem…';
                    document.getElementById('metaTitle').value = r.meta_title || '';
                    document.getElementById('metaDescription').value = r.meta_description || '';
                    document.getElementById('metaSlug').value = r.slug || '';
                    document.getElementById('metaExcerpt').value = r.excerpt || '';
                    if (r.image_seo) {
                        document.getElementById('imageFilename').value = r.image_seo.filename || '';
                        document.getElementById('imageAlt').value = r.image_seo.alt || '';
                    }
                    document.getElementById('btnPublish').style.display = 'inline-block';
                    done.style.display = 'inline';
                } catch (e) {
                    alert(e.message || 'Greška pri generisanju.');
                } finally {
                    btn.disabled = false;
                    if (btnRegen) btnRegen.disabled = false;
                    loader.style.display = 'none';
                }
            }

            document.getElementById('btnGenerate').addEventListener('click', generateAiContent);
            document.getElementById('btnRegenerate').addEventListener('click', generateAiContent);
            
            document.getElementById('btnPreviewPrompt').addEventListener('click', showPromptPreview);

            document.getElementById('btnSave').addEventListener('click', async () => {
                if (!articleId) {
                    alert('Nema article_id.');
                    return;
                }
                const content = getProcessedContent();
                if (!content || !content.trim()) {
                    alert('Desni editor je prazan. Unesi sadržaj ili klikni Generiši.');
                    return;
                }
                var payload = {
                    article_id: articleId,
                    content: content,
                    meta_title: document.getElementById('metaTitle').value.trim() || null,
                    meta_description: document.getElementById('metaDescription').value.trim() || null,
                    slug: document.getElementById('metaSlug').value.trim() || null,
                    excerpt: document.getElementById('metaExcerpt').value.trim() || null,
                    image_seo: {
                        filename: document.getElementById('imageFilename').value.trim() || '',
                        alt: document.getElementById('imageAlt').value.trim() || ''
                    }
                };
                try {
                    await fetchApi('/update_article.php', {
                        method: 'POST',
                        body: JSON.stringify(payload)
                    });
                    alert('Sačuvano.');
                    document.getElementById('btnPublish').style.display = 'inline-block';
                } catch (e) {
                    alert(e.message);
                }
            });

            document.getElementById('btnPublish').addEventListener('click', async () => {
                if (!articleId) return;
                if (!confirm('Upisati u WP bazu kao draft?')) return;
                try {
                    const r = await fetchApi('/publish.php', {
                        method: 'POST',
                        body: JSON.stringify({ article_id: articleId })
                    });
                    alert('Upisano. WP post ID: ' + r.wp_post_id);
                } catch (e) {
                    alert(e.message);
                }
            });

            ['metaTitle','metaDescription','metaSlug'].forEach(function(id) {
                var el = document.getElementById(id);
                if (el) el.addEventListener('input', updateSeoTool);
            });

            loadArticle();
        });

        function showPromptPreview() {
            if (!currentArticle) {
                alert('Učitajte članak prvo.');
                return;
            }

            // System prompt koji se koristi u generateSeoArticle
            const systemPrompt = `Ti si medicinski urednik i SEO urednik. Preuredi tekst tako da bude unikatan, proširen i bolje organizovan.
Pravila: Jezik isključivo srpski (sr-RS). Ne izmišljaj činjenice, statistike, studije, "dokazano", "garantuje", "100%", "sigurno leči".
Struktura: tačno jedan H1; ostatak H2 sekcije + H3 podsekcije. FAQ: H2 "Česta pitanja", svako pitanje H3, odgovor običan tekst.
Bez <hr> i bez podvlačenja. Ako se pominju slike – samo predloži filename i alt u image_seo. Linkove možeš zadržati po smislu, URL ne mora biti isti.
SEO: jasni H2 naslovi, logičan redosled, objašnjenja, praktični saveti, kada se javiti lekaru.
Vrati isključivo validan JSON sa ključevima: final_html, meta_title (do ~60 znakova), meta_description (do ~160), slug (latinica, mala slova, crte), image_seo (objekat sa filename i alt), excerpt (2–3 rečenice).`;

            // Source prompt iz konfiguracije
            let sourcePrompt = 'Nema definisanog prompta u source konfiguraciji.';
            if (currentArticle.config) {
                try {
                    const config = typeof currentArticle.config === 'string' 
                        ? JSON.parse(currentArticle.config) 
                        : currentArticle.config;
                    if (config.ai_prompt && config.ai_prompt.trim()) {
                        sourcePrompt = config.ai_prompt;
                    }
                } catch (e) {
                    console.error('Error parsing source config:', e);
                }
            }

            // Primer sa sadržajem
            const html = getOriginalContent();
            const title = currentArticle.title || '';
            const exampleContent = `Naslov: ${title || '(izvuci iz sadržaja)'}\n\nHTML sadržaj za preuredivanje:\n${html.substring(0, 500)}...`;

            // Popuni modal
            document.getElementById('promptPreviewSystem').textContent = systemPrompt;
            document.getElementById('promptPreviewSource').textContent = sourcePrompt;
            document.getElementById('promptPreviewExample').textContent = exampleContent;

            // Prikaži modal
            const modal = new bootstrap.Modal(document.getElementById('promptPreviewModal'));
            modal.show();
        }
    </script>
</body>
</html>
