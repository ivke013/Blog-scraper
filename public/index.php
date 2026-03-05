<!DOCTYPE html>
<html lang="sr" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog Scraper — Panel</title>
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
        .table-row-hover:hover { background: rgba(20, 184, 166, 0.06); }
        .table-wrap { overflow: auto; max-height: calc(100vh - 16rem); }
        .table-wrap thead th { position: sticky; top: 0; z-index: 10; background: #f8fafc; box-shadow: 0 1px 0 0 #e2e8f0; }
        #toastContainer { z-index: 9999; }
        .toast-enter { animation: toastIn 0.25s ease; }
        .toast-leave { animation: toastOut 0.2s ease forwards; }
        @keyframes toastIn { from { opacity: 0; transform: translateX(100%); } to { opacity: 1; transform: translateX(0); } }
        @keyframes toastOut { from { opacity: 1; transform: translateX(0); } to { opacity: 0; transform: translateX(100%); } }
    </style>
</head>
<body class="font-sans antialiased bg-slate-50 text-slate-800 min-h-screen" x-data="{ activeTab: 'sources' }">
    <!-- Fixed Sidebar -->
    <aside class="fixed left-0 top-0 h-screen w-56 shrink-0 bg-slate-900 text-white flex flex-col z-30">
            <div class="p-5 border-b border-slate-700/50">
                <h1 class="text-lg font-semibold tracking-tight text-brand-400">Blog Scraper</h1>
                <p class="text-xs text-slate-400 mt-0.5">Upravljanje skenom</p>
            </div>
            <nav class="p-2 flex-1">
                <button data-tab="sources" @click="activeTab = 'sources'; loadSources();" :class="activeTab === 'sources' ? 'bg-brand-500/20 text-brand-300' : 'text-slate-400 hover:text-white hover:bg-slate-800'" class="w-full text-left px-3 py-2.5 rounded-lg text-sm font-medium transition-colors flex items-center gap-3">
                    <span class="text-slate-500 text-xs w-5">1.</span><span class="text-lg">📁</span> Sources
                </button>
                <button data-tab="scan" @click="activeTab = 'scan'" :class="activeTab === 'scan' ? 'bg-brand-500/20 text-brand-300' : 'text-slate-400 hover:text-white hover:bg-slate-800'" class="w-full text-left px-3 py-2.5 rounded-lg text-sm font-medium transition-colors flex items-center gap-3 mt-0.5">
                    <span class="text-slate-500 text-xs w-5">2.</span><span class="text-lg">📡</span> Scan
                </button>
                <button data-tab="jobs" @click="activeTab = 'jobs'" :class="activeTab === 'jobs' ? 'bg-brand-500/20 text-brand-300' : 'text-slate-400 hover:text-white hover:bg-slate-800'" class="w-full text-left px-3 py-2.5 rounded-lg text-sm font-medium transition-colors flex items-center gap-3 mt-0.5">
                    <span class="text-slate-500 text-xs w-5">3.</span><span class="text-lg">📋</span> Jobs
                </button>
                <button data-tab="articles" @click="activeTab = 'articles'" :class="activeTab === 'articles' ? 'bg-brand-500/20 text-brand-300' : 'text-slate-400 hover:text-white hover:bg-slate-800'" class="w-full text-left px-3 py-2.5 rounded-lg text-sm font-medium transition-colors flex items-center gap-3 mt-0.5">
                    <span class="text-slate-500 text-xs w-5">4.</span><span class="text-lg">📄</span> Articles
                </button>
            </nav>
    </aside>

    <!-- Main (scrollable) -->
    <main class="ml-56 flex-1 min-h-screen overflow-auto p-6 lg:p-8">
            <!-- Scan -->
            <div x-show="activeTab === 'scan'" x-cloak class="tab-panel" :class="{ 'active': activeTab === 'scan' }" id="panel-scan">
                <div class="max-w-2xl">
                    <h2 class="text-xl font-semibold text-slate-800 mb-1">Skeniraj kategoriju</h2>
                    <p class="text-slate-500 text-sm mb-6">Izaberi source i URL kategorije za skeniranje članaka.</p>
                    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                        <div class="p-6 space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Source</label>
                                <select id="scanSource" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50/50 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none transition">
                                    <option value="">— Izaberi source —</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">URL kategorije</label>
                                <input type="url" id="scanUrl" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50/50 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none transition" placeholder="https://zdravlje-info.rs/zdravlje/">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">Naziv kategorije</label>
                                <input type="text" id="scanCategoryName" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50/50 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none transition" placeholder="npr. Ortopedija">
                                <div id="scanExistingCategoryWrap" class="mt-2 hidden">
                                    <label class="text-xs text-slate-600">Ili izaberi postojeću:</label>
                                    <select id="scanExistingCategory" class="mt-1 block w-full max-w-xs px-3 py-1.5 rounded-lg border border-slate-200 text-sm">
                                        <option value="">— Nova kategorija —</option>
                                    </select>
                                </div>
                                <div id="scanCategorySuggest" class="mt-2 space-y-1">
                                    <p id="scanCategoryPreporuka" class="text-xs text-slate-600 hidden">Preporučena kategorija: <a href="#" id="scanCategoryLink" class="text-brand-600 hover:underline font-medium"></a></p>
                                    <p id="scanCategoryStatus" class="text-xs hidden"></p>
                                </div>
                            </div>
                            <div class="flex items-center gap-3 pt-2">
                                <button id="btnScan" disabled class="px-5 py-2.5 rounded-xl bg-brand-500 text-white font-medium shadow-sm hover:bg-brand-600 disabled:opacity-50 disabled:cursor-not-allowed transition">
                                    Pokreni scan
                                </button>
                                <span id="scanStatus" class="text-sm text-slate-500"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sources -->
            <div x-show="activeTab === 'sources'" x-cloak class="tab-panel" :class="{ 'active': activeTab === 'sources' }" id="panel-sources">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <h2 class="text-xl font-semibold text-slate-800">Sources</h2>
                        <p class="text-slate-500 text-sm mt-0.5">Izvori blogova za skeniranje.</p>
                    </div>
                    <button onclick="openSourceModal()" class="px-4 py-2 rounded-xl bg-brand-500 text-white font-medium shadow-sm hover:bg-brand-600 transition">
                        + Dodaj source
                    </button>
                </div>
                <div class="mb-4 flex flex-wrap items-center gap-3">
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        Filter:
                        <input type="text" id="filterSources" placeholder="Ime ili URL..." class="px-3 py-1.5 rounded-lg border border-slate-200 w-48 text-sm">
                    </label>
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        Status:
                        <select id="filterSourcesStatus" class="px-3 py-1.5 rounded-lg border border-slate-200 text-sm min-w-[140px]">
                            <option value="">— Svi —</option>
                            <option value="nije_skeniran">Nije skeniran</option>
                            <option value="scanned">Skeniran</option>
                            <option value="done">Završen</option>
                            <option value="failed">Neuspešan</option>
                            <option value="processing">U obradi</option>
                            <option value="pending">Na čekanju</option>
                            <option value="scanning">Skenira se</option>
                        </select>
                    </label>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                    <div class="table-wrap overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead><tr class="border-b border-slate-200 text-slate-600 font-medium text-left"><th class="px-4 py-3">ID</th><th class="px-4 py-3">Name</th><th class="px-4 py-3">Base URL</th><th class="px-4 py-3">Parser</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-center">Jobs</th><th class="px-4 py-3 text-center">Članaka</th><th class="px-4 py-3">Poslednji scan</th><th class="px-4 py-3 w-40"></th></tr></thead>
                            <tbody id="sourcesList"></tbody>
                        </table>
                    </div>
                </div>
                <!-- Pregled po source-u -->
                <div id="sourcePregled" class="mt-6 hidden">
                    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                        <div class="p-4 border-b border-slate-100 flex flex-wrap items-center gap-4">
                            <h3 class="font-semibold text-slate-800" id="sourcePregledTitle">Pregled</h3>
                            <label class="flex items-center gap-2">
                                <span class="text-sm text-slate-600">Kategorija:</span>
                                <select id="sourcePregledCategory" class="px-3 py-1.5 rounded-lg border border-slate-200 text-sm">
                                    <option value="">— Sve —</option>
                                </select>
                            </label>
                            <button type="button" onclick="loadSourcePregledArticles()" class="px-3 py-1.5 rounded-lg bg-brand-500 text-white text-sm hover:bg-brand-600">Osveži</button>
                        </div>
                        <div class="table-wrap overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead><tr class="border-b border-slate-200 text-slate-600 font-medium text-left"><th class="px-4 py-3">ID</th><th class="px-4 py-3">Title</th><th class="px-4 py-3">Kategorija</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">URL</th><th class="px-4 py-3"></th></tr></thead>
                                <tbody id="sourcePregledList"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Jobs -->
            <div x-show="activeTab === 'jobs'" x-cloak class="tab-panel" :class="{ 'active': activeTab === 'jobs' }" id="panel-jobs">
                <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                    <div>
                        <h2 class="text-xl font-semibold text-slate-800">Jobs</h2>
                        <p class="text-slate-500 text-sm mt-0.5">Skenirani jobovi i članci.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            Source:
                            <select id="filterJobsSource" class="px-3 py-1.5 rounded-lg border border-slate-200 text-sm min-w-[140px]">
                                <option value="">— Svi —</option>
                            </select>
                        </label>
                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            Kategorija:
                            <select id="filterJobsCategory" class="px-3 py-1.5 rounded-lg border border-slate-200 text-sm min-w-[120px]">
                                <option value="">— Sve —</option>
                            </select>
                        </label>
                        <button type="button" onclick="applyJobsFilter()" class="px-3 py-1.5 rounded-lg bg-slate-200 text-slate-700 text-sm hover:bg-slate-300">Primeni</button>
                        <button onclick="deleteAllJobs()" class="px-4 py-2 rounded-xl bg-red-500/10 text-red-600 font-medium hover:bg-red-500/20 transition border border-red-200">
                            Obriši sve jobove
                        </button>
                    </div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                    <div class="table-wrap overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead><tr class="border-b border-slate-200 text-slate-600 font-medium text-left"><th class="px-4 py-3">ID</th><th class="px-4 py-3">Source</th><th class="px-4 py-3">Kategorija</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">URL</th><th class="px-4 py-3">Articles</th><th class="px-4 py-3">Created</th><th class="px-4 py-3"></th></tr></thead>
                            <tbody id="jobsList"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Articles -->
            <div x-show="activeTab === 'articles'" x-cloak class="tab-panel" :class="{ 'active': activeTab === 'articles' }" id="panel-articles">
                <div class="mb-4 flex flex-wrap items-center gap-3">
                    <span id="articlesJobInfo" class="text-slate-500 text-sm">Izaberi job da vidiš članke.</span>
                    <label class="flex items-center gap-2 text-sm text-slate-600" id="articlesFilterWrap" style="display:none">
                        Status:
                        <select id="filterArticlesStatus" class="px-3 py-1.5 rounded-lg border border-slate-200 text-sm">
                            <option value="">— Svi —</option>
                            <option value="ceka_generisanje">Čeka generisanje</option>
                            <option value="spremno_za_slanje">Spremno za slanje</option>
                            <option value="poslato">Poslato</option>
                        </select>
                    </label>
                    <button id="btnDeleteAllArticles" style="display:none" onclick="deleteAllArticlesInJob()" class="px-4 py-2 rounded-xl bg-red-500/10 text-red-600 font-medium hover:bg-red-500/20 transition border border-red-200 text-sm">
                        Obriši sve članke u ovom jobu
                    </button>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                    <div class="table-wrap overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead><tr class="border-b border-slate-200 text-slate-600 font-medium text-left"><th class="px-4 py-3">ID</th><th class="px-4 py-3">Title</th><th class="px-4 py-3">URL</th><th class="px-4 py-3">Status</th><th class="px-4 py-3"></th></tr></thead>
                            <tbody id="articlesList"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>

    <!-- Toast container -->
    <div id="toastContainer" class="fixed top-4 right-4 flex flex-col gap-2 pointer-events-none w-full max-w-sm"></div>

    <!-- Source Modal -->
    <div id="sourceModal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="closeSourceModal()"></div>
        <div class="fixed inset-0 flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-md max-h-[90vh] overflow-y-auto" onclick="event.stopPropagation()">
                <div class="p-6 border-b border-slate-100">
                    <h3 class="text-lg font-semibold text-slate-800">Source</h3>
                </div>
                <div class="p-6 space-y-4">
                    <input type="hidden" id="sourceId">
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
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Config (JSON)</label>
                        <textarea id="sourceConfig" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 font-mono text-sm focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none" rows="3">{"ai_prompt": ""}</textarea>
                    </div>
                </div>
                <div class="p-6 pt-0 flex justify-end gap-2">
                    <button type="button" onclick="closeSourceModal()" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 transition">
                        Odustani
                    </button>
                    <button type="button" id="btnSaveSource" class="px-4 py-2.5 rounded-xl bg-brand-500 text-white font-medium hover:bg-brand-600 transition">
                        Sačuvaj
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        const API = 'api';
        let selectedJobId = null;

        function openSourceModal() {
            document.getElementById('sourceId').value = '';
            document.getElementById('sourceName').value = '';
            document.getElementById('sourceBaseUrl').value = 'https://www.lekarinfo.com';
            document.getElementById('sourceParser').value = 'LekarInfoParser';
            document.getElementById('sourceConfig').value = '{}';
            document.getElementById('sourceModal').classList.remove('hidden');
        }
        function closeSourceModal() {
            document.getElementById('sourceModal').classList.add('hidden');
        }

        function switchTab(tabName) {
            const btn = document.querySelector('[data-tab="' + tabName + '"]');
            if (btn) btn.click();
        }

        function escapeHtml(s) {
            if (s == null) return '—';
            const t = String(s);
            return t.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        function toast(message, type) {
            type = type || 'success';
            const container = document.getElementById('toastContainer');
            const el = document.createElement('div');
            el.className = 'toast-enter pointer-events-auto px-4 py-3 rounded-xl shadow-lg border text-sm ' +
                (type === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-red-50 border-red-200 text-red-800');
            el.textContent = message;
            container.appendChild(el);
            const t = setTimeout(() => {
                el.classList.remove('toast-enter');
                el.classList.add('toast-leave');
                setTimeout(() => el.remove(), 220);
            }, 4500);
            el.addEventListener('click', () => { clearTimeout(t); el.classList.remove('toast-enter'); el.classList.add('toast-leave'); setTimeout(() => el.remove(), 220); });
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

        const rowClass = 'border-b border-slate-100 table-row-hover';
        const btn = 'inline-flex items-center px-2.5 py-1.5 rounded-lg text-xs font-medium transition';

        let sourcesListData = [];
        function formatDate(d) {
            if (!d) return '—';
            const x = new Date(d);
            return isNaN(x.getTime()) ? '—' : x.toLocaleString('sr-RS', { dateStyle: 'short', timeStyle: 'short' });
        }

        function jobStatusLabel(st) {
            const l = { pending: 'Na čekanju', scanning: 'Skenira se', scanned: 'Skeniran', processing: 'U obradi', done: 'Završen', failed: 'Neuspešan' };
            return l[st] || st || '—';
        }
        function jobStatusBadgeClass(st) {
            const c = { pending: 'bg-slate-100 text-slate-600', scanning: 'bg-brand-100 text-brand-700', scanned: 'bg-sky-100 text-sky-700', processing: 'bg-amber-100 text-amber-700', done: 'bg-emerald-100 text-emerald-700', failed: 'bg-red-100 text-red-700' };
            return c[st] || 'bg-slate-100 text-slate-600';
        }

        function renderSourcesRows(list) {
            const tbody = document.getElementById('sourcesList');
            tbody.innerHTML = list.map(s => {
                const jStatus = s.last_job_status;
                const noJobs = !s.jobs_count || parseInt(s.jobs_count, 10) === 0;
                const statusText = noJobs ? 'Nije skeniran' : jobStatusLabel(jStatus);
                const statusClass = noJobs ? 'bg-slate-100 text-slate-500' : jobStatusBadgeClass(jStatus);
                return `
                <tr class="${rowClass}">
                    <td class="px-4 py-3 text-slate-500">${s.id}</td>
                    <td class="px-4 py-3 font-medium">${escapeHtml(s.name)}</td>
                    <td class="px-4 py-3 text-slate-600"><span class="text-slate-400 font-mono text-xs">${escapeHtml(s.base_url)}</span></td>
                    <td class="px-4 py-3 text-slate-600">${s.parser_class}</td>
                    <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full text-xs font-medium ${statusClass}">${statusText}</span></td>
                    <td class="px-4 py-3 text-center text-slate-600">${s.jobs_count ?? 0}</td>
                    <td class="px-4 py-3 text-center text-slate-600">${s.articles_count ?? 0}</td>
                    <td class="px-4 py-3 text-slate-500 text-xs">${formatDate(s.last_scan_at)}</td>
                    <td class="px-4 py-3">
                        <button class="${btn} bg-brand-50 text-brand-700 hover:bg-brand-100" onclick="openSourcePregled(${s.id}, '${(s.name || '').replace(/'/g, "\\'")}')">Pregled</button>
                        <button class="${btn} bg-slate-100 text-slate-600 hover:bg-slate-200 ml-1" onclick="editSource(${s.id})">Edit</button>
                        <button class="${btn} bg-red-50 text-red-600 hover:bg-red-100 ml-1" onclick="deleteSource(${s.id})">Delete</button>
                    </td>
                </tr>
            `;
            }).join('');
        }

        async function loadSources() {
            const status = document.getElementById('filterSourcesStatus')?.value || '';
            const url = status ? '/sources.php?status=' + encodeURIComponent(status) : '/sources.php';
            const list = await fetchApi(url);
            sourcesListData = list;
            const sel = document.getElementById('scanSource');
            sel.innerHTML = '<option value="">— Izaberi source —</option>' + list.map(s =>
                `<option value="${s.id}">${s.name} (${s.parser_class})</option>`
            ).join('');
            applySourcesFilter();
        }

        function applySourcesFilter() {
            const q = (document.getElementById('filterSources')?.value || '').toLowerCase().trim();
            const list = !q ? sourcesListData : sourcesListData.filter(s =>
                (s.name || '').toLowerCase().includes(q) || (s.base_url || '').toLowerCase().includes(q)
            );
            renderSourcesRows(list);
        }

        document.getElementById('filterSources')?.addEventListener('input', applySourcesFilter);
        document.getElementById('filterSourcesStatus')?.addEventListener('change', loadSources);

        let selectedSourceForPregled = null;

        function statusLabel(status) {
            const l = { poslato: 'Poslato', spremno_za_slanje: 'Spremno za slanje', ceka_generisanje: 'Čeka generisanje' };
            return l[status] || status;
        }

        function statusBadgeClass(status) {
            const c = { poslato: 'bg-emerald-100 text-emerald-700', spremno_za_slanje: 'bg-amber-100 text-amber-700', ceka_generisanje: 'bg-slate-100 text-slate-600' };
            return c[status] || 'bg-slate-100 text-slate-600';
        }

        async function openSourcePregled(sourceId, sourceName) {
            selectedSourceForPregled = { id: sourceId, name: sourceName };
            document.getElementById('sourcePregled').classList.remove('hidden');
            document.getElementById('sourcePregledTitle').textContent = 'Pregled: ' + sourceName;
            const names = await fetchApi('/jobs.php?categories=1&source_id=' + sourceId);
            const sel = document.getElementById('sourcePregledCategory');
            sel.innerHTML = '<option value="">— Sve —</option>' + (names || []).map(n => `<option value="${n}">${n}</option>`).join('');
            await loadSourcePregledArticles();
        }

        async function loadSourcePregledArticles() {
            if (!selectedSourceForPregled) return;
            const cat = document.getElementById('sourcePregledCategory').value;
            const url = '/articles.php?source_id=' + selectedSourceForPregled.id + (cat ? '&category_name=' + encodeURIComponent(cat) : '');
            const list = await fetchApi(url);
            const tbody = document.getElementById('sourcePregledList');
            tbody.innerHTML = list.map(a => `
                <tr class="${rowClass}">
                    <td class="px-4 py-3 text-slate-500">${a.id}</td>
                    <td class="px-4 py-3 font-medium max-w-md break-words">${escapeHtml(a.title || '—')}</td>
                    <td class="px-4 py-3 text-slate-600">${escapeHtml(a.job_category_name || '—')}</td>
                    <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full text-xs font-medium ${statusBadgeClass(a.status)}">${statusLabel(a.status)}</span></td>
                    <td class="px-4 py-3 max-w-md break-all"><a href="${(a.url || '').replace(/"/g, '&quot;')}" target="_blank" class="text-brand-600 hover:underline font-mono text-xs">${escapeHtml(a.url || '—')}</a></td>
                    <td class="px-4 py-3">
                        <a class="${btn} bg-brand-50 text-brand-700 hover:bg-brand-100" href="process.php?article_id=${a.id}" target="_blank">Process</a>
                        <button class="${btn} bg-amber-50 text-amber-700 hover:bg-amber-100 ml-1" onclick="publishArticle(${a.id})" ${!a.processed_content ? 'disabled title="Prvo procesiraj"' : ''}>U WP</button>
                    </td>
                </tr>
            `).join('');
        }

        document.getElementById('sourcePregledCategory').addEventListener('change', loadSourcePregledArticles);

        async function loadJobs() {
            const sourceId = document.getElementById('filterJobsSource')?.value || '';
            const categoryName = document.getElementById('filterJobsCategory')?.value || '';
            const q = new URLSearchParams();
            if (sourceId) q.set('source_id', sourceId);
            if (categoryName) q.set('category_name', categoryName);
            const list = await fetchApi('/jobs.php' + (q.toString() ? '?' + q.toString() : ''));
            const tbody = document.getElementById('jobsList');
            tbody.innerHTML = list.map(j => `
                <tr class="${rowClass}">
                    <td class="px-4 py-3 text-slate-500">${j.id}</td>
                    <td class="px-4 py-3">${j.source_name || '—'}</td>
                    <td class="px-4 py-3">${j.category_name || '—'}</td>
                    <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600">${j.status}</span></td>
                    <td class="px-4 py-3 text-slate-500 font-mono text-xs max-w-[120px] truncate" title="${(j.category_url || '').replace(/"/g, '&quot;')}">${(j.category_url || '').substring(0, 40)}…</td>
                    <td class="px-4 py-3">${j.articles_count ?? '—'}</td>
                    <td class="px-4 py-3 text-slate-500 text-xs">${j.created_at || ''}</td>
                    <td class="px-4 py-3">
                        <button class="${btn} bg-brand-50 text-brand-700 hover:bg-brand-100" onclick="viewJobArticles(${j.id})">Članci</button>
                        <a class="${btn} bg-emerald-50 text-emerald-700 hover:bg-emerald-100 ml-1" href="process.php?job_id=${j.id}" target="_blank">Process</a>
                        <button class="${btn} bg-amber-50 text-amber-700 hover:bg-amber-100 ml-1" onclick="publishJob(${j.id})">U WP</button>
                        <button class="${btn} bg-red-50 text-red-600 hover:bg-red-100 ml-1" onclick="deleteJob(${j.id})">Obriši</button>
                    </td>
                </tr>
            `).join('');
            const sourceSel = document.getElementById('filterJobsSource');
            const catSel = document.getElementById('filterJobsCategory');
            if (sourceSel && list.length) {
                const seen = {};
                const opts = list.filter(j => { const k = j.source_id; if (seen[k]) return false; seen[k] = 1; return true; }).map(j => ({ id: j.source_id, name: j.source_name || '—' }));
                const prevSrc = sourceSel.value, prevCat = catSel.value;
                sourceSel.innerHTML = '<option value="">— Svi —</option>' + opts.map(o => `<option value="${o.id}">${escapeHtml(o.name)}</option>`).join('');
                if (prevSrc) sourceSel.value = prevSrc;
                const cats = [...new Set(list.map(j => j.category_name).filter(Boolean))].sort();
                catSel.innerHTML = '<option value="">— Sve —</option>' + cats.map(c => `<option value="${escapeHtml(c)}">${escapeHtml(c)}</option>`).join('');
                if (prevCat) catSel.value = prevCat;
            }
        }

        function applyJobsFilter() { loadJobs(); }

        let articlesListData = [];
        function renderArticlesRows(list) {
            const tbody = document.getElementById('articlesList');
            tbody.innerHTML = list.map(a => `
                <tr class="${rowClass}">
                    <td class="px-4 py-3 text-slate-500">${a.id}</td>
                    <td class="px-4 py-3 font-medium max-w-md break-words">${escapeHtml((a.title || '—'))}</td>
                    <td class="px-4 py-3 max-w-md break-all"><a href="${(a.url || '').replace(/"/g, '&quot;')}" target="_blank" class="text-brand-600 hover:underline font-mono text-xs">${escapeHtml(a.url || '—')}</a></td>
                    <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full text-xs font-medium ${statusBadgeClass(a.status)}">${statusLabel(a.status)}</span></td>
                    <td class="px-4 py-3">
                        <a class="${btn} bg-brand-50 text-brand-700 hover:bg-brand-100" href="process.php?article_id=${a.id}" target="_blank">Process</a>
                        <button class="${btn} bg-amber-50 text-amber-700 hover:bg-amber-100 ml-1" onclick="publishArticle(${a.id})" ${!a.processed_content ? 'disabled title="Prvo procesiraj"' : ''}>U WP</button>
                        <button class="${btn} bg-red-50 text-red-600 hover:bg-red-100 ml-1" onclick="deleteArticle(${a.id})">Obriši</button>
                    </td>
                </tr>
            `).join('');
        }

        async function loadArticles(jobId) {
            selectedJobId = jobId;
            document.getElementById('articlesFilterWrap').style.display = 'none';
            if (!jobId) {
                document.getElementById('articlesJobInfo').textContent = 'Izaberi job da vidiš članke.';
                document.getElementById('btnDeleteAllArticles').style.display = 'none';
                document.getElementById('articlesList').innerHTML = '';
                articlesListData = [];
                return;
            }
            const job = await fetchApi('/jobs.php?id=' + jobId);
            document.getElementById('articlesJobInfo').textContent = 'Job #' + jobId + ' — ' + job.source_name + ' (' + job.articles_count + ' članaka)';
            document.getElementById('btnDeleteAllArticles').style.display = 'inline-block';
            document.getElementById('btnDeleteAllArticles').dataset.jobId = jobId;
            const list = await fetchApi('/articles.php?job_id=' + jobId);
            articlesListData = list;
            document.getElementById('articlesFilterWrap').style.display = 'flex';
            document.getElementById('filterArticlesStatus').value = '';
            applyArticlesFilter();
        }

        function applyArticlesFilter() {
            const statusVal = document.getElementById('filterArticlesStatus')?.value || '';
            const list = !statusVal ? articlesListData : articlesListData.filter(a => a.status === statusVal);
            renderArticlesRows(list);
        }

        document.getElementById('filterArticlesStatus')?.addEventListener('change', applyArticlesFilter);

        document.getElementById('btnScan').addEventListener('click', async () => {
            const sourceId = document.getElementById('scanSource').value;
            const url = document.getElementById('scanUrl').value.trim();
            if (!sourceId || !url) return;
            const btnEl = document.getElementById('btnScan');
            const status = document.getElementById('scanStatus');
            btnEl.disabled = true;
            status.textContent = 'Skeniranje…';
            try {
                const categoryName = document.getElementById('scanCategoryName').value.trim() || null;
                const r = await fetchApi('/scan.php', {
                    method: 'POST',
                    body: JSON.stringify({ source_id: sourceId, category_url: url, category_name: categoryName })
                });
                status.textContent = '';
                toast('Scan uspešan: ' + r.new_articles + ' novih članaka, job #' + r.job_id, 'success');
                loadJobs();
                loadSources();
                switchTab('jobs');
            } catch (e) {
                status.textContent = '';
                toast('Greška: ' + e.message, 'error');
            }
            btnEl.disabled = false;
        });

        let suggestCategoryTimeout = null;
        let checkCategoryTimeout = null;

        async function fetchSuggestCategory() {
            const sourceId = document.getElementById('scanSource').value;
            const url = document.getElementById('scanUrl').value.trim();
            const preporukaEl = document.getElementById('scanCategoryPreporuka');
            const linkEl = document.getElementById('scanCategoryLink');
            preporukaEl.classList.add('hidden');
            linkEl.textContent = '';
            if (!sourceId || !url) return;
            try {
                const r = await fetch(API + '/scan.php?action=suggest_category&source_id=' + encodeURIComponent(sourceId) + '&category_url=' + encodeURIComponent(url));
                const data = await r.json();
                if (data.suggested_name) {
                    linkEl.textContent = data.suggested_name;
                    linkEl.href = '#';
                    linkEl.onclick = function(e) {
                        e.preventDefault();
                        document.getElementById('scanCategoryName').value = data.suggested_name;
                        linkEl.dispatchEvent(new Event('category-filled'));
                    };
                    preporukaEl.classList.remove('hidden');
                }
            } catch (e) {}
        }

        async function checkCategoryExists() {
            const sourceId = document.getElementById('scanSource').value;
            const categoryName = document.getElementById('scanCategoryName').value.trim();
            const statusEl = document.getElementById('scanCategoryStatus');
            statusEl.classList.add('hidden');
            statusEl.textContent = '';
            if (!sourceId || !categoryName) return;
            statusEl.textContent = 'Proveravam…';
            statusEl.className = 'text-xs text-slate-500';
            statusEl.classList.remove('hidden');
            try {
                const r = await fetch(API + '/scan.php?action=check_category&source_id=' + encodeURIComponent(sourceId) + '&category_name=' + encodeURIComponent(categoryName));
                const data = await r.json();
                if (data.already_exists) {
                    statusEl.textContent = 'Kategorija već postoji za ovaj source.';
                    statusEl.className = 'text-xs text-amber-600';
                } else {
                    statusEl.textContent = 'Slobodna — možete koristiti ovu kategoriju.';
                    statusEl.className = 'text-xs text-emerald-600';
                }
            } catch (e) {
                statusEl.textContent = 'Greška pri proveri.';
                statusEl.className = 'text-xs text-red-500';
            }
        }

        document.getElementById('scanCategoryLink').addEventListener('click', function(e) { e.preventDefault(); });
        document.getElementById('scanCategoryLink').addEventListener('category-filled', checkCategoryExists);

        async function loadExistingCategoriesForSource() {
            const sourceId = document.getElementById('scanSource').value;
            const wrap = document.getElementById('scanExistingCategoryWrap');
            const sel = document.getElementById('scanExistingCategory');
            wrap.classList.add('hidden');
            sel.innerHTML = '<option value="">— Nova kategorija —</option>';
            if (!sourceId) return;
            try {
                const names = await fetchApi('/jobs.php?categories=1&source_id=' + sourceId);
                if (names && names.length > 0) {
                    sel.innerHTML = '<option value="">— Nova kategorija —</option>' + names.map(n => '<option value="' + escapeHtml(n) + '">' + escapeHtml(n) + '</option>').join('');
                    wrap.classList.remove('hidden');
                }
            } catch (e) {}
        }

        document.getElementById('scanExistingCategory').addEventListener('change', function() {
            const v = this.value;
            if (v) {
                document.getElementById('scanCategoryName').value = v;
                checkCategoryExists();
            }
        });

        document.getElementById('scanSource').addEventListener('change', () => {
            document.getElementById('btnScan').disabled = !document.getElementById('scanSource').value || !document.getElementById('scanUrl').value.trim();
            loadExistingCategoriesForSource();
            fetchSuggestCategory();
            if (document.getElementById('scanCategoryName').value.trim()) checkCategoryExists();
        });
        document.getElementById('scanUrl').addEventListener('input', () => {
            document.getElementById('btnScan').disabled = !document.getElementById('scanSource').value || !document.getElementById('scanUrl').value.trim();
            clearTimeout(suggestCategoryTimeout);
            suggestCategoryTimeout = setTimeout(fetchSuggestCategory, 400);
        });
        document.getElementById('scanUrl').addEventListener('blur', fetchSuggestCategory);

        document.getElementById('scanCategoryName').addEventListener('input', () => {
            clearTimeout(checkCategoryTimeout);
            checkCategoryTimeout = setTimeout(checkCategoryExists, 400);
        });
        document.getElementById('scanCategoryName').addEventListener('blur', checkCategoryExists);

        document.getElementById('btnSaveSource').addEventListener('click', async () => {
            const id = document.getElementById('sourceId').value;
            const data = {
                name: document.getElementById('sourceName').value,
                base_url: document.getElementById('sourceBaseUrl').value,
                parser_class: document.getElementById('sourceParser').value,
                config: document.getElementById('sourceConfig').value
            };
            try {
                if (id) {
                    await fetchApi('/sources.php', { method: 'PUT', body: JSON.stringify({ ...data, id }) });
                } else {
                    await fetchApi('/sources.php', { method: 'POST', body: JSON.stringify(data) });
                }
                closeSourceModal();
                loadSources();
                toast('Source sačuvan.', 'success');
            } catch (e) {
                toast(e.message, 'error');
            }
        });

        window.editSource = async (id) => {
            const s = await fetchApi('/sources.php?id=' + id);
            document.getElementById('sourceId').value = s.id;
            document.getElementById('sourceName').value = s.name;
            document.getElementById('sourceBaseUrl').value = s.base_url;
            document.getElementById('sourceParser').value = s.parser_class;
            document.getElementById('sourceConfig').value = s.config ? (typeof s.config === 'string' ? s.config : JSON.stringify(s.config, null, 2)) : '{}';
            document.getElementById('sourceModal').classList.remove('hidden');
        };

        window.deleteSource = async (id) => {
            if (!confirm('Obrisati ovaj source?')) return;
            try {
                await fetchApi('/sources.php?id=' + id, { method: 'DELETE' });
                loadSources();
                toast('Source obrisan.', 'success');
            } catch (e) {
                toast(e.message, 'error');
            }
        };

        window.viewJobArticles = (jobId) => {
            switchTab('articles');
            loadArticles(jobId);
        };

        window.publishArticle = async (id) => {
            if (!confirm('Upisati članak u WP kao draft?')) return;
            try {
                const r = await fetchApi('/publish.php', { method: 'POST', body: JSON.stringify({ article_id: id }) });
                toast('Članak upisan u WP. Post ID: ' + r.wp_post_id, 'success');
                loadArticles(selectedJobId);
            } catch (e) { toast(e.message, 'error'); }
        };

        window.publishJob = async (jobId) => {
            if (!confirm('Upisati sve procesirane članke iz ovog job-a u WP?')) return;
            try {
                const r = await fetchApi('/publish.php', { method: 'POST', body: JSON.stringify({ job_id: jobId }) });
                const n = (r.results && r.results.length) ? r.results.length : 0;
                toast('Job upisan u WP. Obradeno članaka: ' + n, 'success');
                loadJobs();
            } catch (e) { toast(e.message, 'error'); }
        };

        window.deleteJob = async (jobId) => {
            if (!confirm('Obrisati job i sve njegove članke?')) return;
            try {
                await fetchApi('/jobs.php?id=' + jobId, { method: 'DELETE' });
                loadJobs();
                loadSources();
                if (selectedJobId === jobId) loadArticles(null);
                toast('Job obrisan.', 'success');
            } catch (e) { toast(e.message, 'error'); }
        };

        window.deleteArticle = async (articleId) => {
            if (!confirm('Obrisati ovaj članak?')) return;
            try {
                await fetchApi('/articles.php?id=' + articleId, { method: 'DELETE' });
                loadArticles(selectedJobId);
                loadSources();
                toast('Članak obrisan.', 'success');
            } catch (e) { toast(e.message, 'error'); }
        };

        window.deleteAllJobs = async () => {
            if (!confirm('Obrisati SVE jobove i sve njihove članke?')) return;
            try {
                await fetchApi('/jobs.php', { method: 'DELETE' });
                loadJobs();
                loadArticles(null);
                loadSources();
                toast('Svi jobovi obrisani.', 'success');
            } catch (e) { toast(e.message, 'error'); }
        };

        window.deleteAllArticlesInJob = async () => {
            const jobId = document.getElementById('btnDeleteAllArticles').dataset.jobId;
            if (!jobId || !confirm('Obrisati sve članke u ovom jobu?')) return;
            try {
                await fetchApi('/articles.php?job_id=' + jobId, { method: 'DELETE' });
                loadArticles(parseInt(jobId, 10));
                loadSources();
                toast('Svi članci u jobu obrisani.', 'success');
            } catch (e) { toast(e.message, 'error'); }
        };

        document.getElementById('sourceBaseUrl').addEventListener('input', function() {
            const u = (this.value || '').toLowerCase();
            const sel = document.getElementById('sourceParser');
            if (u.includes('lekarinfo.com')) sel.value = 'LekarInfoParser';
            else if (u.includes('zdravlje-info.rs')) sel.value = 'ZdravljeInfoParser';
        });

        loadSources();
        loadJobs();
    </script>
</body>
</html>
