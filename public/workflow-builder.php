<?php
$templateId = isset($_GET['id']) ? (int) $_GET['id'] : null;
$sourceId = isset($_GET['source_id']) ? (int) $_GET['source_id'] : null;
$isNew = !$templateId;
?>
<!DOCTYPE html>
<html lang="sr" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isNew ? 'New Workflow' : 'Edit Workflow' ?> - Blog Scraper</title>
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
        .step-card { cursor: move; }
        .step-card.dragging { opacity: 0.5; }
        .workflow-step { transition: all 0.2s; }
        .workflow-step:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
    </style>
</head>
<body class="font-sans antialiased bg-slate-50 text-slate-800 min-h-screen" x-data="{ ...workflowBuilder(), showPromptPreview: false }" x-init="init()">
    <!-- Fixed Sidebar -->
    <aside class="fixed left-0 top-0 h-screen w-56 shrink-0 bg-slate-900 text-white flex flex-col z-30">
        <div class="p-5 border-b border-slate-700/50">
            <h1 class="text-lg font-semibold tracking-tight text-brand-400">Blog Scraper</h1>
            <p class="text-xs text-slate-400 mt-0.5">Workflow Builder</p>
        </div>
        <nav class="p-2 flex-1">
            <a href="index.php?tab=sources" class="w-full text-left px-3 py-2.5 rounded-lg text-sm font-medium transition-colors flex items-center gap-3 text-slate-400 hover:text-white hover:bg-slate-800">
                <span class="text-slate-500 text-xs w-5">1.</span><span class="text-lg">📁</span> Sources
            </a>
            <a href="workflow-builder.php" class="w-full text-left px-3 py-2.5 rounded-lg text-sm font-medium transition-colors flex items-center gap-3 bg-brand-500/20 text-brand-300">
                <span class="text-slate-500 text-xs w-5">⚙️</span><span class="text-lg">⚙️</span> Workflows
            </a>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="ml-56 flex-1 min-h-screen overflow-auto p-6 lg:p-8">
        <div class="mb-6">
            <a href="index.php?tab=sources" class="text-brand-600 hover:text-brand-700 text-sm font-medium mb-2 inline-block">← Nazad na Sources</a>
            <h1 class="text-2xl font-semibold text-slate-800"><?= $isNew ? 'Novi Workflow' : 'Edit Workflow' ?></h1>
            <p class="text-slate-500 text-sm mt-1">Konfiguriši redosled koraka za obradu članaka</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden mb-6">
            <div class="p-6 border-b border-slate-200">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Naziv Workflow-a</label>
                        <input type="text" id="workflowName" x-model="workflowName" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none" placeholder="Default Workflow">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Opis</label>
                        <textarea id="workflowDescription" x-model="workflowDescription" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none" rows="2" placeholder="Opis workflow-a..."></textarea>
                    </div>
                    <?php if ($sourceId): ?>
                    <input type="hidden" x-model="sourceId" value="<?= $sourceId ?>">
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Available Steps (Palette) -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-200 bg-slate-50">
                        <h2 class="text-sm font-semibold text-slate-700 uppercase tracking-wide">Dostupni Koraci</h2>
                        <p class="text-xs text-slate-500 mt-1">Prevucite korak u workflow</p>
                    </div>
                    <div class="p-4 space-y-2" id="stepsPalette">
                        <template x-for="step in availableSteps" :key="step.type">
                            <div class="step-card bg-slate-50 border border-slate-200 rounded-lg p-3 hover:bg-slate-100 transition">
                                <div class="flex items-center gap-2">
                                    <span class="text-lg" x-text="step.icon"></span>
                                    <div class="flex-1">
                                        <div class="text-sm font-medium text-slate-800" x-text="step.name"></div>
                                        <div class="text-xs text-slate-500" x-text="step.description"></div>
                                    </div>
                                    <button @click="addStep(step)" class="px-3 py-1.5 text-xs font-medium bg-brand-500 text-white rounded-lg hover:bg-brand-600 transition">
                                        Dodaj
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Workflow Canvas -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-200 bg-slate-50">
                        <h2 class="text-sm font-semibold text-slate-700 uppercase tracking-wide">Workflow Koraci</h2>
                        <p class="text-xs text-slate-500 mt-1">Redosled izvršavanja</p>
                    </div>
                    <div class="p-6 min-h-[400px]" id="workflowCanvas">
                        <div x-show="workflowSteps.length === 0" class="text-center py-12 text-slate-400">
                            <p class="text-sm">Kliknite "Dodaj" pored koraka da kreirajte workflow</p>
                        </div>
                        <div class="space-y-3" id="workflowStepsList">
                            <template x-for="(step, index) in workflowSteps" :key="step.id">
                                <div class="workflow-step bg-brand-50 border-2 border-brand-200 rounded-xl p-4 flex items-center gap-4">
                                    <div class="flex-shrink-0 w-8 h-8 rounded-full bg-brand-500 text-white flex items-center justify-center text-sm font-semibold" x-text="index + 1"></div>
                                    <div class="flex-1">
                                        <div class="flex items-center gap-2 mb-1">
                                            <span class="text-lg" x-text="getStepIcon(step.type)"></span>
                                            <span class="text-sm font-medium text-slate-800" x-text="step.name"></span>
                                        </div>
                                        <div class="text-xs text-slate-600" x-text="getStepDescription(step.type)"></div>
                                        
                                        <!-- Config for AI Generate step -->
                                        <div x-show="step.type === 'ai_generate'" 
                                             class="mt-3 pt-3 border-t border-brand-200 space-y-3">
                                            <div>
                                                <label class="block text-xs font-medium text-slate-600 mb-1">
                                                    Input Field (iz kog context field-a uzima tekst)
                                                </label>
                                                <select 
                                                    x-model="step.config.input_field"
                                                    class="w-full px-3 py-2 text-xs rounded-lg border border-slate-200 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none">
                                                    <option value="raw_html">raw_html (originalni HTML)</option>
                                                    <option value="cleaned_html">cleaned_html (očišćen HTML)</option>
                                                    <option value="processed_content">processed_content (prethodno AI generisan)</option>
                                                    <option value="final_html">final_html (SEO optimizovan)</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-slate-600 mb-1">
                                                    Output Field (gde će se sačuvati rezultat)
                                                </label>
                                                <select 
                                                    x-model="step.config.output_field"
                                                    class="w-full px-3 py-2 text-xs rounded-lg border border-slate-200 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none">
                                                    <option value="processed_content">processed_content</option>
                                                    <option value="ai_generated_content">ai_generated_content</option>
                                                    <option value="final_html">final_html</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-slate-600 mb-1">
                                                    AI Model (opciono)
                                                </label>
                                                <select 
                                                    x-model="step.config.model"
                                                    class="w-full px-3 py-2 text-xs rounded-lg border border-slate-200 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none">
                                                    <option value="">Koristi default iz Settings</option>
                                                    <option value="gpt-4o-mini">gpt-4o-mini</option>
                                                    <option value="gpt-4o">gpt-4o</option>
                                                    <option value="gpt-4-turbo">gpt-4-turbo</option>
                                                    <option value="gpt-4">gpt-4</option>
                                                    <option value="gpt-3.5-turbo">gpt-3.5-turbo</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-slate-600 mb-1">
                                                    AI Prompt Template
                                                </label>
                                                <div class="flex gap-2 mb-2">
                                                    <select 
                                                        @change="loadPromptTemplateFromDb($event.target.value, step); $event.target.value = ''"
                                                        class="flex-1 px-2 py-1 text-xs rounded-lg border border-slate-200 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none">
                                                        <option value="">Izaberi template...</option>
                                                        <template x-for="template in promptTemplates" :key="template.id">
                                                            <option :value="template.id" x-text="template.name"></option>
                                                        </template>
                                                    </select>
                                                    <button 
                                                        @click="previewWorkflowPrompt(step.config?.prompt || '')"
                                                        class="px-2 py-1 text-xs bg-slate-100 text-slate-700 rounded hover:bg-slate-200 transition">
                                                        👁️ Preview
                                                    </button>
                                                </div>
                                                <textarea 
                                                    x-model="step.config.prompt"
                                                    class="w-full px-3 py-2 text-xs rounded-lg border border-slate-200 font-mono focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none"
                                                    rows="3"
                                                    placeholder="Ili unesite custom prompt (ako nije izabran template)"></textarea>
                                                <input type="hidden" x-model="step.config.prompt_template_id">
                                            </div>
                                        </div>
                                        
                                        <!-- Config for AI SEO Check step -->
                                        <div x-show="step.type === 'ai_seo_check'" 
                                             class="mt-3 pt-3 border-t border-brand-200 space-y-3">
                                            <div>
                                                <label class="block text-xs font-medium text-slate-600 mb-1">
                                                    Input Field (iz kog context field-a uzima tekst)
                                                </label>
                                                <select 
                                                    x-model="step.config.input_field"
                                                    class="w-full px-3 py-2 text-xs rounded-lg border border-slate-200 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none">
                                                    <option value="processed_content">processed_content (AI generisan)</option>
                                                    <option value="cleaned_html">cleaned_html (očišćen HTML)</option>
                                                    <option value="raw_html">raw_html (originalni HTML)</option>
                                                    <option value="final_html">final_html (prethodno SEO optimizovan)</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-slate-600 mb-1">
                                                    AI Model (opciono)
                                                </label>
                                                <select 
                                                    x-model="step.config.model"
                                                    class="w-full px-3 py-2 text-xs rounded-lg border border-slate-200 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none">
                                                    <option value="">Koristi default iz Settings</option>
                                                    <option value="gpt-4o-mini">gpt-4o-mini</option>
                                                    <option value="gpt-4o">gpt-4o</option>
                                                    <option value="gpt-4-turbo">gpt-4-turbo</option>
                                                    <option value="gpt-4">gpt-4</option>
                                                    <option value="gpt-3.5-turbo">gpt-3.5-turbo</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-slate-600 mb-1">
                                                    AI Prompt Template
                                                </label>
                                                <div class="flex gap-2 mb-2">
                                                    <select 
                                                        @change="loadPromptTemplateFromDb($event.target.value, step); $event.target.value = ''"
                                                        class="flex-1 px-2 py-1 text-xs rounded-lg border border-slate-200 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none">
                                                        <option value="">Izaberi template...</option>
                                                        <template x-for="template in promptTemplates" :key="template.id">
                                                            <option :value="template.id" x-text="template.name"></option>
                                                        </template>
                                                    </select>
                                                    <button 
                                                        @click="previewWorkflowPrompt(step.config?.prompt || '')"
                                                        class="px-2 py-1 text-xs bg-slate-100 text-slate-700 rounded hover:bg-slate-200 transition">
                                                        👁️ Preview
                                                    </button>
                                                </div>
                                                <textarea 
                                                    x-model="step.config.prompt"
                                                    class="w-full px-3 py-2 text-xs rounded-lg border border-slate-200 font-mono focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none"
                                                    rows="3"
                                                    placeholder="Ili unesite custom prompt (ako nije izabran template)"></textarea>
                                                <input type="hidden" x-model="step.config.prompt_template_id">
                                            </div>
                                        </div>
                                        
                                        <!-- Config for Save step -->
                                        <div x-show="step.type === 'save'" 
                                             class="mt-3 pt-3 border-t border-brand-200 space-y-3">
                                            <div>
                                                <label class="block text-xs font-medium text-slate-600 mb-1">
                                                    Field (koje polje u bazi da se sačuva)
                                                </label>
                                                <select 
                                                    x-model="step.config.field"
                                                    class="w-full px-3 py-2 text-xs rounded-lg border border-slate-200 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none">
                                                    <option value="raw_html">raw_html</option>
                                                    <option value="processed_content">processed_content</option>
                                                    <option value="raw_text">raw_text</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-medium text-slate-600 mb-1">
                                                    Source Field (iz kog context field-a uzima vrednost)
                                                </label>
                                                <select 
                                                    x-model="step.config.source_field"
                                                    class="w-full px-3 py-2 text-xs rounded-lg border border-slate-200 focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 outline-none">
                                                    <option value="raw_html">raw_html</option>
                                                    <option value="cleaned_html">cleaned_html</option>
                                                    <option value="processed_content">processed_content</option>
                                                    <option value="ai_generated_content">ai_generated_content</option>
                                                    <option value="seo_optimized_html">seo_optimized_html</option>
                                                    <option value="final_html">final_html</option>
                                                    <option value="raw_text">raw_text</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1">
                                        <button @click="moveStepUp(index)" 
                                                :disabled="index === 0"
                                                :class="index === 0 ? 'opacity-50 cursor-not-allowed' : 'hover:bg-brand-100'"
                                                class="p-1.5 rounded text-slate-600 hover:text-slate-800 transition" 
                                                title="Pomeri gore">
                                            ↑
                                        </button>
                                        <button @click="moveStepDown(index)" 
                                                :disabled="index === workflowSteps.length - 1"
                                                :class="index === workflowSteps.length - 1 ? 'opacity-50 cursor-not-allowed' : 'hover:bg-brand-100'"
                                                class="p-1.5 rounded text-slate-600 hover:text-slate-800 transition" 
                                                title="Pomeri dole">
                                            ↓
                                        </button>
                                        <button @click="removeStep(index)" class="p-1.5 rounded text-red-500 hover:text-red-700 hover:bg-red-50 transition" title="Ukloni">
                                            ✕
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div class="mt-6 flex justify-end gap-3">
            <a href="index.php?tab=sources" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 transition">
                Odustani
            </a>
            <button @click="saveWorkflow()" class="px-4 py-2.5 rounded-xl bg-brand-500 text-white font-medium hover:bg-brand-600 transition">
                Sačuvaj Workflow
            </button>
            <?php if ($sourceId): ?>
            <button @click="saveWorkflowAndSet()" class="px-4 py-2.5 rounded-xl bg-emerald-500 text-white font-medium hover:bg-emerald-600 transition">
                Sačuvaj & Postavi kao Default
            </button>
            <?php endif; ?>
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
                    @click="showPromptPreview = false"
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
                    @click="showPromptPreview = false"
                    class="px-4 py-2 rounded-lg bg-slate-200 text-slate-700 hover:bg-slate-300 transition">
                    Zatvori
                </button>
            </div>
        </div>
    </div>

    <script>
        const API = 'api';
        let templateId = <?= $templateId ? $templateId : 'null' ?>;
        const sourceId = <?= $sourceId ? $sourceId : 'null' ?>;

        function workflowBuilder() {
            return {
                workflowName: '',
                workflowDescription: '',
                workflowSteps: [],
                promptTemplates: [],
                availableSteps: [
                    { type: 'fetch', name: 'Preuzmi tekst', icon: '📥', description: 'Preuzima pun sadržaj članka' },
                    { type: 'sanitize', name: 'Očisti HTML', icon: '🧹', description: 'Uklanja nepotrebne HTML tagove' },
                    { type: 'save', name: 'Sačuvaj', icon: '💾', description: 'Čuva podatke u bazu' },
                    { type: 'ai_generate', name: 'Generiši AI', icon: '🤖', description: 'Generiše AI verziju članka' },
                    { type: 'ai_seo_check', name: 'AI provera SEO', icon: '🔍', description: 'Proverava i optimizuje SEO' },
                    { type: 'linking', name: 'Internal Linking', icon: '🔗', description: 'Dodaje interne linkove' },
                ],
                
                async init() {
                    await this.loadPromptTemplates();
                    if (templateId) {
                        await this.loadWorkflow();
                    }
                },
                
                updateStepOrders() {
                    this.workflowSteps.forEach((step, index) => {
                        step.order = index + 1;
                    });
                },
                
                
                addStep(step) {
                    const newStep = {
                        id: step.type + '_' + Date.now(),
                        name: step.name,
                        type: step.type,
                        order: this.workflowSteps.length + 1,
                        config: {}
                    };
                    
                    // Default config za AI korake
                    if (step.type === 'ai_generate') {
                        newStep.config = {
                            input_field: 'cleaned_html',
                            output_field: 'processed_content',
                            prompt_template_id: null,
                            prompt: '',
                            model: ''
                        };
                    } else if (step.type === 'ai_seo_check') {
                        newStep.config = {
                            input_field: 'processed_content',
                            prompt_template_id: null,
                            prompt: '',
                            model: ''
                        };
                    } else if (step.type === 'save') {
                        newStep.config = {
                            field: 'raw_html',
                            source_field: 'raw_html'
                        };
                    }
                    
                    this.workflowSteps.push(newStep);
                    this.updateStepOrders();
                },
                
                removeStep(index) {
                    this.workflowSteps.splice(index, 1);
                    this.updateStepOrders();
                },
                
                moveStepUp(index) {
                    if (index > 0) {
                        const temp = this.workflowSteps[index];
                        this.workflowSteps[index] = this.workflowSteps[index - 1];
                        this.workflowSteps[index - 1] = temp;
                        this.updateStepOrders();
                    }
                },
                
                moveStepDown(index) {
                    if (index < this.workflowSteps.length - 1) {
                        const temp = this.workflowSteps[index];
                        this.workflowSteps[index] = this.workflowSteps[index + 1];
                        this.workflowSteps[index + 1] = temp;
                        this.updateStepOrders();
                    }
                },
                
                getStepIcon(type) {
                    const step = this.availableSteps.find(s => s.type === type);
                    return step ? step.icon : '⚙️';
                },
                
                getStepDescription(type) {
                    const step = this.availableSteps.find(s => s.type === type);
                    return step ? step.description : '';
                },
                
                async loadPromptTemplates() {
                    try {
                        const templates = await fetchApi('/prompt_templates.php');
                        this.promptTemplates = templates.filter(t => t.is_active);
                    } catch (e) {
                        console.error('Error loading prompt templates:', e);
                        this.promptTemplates = [];
                    }
                },
                
                async loadPromptTemplateFromDb(templateId, step) {
                    if (!templateId || !step) return;
                    
                    try {
                        const template = await fetchApi('/prompt_templates.php?id=' + templateId);
                        if (template && template.prompt_text && step.config) {
                            step.config.prompt_template_id = template.id;
                            step.config.prompt = template.prompt_text; // Za preview
                        }
                    } catch (e) {
                        console.error('Error loading prompt template:', e);
                    }
                },
                
                async previewWorkflowPrompt(promptText) {
                    if (!promptText || promptText.trim() === '') {
                        promptText = 'Prompt je prazan. Unesite prompt ili izaberite template.';
                    }
                    showPromptPreview(promptText);
                },
                
                async loadWorkflow() {
                    if (!templateId) {
                        return;
                    }
                    
                    try {
                        const workflow = await fetchApi('/workflows.php?id=' + templateId);
                        
                        if (!workflow || workflow.error) {
                            throw new Error(workflow?.error || 'Workflow not found');
                        }
                        
                        this.workflowName = workflow.name || '';
                        this.workflowDescription = workflow.description || '';
                        
                        // Ensure each step has a config object with defaults
                        this.workflowSteps = (Array.isArray(workflow.steps) ? workflow.steps : []).map(step => {
                            const defaultConfig = {};
                            
                            // Default config za AI korake
                            if (step.type === 'ai_generate') {
                                defaultConfig.input_field = 'cleaned_html';
                                defaultConfig.output_field = 'processed_content';
                                defaultConfig.prompt_template_id = null;
                                defaultConfig.prompt = '';
                                defaultConfig.model = '';
                            } else if (step.type === 'ai_seo_check') {
                                defaultConfig.input_field = 'processed_content';
                                defaultConfig.prompt_template_id = null;
                                defaultConfig.prompt = '';
                                defaultConfig.model = '';
                            } else if (step.type === 'save') {
                                defaultConfig.field = 'raw_html';
                                defaultConfig.source_field = 'raw_html';
                            }
                            
                            return {
                                ...step,
                                config: { ...defaultConfig, ...(step.config || {}) }
                            };
                        });
                        
                        // Also update input fields directly
                        const nameInput = document.getElementById('workflowName');
                        const descInput = document.getElementById('workflowDescription');
                        if (nameInput) nameInput.value = this.workflowName;
                        if (descInput) descInput.value = this.workflowDescription;
                    } catch (e) {
                        toast('Greška pri učitavanju workflow-a: ' + e.message, 'error');
                    }
                },
                
                async saveWorkflow() {
                    // Read form values directly (Alpine.js x-model might not be synced)
                    const name = document.getElementById('workflowName')?.value || this.workflowName || '';
                    const description = document.getElementById('workflowDescription')?.value || this.workflowDescription || '';
                    
                    if (!name.trim()) {
                        toast('Unesite naziv workflow-a', 'error');
                        return;
                    }
                    
                    if (this.workflowSteps.length === 0) {
                        toast('Dodajte barem jedan korak', 'error');
                        return;
                    }
                    
                    try {
                        const data = {
                            id: templateId,
                            name: name,
                            description: description,
                            source_id: sourceId,
                            steps: this.workflowSteps,
                            is_active: 1
                        };
                        
                        const method = templateId ? 'PUT' : 'POST';
                        const result = await fetchApi('/workflows.php', {
                            method: method,
                            body: JSON.stringify(data)
                        });
                        
                        // Update templateId if this was a new workflow
                        if (!templateId && result.id) {
                            templateId = result.id;
                            // Update URL to include the ID
                            const newUrl = new URL(window.location.href);
                            newUrl.searchParams.set('id', result.id);
                            window.history.replaceState({}, '', newUrl);
                        }
                        
                        toast('Workflow sačuvan!', 'success');
                        
                        // Reload workflow to ensure UI is in sync with database
                        if (templateId) {
                            await this.loadWorkflow();
                        }
                        
                        return result.id || templateId;
                    } catch (e) {
                        toast('Greška: ' + e.message, 'error');
                        throw e;
                    }
                },
                
                async saveWorkflowAndSet() {
                    if (!sourceId) {
                        toast('Source ID nije dostupan', 'error');
                        return;
                    }
                    
                    try {
                        // Sačuvaj workflow
                        const workflowId = await this.saveWorkflow();
                        
                        if (!workflowId) {
                            toast('Greška: Workflow ID nije dostupan', 'error');
                            return;
                        }
                        
                        // Učitaj postojeći source da sačuvamo sve podatke
                        const source = await fetchApi('/sources.php?id=' + sourceId);
                        
                        if (!source) {
                            toast('Greška: Source nije pronađen', 'error');
                            return;
                        }
                        
                        // Ažuriraj source sa svim postojećim podacima plus novim workflow_template_id
                        await fetchApi('/sources.php', {
                            method: 'PUT',
                            body: JSON.stringify({
                                id: sourceId,
                                name: source.name,
                                base_url: source.base_url,
                                category_url: source.category_url,
                                parser_class: source.parser_class,
                                config: source.config,
                                workflow_template_id: workflowId
                            })
                        });
                        
                        toast('Workflow sačuvan i postavljen kao default za source!', 'success');
                    } catch (e) {
                        toast('Greška: ' + e.message, 'error');
                    }
                }
            };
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

        async function fetchApi(path, opts = {}) {
            const r = await fetch(API + path, {
                ...opts,
                headers: { 'Content-Type': 'application/json', ...opts.headers }
            });
            const data = await r.json();
            if (!r.ok) throw new Error(data.error || r.statusText);
            return data;
        }

        function showPromptPreview(promptText) {
            if (!promptText || promptText.trim() === '') {
                promptText = 'Prompt je prazan. Koristiće se prompt iz source konfiguracije.';
            }
            
            const content = document.getElementById('promptPreviewContent');
            const example = document.getElementById('promptPreviewExample');
            
            content.textContent = promptText;
            
            // Primer kako će izgledati sa sadržajem
            const exampleContent = `Primer teksta koji će biti poslat AI-ju:\n\n` +
                `"Ovo je primer originalnog teksta koji je preuzet sa web stranice. ` +
                `Sadrži različite informacije koje AI treba da obradi i prepiše na prirodan način."`;
            
            example.textContent = promptText + '\n\n' + exampleContent;
            
            // Set Alpine.js state
            const app = document.querySelector('[x-data]');
            if (app && app.__x) {
                app.__x.$data.showPromptPreview = true;
            }
        }
        
        function closePromptPreview() {
            const app = document.querySelector('[x-data]');
            if (app && app.__x) {
                app.__x.$data.showPromptPreview = false;
            }
        }
    </script>
</body>
</html>
