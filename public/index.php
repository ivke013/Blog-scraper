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
<body class="font-sans antialiased bg-slate-50 text-slate-800 min-h-screen" x-data="{ activeTab: getInitialTab() }" x-init="initTabs(); $watch('activeTab', value => { const url = new URL(window.location); url.searchParams.set('tab', value); window.history.pushState({ tab: value }, '', url); })" @tab-change.window="activeTab = $event.detail.tab">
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
                <button data-tab="jobs" @click="activeTab = 'jobs'; loadJobs();" :class="activeTab === 'jobs' ? 'bg-brand-500/20 text-brand-300' : 'text-slate-400 hover:text-white hover:bg-slate-800'" class="w-full text-left px-3 py-2.5 rounded-lg text-sm font-medium transition-colors flex items-center gap-3 mt-0.5">
                    <span class="text-slate-500 text-xs w-5">3.</span><span class="text-lg">📋</span> Jobs
                </button>
                <button data-tab="articles" @click="activeTab = 'articles'; setTimeout(() => { if (selectedJobId) loadArticles(selectedJobId); else loadArticles(null); }, 50);" :class="activeTab === 'articles' ? 'bg-brand-500/20 text-brand-300' : 'text-slate-400 hover:text-white hover:bg-slate-800'" class="w-full text-left px-3 py-2.5 rounded-lg text-sm font-medium transition-colors flex items-center gap-3 mt-0.5">
                    <span class="text-slate-500 text-xs w-5">4.</span><span class="text-lg">📄</span> Articles
                </button>
                <button data-tab="settings" @click="activeTab = 'settings'; loadSettings();" :class="activeTab === 'settings' ? 'bg-brand-500/20 text-brand-300' : 'text-slate-400 hover:text-white hover:bg-slate-800'" class="w-full text-left px-3 py-2.5 rounded-lg text-sm font-medium transition-colors flex items-center gap-3 mt-0.5">
                    <span class="text-slate-500 text-xs w-5">⚙️</span><span class="text-lg">⚙️</span> Settings
                </button>
                <button data-tab="ai-templates" @click="activeTab = 'ai-templates'; loadAiTemplates();" :class="activeTab === 'ai-templates' ? 'bg-brand-500/20 text-brand-300' : 'text-slate-400 hover:text-white hover:bg-slate-800'" class="w-full text-left px-3 py-2.5 rounded-lg text-sm font-medium transition-colors flex items-center gap-3 mt-0.5">
                    <span class="text-slate-500 text-xs w-5">🤖</span><span class="text-lg">🤖</span> AI Templates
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
                    <a href="edit-source.php?new=1" class="px-4 py-2 rounded-xl bg-brand-500 text-white font-medium shadow-sm hover:bg-brand-600 transition inline-block">
                        + Dodaj source
                    </a>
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

            <!-- Settings -->
            <div x-show="activeTab === 'settings'" x-cloak class="tab-panel" :class="{ 'active': activeTab === 'settings' }" id="panel-settings">
                <div class="max-w-2xl">
                    <h2 class="text-xl font-semibold text-slate-800 mb-6">Settings</h2>
                    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                        <div class="p-6 space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">AI API Key</label>
                                <input type="password" id="settingsApiKey" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50/50 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none transition" placeholder="sk-...">
                                <p class="text-xs text-slate-500 mt-1">OpenAI API ključ za AI procesiranje</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5">AI Model</label>
                                <select id="settingsModel" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50/50 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none transition">
                                    <option value="gpt-4o-mini">gpt-4o-mini</option>
                                    <option value="gpt-4o">gpt-4o</option>
                                    <option value="gpt-4-turbo">gpt-4-turbo</option>
                                    <option value="gpt-4">gpt-4</option>
                                    <option value="gpt-3.5-turbo">gpt-3.5-turbo</option>
                                    <option value="gpt-4.1-mini">gpt-4.1-mini</option>
                                    <option value="gpt-4.1">gpt-4.1</option>
                                </select>
                                <p class="text-xs text-slate-500 mt-1">Model koji će se koristiti za AI generisanje</p>
                            </div>
                            
                            <div class="border-t border-slate-200 pt-4 mt-4">
                                <h3 class="text-lg font-semibold text-slate-700 mb-4">Lokalna baza podataka</h3>
                                <div class="space-y-4">
                                    <div>
                                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Host</label>
                                        <input type="text" id="settingsLocalDbHost" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50/50 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none transition" placeholder="localhost">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Database Name</label>
                                        <input type="text" id="settingsLocalDbName" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50/50 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none transition" placeholder="blog_scraper">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Username</label>
                                        <input type="text" id="settingsLocalDbUsername" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50/50 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none transition">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Password</label>
                                        <input type="password" id="settingsLocalDbPassword" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50/50 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none transition">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Charset</label>
                                        <input type="text" id="settingsLocalDbCharset" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50/50 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none transition" placeholder="utf8mb4">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="flex items-center gap-3 pt-2">
                                <button onclick="testLocalConnection()" class="px-5 py-2.5 rounded-xl bg-slate-200 text-slate-700 font-medium shadow-sm hover:bg-slate-300 transition">
                                    Test Connection
                                </button>
                                <button onclick="saveSettings()" class="px-5 py-2.5 rounded-xl bg-brand-500 text-white font-medium shadow-sm hover:bg-brand-600 transition">
                                    Sačuvaj Settings
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- AI Templates -->
            <div x-show="activeTab === 'ai-templates'" x-cloak class="tab-panel" :class="{ 'active': activeTab === 'ai-templates' }" id="panel-ai-templates">
                <div class="max-w-6xl">
                    <div class="flex items-center justify-between mb-6">
                        <div>
                            <h2 class="text-xl font-semibold text-slate-800 mb-1">AI Prompt Templates</h2>
                            <p class="text-slate-500 text-sm">Upravljanje prompt template-ima za AI generisanje</p>
                        </div>
                        <a href="edit-ai-template.php?new=1" class="px-4 py-2 rounded-xl bg-brand-500 text-white font-medium shadow-sm hover:bg-brand-600 transition">
                            + Novi Template
                        </a>
                    </div>

                    <!-- Filters -->
                    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 mb-4">
                        <div class="flex gap-4 items-end">
                            <div class="flex-1">
                                <label class="block text-xs font-medium text-slate-600 mb-1">Pretraga</label>
                                <input type="text" id="aiTemplatesSearch" placeholder="Pretraži po imenu, opisu ili promptu..." class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none">
                            </div>
                            <div class="w-48">
                                <label class="block text-xs font-medium text-slate-600 mb-1">Kategorija</label>
                                <select id="aiTemplatesCategory" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none">
                                    <option value="">Sve kategorije</option>
                                    <option value="rewrite">Prepiši tekst</option>
                                    <option value="seo">SEO optimizacija</option>
                                    <option value="medical">Medicinski format</option>
                                    <option value="detailed">Detaljna verzija</option>
                                    <option value="custom">Custom</option>
                                </select>
                            </div>
                            <button onclick="loadAiTemplates()" class="px-4 py-2 rounded-lg bg-slate-200 text-slate-700 font-medium hover:bg-slate-300 transition text-sm">
                                Filtriraj
                            </button>
                        </div>
                    </div>

                    <!-- Table -->
                    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                        <div class="table-wrap">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="border-b border-slate-200 text-slate-600 font-medium text-left">
                                        <th class="px-4 py-3">ID</th>
                                        <th class="px-4 py-3">Naziv</th>
                                        <th class="px-4 py-3">Opis</th>
                                        <th class="px-4 py-3">Kategorija</th>
                                        <th class="px-4 py-3">Status</th>
                                        <th class="px-4 py-3">Akcije</th>
                                    </tr>
                                </thead>
                                <tbody id="aiTemplatesList">
                                    <tr>
                                        <td colspan="6" class="px-4 py-8 text-center text-slate-500">Učitavanje...</td>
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
        let selectedJobId = null;

        function getInitialTab() {
            const urlParams = new URLSearchParams(window.location.search);
            const tab = urlParams.get('tab') || 'sources';
            const validTabs = ['sources', 'scan', 'jobs', 'articles', 'settings', 'ai-templates'];
            return validTabs.includes(tab) ? tab : 'sources';
        }

        // Initialize tabs on page load
        function initTabs() {
            const urlParams = new URLSearchParams(window.location.search);
            const tab = urlParams.get('tab') || 'sources';
            const validTabs = ['sources', 'scan', 'jobs', 'articles', 'settings', 'ai-templates'];
            const initialTab = validTabs.includes(tab) ? tab : 'sources';
            
            // Set initial URL if not present
            if (!urlParams.has('tab')) {
                const url = new URL(window.location);
                url.searchParams.set('tab', initialTab);
                window.history.replaceState({ tab: initialTab }, '', url);
            }
            
            // Load data for initial tab
            if (initialTab === 'sources') {
                setTimeout(() => loadSources(), 100);
            } else if (initialTab === 'settings') {
                setTimeout(() => loadSettings(), 100);
            } else if (initialTab === 'jobs') {
                setTimeout(() => loadJobs(), 100);
            } else if (initialTab === 'articles') {
                setTimeout(() => loadArticles(null), 100);
            } else if (initialTab === 'ai-templates') {
                setTimeout(() => loadAiTemplates(), 100);
            }
        }

        // Handle browser back/forward buttons
        window.addEventListener('popstate', function(event) {
            const urlParams = new URLSearchParams(window.location.search);
            const tab = urlParams.get('tab') || 'sources';
            const validTabs = ['sources', 'scan', 'jobs', 'articles', 'settings'];
            if (validTabs.includes(tab)) {
                // Dispatch custom event to update Alpine.js
                window.dispatchEvent(new CustomEvent('tab-change', { detail: { tab: tab } }));
                // Trigger load functions if needed
                setTimeout(() => {
                    if (tab === 'sources') {
                        loadSources();
                    } else if (tab === 'settings') {
                        loadSettings();
                    } else if (tab === 'jobs') {
                        loadJobs();
                    } else if (tab === 'articles') {
                        if (selectedJobId) {
                            loadArticles(selectedJobId);
                        } else {
                            loadArticles(null);
                        }
                    }
                }, 50);
            }
        });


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
                const hasArticles = (s.articles_count ?? 0) > 0;
                const deleteBtnClass = hasArticles 
                    ? `${btn} bg-slate-100 text-slate-400 cursor-not-allowed ml-1` 
                    : `${btn} bg-red-50 text-red-600 hover:bg-red-100 ml-1`;
                const deleteBtnTitle = hasArticles ? `title="Ne možete obrisati source jer ima ${s.articles_count} artikala"` : '';
                return `
                <tr class="${rowClass}">
                    <td class="px-4 py-3 text-slate-500">${s.id}</td>
                    <td class="px-4 py-3 font-medium">
                        <a href="show-source.php?id=${s.id}" class="text-brand-600 hover:text-brand-700 hover:underline">${escapeHtml(s.name)}</a>
                    </td>
                    <td class="px-4 py-3 text-slate-600"><span class="text-slate-400 font-mono text-xs">${escapeHtml(s.base_url)}</span></td>
                    <td class="px-4 py-3 text-slate-600">${s.parser_class}</td>
                    <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full text-xs font-medium ${statusClass}">${statusText}</span></td>
                    <td class="px-4 py-3 text-center text-slate-600">${s.jobs_count ?? 0}</td>
                    <td class="px-4 py-3 text-center text-slate-600">${s.articles_count ?? 0}</td>
                    <td class="px-4 py-3 text-slate-500 text-xs">${formatDate(s.last_scan_at)}</td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <div class="flex items-center gap-1">
                            <button class="${btn} bg-brand-50 text-brand-700 hover:bg-brand-100" onclick="openSourcePregled(${s.id}, '${(s.name || '').replace(/'/g, "\\'")}')">Pregled</button>
                            <a href="edit-source.php?id=${s.id}" class="${btn} bg-slate-100 text-slate-600 hover:bg-slate-200">Edit</a>
                            <a href="workflow-builder.php?source_id=${s.id}" class="${btn} bg-purple-50 text-purple-700 hover:bg-purple-100" title="Workflow">⚙️</a>
                            <button class="${deleteBtnClass}" onclick="${hasArticles ? '' : `deleteSource(${s.id})`}" ${deleteBtnTitle} ${hasArticles ? 'disabled' : ''}>Delete</button>
                        </div>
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
            if (!tbody) {
                return;
            }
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
            
            // Sačekaj da se tab prikaže ako je potrebno
            const articlesPanel = document.getElementById('panel-articles');
            if (!articlesPanel) {
                // Tab nije još u DOM-u, sačekaj malo
                await new Promise(resolve => setTimeout(resolve, 150));
            } else if (articlesPanel.offsetParent === null) {
                // Tab nije vidljiv, sačekaj malo
                await new Promise(resolve => setTimeout(resolve, 150));
            }
            
            const articlesFilterWrap = document.getElementById('articlesFilterWrap');
            const articlesJobInfo = document.getElementById('articlesJobInfo');
            const btnDeleteAllArticles = document.getElementById('btnDeleteAllArticles');
            const articlesList = document.getElementById('articlesList');
            
            if (!articlesJobInfo || !articlesList) {
                return;
            }
            
            if (articlesFilterWrap) articlesFilterWrap.style.display = 'none';
            if (!jobId) {
                articlesJobInfo.textContent = 'Izaberi job da vidiš članke.';
                if (btnDeleteAllArticles) btnDeleteAllArticles.style.display = 'none';
                articlesList.innerHTML = '';
                articlesListData = [];
                // Pozovi renderArticlesRows sa praznom listom da osiguramo da je tabela prazna
                renderArticlesRows([]);
                return;
            }
            try {
                const job = await fetchApi('/jobs.php?id=' + jobId);
                articlesJobInfo.textContent = 'Job #' + jobId + ' — ' + job.source_name + ' (' + job.articles_count + ' članaka)';
                if (btnDeleteAllArticles) {
                    btnDeleteAllArticles.style.display = 'inline-block';
                    btnDeleteAllArticles.dataset.jobId = jobId;
                }
                const list = await fetchApi('/articles.php?job_id=' + jobId);
                articlesListData = list;
                if (articlesFilterWrap) articlesFilterWrap.style.display = 'flex';
                const filterArticlesStatus = document.getElementById('filterArticlesStatus');
                if (filterArticlesStatus) filterArticlesStatus.value = '';
                applyArticlesFilter();
            } catch (e) {
                toast('Greška pri učitavanju članaka: ' + e.message, 'error');
            }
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
                
                // Otvori workflow modal ako ima članaka i article_ids
                if (r.article_ids && r.article_ids.length > 0) {
                    await openWorkflowModal(r.job_id, r.article_ids, sourceId);
                }
                
                loadJobs();
                loadSources();
                if (!r.article_ids || r.article_ids.length === 0) {
                    window.dispatchEvent(new CustomEvent('tab-change', { detail: { tab: 'jobs' } }));
                }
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


        window.editSource = async (id) => {
            const s = await fetchApi('/sources.php?id=' + id);
            document.getElementById('sourceId').value = s.id;
            document.getElementById('sourceName').value = s.name;
            document.getElementById('sourceBaseUrl').value = s.base_url;
            document.getElementById('sourceParser').value = s.parser_class;
            document.getElementById('sourceConfig').value = s.config ? (typeof s.config === 'string' ? s.config : JSON.stringify(s.config, null, 2)) : '{}';
            
            // Load config fields
            const config = typeof s.config === 'string' ? JSON.parse(s.config || '{}') : (s.config || {});
            document.getElementById('sourceWpDbHost').value = config.wp_db?.host || '';
            document.getElementById('sourceWpDbName').value = config.wp_db?.dbname || '';
            document.getElementById('sourceWpDbUser').value = config.wp_db?.username || '';
            document.getElementById('sourceWpDbPass').value = config.wp_db?.password || '';
            document.getElementById('sourceAllowedTags').value = (config.allowed_html_tags || []).join(',');
            document.getElementById('sourceBlockedTags').value = (config.blocked_html_tags || []).join(',');
            document.getElementById('sourceScrapingTimeout').value = config.scraping_settings?.timeout || 30;
            document.getElementById('sourceUserAgent').value = config.scraping_settings?.user_agent || '';
            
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
            // Postavi selectedJobId pre nego što prebaciš tab
            selectedJobId = jobId;
            // Prebaci tab na Articles - direktno postavi activeTab preko Alpine.js event-a
            const event = new CustomEvent('tab-change', { detail: { tab: 'articles' } });
            window.dispatchEvent(event);
            // Sačekaj da se tab prikaže i da se @click handler izvrši, pa pozovi loadArticles
            // Ali pošto smo postavili selectedJobId, @click handler će pozvati loadArticles(selectedJobId)
            // Takođe pozovi direktno da osiguramo
            setTimeout(() => {
                loadArticles(jobId);
            }, 100);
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

        const sourceBaseUrlEl = document.getElementById('sourceBaseUrl');
        if (sourceBaseUrlEl) {
            sourceBaseUrlEl.addEventListener('input', function() {
                const u = (this.value || '').toLowerCase();
                const sel = document.getElementById('sourceParser');
                if (sel) {
                    if (u.includes('lekarinfo.com')) sel.value = 'LekarInfoParser';
                    else if (u.includes('zdravlje-info.rs')) sel.value = 'ZdravljeInfoParser';
                }
            });
        }

        async function loadSettings() {
            try {
                const settings = await fetchApi('/settings.php');
                document.getElementById('settingsApiKey').value = settings.ai_api_key || '';
                document.getElementById('settingsModel').value = settings.ai_model || 'gpt-4o-mini';
                document.getElementById('settingsLocalDbHost').value = settings.local_db_host || 'localhost';
                document.getElementById('settingsLocalDbName').value = settings.local_db_name || 'blog_scraper';
                document.getElementById('settingsLocalDbUsername').value = settings.local_db_username || 'root';
                document.getElementById('settingsLocalDbPassword').value = settings.local_db_password || '';
                document.getElementById('settingsLocalDbCharset').value = settings.local_db_charset || 'utf8mb4';
            } catch (e) {
                console.error('Error loading settings:', e);
            }
        }

        async function testLocalConnection() {
            try {
                const data = {
                    type: 'local',
                    host: document.getElementById('settingsLocalDbHost').value || 'localhost',
                    dbname: document.getElementById('settingsLocalDbName').value || 'blog_scraper',
                    username: document.getElementById('settingsLocalDbUsername').value || 'root',
                    password: document.getElementById('settingsLocalDbPassword').value || '',
                    charset: document.getElementById('settingsLocalDbCharset').value || 'utf8mb4',
                };
                const result = await fetchApi('/test_connection.php', { method: 'POST', body: JSON.stringify(data) });
                toast(result.message || 'Konekcija uspešna!', 'success');
            } catch (e) {
                toast('Greška: ' + e.message, 'error');
            }
        }

        async function saveSettings() {
            try {
                const data = {
                    ai_api_key: document.getElementById('settingsApiKey').value,
                    ai_model: document.getElementById('settingsModel').value,
                    local_db_host: document.getElementById('settingsLocalDbHost').value,
                    local_db_name: document.getElementById('settingsLocalDbName').value,
                    local_db_username: document.getElementById('settingsLocalDbUsername').value,
                    local_db_password: document.getElementById('settingsLocalDbPassword').value,
                    local_db_charset: document.getElementById('settingsLocalDbCharset').value,
                };
                await fetchApi('/settings.php', { method: 'POST', body: JSON.stringify(data) });
                toast('Settings sačuvani.', 'success');
            } catch (e) {
                toast('Greška: ' + e.message, 'error');
            }
        }

        async function loadAiTemplates() {
            const search = document.getElementById('aiTemplatesSearch')?.value || '';
            const category = document.getElementById('aiTemplatesCategory')?.value || '';
            
            try {
                let url = '/prompt_templates.php';
                const params = new URLSearchParams();
                if (search) params.append('search', search);
                if (category) params.append('category', category);
                if (params.toString()) url += '?' + params.toString();
                
                const templates = await fetchApi(url);
                renderAiTemplatesRows(templates);
            } catch (e) {
                document.getElementById('aiTemplatesList').innerHTML = '<tr><td colspan="6" class="px-4 py-8 text-center text-red-500">Greška: ' + escapeHtml(e.message) + '</td></tr>';
            }
        }

        function renderAiTemplatesRows(templates) {
            const tbody = document.getElementById('aiTemplatesList');
            if (!templates || templates.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Nema template-a</td></tr>';
                return;
            }
            
            tbody.innerHTML = templates.map(t => `
                <tr class="table-row-hover border-b border-slate-100">
                    <td class="px-4 py-3 text-slate-600">${t.id}</td>
                    <td class="px-4 py-3 font-medium text-slate-800">${escapeHtml(t.name || '')}</td>
                    <td class="px-4 py-3 text-slate-600">${escapeHtml((t.description || '').substring(0, 60))}${(t.description || '').length > 60 ? '...' : ''}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-1 text-xs rounded-full ${t.category === 'rewrite' ? 'bg-blue-100 text-blue-700' : t.category === 'seo' ? 'bg-green-100 text-green-700' : t.category === 'medical' ? 'bg-red-100 text-red-700' : t.category === 'detailed' ? 'bg-purple-100 text-purple-700' : 'bg-slate-100 text-slate-700'}">
                            ${escapeHtml(t.category || 'custom')}
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-1 text-xs rounded-full ${t.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600'}">
                            ${t.is_active ? 'Aktivan' : 'Neaktivan'}
                        </span>
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <div class="flex items-center gap-1">
                            <a href="edit-ai-template.php?id=${t.id}" class="px-2 py-1 text-xs bg-slate-100 text-slate-700 rounded hover:bg-slate-200 transition">✏️ Edit</a>
                            <button onclick="deleteAiTemplate(${t.id})" class="px-2 py-1 text-xs bg-red-100 text-red-700 rounded hover:bg-red-200 transition">🗑️ Delete</button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        window.deleteAiTemplate = async (id) => {
            if (!confirm('Obrisati ovaj template?')) return;
            try {
                await fetchApi('/prompt_templates.php?id=' + id, { method: 'DELETE' });
                loadAiTemplates();
                toast('Template obrisan.', 'success');
            } catch (e) {
                toast('Greška: ' + e.message, 'error');
            }
        };

        // Filter event listeners
        document.getElementById('aiTemplatesSearch')?.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') loadAiTemplates();
        });
        document.getElementById('aiTemplatesCategory')?.addEventListener('change', () => {
            loadAiTemplates();
        });

        loadSources();
        loadJobs();

        // ========== WORKFLOW MODAL ==========
        let workflowState = {
            articleIds: [],
            currentArticleIndex: 0,
            currentStepIndex: 0,
            templateId: null,
            sourceId: null,
            steps: [],
            context: {}
        };

        async function openWorkflowModal(jobId, articleIds, sourceId) {
            try {
                // Učitaj source da vidimo workflow template
                const source = await fetchApi('/sources.php?id=' + sourceId);
                const workflowTemplateId = source.workflow_template_id;
                
                if (!workflowTemplateId) {
                    toast('Source nema podešen workflow template', 'error');
                    return;
                }
                
                // Učitaj workflow template
                const template = await fetchApi('/workflows.php?id=' + workflowTemplateId);
                
                // Inicijalizuj state
                workflowState = {
                    articleIds: articleIds,
                    currentArticleIndex: 0,
                    currentStepIndex: 0,
                    templateId: workflowTemplateId,
                    sourceId: sourceId,
                    steps: (template.steps || []).sort((a, b) => (a.order || 0) - (b.order || 0)),
                    context: {}
                };
                
                // Prikaži modal
                document.getElementById('workflowModal').classList.remove('hidden');
                
                // Učitaj prvi članak
                await loadCurrentArticle();
                renderWorkflowSteps();
                updateProgress();
                
                // Automatski započni prvi korak
                setTimeout(() => executeNextStep(), 500);
            } catch (e) {
                toast('Greška pri otvaranju workflow modala: ' + e.message, 'error');
            }
        }

        async function loadCurrentArticle() {
            const articleId = workflowState.articleIds[workflowState.currentArticleIndex];
            const article = await fetchApi('/articles.php?id=' + articleId);
            
            document.getElementById('workflowArticleTitle').textContent = article.title || 'Bez naslova';
            document.getElementById('workflowArticleUrl').textContent = article.url || '';
            document.getElementById('workflowArticleUrl').href = article.url || '#';
            document.getElementById('workflowArticleIndex').textContent = workflowState.currentArticleIndex + 1;
            document.getElementById('workflowArticleTotal').textContent = workflowState.articleIds.length;
            
            // Resetuj context za novi članak
            workflowState.context = {
                article_id: articleId,
                article: article
            };
            workflowState.currentStepIndex = 0;
        }

        function renderWorkflowSteps() {
            const container = document.getElementById('workflowStepsList');
            container.innerHTML = '';
            
            workflowState.steps.forEach((step, index) => {
                const stepEl = document.createElement('div');
                stepEl.className = `p-4 rounded-lg border-2 transition-all ${
                    index < workflowState.currentStepIndex ? 'bg-emerald-50 border-emerald-200' :
                    index === workflowState.currentStepIndex ? 'bg-brand-50 border-brand-500' :
                    'bg-slate-50 border-slate-200'
                }`;
                
                const statusIcon = index < workflowState.currentStepIndex ? '✅' :
                                  index === workflowState.currentStepIndex ? '⏳' : '⏸️';
                
                stepEl.innerHTML = `
                    <div class="flex items-center gap-3">
                        <span class="text-2xl">${statusIcon}</span>
                        <div class="flex-1">
                            <div class="font-medium text-slate-800">${index + 1}. ${getStepName(step.type)}</div>
                            <div class="text-sm text-slate-600">${getStepDescription(step.type)}</div>
                        </div>
                    </div>
                `;
                
                container.appendChild(stepEl);
            });
        }

        async function executeNextStep() {
            if (workflowState.currentStepIndex >= workflowState.steps.length) {
                await finishCurrentArticle();
                return;
            }

            const articleId = workflowState.articleIds[workflowState.currentArticleIndex];
            const stepIndex = workflowState.currentStepIndex;
            
            // Disable dugme
            const btn = document.getElementById('workflowNextBtn');
            btn.disabled = true;
            btn.textContent = 'Izvršava se...';
            btn.classList.add('hidden');
            
            // Ažuriraj UI
            renderWorkflowSteps();
            updateProgress();
            
            try {
                const result = await fetchApi('/workflows.php', {
                    method: 'POST',
                    body: JSON.stringify({
                        action: 'execute_step',
                        article_id: articleId,
                        template_id: workflowState.templateId,
                        step_index: stepIndex
                    })
                });
                
                if (result.status === 'failed') {
                    toast('Greška u koraku ' + (stepIndex + 1) + ': ' + result.error, 'error');
                    renderWorkflowSteps();
                    btn.disabled = false;
                    btn.textContent = 'Pokušaj ponovo';
                    btn.classList.remove('hidden');
                    return;
                }
                
                // Ažuriraj context
                workflowState.context = { ...workflowState.context, ...result.result };
                
                // Pređi na sledeći korak
                workflowState.currentStepIndex++;
                
                renderWorkflowSteps();
                updateProgress();
                
                // Proveri da li je poslednji korak
                if (result.is_last) {
                    // Završi članak
                    await finishCurrentArticle();
                } else {
                    // Automatski izvrši sledeći korak
                    setTimeout(() => executeNextStep(), 500);
                }
                
            } catch (e) {
                toast('Greška: ' + e.message, 'error');
                btn.disabled = false;
                btn.textContent = 'Pokušaj ponovo';
                btn.classList.remove('hidden');
            }
        }

        async function finishCurrentArticle() {
            workflowState.currentArticleIndex++;
            
            // Proveri da li ima još članaka
            if (workflowState.currentArticleIndex < workflowState.articleIds.length) {
                // Učitaj sledeći članak
                await loadCurrentArticle();
                renderWorkflowSteps();
                updateProgress();
                
                // Automatski započni prvi korak
                setTimeout(() => executeNextStep(), 500);
            } else {
                // Završi sve članke
                document.getElementById('workflowFinishBtn').classList.remove('hidden');
                document.getElementById('workflowNextBtn').classList.add('hidden');
                toast('Svi članci su obrađeni!', 'success');
                
                // Reload jobs i sources
                loadJobs();
                loadSources();
            }
        }

        function updateProgress() {
            const totalSteps = workflowState.steps.length;
            const currentStep = workflowState.currentStepIndex;
            const progress = totalSteps > 0 ? (currentStep / totalSteps) * 100 : 0;
            
            document.getElementById('workflowProgressBar').style.width = progress + '%';
            document.getElementById('workflowProgressText').textContent = Math.round(progress) + '%';
        }

        function closeWorkflowModal() {
            document.getElementById('workflowModal').classList.add('hidden');
            workflowState = {
                articleIds: [],
                currentArticleIndex: 0,
                currentStepIndex: 0,
                templateId: null,
                sourceId: null,
                steps: [],
                context: {}
            };
            document.getElementById('workflowFinishBtn').classList.add('hidden');
            document.getElementById('workflowNextBtn').classList.remove('hidden');
        }

        function finishWorkflow() {
            closeWorkflowModal();
            loadJobs();
            loadSources();
            window.dispatchEvent(new CustomEvent('tab-change', { detail: { tab: 'jobs' } }));
        }

        function getStepName(type) {
            const names = {
                'fetch': 'Preuzmi tekst',
                'sanitize': 'Očisti HTML',
                'save': 'Sačuvaj',
                'ai_generate': 'Generiši AI',
                'ai_seo_check': 'AI provera SEO',
                'linking': 'Internal Linking'
            };
            return names[type] || type;
        }

        function getStepDescription(type) {
            const descs = {
                'fetch': 'Preuzima pun sadržaj članka',
                'sanitize': 'Uklanja nepotrebne HTML tagove',
                'save': 'Čuva podatke u bazu',
                'ai_generate': 'Generiše AI verziju članka',
                'ai_seo_check': 'Proverava i optimizuje SEO',
                'linking': 'Dodaje interne linkove'
            };
            return descs[type] || '';
        }
    </script>

    <!-- Workflow Execution Modal -->
    <div id="workflowModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 hidden">
        <div class="bg-white rounded-2xl p-6 max-w-4xl w-full mx-4 max-h-[90vh] overflow-auto shadow-xl">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-semibold text-slate-800">Workflow Izvršavanje</h2>
                <button onclick="closeWorkflowModal()" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">
                    ✕
                </button>
            </div>
            
            <!-- Article Info -->
            <div class="mb-6 p-4 bg-slate-50 rounded-lg">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="font-medium text-slate-800" id="workflowArticleTitle">-</h3>
                        <a id="workflowArticleUrl" href="#" target="_blank" class="text-sm text-slate-600 hover:text-brand-600 hover:underline">-</a>
                    </div>
                    <div class="text-right">
                        <p class="text-sm text-slate-600">Članak <span id="workflowArticleIndex">0</span> od <span id="workflowArticleTotal">0</span></p>
                    </div>
                </div>
            </div>
            
            <!-- Progress Bar -->
            <div class="mb-6">
                <div class="flex justify-between text-sm text-slate-600 mb-2">
                    <span>Napredak</span>
                    <span id="workflowProgressText">0%</span>
                </div>
                <div class="w-full bg-slate-200 rounded-full h-3">
                    <div id="workflowProgressBar" class="bg-brand-500 h-3 rounded-full transition-all duration-300" style="width: 0%"></div>
                </div>
            </div>
            
            <!-- Steps List -->
            <div class="space-y-3 mb-6" id="workflowStepsList">
                <!-- Steps će biti dinamički dodati ovde -->
            </div>
            
            <!-- Actions -->
            <div class="flex justify-end gap-3">
                <button onclick="closeWorkflowModal()" class="px-4 py-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 transition">
                    Zatvori
                </button>
                <button id="workflowNextBtn" onclick="executeNextStep()" class="px-4 py-2 rounded-lg bg-brand-500 text-white hover:bg-brand-600 transition hidden">
                    Sledeći korak
                </button>
                <button id="workflowFinishBtn" onclick="finishWorkflow()" class="px-4 py-2 rounded-lg bg-emerald-500 text-white hover:bg-emerald-600 transition hidden">
                    Završi
                </button>
            </div>
        </div>
    </div>
</body>
</html>
