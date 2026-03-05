<?php
$sourceId = isset($_GET['id']) ? (int) $_GET['id'] : null;
$isNew = (!$sourceId && isset($_GET['new']));
if (!$sourceId && !isset($_GET['new'])) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="sr" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Source - Blog Scraper</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['DM Sans', 'system-ui', 'sans-serif'] },
                    colors: {
                        brand: { 50: '#f0fdfa', 100: '#ccfbf1', 200: '#99f6e4', 300: '#5eead4', 400: '#2dd4bf', 500: '#14b8a6', 600: '#0d9488', 700: '#0f766e', 800: '#115e59', 900: '#134e4a' }
                    }
                }
            }
        };
    </script>
    <style>
        [x-cloak] { display: none !important; }
        .tab-panel { display: none; }
        .tab-panel.active { display: block; animation: fadeIn 0.25s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(4px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body class="font-sans antialiased bg-slate-50 text-slate-800 min-h-screen" x-data="{ activeTab: 'basic', showPromptPreview: false }">
    <!-- Fixed Sidebar -->
    <aside class="fixed left-0 top-0 h-screen w-56 shrink-0 bg-slate-900 text-white flex flex-col z-30">
        <div class="p-5 border-b border-slate-700/50">
            <h1 class="text-lg font-semibold tracking-tight text-brand-400">Blog Scraper</h1>
            <p class="text-xs text-slate-400 mt-0.5">Upravljanje skenom</p>
        </div>
        <nav class="p-2 flex-1">
            <a href="index.php?tab=sources" class="w-full text-left px-3 py-2.5 rounded-lg text-sm font-medium transition-colors flex items-center gap-3 text-slate-400 hover:text-white hover:bg-slate-800">
                <span class="text-slate-500 text-xs w-5">1.</span><span class="text-lg">📁</span> Sources
            </a>
            <a href="index.php?tab=scan" class="w-full text-left px-3 py-2.5 rounded-lg text-sm font-medium transition-colors flex items-center gap-3 mt-0.5 text-slate-400 hover:text-white hover:bg-slate-800">
                <span class="text-slate-500 text-xs w-5">2.</span><span class="text-lg">📡</span> Scan
            </a>
            <a href="index.php?tab=jobs" class="w-full text-left px-3 py-2.5 rounded-lg text-sm font-medium transition-colors flex items-center gap-3 mt-0.5 text-slate-400 hover:text-white hover:bg-slate-800">
                <span class="text-slate-500 text-xs w-5">3.</span><span class="text-lg">📋</span> Jobs
            </a>
            <a href="index.php?tab=articles" class="w-full text-left px-3 py-2.5 rounded-lg text-sm font-medium transition-colors flex items-center gap-3 mt-0.5 text-slate-400 hover:text-white hover:bg-slate-800">
                <span class="text-slate-500 text-xs w-5">4.</span><span class="text-lg">📄</span> Articles
            </a>
            <a href="index.php?tab=settings" class="w-full text-left px-3 py-2.5 rounded-lg text-sm font-medium transition-colors flex items-center gap-3 mt-0.5 text-slate-400 hover:text-white hover:bg-slate-800">
                <span class="text-slate-500 text-xs w-5">⚙️</span><span class="text-lg">⚙️</span> Settings
            </a>
        </nav>
    </aside>

    <!-- Main (scrollable) -->
    <main class="ml-56 flex-1 min-h-screen overflow-auto p-6 lg:p-8">
        <div class="mb-6">
            <h1 class="text-2xl font-semibold text-slate-800"><?= ($isNew || isset($_GET['new'])) ? 'Dodaj Source' : 'Edit Source' ?></h1>
            <p class="text-slate-500 text-sm mt-1"><?= ($isNew || isset($_GET['new'])) ? 'Kreiraj novi source' : 'Izmeni podešavanja source-a' ?></p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <input type="hidden" id="sourceId" value="<?= $sourceId ? htmlspecialchars($sourceId) : '' ?>">
            
            <!-- Tabs Navigation -->
            <div class="border-b border-slate-200 bg-slate-50/50">
                <div class="flex gap-1 px-4">
                    <button @click="activeTab = 'basic'" :class="activeTab === 'basic' ? 'bg-white text-brand-600 border-brand-500 shadow-sm' : 'text-slate-600 hover:text-slate-800 hover:bg-white/50'" class="px-4 py-2.5 text-sm font-medium border-b-2 border-transparent transition-colors">
                        Osnovne informacije
                    </button>
                    <button @click="activeTab = 'wpdb'" :class="activeTab === 'wpdb' ? 'bg-white text-brand-600 border-brand-500 shadow-sm' : 'text-slate-600 hover:text-slate-800 hover:bg-white/50'" class="px-4 py-2.5 text-sm font-medium border-b-2 border-transparent transition-colors">
                        WordPress Database
                    </button>
                    <button @click="activeTab = 'html'" :class="activeTab === 'html' ? 'bg-white text-brand-600 border-brand-500 shadow-sm' : 'text-slate-600 hover:text-slate-800 hover:bg-white/50'" class="px-4 py-2.5 text-sm font-medium border-b-2 border-transparent transition-colors">
                        HTML Tags
                    </button>
                    <button @click="activeTab = 'scraping'" :class="activeTab === 'scraping' ? 'bg-white text-brand-600 border-brand-500 shadow-sm' : 'text-slate-600 hover:text-slate-800 hover:bg-white/50'" class="px-4 py-2.5 text-sm font-medium border-b-2 border-transparent transition-colors">
                        Scraping Settings
                    </button>
                    <button @click="activeTab = 'prompts'" :class="activeTab === 'prompts' ? 'bg-white text-brand-600 border-brand-500 shadow-sm' : 'text-slate-600 hover:text-slate-800 hover:bg-white/50'" class="px-4 py-2.5 text-sm font-medium border-b-2 border-transparent transition-colors">
                        AI Prompts
                    </button>
                    <button @click="activeTab = 'config'" :class="activeTab === 'config' ? 'bg-white text-brand-600 border-brand-500 shadow-sm' : 'text-slate-600 hover:text-slate-800 hover:bg-white/50'" class="px-4 py-2.5 text-sm font-medium border-b-2 border-transparent transition-colors ml-auto">
                        Config (JSON)
                    </button>
                </div>
            </div>

            <!-- Tab Panels -->
            <div class="p-6">
                <!-- Basic Info Tab -->
                <div x-show="activeTab === 'basic'" x-cloak class="tab-panel" :class="{ 'active': activeTab === 'basic' }">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Name</label>
                            <input type="text" id="sourceName" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Base URL</label>
                            <input type="url" id="sourceBaseUrl" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none" placeholder="https://www.lekarinfo.com">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Parser</label>
                            <select id="sourceParser" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none">
                                <option value="LekarInfoParser">Lekar Info (lekarinfo.com)</option>
                                <option value="ZdravljeInfoParser">Zdravlje Info (zdravlje-info.rs)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- WordPress Database Tab -->
                <div x-show="activeTab === 'wpdb'" x-cloak class="tab-panel" :class="{ 'active': activeTab === 'wpdb' }">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Host</label>
                            <input type="text" id="sourceWpDbHost" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none" placeholder="localhost">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Database Name</label>
                            <input type="text" id="sourceWpDbName" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none" placeholder="zdravlje">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Username</label>
                            <input type="text" id="sourceWpDbUser" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Password</label>
                            <input type="password" id="sourceWpDbPass" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none">
                        </div>
                    </div>
                </div>

                <!-- HTML Tags Tab -->
                <div x-show="activeTab === 'html'" x-cloak class="tab-panel" :class="{ 'active': activeTab === 'html' }">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Allowed HTML Tags (comma-separated)</label>
                            <textarea id="sourceAllowedTags" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none font-mono text-sm" rows="3" placeholder="h1,h2,h3,p,img,a,strong,em"></textarea>
                            <p class="text-xs text-slate-500 mt-1">Podrazumevano: h1,h2,h3,p,img,a,strong,em. Dodajte dodatne tagove odvojeno zarezom.</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Allowed Attributes (comma-separated)</label>
                            <textarea id="sourceAllowedAttributes" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none font-mono text-sm" rows="3" placeholder="href,src,alt,title,class,id"></textarea>
                            <p class="text-xs text-slate-500 mt-1">Atributi koji će biti dozvoljeni na HTML elementima. Ako je prazno, koriste se podrazumevani (href, src, alt).</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Blocked HTML Tags / Selectors (one per line)</label>
                            <textarea id="sourceBlockedTags" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none font-mono text-sm" rows="4" placeholder="script&#10;style&#10;iframe&#10;&lt;div class=&quot;ads&quot;&gt;&#10;&lt;div id=&quot;sidebar&quot;&gt;"></textarea>
                            <p class="text-xs text-slate-500 mt-1">Možete uneti tagove (script, style) ili kompletan HTML selektor sa class-ama, id-ima, data atributima (npr. &lt;div class="ads"&gt;). Jedan po liniji.</p>
                        </div>
                    </div>
                </div>

                <!-- Scraping Settings Tab -->
                <div x-show="activeTab === 'scraping'" x-cloak class="tab-panel" :class="{ 'active': activeTab === 'scraping' }">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Timeout (seconds)</label>
                            <input type="number" id="sourceScrapingTimeout" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none" value="30" min="1" max="300">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">User Agent</label>
                            <input type="text" id="sourceUserAgent" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none" placeholder="Mozilla/5.0...">
                        </div>
                    </div>
                </div>

                <!-- AI Prompts Tab -->
                <div x-show="activeTab === 'prompts'" x-cloak class="tab-panel" :class="{ 'active': activeTab === 'prompts' }">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">
                                AI Prompt za generisanje
                            </label>
                            <textarea 
                                id="sourceAiPrompt" 
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none font-mono text-sm" 
                                rows="8"
                                placeholder="Prepiši sledeći tekst na prirodan način, sačuvavši smisao:"></textarea>
                            <p class="text-xs text-slate-500 mt-1">Ovaj prompt će se koristiti za AI generisanje članaka. Ako je prazan, koristi se podrazumevani prompt.</p>
                            <button 
                                type="button"
                                onclick="previewPrompt(document.getElementById('sourceAiPrompt').value)"
                                class="mt-2 px-4 py-2 text-sm font-medium bg-slate-100 text-slate-700 rounded-lg hover:bg-slate-200 transition">
                                👁️ Preview Prompt
                            </button>
                        </div>
                        
                        <!-- Template promptovi -->
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">
                                Prompt Templates
                            </label>
                            <p class="text-xs text-slate-500 mb-2">Kliknite na template da ga učitete u prompt polje</p>
                            <div id="promptTemplatesContainer" class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                <div class="text-center text-slate-500 text-sm py-4">Učitavanje template-a...</div>
                            </div>
                        </div>
                    </div>
                </div>

                    <!-- Config (JSON) Tab -->
                    <div x-show="activeTab === 'config'" x-cloak class="tab-panel" :class="{ 'active': activeTab === 'config' }">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Workflow Template</label>
                                <select id="sourceWorkflowTemplate" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none">
                                    <option value="">— Bez workflow-a —</option>
                                </select>
                                <p class="text-xs text-slate-500 mt-1">Izaberite workflow template za automatsku obradu članaka</p>
                                <a href="workflow-builder.php?source_id=<?= $sourceId ?>" target="_blank" class="text-brand-600 hover:text-brand-700 text-sm font-medium mt-2 inline-block">
                                    + Kreiraj novi workflow
                                </a>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Config (JSON)</label>
                                <textarea id="sourceConfig" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 font-mono text-sm focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none" rows="8">{"ai_prompt": ""}</textarea>
                            </div>
                        </div>
                    </div>
            </div>

            <div class="p-6 pt-0 flex justify-end gap-3 border-t border-slate-200">
                <button type="button" onclick="testWpConnection()" class="px-4 py-2.5 rounded-xl bg-slate-200 text-slate-700 font-medium hover:bg-slate-300 transition">
                    Test WP Connection
                </button>
                <a href="index.php" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 transition">
                    Odustani
                </a>
                <button type="button" id="btnSaveSource" class="px-4 py-2.5 rounded-xl bg-brand-500 text-white font-medium hover:bg-brand-600 transition">
                    Sačuvaj
                </button>
            </div>
        </div>
    </main>

    <!-- Toast container -->
    <div id="toastContainer" class="fixed top-4 right-4 flex flex-col gap-2 pointer-events-none w-full max-w-sm"></div>

    <!-- Prompt Preview Modal -->
    <div 
        id="promptPreviewModal" 
        x-show="showPromptPreview" 
        x-cloak
        @click.away="showPromptPreview = false"
        class="fixed inset-0 bg-black/50 flex items-center justify-center z-50"
        style="display: none;">
        <div class="bg-white rounded-2xl p-6 max-w-3xl w-full mx-4 max-h-[80vh] overflow-auto shadow-xl">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-slate-800">Prompt Preview</h3>
                <button 
                    onclick="closePromptPreview()" 
                    class="text-slate-400 hover:text-slate-600 text-2xl leading-none">
                    ✕
                </button>
            </div>
            <div class="bg-slate-50 rounded-lg p-4 font-mono text-sm whitespace-pre-wrap border border-slate-200">
                <div id="promptPreviewContent" class="text-slate-700"></div>
            </div>
            <div class="mt-4 pt-4 border-t border-slate-200">
                <h4 class="text-sm font-medium text-slate-700 mb-2">Primer kako će izgledati sa sadržajem:</h4>
                <div class="bg-amber-50 rounded-lg p-4 border border-amber-200">
                    <div class="text-xs text-amber-800 font-mono whitespace-pre-wrap" id="promptPreviewExample"></div>
                </div>
            </div>
            <div class="mt-4 flex justify-end">
                <button 
                    onclick="closePromptPreview()" 
                    class="px-4 py-2 rounded-lg bg-slate-200 text-slate-700 hover:bg-slate-300 transition">
                    Zatvori
                </button>
            </div>
        </div>
    </div>

    <script>
        const API = 'api';
        let sourceId = <?= $sourceId ? $sourceId : 'null' ?>;
        let isNew = <?= ($isNew || isset($_GET['new'])) ? 'true' : 'false' ?>;

        function escapeHtml(s) {
            if (s == null) return '—';
            const t = String(s);
            return t.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        function toast(message, type) {
            type = type || 'success';
            const container = document.getElementById('toastContainer');
            const el = document.createElement('div');
            el.className = 'pointer-events-auto px-4 py-3 rounded-xl shadow-lg border text-sm ' +
                (type === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-red-50 border-red-200 text-red-800');
            el.textContent = message;
            container.appendChild(el);
            const t = setTimeout(() => {
                el.style.opacity = '0';
                el.style.transition = 'opacity 0.2s';
                setTimeout(() => el.remove(), 220);
            }, 4500);
            el.addEventListener('click', () => { clearTimeout(t); el.style.opacity = '0'; setTimeout(() => el.remove(), 220); });
        }

        async function fetchApi(path, opts = {}) {
            const r = await fetch(API + path, {
                ...opts,
                headers: { 'Content-Type': 'application/json', ...opts.headers }
            });
            let data;
            try {
                data = await r.json();
            } catch (e) {
                throw new Error('Invalid JSON response: ' + e.message);
            }
            if (!r.ok) {
                // Handle both error formats: {error: '...'} or {success: false, message: '...'}
                const errorMsg = data.error || (data.success === false ? data.message : null) || data.message || r.statusText;
                throw new Error(errorMsg || 'Bad Request');
            }
            return data;
        }

        async function loadSource() {
            if (isNew) {
                // Set defaults for new source
                document.getElementById('sourceBaseUrl').value = 'https://www.lekarinfo.com';
                document.getElementById('sourceParser').value = 'LekarInfoParser';
                document.getElementById('sourceConfig').value = '{}';
                document.getElementById('sourceScrapingTimeout').value = '30';
                // Load workflows even for new source
                await loadWorkflows();
                return;
            }
            try {
                const s = await fetchApi('/sources.php?id=' + sourceId);
                document.getElementById('sourceName').value = s.name || '';
                document.getElementById('sourceBaseUrl').value = s.base_url || '';
                document.getElementById('sourceParser').value = s.parser_class || 'LekarInfoParser';
                document.getElementById('sourceConfig').value = s.config ? (typeof s.config === 'string' ? s.config : JSON.stringify(s.config, null, 2)) : '{}';
                
                // Load config fields
                const config = typeof s.config === 'string' ? JSON.parse(s.config || '{}') : (s.config || {});
                document.getElementById('sourceWpDbHost').value = config.wp_db?.host || '';
                document.getElementById('sourceWpDbName').value = config.wp_db?.dbname || '';
                document.getElementById('sourceWpDbUser').value = config.wp_db?.username || '';
                document.getElementById('sourceWpDbPass').value = config.wp_db?.password || '';
                // Allowed tags: show only additional (not defaults)
                const allowed = config.allowed_html_tags || [];
                const defaults = ['h1', 'h2', 'h3', 'p', 'img', 'a', 'strong', 'em'];
                const additional = allowed.filter(t => !defaults.includes(t.toLowerCase()));
                document.getElementById('sourceAllowedTags').value = additional.join(',');
                
                // Allowed attributes
                const allowedAttrs = config.allowed_attributes || [];
                document.getElementById('sourceAllowedAttributes').value = Array.isArray(allowedAttrs) ? allowedAttrs.join(',') : allowedAttrs;
                
                // Blocked tags: show as newline-separated
                const blocked = config.blocked_html_tags || [];
                document.getElementById('sourceBlockedTags').value = Array.isArray(blocked) ? blocked.join('\n') : blocked;
                document.getElementById('sourceScrapingTimeout').value = config.scraping_settings?.timeout || 30;
                document.getElementById('sourceUserAgent').value = config.scraping_settings?.user_agent || '';
                
                // Load AI prompt
                document.getElementById('sourceAiPrompt').value = config.ai_prompt || '';
                
                // Load workflows and set selected
                await loadWorkflows();
                if (s.workflow_template_id) {
                    document.getElementById('sourceWorkflowTemplate').value = s.workflow_template_id;
                }
            } catch (e) {
                toast('Greška pri učitavanju source-a: ' + e.message, 'error');
            }
        }
        
        async function loadWorkflows() {
            try {
                const workflows = await fetchApi('/workflows.php?source_id=' + (sourceId || ''));
                const sel = document.getElementById('sourceWorkflowTemplate');
                if (!sel) return;
                sel.innerHTML = '<option value="">— Bez workflow-a —</option>';
                workflows.forEach(w => {
                    const opt = document.createElement('option');
                    opt.value = w.id;
                    opt.textContent = w.name + (w.source_id ? ' (Source specific)' : ' (Global)');
                    sel.appendChild(opt);
                });
            } catch (e) {
                console.error('Error loading workflows:', e);
            }
        }

        document.getElementById('btnSaveSource').addEventListener('click', async () => {
            const data = {
                name: document.getElementById('sourceName').value,
                base_url: document.getElementById('sourceBaseUrl').value,
                parser_class: document.getElementById('sourceParser').value,
                config: document.getElementById('sourceConfig').value,
                wp_db_host: document.getElementById('sourceWpDbHost').value,
                wp_db_name: document.getElementById('sourceWpDbName').value,
                wp_db_user: document.getElementById('sourceWpDbUser').value,
                wp_db_pass: document.getElementById('sourceWpDbPass').value,
                allowed_html_tags: document.getElementById('sourceAllowedTags').value,
                allowed_attributes: document.getElementById('sourceAllowedAttributes').value,
                blocked_html_tags: document.getElementById('sourceBlockedTags').value,
                scraping_timeout: document.getElementById('sourceScrapingTimeout').value,
                user_agent: document.getElementById('sourceUserAgent').value,
                ai_prompt: document.getElementById('sourceAiPrompt').value,
                workflow_template_id: document.getElementById('sourceWorkflowTemplate').value || null,
            };
            try {
                if (isNew) {
                    const result = await fetchApi('/sources.php', { method: 'POST', body: JSON.stringify(data) });
                    toast('Source kreiran.', 'success');
                    // Update URL with new source ID if returned
                    if (result && result.id) {
                        window.history.replaceState({}, '', `edit-source.php?id=${result.id}`);
                        sourceId = result.id;
                        isNew = false;
                        // Reload source data to show saved values
                        await loadSource();
                    }
                } else {
                    await fetchApi('/sources.php', { method: 'PUT', body: JSON.stringify({ ...data, id: sourceId }) });
                    toast('Source sačuvan.', 'success');
                    // Reload source data to show saved values
                    await loadSource();
                }
            } catch (e) {
                toast('Greška: ' + e.message, 'error');
            }
        });

        async function testWpConnection() {
            try {
                const data = {
                    type: 'wp',
                    host: document.getElementById('sourceWpDbHost').value || 'localhost',
                    dbname: document.getElementById('sourceWpDbName').value || '',
                    username: document.getElementById('sourceWpDbUser').value || 'root',
                    password: document.getElementById('sourceWpDbPass').value || '',
                    charset: 'utf8mb4',
                };
                if (!data.dbname) {
                    toast('Unesite Database Name', 'error');
                    return;
                }
                const result = await fetchApi('/test_connection.php', { method: 'POST', body: JSON.stringify(data) });
                toast(result.message || 'Konekcija uspešna!', 'success');
            } catch (e) {
                toast('Greška: ' + e.message, 'error');
            }
        }

        // Auto-select parser based on URL
        document.getElementById('sourceBaseUrl').addEventListener('input', function() {
            const u = (this.value || '').toLowerCase();
            const sel = document.getElementById('sourceParser');
            if (u.includes('lekarinfo.com')) sel.value = 'LekarInfoParser';
            else if (u.includes('zdravlje-info.rs')) sel.value = 'ZdravljeInfoParser';
        });

        // Prompt management functions
        function previewPrompt(promptText) {
            if (!promptText || promptText.trim() === '') {
                toast('Prompt je prazan', 'error');
                return;
            }
            
            const modal = document.getElementById('promptPreviewModal');
            const content = document.getElementById('promptPreviewContent');
            const example = document.getElementById('promptPreviewExample');
            
            content.textContent = promptText;
            
            // Primer kako će izgledati sa sadržajem
            const exampleContent = `Primer teksta koji će biti poslat AI-ju:\n\n` +
                `"Ovo je primer originalnog teksta koji je preuzet sa web stranice. ` +
                `Sadrži različite informacije koje AI treba da obradi i prepiše na prirodan način."`;
            
            example.textContent = promptText + '\n\n' + exampleContent;
            
            modal.style.display = 'flex';
            // Set Alpine.js state if available
            const app = document.querySelector('[x-data]');
            if (app && app.__x) {
                app.__x.$data.showPromptPreview = true;
            }
        }
        
        function closePromptPreview() {
            const modal = document.getElementById('promptPreviewModal');
            modal.style.display = 'none';
            const app = document.querySelector('[x-data]');
            if (app && app.__x) {
                app.__x.$data.showPromptPreview = false;
            }
        }
        
        async function loadPromptTemplates() {
            try {
                const templates = await fetchApi('/prompt_templates.php');
                const container = document.getElementById('promptTemplatesContainer');
                
                if (!templates || templates.length === 0) {
                    container.innerHTML = '<div class="text-center text-slate-500 text-sm py-4 col-span-2">Nema dostupnih template-a</div>';
                    return;
                }
                
                // Filter only active templates
                const activeTemplates = templates.filter(t => t.is_active);
                
                if (activeTemplates.length === 0) {
                    container.innerHTML = '<div class="text-center text-slate-500 text-sm py-4 col-span-2">Nema aktivnih template-a</div>';
                    return;
                }
                
                container.innerHTML = activeTemplates.map(t => `
                    <button 
                        type="button"
                        onclick="loadPromptTemplate(${t.id})"
                        class="w-full text-left px-4 py-3 text-sm border border-slate-200 rounded-lg hover:bg-slate-50 hover:border-brand-300 transition">
                        <div class="font-medium text-slate-800">${escapeHtml(t.name || 'Bez naziva')}</div>
                        <div class="text-xs text-slate-500 mt-1">${escapeHtml((t.description || '').substring(0, 60))}${(t.description || '').length > 60 ? '...' : ''}</div>
                    </button>
                `).join('');
            } catch (e) {
                console.error('Error loading prompt templates:', e);
                document.getElementById('promptTemplatesContainer').innerHTML = '<div class="text-center text-red-500 text-sm py-4 col-span-2">Greška pri učitavanju template-a</div>';
            }
        }

        async function loadPromptTemplate(templateId) {
            try {
                const template = await fetchApi('/prompt_templates.php?id=' + templateId);
                const promptField = document.getElementById('sourceAiPrompt');
                if (template && template.prompt_text) {
                    promptField.value = template.prompt_text;
                    toast('Template učitán', 'success');
                }
            } catch (e) {
                toast('Greška pri učitavanju template-a: ' + e.message, 'error');
            }
        }

        // Load source, workflows and templates on page load
        loadSource();
        loadWorkflows(); // Also load workflows independently to ensure they're loaded
        loadPromptTemplates();
    </script>
</body>
</html>
