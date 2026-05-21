<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Web Scraper Pro</title>
    <!-- CSS & Frameworks -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <style>
        :root {
            --primary-bg: #0B1021;
            --secondary-bg: #141C3A;
            --accent-blue: #00F0FF;
            --text-main: #E2E8F0;
            --text-muted: #94A3B8;
            --panel-border: rgba(0, 240, 255, 0.2);
            --header-border: rgba(55, 65, 81, 1);
        }

        body.light-theme {
            --primary-bg: #F1F5F9;
            --secondary-bg: #FFFFFF;
            --accent-blue: #0EA5E9;
            --text-main: #0F172A;
            --text-muted: #64748B;
            --panel-border: rgba(0, 0, 0, 0.1);
            --header-border: rgba(226, 232, 240, 1);
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--primary-bg);
            color: var(--text-main);
            transition: background-color 0.3s, color 0.3s;
            min-height: 100vh;
        }

        /* Article View Styles - Premium Reading Mode */
        #articleContainer {
            scroll-behavior: smooth;
        }
        .article-card-wrapper {
            background-color: var(--secondary-bg);
            border: 1px solid var(--panel-border);
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 10px 30px -10px rgba(0,0,0,0.3);
            margin: 20px auto;
        }
        .article-content {
            line-height: 1.8;
            color: var(--text-main);
            font-size: 1.1rem;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        .article-content p {
            margin-bottom: 1.8rem;
            opacity: 0.9;
        }
        .article-meta {
            font-size: 0.85rem;
            color: var(--text-muted);
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 24px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--panel-border);
        }
        .article-meta span {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .article-title {
            line-height: 1.3;
            letter-spacing: -0.02em;
        }

        .panel {
            background-color: var(--secondary-bg);
            border: 1px solid var(--panel-border);
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            transition: background-color 0.3s, border-color 0.3s;
        }

        header {
            border-bottom: 1px solid var(--header-border);
            transition: border-color 0.3s;
        }

        .btn-scrape {
            background: linear-gradient(135deg, #0075FF 0%, #00F0FF 100%);
            color: #0B1021;
            transition: all 0.3s;
        }

        .btn-scrape:hover {
            transform: translateY(-1px);
            box-shadow: 0 0 15px rgba(0, 240, 255, 0.4);
        }

        .url-input {
            background-color: var(--primary-bg);
            border: 1px solid var(--panel-border);
            color: var(--text-main);
            transition: all 0.3s;
        }

        .url-input:focus {
            border-color: var(--accent-blue);
            outline: none;
            box-shadow: 0 0 0 2px rgba(0, 240, 255, 0.2);
        }

        /* Table Styling */
        .custom-table {
            width: 100%;
            border-collapse: collapse;
        }

        .custom-table th,
        .custom-table td {
            padding: 12px 16px;
            text-align: left;
            border-bottom: 1px solid var(--panel-border);
            font-size: 0.8125rem;
        }

        .custom-table th {
            color: var(--accent-blue);
            background-color: rgba(0, 0, 0, 0.1);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .custom-table tr:hover td {
            background-color: rgba(0, 240, 255, 0.05);
        }

        /* History Items */
        .history-item {
            border-left: 3px solid transparent;
            transition: all 0.2s;
        }

        .history-item:hover {
            background-color: rgba(255, 255, 255, 0.05);
            border-left-color: var(--accent-blue);
        }

        .history-item.active {
            background-color: rgba(0, 240, 255, 0.1);
            border-left-color: var(--accent-blue);
        }

        /* Scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: var(--primary-bg);
        }

        ::-webkit-scrollbar-thumb {
            background: var(--panel-border);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--accent-blue);
        }

        /* Dropdown */
        .dropdown {
            position: relative;
            display: inline-block;
        }

        .dropdown-content {
            display: none;
            position: absolute;
            right: 0;
            top: 100%;
            margin-top: 0.5rem;
            background-color: var(--secondary-bg);
            min-width: 200px;
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.2);
            border: 1px solid var(--panel-border);
            border-radius: 8px;
            z-index: 100;
            overflow: hidden;
        }

        .dropdown.active .dropdown-content {
            display: block;
        }

        .dropdown-item {
            padding: 10px 16px;
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--text-main);
            transition: background-color 0.2s;
            cursor: pointer;
            width: 100%;
            text-align: left;
            font-size: 0.875rem;
        }

        .dropdown-item:hover {
            background-color: rgba(255, 255, 255, 0.05);
        }

        .theme-toggle {
            cursor: pointer;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.2s;
            border: 1px solid var(--panel-border);
        }

        .theme-toggle:hover {
            background-color: rgba(255, 255, 255, 0.05);
            border-color: var(--accent-blue);
        }

        .pagination {
            display: flex;
            gap: 6px;
            justify-content: center;
            align-items: center;
        }

        .page-btn {
            padding: 4px 10px;
            border-radius: 6px;
            background-color: var(--primary-bg);
            border: 1px solid var(--panel-border);
            color: var(--text-main);
            font-size: 0.75rem;
            transition: all 0.2s;
        }

        .page-btn:hover:not(:disabled) {
            border-color: var(--accent-blue);
            color: var(--accent-blue);
        }

        .page-btn.active {
            background-color: var(--accent-blue);
            color: #0B1021;
            border-color: var(--accent-blue);
            font-weight: bold;
        }

        .page-btn:disabled {
            opacity: 0.3;
            cursor: not-allowed;
        }
    </style>
</head>

<body class="p-4 md:p-6">

    <header class="max-w-7xl mx-auto mb-6 flex justify-between items-center pb-4">
        <div class="flex items-center gap-3">
            <div
                class="bg-[var(--accent-blue)] text-[#0B1021] w-10 h-10 rounded-lg flex items-center justify-center font-bold text-xl shadow-[0_0_15px_rgba(0,240,255,0.3)]">
                S
            </div>
            <div>
                <h1 class="text-xl font-bold tracking-tight">Scraper <span class="text-[var(--accent-blue)]">Pro</span>
                </h1>
                <p class="text-[10px] text-[var(--text-muted)] uppercase tracking-widest">{{ __('ui.dashboard') }}</p>
            </div>
        </div>

        <div class="flex items-center gap-4">
            <!-- Theme Toggle -->
            <button id="themeToggle" class="theme-toggle text-[var(--text-muted)]">
                <i class="fa-solid fa-moon dark-icon"></i>
                <i class="fa-solid fa-sun light-icon hidden"></i>
            </button>

            <!-- Profile -->
            <div class="dropdown" id="profileDropdown">
                <button
                    class="focus:outline-none bg-white/5 p-0.5 rounded-full border border-white/10 hover:border-[var(--accent-blue)]/50 transition-all flex items-center justify-center">
                    <div
                        class="w-9 h-9 rounded-full bg-slate-700 overflow-hidden border border-[var(--accent-blue)]/30">
                        @if(auth()->user()->avatar)
                            <img src="{{ auth()->user()->avatar }}" class="w-full h-full object-cover" alt="Avatar">
                        @else
                            <div class="w-full h-full flex items-center justify-center">
                                <i class="fa-solid fa-user text-[var(--text-muted)] text-sm"></i>
                            </div>
                        @endif
                    </div>
                </button>

                <div class="dropdown-content">
                    <div class="px-4 py-3 border-b border-[var(--panel-border)]">
                        <p class="text-xs font-semibold text-[var(--text-main)]">{{ auth()->user()->name }}</p>
                        <p class="text-[10px] text-[var(--text-muted)]">{{ auth()->user()->email }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item text-red-400">
                            <i class="fa-solid fa-right-from-bracket text-xs"></i>
                            <span>{{ __('ui.sign_out') }}</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-6">

        <!-- Left Column: Input & History -->
        <div class="lg:col-span-3 space-y-6">

            <!-- Scraper Input -->
            <div class="panel p-5">
                <h2
                    class="text-sm font-bold text-[var(--text-main)] mb-4 uppercase tracking-wider flex items-center gap-2">
                    <i class="fa-solid fa-magnifying-glass text-[var(--accent-blue)]"></i> Extraction
                </h2>
                <form id="scrapeForm" class="space-y-4">
                    <div>
                        <label
                            class="text-[9px] uppercase tracking-widest text-[var(--text-muted)] mb-1.5 block ml-1">{{ __('ui.url_target') }}</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-[var(--text-muted)] text-xs">
                                <i class="fa-solid fa-globe"></i>
                            </span>
                            <input type="url" id="url" name="url" required
                                class="url-input block w-full pl-9 pr-3 py-2 rounded-lg text-xs h-10"
                                placeholder="https://example.com">
                        </div>
                    </div>

                    <div class="flex gap-2 items-end">
                        <div class="w-14">
                            <label
                                class="text-[9px] uppercase tracking-widest text-[var(--text-muted)] mb-1.5 block text-center">{{ __('ui.depth') }}</label>
                            <input type="number" id="max_depth" name="max_depth" value="0" min="0" max="5"
                                class="url-input block w-full px-1 py-2 rounded-lg text-xs font-bold text-center h-10">
                        </div>
                        <div class="flex-1">
                            <button type="submit"
                                class="btn-scrape w-full font-bold text-xs rounded-lg h-10 uppercase tracking-widest">
                                <i class="fa-solid fa-play mr-2"></i> {{ __('ui.start_scraping') }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- History Sidebar -->
            <div class="panel p-5 flex flex-col h-[500px]">
                <div class="flex justify-between items-center mb-4">
                    <h2
                        class="text-sm font-bold text-[var(--text-main)] uppercase tracking-wider flex items-center gap-2">
                        <i class="fa-solid fa-clock-rotate-left text-[var(--accent-blue)]"></i> {{ __('ui.history') }}
                    </h2>
                    <span
                        class="text-[10px] bg-white/5 border border-white/10 px-2 py-0.5 rounded-full text-[var(--accent-blue)]"
                        id="historyCount">
                        {{ count($history) }}
                    </span>
                </div>

                <div class="flex-1 overflow-y-auto space-y-2 pr-1" id="historyList">
                    @forelse($history as $record)
                        <div class="history-item group cursor-pointer p-3 rounded-lg bg-white/5 text-xs relative"
                            id="history-{{ $record->id }}" data-id="{{ $record->id }}" data-url="{{ $record->url }}"
                            data-title="{{ $record->title }}" data-json='@json($record->data)'>

                            <div class="flex justify-between items-start mb-1">
                                <div class="text-[var(--text-muted)] text-[9px]">
                                    {{ $record->created_at->format('d M, H:i') }}</div>
                                <div class="flex gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                    <button
                                        onclick="event.stopPropagation(); renameHistory({{ $record->id }}, '{{ $record->title ?: $record->url }}')"
                                        class="text-blue-400 hover:text-blue-300">
                                        <i class="fa-solid fa-pen text-[9px]"></i>
                                    </button>
                                    <button onclick="event.stopPropagation(); deleteHistory({{ $record->id }})"
                                        class="text-red-400 hover:text-red-300">
                                        <i class="fa-solid fa-trash text-[9px]"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="text-[var(--text-main)] truncate font-semibold history-title"
                                title="{{ $record->title ?: $record->url }}">
                                {{ $record->title ?: $record->url }}
                            </div>

                            <div class="mt-1 flex items-center justify-between">
                                <span
                                    class="text-[9px] text-[var(--text-muted)] truncate max-w-[120px]">{{ parse_url($record->url, PHP_URL_HOST) }}</span>
                                <span class="text-[9px] font-mono text-[var(--accent-blue)]">
                                    @if(($record->data['contentType'] ?? 'table') === 'article')
                                        Article
                                    @else
                                        {{ isset($record->data['rows']) && is_array($record->data['rows']) ? count($record->data['rows']) : 0 }} rows
                                    @endif
                                </span>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-10 text-[var(--text-muted)] text-xs italic">{{ __('ui.empty_history') }}</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Right Column: Results -->
        <div class="lg:col-span-9">
            <div class="panel p-6 h-full min-h-[600px] flex flex-col">

                <div
                    class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6 pb-4 border-b border-white/5">
                    <div>
                        <h2 class="text-lg font-bold text-[var(--text-main)]">{{ __('ui.results') }}</h2>
                        <div id="currentUrlDisplay"
                            class="text-xs text-[var(--text-muted)] flex items-center gap-2 mt-1">
                            <i class="fa-solid fa-info-circle text-[var(--accent-blue)]/50"></i> {{ __('ui.welcome_instruction') }}
                        </div>
                    </div>
                    <div id="exportActions" class="hidden flex gap-2">
                        <button onclick="exportToCSV()"
                            class="flex items-center gap-2 bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-400 border border-emerald-500/20 px-3 py-1.5 rounded-lg text-xs font-bold transition">
                            <i class="fa-solid fa-file-csv"></i> CSV
                        </button>
                    </div>
                </div>

                <!-- Empty State -->
                <div id="emptyState" class="flex-1 flex flex-col items-center justify-center text-center p-10">
                    <div
                        class="w-20 h-20 rounded-full bg-white/5 flex items-center justify-center mb-4 border border-white/5">
                        <i class="fa-solid fa-database text-3xl text-white/20"></i>
                    </div>
                    <p class="text-[var(--text-muted)] text-sm max-w-xs">Data hasil ekstraksi akan muncul di sini
                        setelah proses selesai.</p>
                </div>

                <!-- Data Container -->
                <div id="dataContainer" class="hidden flex-1 flex flex-col overflow-hidden">
                    <div class="overflow-auto flex-1 rounded-lg border border-white/5 bg-black/20">
                        <table class="custom-table" id="dataTable">
                            <thead id="tableHead"></thead>
                            <tbody id="tableBody"></tbody>
                        </table>
                    </div>

                    <!-- Footer / Pagination -->
                    <div
                        class="mt-4 pt-4 border-t border-white/5 flex flex-col sm:flex-row justify-between items-center gap-4">
                        <div
                            class="text-[10px] text-[var(--text-muted)] uppercase tracking-wider flex items-center gap-3">
                            <span id="rowCountDisplay">0 {{ __('ui.rows_found') }}</span>
                            <span class="w-1 h-1 rounded-full bg-white/20"></span>
                            <span class="text-emerald-500/80 flex items-center gap-1">
                                <i class="fa-solid fa-circle-check"></i> Tersimpan
                            </span>
                        </div>
                    <div id="paginationControls" class="pagination"></div>
                    </div>
                </div>

                <!-- Article Container -->
                <div id="articleContainer" class="hidden flex-1 overflow-y-auto px-4">
                    <div class="max-w-3xl mx-auto article-card-wrapper">
                        <div class="mb-4">
                            <span class="bg-[var(--accent-blue)]/10 text-[var(--accent-blue)] text-[10px] uppercase tracking-widest font-bold px-3 py-1 rounded-full border border-[var(--accent-blue)]/20">
                                <i class="fa-solid fa-book-open mr-1"></i> Reading Mode
                            </span>
                        </div>
                        
                        <h1 class="text-3xl md:text-4xl font-extrabold mb-6 text-[var(--text-main)] article-title" id="articleTitle"></h1>
                        
                        <div class="article-meta" id="articleMeta">
                            <!-- Meta content here -->
                        </div>
                        
                        <div class="article-content" id="articleBodyContent">
                            <!-- Paragraphs here -->
                        </div>
                    </div>
                </div>

            </div>
        </div>

    </main>

    <!-- Loading Overlay -->
    <div id="loadingOverlay"
        class="fixed inset-0 bg-[#0B1021]/90 backdrop-blur-sm z-50 hidden flex-col items-center justify-center">
        <div class="relative w-20 h-20 mb-4">
            <div class="absolute inset-0 border-4 border-[var(--accent-blue)]/20 rounded-full"></div>
            <div class="absolute inset-0 border-4 border-t-[var(--accent-blue)] rounded-full animate-spin"></div>
            <div class="absolute inset-0 flex items-center justify-center">
                <i class="fa-solid fa-rocket text-[var(--accent-blue)] animate-pulse"></i>
            </div>
        </div>
        <p class="text-white font-bold tracking-widest text-xs uppercase animate-pulse">{{ __('ui.processing') }}</p>
        <p class="text-[var(--text-muted)] text-[10px] mt-2">{{ __('ui.processing_sub') }}</p>
    </div>

    <script>
        // --- THEME LOGIC ---
        const themeToggle = document.getElementById('themeToggle');
        const body = document.body;
        const darkIcon = themeToggle.querySelector('.dark-icon');
        const lightIcon = themeToggle.querySelector('.light-icon');

        const savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'light') {
            body.classList.add('light-theme');
            darkIcon.classList.add('hidden');
            lightIcon.classList.remove('hidden');
        }

        themeToggle.addEventListener('click', () => {
            body.classList.toggle('light-theme');
            const isLight = body.classList.contains('light-theme');
            if (isLight) {
                darkIcon.classList.add('hidden');
                lightIcon.classList.remove('hidden');
                localStorage.setItem('theme', 'light');
            } else {
                darkIcon.classList.remove('hidden');
                lightIcon.classList.add('hidden');
                localStorage.setItem('theme', 'dark');
            }
        });

        // --- DROPDOWN LOGIC ---
        const profileDropdown = document.getElementById('profileDropdown');
        const dropdownBtn = profileDropdown.querySelector('button');

        dropdownBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            profileDropdown.classList.toggle('active');
        });

        document.addEventListener('click', () => {
            profileDropdown.classList.remove('active');
        });

        // --- SCRAPER LOGIC ---
        let currentScrapedData = null;
        let currentPage = 1;
        const itemsPerPage = 50;

        document.getElementById('scrapeForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const submitBtn = e.target.querySelector('button[type="submit"]');
            submitBtn.disabled = true;

            const url = document.getElementById('url').value;
            const maxDepth = document.getElementById('max_depth').value;

            showLoading();

            try {
                const response = await fetch('{{ route('scraper.scrape') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ url, max_depth: maxDepth })
                });

                const result = await response.json();

                if (result.success) {
                    renderData(result.data, result.url);
                    refreshHistoryList(result);
                } else {
                    alert('Gagal: ' + result.message);
                }
            } catch (error) {
                alert('Error: ' + error.message);
            } finally {
                hideLoading();
                submitBtn.disabled = false;
            }
        });

        function refreshHistoryList(result) {
            const historyList = document.getElementById('historyList');
            const emptyHistory = historyList.querySelector('.text-center');
            if (emptyHistory) emptyHistory.remove();

            const recordId = result.record_id;
            const rowCount = result.data.contentType === 'article' ? 'Article' : (result.data.rows ? result.data.rows.length + ' rows' : '0 rows');
            const domain = new URL(result.url).hostname;
            const displayTitle = result.data.contentType === 'article' && result.data.rows.title ? result.data.rows.title : result.url;

            const newItem = document.createElement('div');
            newItem.className = 'history-item group cursor-pointer p-3 rounded-lg bg-white/5 text-xs relative active';
            newItem.id = `history-${recordId}`;
            newItem.dataset.id = recordId;
            newItem.dataset.url = result.url;
            newItem.dataset.title = displayTitle;
            newItem.dataset.json = JSON.stringify(result.data);

            newItem.innerHTML = `
                <div class="flex justify-between items-start mb-1">
                    <div class="text-[var(--text-muted)] text-[9px]">${result.created_at}</div>
                    <div class="flex gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                        <button onclick="event.stopPropagation(); renameHistory(${recordId}, '${displayTitle}')" class="text-blue-400 hover:text-blue-300">
                            <i class="fa-solid fa-pen text-[9px]"></i>
                        </button>
                        <button onclick="event.stopPropagation(); deleteHistory(${recordId})" class="text-red-400 hover:text-red-300">
                            <i class="fa-solid fa-trash text-[9px]"></i>
                        </button>
                    </div>
                </div>
                <div class="text-[var(--text-main)] truncate font-semibold history-title" title="${displayTitle}">${displayTitle}</div>
                <div class="mt-1 flex items-center justify-between">
                    <span class="text-[9px] text-[var(--text-muted)] truncate max-w-[120px]">${domain}</span>
                    <span class="text-[9px] font-mono text-[var(--accent-blue)]">${rowCount}</span>
                </div>
            `;

            // Remove active class from others
            document.querySelectorAll('.history-item').forEach(el => el.classList.remove('active'));

            historyList.prepend(newItem);

            const countEl = document.getElementById('historyCount');
            countEl.innerText = parseInt(countEl.innerText) + 1;
        }

        // Delegate History Clicks
        document.getElementById('historyList').addEventListener('click', function (e) {
            const item = e.target.closest('.history-item');
            if (!item || e.target.closest('button')) return;

            // Update UI Active State
            document.querySelectorAll('.history-item').forEach(el => el.classList.remove('active'));
            item.classList.add('active');

            const data = JSON.parse(item.dataset.json);
            const url = item.dataset.url;
            const title = item.dataset.title;

            renderData(data, url, title);
        });

        async function deleteHistory(id) {
            if (!confirm('Hapus riwayat ini?')) return;

            try {
                const response = await fetch(`/scraped-data/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    }
                });

                if ((await response.json()).success) {
                    document.getElementById(`history-${id}`).remove();
                    document.getElementById('historyCount').innerText = parseInt(document.getElementById('historyCount').innerText) - 1;
                    document.getElementById('emptyState').classList.remove('hidden');
                    document.getElementById('dataContainer').classList.add('hidden');
                }
            } catch (error) { alert('Error: ' + error.message); }
        }

        async function renameHistory(id, currentName) {
            const newTitle = prompt('Nama baru:', currentName);
            if (!newTitle) return;

            try {
                const response = await fetch(`/scraped-data/${id}`, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ title: newTitle })
                });

                const result = await response.json();
                if (result.success) {
                    const item = document.getElementById(`history-${id}`);
                    item.querySelector('.history-title').innerText = result.title;
                    item.dataset.title = result.title;
                }
            } catch (error) { alert('Error: ' + error.message); }
        }

        function renderData(data, url, title = '', page = 1) {
            currentScrapedData = data;
            currentPage = page;

            document.getElementById('emptyState').classList.add('hidden');
            
            const contentType = data.contentType || 'table';
            const dataContainer = document.getElementById('dataContainer');
            const articleContainer = document.getElementById('articleContainer');
            const exportActions = document.getElementById('exportActions');

            if (contentType === 'article') {
                dataContainer.classList.add('hidden');
                articleContainer.classList.remove('hidden');
                exportActions.classList.add('hidden');

                const article = data.rows; // Data artikel ada di rows
                document.getElementById('articleTitle').innerText = article.title;
                document.getElementById('articleMeta').innerHTML = `
                    <span><i class="fa-solid fa-user mr-1"></i> ${article.author}</span>
                    <span><i class="fa-solid fa-calendar mr-1"></i> ${article.date}</span>
                    <span><i class="fa-solid fa-link mr-1"></i> <a href="${url}" target="_blank" class="hover:underline">Sumber Asli</a></span>
                `;
                
                const bodyHtml = article.content.map(p => `<p>${p}</p>`).join('');
                document.getElementById('articleBodyContent').innerHTML = bodyHtml || '<p class="italic text-slate-500">Konten teks tidak ditemukan atau terlalu pendek.</p>';
                
                // Scroll ke atas saat ganti artikel
                articleContainer.scrollTop = 0;
                
            } else {
                dataContainer.classList.remove('hidden');
                articleContainer.classList.add('hidden');
                exportActions.classList.remove('hidden');

                const headers = data.headers || [];
                const rows = data.rows || [];
                
                const totalRows = rows.length;
                const totalPages = Math.ceil(totalRows / itemsPerPage);
                const startIndex = (currentPage - 1) * itemsPerPage;
                const paginatedRows = rows.slice(startIndex, startIndex + itemsPerPage);

                // Headers
                const thead = document.getElementById('tableHead');
                thead.innerHTML = '<tr>' + headers.map(h => `<th>${h}</th>`).join('') + '</tr>';

                // Body
                const tbody = document.getElementById('tableBody');
                if (rows.length === 0) {
                    tbody.innerHTML = `<tr><td colspan="${headers.length || 1}" class="text-center py-10 text-[var(--text-muted)] italic">Tidak ada data ditemukan.</td></tr>`;
                } else {
                    tbody.innerHTML = paginatedRows.map(row => {
                        return '<tr>' + Object.values(row).map(val => {
                            let display = val === null || val === undefined ? '-' : val;
                            if (typeof display === 'object') display = JSON.stringify(display);
                            if (String(display).length > 80) display = String(display).substring(0, 80) + '...';
                            return `<td>${display}</td>`;
                        }).join('') + '</tr>';
                    }).join('');
                }

                document.getElementById('rowCountDisplay').innerText = `${totalRows} {{ __('ui.rows_found') }}`;
                renderPagination(totalPages, url, title);
            }

            let displayTitle = title && title !== 'null' ? title : url;
            document.getElementById('currentUrlDisplay').innerHTML = `
                <div class="flex items-center gap-2">
                    <span class="font-bold text-[var(--text-main)] truncate max-w-[300px]">${displayTitle}</span>
                    <a href="${url}" target="_blank" class="text-blue-400 hover:underline"><i class="fa-solid fa-external-link text-[10px]"></i></a>
                </div>
            `;
        }

        function renderPagination(totalPages, url, title) {
            const container = document.getElementById('paginationControls');
            if (totalPages <= 1) { container.innerHTML = ''; return; }

            let html = `<button class="page-btn" ${currentPage === 1 ? 'disabled' : ''} onclick="renderData(currentScrapedData, '${url}', '${title}', ${currentPage - 1})"><i class="fa-solid fa-chevron-left"></i></button>`;

            let start = Math.max(1, currentPage - 1);
            let end = Math.min(totalPages, start + 2);
            if (end - start < 2) start = Math.max(1, end - 2);

            for (let i = start; i <= end; i++) {
                html += `<button class="page-btn ${i === currentPage ? 'active' : ''}" onclick="renderData(currentScrapedData, '${url}', '${title}', ${i})">${i}</button>`;
            }

            html += `<button class="page-btn" ${currentPage === totalPages ? 'disabled' : ''} onclick="renderData(currentScrapedData, '${url}', '${title}', ${currentPage + 1})"><i class="fa-solid fa-chevron-right"></i></button>`;
            container.innerHTML = html;
        }

        function exportToCSV() {
            if (!currentScrapedData || !currentScrapedData.rows) return;
            const headers = currentScrapedData.headers;
            const rows = currentScrapedData.rows;
            let csv = headers.join(',') + '\n';
            rows.forEach(row => {
                csv += Object.values(row).map(v => `"${String(v).replace(/"/g, '""')}"`).join(',') + '\n';
            });
            const blob = new Blob([csv], { type: 'text/csv' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `scrape_${new Date().getTime()}.csv`;
            a.click();
        }

        function showLoading() { document.getElementById('loadingOverlay').classList.remove('hidden'); document.getElementById('loadingOverlay').classList.add('flex'); }
        function hideLoading() { document.getElementById('loadingOverlay').classList.add('hidden'); document.getElementById('loadingOverlay').classList.remove('flex'); }
    </script>
</body>

</html>