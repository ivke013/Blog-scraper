<?php
$sourceId = isset($_GET['id']) ? (int) $_GET['id'] : null;
if (!$sourceId) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="sr" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Source Details - Blog Scraper</title>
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
        .table-container { overflow-y: auto; max-height: calc(100vh - 20rem); }
        .table-container thead th { 
            position: sticky; 
            top: 0; 
            z-index: 10; 
            background: #f8fafc; 
            box-shadow: 0 1px 0 0 #e2e8f0;
            border-bottom: 2px solid #e2e8f0;
        }
        .table-row-hover:hover { background: rgba(20, 184, 166, 0.06); }
    </style>
</head>
<body class="font-sans antialiased bg-slate-50 text-slate-800 min-h-screen">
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

    <!-- Main Content -->
    <main class="ml-56 flex-1 min-h-screen overflow-auto">
        <!-- Header with Source Info -->
        <div class="bg-white border-b border-slate-200 sticky top-0 z-20 shadow-sm">
            <div class="p-6 lg:p-8">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <a href="index.php?tab=sources" class="text-brand-600 hover:text-brand-700 text-sm font-medium mb-2 inline-block">← Nazad na Sources</a>
                        <h1 class="text-2xl font-semibold text-slate-800" id="sourceTitle">Source Details</h1>
                        <p class="text-slate-500 text-sm mt-1" id="sourceSubtitle">Učitavanje...</p>
                    </div>
                    <a href="edit-source.php?id=<?= $sourceId ?>" class="px-4 py-2 rounded-xl bg-brand-500 text-white font-medium shadow-sm hover:bg-brand-600 transition">
                        Edit Source
                    </a>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mt-4">
                    <div class="bg-slate-50 rounded-xl p-4 border border-slate-200">
                        <div class="text-xs text-slate-500 uppercase tracking-wide mb-1">Parser</div>
                        <div class="text-sm font-semibold text-slate-800" id="sourceParser">—</div>
                    </div>
                    <div class="bg-slate-50 rounded-xl p-4 border border-slate-200">
                        <div class="text-xs text-slate-500 uppercase tracking-wide mb-1">Base URL</div>
                        <div class="text-sm font-mono text-slate-800 truncate" id="sourceBaseUrl">—</div>
                    </div>
                    <div class="bg-slate-50 rounded-xl p-4 border border-slate-200">
                        <div class="text-xs text-slate-500 uppercase tracking-wide mb-1">Jobs</div>
                        <div class="text-sm font-semibold text-slate-800" id="sourceJobsCount">—</div>
                    </div>
                    <div class="bg-slate-50 rounded-xl p-4 border border-slate-200">
                        <div class="text-xs text-slate-500 uppercase tracking-wide mb-1">Ukupno članaka</div>
                        <div class="text-sm font-semibold text-slate-800" id="sourceArticlesCount">—</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Content Area -->
        <div class="flex h-[calc(100vh-12rem)]">
            <!-- Left Sidebar - Categories -->
            <aside class="w-64 bg-white border-r border-slate-200 overflow-y-auto">
                <div class="p-4 border-b border-slate-200">
                    <h2 class="text-sm font-semibold text-slate-700 uppercase tracking-wide">Kategorije</h2>
                </div>
                <div class="p-2">
                    <button onclick="loadCategory(null)" class="w-full text-left px-3 py-2 rounded-lg text-sm font-medium transition-colors mb-1 hover:bg-slate-100 text-slate-700" id="categoryAll">
                        <span class="text-slate-400 mr-2">📂</span> Sve kategorije
                    </button>
                    <div id="categoriesList" class="space-y-1">
                        <!-- Categories will be loaded here -->
                    </div>
                </div>
            </aside>

            <!-- Main Content - Articles Table -->
            <div class="flex-1 overflow-hidden flex flex-col">
                <!-- Filters -->
                <div class="p-4 bg-white border-b border-slate-200 flex items-center gap-3 flex-wrap">
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        Status:
                        <select id="filterStatus" class="px-3 py-1.5 rounded-lg border border-slate-200 text-sm">
                            <option value="">— Svi —</option>
                            <option value="ceka_generisanje">Čeka generisanje</option>
                            <option value="spremno_za_slanje">Spremno za slanje</option>
                            <option value="poslato">Poslato</option>
                        </select>
                    </label>
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        Pretraga:
                        <input type="text" id="filterSearch" placeholder="Naslov ili URL..." class="px-3 py-1.5 rounded-lg border border-slate-200 text-sm w-64">
                    </label>
                    <div class="ml-auto text-sm text-slate-500" id="articlesCount">0 članaka</div>
                </div>

                <!-- Articles Table -->
                <div class="flex-1 overflow-auto bg-white">
                    <div class="table-container">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-slate-200 text-slate-600 font-medium text-left">
                                    <th class="px-4 py-3">ID</th>
                                    <th class="px-4 py-3">Title</th>
                                    <th class="px-4 py-3">Kategorija</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-4 py-3">URL</th>
                                    <th class="px-4 py-3">Created</th>
                                    <th class="px-4 py-3 w-40">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="articlesList" class="bg-white">
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-slate-400">
                                        Izaberite kategoriju da vidite članke
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Toast container -->
    <div id="toastContainer" class="fixed top-4 right-4 flex flex-col gap-2 pointer-events-none w-full max-w-sm"></div>

    <script>
        const API = 'api';
        const sourceId = <?= $sourceId ?>;
        let selectedCategory = null;
        let articlesData = [];
        let categoriesData = [];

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
            const data = await r.json();
            if (!r.ok) throw new Error(data.error || r.statusText);
            return data;
        }

        function formatDate(d) {
            if (!d) return '—';
            const x = new Date(d);
            return isNaN(x.getTime()) ? '—' : x.toLocaleString('sr-RS', { dateStyle: 'short', timeStyle: 'short' });
        }

        function statusLabel(status) {
            const l = { 
                poslato: 'Poslato', 
                spremno_za_slanje: 'Spremno za slanje', 
                ceka_generisanje: 'Čeka generisanje',
                seo_ready: 'SEO Ready'
            };
            return l[status] || status;
        }

        function statusBadgeClass(status) {
            const c = { 
                poslato: 'bg-emerald-100 text-emerald-700', 
                spremno_za_slanje: 'bg-amber-100 text-amber-700', 
                ceka_generisanje: 'bg-slate-100 text-slate-600',
                seo_ready: 'bg-blue-100 text-blue-700'
            };
            return c[status] || 'bg-slate-100 text-slate-600';
        }

        async function loadSource() {
            try {
                const source = await fetchApi('/sources.php?id=' + sourceId);
                document.getElementById('sourceTitle').textContent = source.name || 'Source';
                document.getElementById('sourceSubtitle').textContent = 'Pregled source-a i članaka';
                document.getElementById('sourceParser').textContent = source.parser_class || '—';
                document.getElementById('sourceBaseUrl').textContent = source.base_url || '—';
                document.getElementById('sourceJobsCount').textContent = source.jobs_count ?? 0;
                document.getElementById('sourceArticlesCount').textContent = source.articles_count ?? 0;
            } catch (e) {
                toast('Greška pri učitavanju source-a: ' + e.message, 'error');
            }
        }

        async function loadCategories() {
            try {
                const categories = await fetchApi('/jobs.php?categories=1&source_id=' + sourceId);
                categoriesData = categories || [];
                const listEl = document.getElementById('categoriesList');
                listEl.innerHTML = categoriesData.map(cat => `
                    <button onclick="loadCategory('${escapeHtml(cat).replace(/'/g, "\\'")}')" 
                            class="w-full text-left px-3 py-2 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 text-slate-700 category-btn" 
                            data-category="${escapeHtml(cat)}">
                        <span class="text-slate-400 mr-2">📁</span> ${escapeHtml(cat)}
                    </button>
                `).join('');
            } catch (e) {
                console.error('Error loading categories:', e);
            }
        }

        async function loadCategory(categoryName) {
            selectedCategory = categoryName;
            
            // Update active category button
            document.querySelectorAll('.category-btn').forEach(btn => {
                btn.classList.remove('bg-brand-100', 'text-brand-700');
                btn.classList.add('text-slate-700');
            });
            if (categoryName === null) {
                document.getElementById('categoryAll').classList.add('bg-brand-100', 'text-brand-700');
                document.getElementById('categoryAll').classList.remove('text-slate-700');
            } else {
                const btn = document.querySelector(`[data-category="${categoryName.replace(/"/g, '&quot;')}"]`);
                if (btn) {
                    btn.classList.add('bg-brand-100', 'text-brand-700');
                    btn.classList.remove('text-slate-700');
                }
            }

            try {
                const url = '/articles.php?source_id=' + sourceId + (categoryName ? '&category_name=' + encodeURIComponent(categoryName) : '');
                const articles = await fetchApi(url);
                articlesData = articles || [];
                applyFilters();
            } catch (e) {
                toast('Greška pri učitavanju članaka: ' + e.message, 'error');
                articlesData = [];
                renderArticles([]);
            }
        }

        function renderArticles(articles) {
            const tbody = document.getElementById('articlesList');
            if (articles.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">Nema članaka</td></tr>';
                return;
            }
            tbody.innerHTML = articles.map(a => `
                <tr class="border-b border-slate-100 table-row-hover">
                    <td class="px-4 py-3 text-slate-500">${a.id}</td>
                    <td class="px-4 py-3 font-medium max-w-md">
                        <div class="truncate" title="${escapeHtml(a.title || '—')}">${escapeHtml(a.title || '—')}</div>
                    </td>
                    <td class="px-4 py-3 text-slate-600">${escapeHtml(a.job_category_name || '—')}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded-full text-xs font-medium ${statusBadgeClass(a.status)}">
                            ${statusLabel(a.status)}
                        </span>
                    </td>
                    <td class="px-4 py-3 max-w-md">
                        <a href="${escapeHtml(a.url || '#')}" target="_blank" class="text-brand-600 hover:underline font-mono text-xs truncate block" title="${escapeHtml(a.url || '—')}">
                            ${escapeHtml(a.url || '—')}
                        </a>
                    </td>
                    <td class="px-4 py-3 text-slate-500 text-xs">${formatDate(a.created_at)}</td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <div class="flex items-center gap-1">
                            <button onclick="runWorkflow(${a.id})" class="inline-flex items-center px-2.5 py-1.5 rounded-lg text-xs font-medium transition bg-purple-50 text-purple-700 hover:bg-purple-100">
                                ⚙️ Workflow
                            </button>
                            <a href="process.php?article_id=${a.id}" target="_blank" class="inline-flex items-center px-2.5 py-1.5 rounded-lg text-xs font-medium transition bg-brand-50 text-brand-700 hover:bg-brand-100">
                                Process
                            </a>
                            <button onclick="publishArticle(${a.id})" ${!a.processed_content ? 'disabled' : ''} 
                                    class="inline-flex items-center px-2.5 py-1.5 rounded-lg text-xs font-medium transition bg-amber-50 text-amber-700 hover:bg-amber-100 ${!a.processed_content ? 'opacity-50 cursor-not-allowed' : ''}">
                                U WP
                            </button>
                        </div>
                    </td>
                </tr>
            `).join('');
            document.getElementById('articlesCount').textContent = `${articles.length} članaka`;
        }

        function applyFilters() {
            const statusFilter = document.getElementById('filterStatus').value;
            const searchFilter = document.getElementById('filterSearch').value.toLowerCase().trim();
            
            let filtered = articlesData;
            
            if (statusFilter) {
                filtered = filtered.filter(a => a.status === statusFilter);
            }
            
            if (searchFilter) {
                filtered = filtered.filter(a => 
                    (a.title || '').toLowerCase().includes(searchFilter) ||
                    (a.url || '').toLowerCase().includes(searchFilter)
                );
            }
            
            renderArticles(filtered);
        }

        async function runWorkflow(articleId) {
            try {
                // Učitaj source da vidimo koji workflow template koristi
                const source = await fetchApi('/sources.php?id=' + sourceId);
                const workflowTemplateId = source.workflow_template_id;
                
                if (!workflowTemplateId) {
                    toast('Source nema podešen workflow template', 'error');
                    return;
                }
                
                if (!confirm('Izvršiti workflow za ovaj članak?')) return;
                
                toast('Workflow se izvršava...', 'success');
                const result = await fetchApi('/workflows.php', {
                    method: 'POST',
                    body: JSON.stringify({
                        action: 'execute',
                        article_id: articleId,
                        template_id: workflowTemplateId
                    })
                });
                
                toast('Workflow završen!', 'success');
                // Reload articles
                if (selectedCategory !== null) {
                    loadCategory(selectedCategory);
                } else {
                    loadCategory(null);
                }
            } catch (e) {
                toast('Greška: ' + e.message, 'error');
            }
        }

        async function publishArticle(articleId) {
            if (!confirm('Upisati članak u WP kao draft?')) return;
            try {
                const r = await fetchApi('/publish.php', { method: 'POST', body: JSON.stringify({ article_id: articleId }) });
                toast('Članak upisan u WP. Post ID: ' + r.wp_post_id, 'success');
                if (selectedCategory !== null) {
                    loadCategory(selectedCategory);
                } else {
                    loadCategory(null);
                }
            } catch (e) {
                toast('Greška: ' + e.message, 'error');
            }
        }

        // Event listeners
        document.getElementById('filterStatus').addEventListener('change', applyFilters);
        document.getElementById('filterSearch').addEventListener('input', applyFilters);

        // Load data on page load
        loadSource();
        loadCategories();
        loadCategory(null);
    </script>
</body>
</html>
