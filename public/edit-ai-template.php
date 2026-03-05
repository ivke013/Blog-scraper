<?php
$templateId = isset($_GET['id']) ? (int) $_GET['id'] : null;
$isNew = (!$templateId && isset($_GET['new']));
if (!$templateId && !isset($_GET['new'])) {
    header('Location: index.php?tab=ai-templates');
    exit;
}
?>
<!DOCTYPE html>
<html lang="sr" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isNew ? 'New AI Template' : 'Edit AI Template' ?> - Blog Scraper</title>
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
    </style>
</head>
<body class="font-sans antialiased bg-slate-50 text-slate-800 min-h-screen">
    <!-- Fixed Sidebar -->
    <aside class="fixed left-0 top-0 h-screen w-56 shrink-0 bg-slate-900 text-white flex flex-col z-30">
        <div class="p-5 border-b border-slate-700/50">
            <h1 class="text-lg font-semibold tracking-tight text-brand-400">Blog Scraper</h1>
            <p class="text-xs text-slate-400 mt-0.5">AI Templates</p>
        </div>
        <nav class="p-2 flex-1">
            <a href="index.php?tab=sources" class="w-full text-left px-3 py-2.5 rounded-lg text-sm font-medium transition-colors flex items-center gap-3 text-slate-400 hover:text-white hover:bg-slate-800">
                <span class="text-slate-500 text-xs w-5">1.</span><span class="text-lg">📁</span> Sources
            </a>
            <a href="index.php?tab=ai-templates" class="w-full text-left px-3 py-2.5 rounded-lg text-sm font-medium transition-colors flex items-center gap-3 bg-brand-500/20 text-brand-300">
                <span class="text-slate-500 text-xs w-5">🤖</span><span class="text-lg">🤖</span> AI Templates
            </a>
            <a href="index.php?tab=settings" class="w-full text-left px-3 py-2.5 rounded-lg text-sm font-medium transition-colors flex items-center gap-3 mt-0.5 text-slate-400 hover:text-white hover:bg-slate-800">
                <span class="text-slate-500 text-xs w-5">⚙️</span><span class="text-lg">⚙️</span> Settings
            </a>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="ml-56 flex-1 min-h-screen overflow-auto p-6 lg:p-8">
        <div class="max-w-4xl">
            <div class="mb-6">
                <a href="index.php?tab=ai-templates" class="text-brand-600 hover:text-brand-700 text-sm font-medium mb-2 inline-block">← Nazad na AI Templates</a>
                <h1 class="text-2xl font-semibold text-slate-800"><?= $isNew ? 'Novi AI Template' : 'Izmeni AI Template' ?></h1>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Naziv *</label>
                        <input type="text" id="templateName" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50/50 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none transition" placeholder="npr. SEO optimizacija">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Opis</label>
                        <textarea id="templateDescription" rows="2" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50/50 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none transition" placeholder="Kratak opis template-a"></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Kategorija</label>
                        <select id="templateCategory" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50/50 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none transition">
                            <option value="">— Bez kategorije —</option>
                            <option value="rewrite">Prepiši tekst</option>
                            <option value="seo">SEO optimizacija</option>
                            <option value="medical">Medicinski format</option>
                            <option value="detailed">Detaljna verzija</option>
                            <option value="custom">Custom</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Prompt Text *</label>
                        <textarea id="templatePrompt" rows="8" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50/50 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none transition font-mono text-sm" placeholder="Unesite prompt tekst..."></textarea>
                        <p class="text-xs text-slate-500 mt-1">Ovaj tekst će biti korišćen kao prompt za AI generisanje</p>
                    </div>

                    <div class="flex items-center gap-2">
                        <input type="checkbox" id="templateIsActive" checked class="w-4 h-4 text-brand-600 border-slate-300 rounded focus:ring-brand-500">
                        <label for="templateIsActive" class="text-sm font-medium text-slate-700">Aktivan</label>
                    </div>

                    <div class="flex items-center gap-3 pt-4">
                        <button onclick="saveTemplate()" class="px-5 py-2.5 rounded-xl bg-brand-500 text-white font-medium shadow-sm hover:bg-brand-600 transition">
                            Sačuvaj
                        </button>
                        <a href="index.php?tab=ai-templates" class="px-5 py-2.5 rounded-xl bg-slate-200 text-slate-700 font-medium shadow-sm hover:bg-slate-300 transition">
                            Odustani
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Toast container -->
    <div id="toastContainer" class="fixed top-4 right-4 flex flex-col gap-2 pointer-events-none w-full max-w-sm"></div>

    <script>
        const API = 'api';
        let templateId = <?= $templateId ? $templateId : 'null' ?>;

        async function fetchApi(path, opts = {}) {
            const r = await fetch(API + path, {
                ...opts,
                headers: { 'Content-Type': 'application/json', ...opts.headers }
            });
            const data = await r.json();
            if (!r.ok) throw new Error(data.error || r.statusText);
            return data;
        }

        function toast(message, type) {
            type = type || 'success';
            const container = document.getElementById('toastContainer');
            const el = document.createElement('div');
            el.className = 'pointer-events-auto px-4 py-3 rounded-xl shadow-lg border text-sm ' +
                (type === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-red-50 border-red-200 text-red-800');
            el.textContent = message;
            container.appendChild(el);
            setTimeout(() => {
                el.style.opacity = '0';
                el.style.transition = 'opacity 0.2s';
                setTimeout(() => el.remove(), 220);
            }, 4500);
        }

        async function loadTemplate() {
            if (!templateId) return;
            
            try {
                const template = await fetchApi('/prompt_templates.php?id=' + templateId);
                document.getElementById('templateName').value = template.name || '';
                document.getElementById('templateDescription').value = template.description || '';
                document.getElementById('templateCategory').value = template.category || '';
                document.getElementById('templatePrompt').value = template.prompt_text || '';
                document.getElementById('templateIsActive').checked = template.is_active !== 0;
            } catch (e) {
                toast('Greška pri učitavanju template-a: ' + e.message, 'error');
            }
        }

        async function saveTemplate() {
            const name = document.getElementById('templateName').value.trim();
            const prompt = document.getElementById('templatePrompt').value.trim();
            
            if (!name) {
                toast('Unesite naziv template-a', 'error');
                return;
            }
            
            if (!prompt) {
                toast('Unesite prompt tekst', 'error');
                return;
            }
            
            try {
                const data = {
                    name: name,
                    description: document.getElementById('templateDescription').value.trim() || null,
                    category: document.getElementById('templateCategory').value || null,
                    prompt_text: prompt,
                    is_active: document.getElementById('templateIsActive').checked ? 1 : 0
                };
                
                if (templateId) {
                    data.id = templateId;
                    await fetchApi('/prompt_templates.php', {
                        method: 'PUT',
                        body: JSON.stringify(data)
                    });
                    toast('Template ažuriran!', 'success');
                } else {
                    const result = await fetchApi('/prompt_templates.php', {
                        method: 'POST',
                        body: JSON.stringify(data)
                    });
                    templateId = result.id;
                    // Update URL
                    const newUrl = new URL(window.location.href);
                    newUrl.searchParams.set('id', result.id);
                    newUrl.searchParams.delete('new');
                    window.history.replaceState({}, '', newUrl);
                    toast('Template kreiran!', 'success');
                }
                
                // Reload template to ensure UI is in sync
                await loadTemplate();
            } catch (e) {
                toast('Greška: ' + e.message, 'error');
            }
        }

        loadTemplate();
    </script>
</body>
</html>
