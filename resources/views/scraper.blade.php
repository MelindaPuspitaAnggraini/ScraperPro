<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Web Scraper - Astronot Biru</title>
    <!-- CSS & Frameworks -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap');

        :root {
            --primary-bg: #0B1021;
            --secondary-bg: #141C3A;
            --accent-blue: #00F0FF;
            --accent-blue-dim: rgba(0, 240, 255, 0.2);
            --text-main: #E2E8F0;
            --text-muted: #94A3B8;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--primary-bg);
            color: var(--text-main);
            background-image: 
                radial-gradient(circle at 15% 50%, rgba(20, 28, 58, 1) 0%, transparent 50%),
                radial-gradient(circle at 85% 30%, rgba(0, 240, 255, 0.05) 0%, transparent 50%);
            background-attachment: fixed;
            min-height: 100vh;
        }

        /* Glassmorphism utility */
        .glass-panel {
            background: rgba(20, 28, 58, 0.6);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.05);
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.3);
            border-radius: 20px;
        }

        .glass-panel-light {
            background: rgba(30, 41, 59, 0.4);
            border: 1px solid rgba(0, 240, 255, 0.1);
            border-radius: 12px;
        }

        /* Animations */
        @keyframes float {
            0% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-15px) rotate(2deg); }
            100% { transform: translateY(0px) rotate(0deg); }
        }

        .astronaut-float {
            animation: float 6s ease-in-out infinite;
        }

        @keyframes pulse-glow {
            0% { box-shadow: 0 0 0 0 rgba(0, 240, 255, 0.4); }
            70% { box-shadow: 0 0 0 10px rgba(0, 240, 255, 0); }
            100% { box-shadow: 0 0 0 0 rgba(0, 240, 255, 0); }
        }

        .btn-scrape {
            background: linear-gradient(135deg, #0075FF 0%, #00F0FF 100%);
            color: #000;
            font-weight: 700;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            z-index: 1;
        }

        .btn-scrape:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -10px var(--accent-blue);
        }

        .btn-scrape::before {
            content: '';
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            background: linear-gradient(135deg, #00F0FF 0%, #0075FF 100%);
            z-index: -1;
            transition: opacity 0.3s ease;
            opacity: 0;
        }

        .btn-scrape:hover::before {
            opacity: 1;
        }

        /* Input styling */
        .url-input {
            background: rgba(15, 23, 42, 0.8);
            border: 2px solid rgba(0, 240, 255, 0.2);
            color: white;
            transition: all 0.3s ease;
        }

        .url-input:focus {
            border-color: var(--accent-blue);
            box-shadow: 0 0 15px rgba(0, 240, 255, 0.1);
            outline: none;
        }

        .url-input::placeholder {
            color: rgba(148, 163, 184, 0.5);
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        ::-webkit-scrollbar-track {
            background: var(--primary-bg); 
        }
        ::-webkit-scrollbar-thumb {
            background: #1e293b; 
            border-radius: 10px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #334155; 
        }

        /* Table Styling */
        .modern-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 8px;
            margin-top: -8px;
        }

        .modern-table th {
            background: rgba(15, 23, 42, 0.8);
            color: var(--accent-blue);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.05em;
            padding: 1rem;
            text-align: left;
            border-bottom: 2px solid rgba(0, 240, 255, 0.2);
        }

        .modern-table td {
            background: rgba(30, 41, 59, 0.4);
            padding: 1rem;
            color: #cbd5e1;
            font-size: 0.875rem;
            border-top: 1px solid rgba(255,255,255,0.02);
            border-bottom: 1px solid rgba(255,255,255,0.02);
            transition: all 0.2s ease;
        }
        
        .modern-table tr:hover td {
            background: rgba(30, 41, 59, 0.8);
            color: white;
        }

        .modern-table td:first-child {
            border-top-left-radius: 8px;
            border-bottom-left-radius: 8px;
            border-left: 1px solid rgba(255,255,255,0.02);
        }

        .modern-table td:last-child {
            border-top-right-radius: 8px;
            border-bottom-right-radius: 8px;
            border-right: 1px solid rgba(255,255,255,0.02);
        }

        /* Loading Overlay */
        #loadingOverlay {
            backdrop-filter: blur(8px);
            background: rgba(11, 16, 33, 0.8);
        }

        .loader-ring {
            width: 80px;
            height: 80px;
            border: 4px solid transparent;
            border-top-color: var(--accent-blue);
            border-left-color: var(--accent-blue);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* History items */
        .history-item {
            border-left: 2px solid transparent;
            transition: all 0.2s ease;
        }
        .history-item:hover {
            background: rgba(255, 255, 255, 0.03);
            border-left-color: var(--accent-blue);
            transform: translateX(4px);
        }

        .badge {
            background: rgba(0, 240, 255, 0.1);
            color: var(--accent-blue);
            border: 1px solid rgba(0, 240, 255, 0.2);
        }
    </style>
</head>
<body class="p-4 md:p-8">

    <!-- Navbar / Header -->
    <header class="max-w-6xl mx-auto mb-10 flex flex-col md:flex-row items-center justify-between relative z-10">
        <div class="flex items-center gap-4 mb-4 md:mb-0">
            <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-blue-500 to-cyan-400 flex items-center justify-center shadow-[0_0_15px_rgba(0,240,255,0.5)]">
                <i class="fa-solid fa-user-astronaut text-2xl text-gray-900"></i>
            </div>
            <div>
                <h1 class="text-2xl font-bold text-white tracking-tight">Astro<span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-400 to-cyan-300">Scraper</span></h1>
                <p class="text-sm text-cyan-500/70">Universal Web Data Extractor</p>
            </div>
        </div>
        <div class="text-sm text-slate-400 flex items-center gap-2 bg-slate-800/50 px-4 py-2 rounded-full border border-slate-700">
            <div class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></div>
            System Online
        </div>
    </header>

    <main class="max-w-6xl mx-auto grid grid-cols-1 lg:grid-cols-3 gap-8 relative z-10">
        
        <!-- Left Column: Controls & Input -->
        <div class="lg:col-span-1 space-y-6">
            
            <!-- Main Scraping Card -->
            <div class="glass-panel p-6 relative overflow-hidden">
                <!-- Decorative elements -->
                <div class="absolute -top-24 -right-24 w-48 h-48 bg-cyan-500/10 rounded-full blur-3xl"></div>
                
                <h2 class="text-xl font-semibold text-white mb-6 flex items-center gap-2">
                    <i class="fa-solid fa-satellite-dish text-cyan-400"></i> Target Acquisition
                </h2>

                <form id="scrapeForm" class="space-y-5">
                    <div>
                        <label for="url" class="block text-sm font-medium text-slate-300 mb-2">Target URL</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fa-solid fa-link text-slate-500"></i>
                            </div>
                            <input type="url" id="url" name="url" required
                                class="url-input block w-full pl-10 pr-3 py-3 rounded-xl text-sm"
                                placeholder="https://example.com">
                        </div>
                        <p class="mt-2 text-xs text-slate-500"><i class="fa-solid fa-circle-info mr-1"></i>Masukkan link web apapun</p>
                    </div>

                    <button type="submit" class="btn-scrape w-full py-3.5 rounded-xl flex items-center justify-center gap-2 shadow-lg">
                        <i class="fa-solid fa-meteor"></i> Initiate Scrape Sequence
                    </button>
                </form>
            </div>

            <!-- History Panel -->
            <div class="glass-panel p-6 flex flex-col h-[calc(100vh-450px)] min-h-[300px]">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-lg font-semibold text-white flex items-center gap-2">
                        <i class="fa-solid fa-clock-rotate-left text-cyan-400"></i> Mission Logs
                    </h2>
                    <span class="badge text-xs px-2 py-1 rounded-md">{{ count($history) }} Records</span>
                </div>
                
                <div class="flex-1 overflow-y-auto pr-2 space-y-3" id="historyList">
                    @forelse($history as $record)
                        <div class="history-item cursor-pointer bg-slate-800/40 p-3 rounded-lg border border-slate-700/50" 
                             onclick="loadHistoryData({{ $record->id }}, {{ json_encode($record->data) }})">
                            <div class="text-xs text-slate-400 mb-1 flex justify-between">
                                <span>{{ $record->created_at->format('d M Y, H:i') }}</span>
                                <i class="fa-solid fa-chevron-right text-slate-600"></i>
                            </div>
                            <div class="text-sm text-cyan-300 truncate" title="{{ $record->url }}">
                                {{ $record->url }}
                            </div>
                            <div class="mt-2 text-xs text-slate-500 flex items-center gap-1">
                                <i class="fa-solid fa-database"></i> 
                                {{ isset($record->data['rows']) ? count($record->data['rows']) : 0 }} baris data
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-10 text-slate-500 flex flex-col items-center">
                            <i class="fa-solid fa-ghost text-4xl mb-3 opacity-20"></i>
                            <p class="text-sm">Belum ada riwayat misi.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Right Column: Data View -->
        <div class="lg:col-span-2">
            <div class="glass-panel p-6 h-full min-h-[600px] flex flex-col relative">
                
                <div class="flex justify-between items-center mb-6 border-b border-slate-700/50 pb-4">
                    <div>
                        <h2 class="text-xl font-semibold text-white flex items-center gap-2">
                            <i class="fa-solid fa-table-list text-cyan-400"></i> Data Telemetry
                        </h2>
                        <p id="currentUrlDisplay" class="text-sm text-slate-400 mt-1 truncate max-w-md">Menunggu target data...</p>
                    </div>
                    
                    <div id="exportTools" class="hidden flex gap-2">
                        <button onclick="alert('Fitur download CSV segera hadir!')" class="glass-panel-light px-3 py-2 text-sm text-white hover:bg-slate-700 transition flex items-center gap-2" title="Download CSV">
                            <i class="fa-solid fa-file-csv text-green-400"></i>
                        </button>
                    </div>
                </div>

                <!-- Empty State (Astronaut Illustration) -->
                <div id="emptyState" class="flex-1 flex flex-col items-center justify-center text-center p-8">
                    <div class="relative w-48 h-48 mb-6 astronaut-float">
                        <!-- CSS drawn generic astronaut-like blob for demo -->
                        <div class="absolute inset-0 bg-blue-500/20 rounded-full blur-xl"></div>
                        <i class="fa-solid fa-user-astronaut text-8xl text-cyan-400 drop-shadow-[0_0_15px_rgba(0,240,255,0.5)]"></i>
                        <div class="absolute top-0 right-0 text-yellow-400 text-2xl animate-pulse"><i class="fa-solid fa-star"></i></div>
                        <div class="absolute bottom-4 left-0 text-blue-300 text-xl"><i class="fa-solid fa-moon"></i></div>
                    </div>
                    <h3 class="text-2xl font-bold text-white mb-2">Ruang Hampa</h3>
                    <p class="text-slate-400 max-w-md">Sistem standby. Masukkan URL target di panel kiri untuk memulai ekstraksi data otomatis, atau pilih log dari riwayat misi.</p>
                </div>

                <!-- Data Table Container -->
                <div id="dataContainer" class="hidden flex-1 flex flex-col overflow-hidden">
                    <div class="overflow-x-auto overflow-y-auto flex-1 custom-scrollbar">
                        <table class="modern-table" id="dataTable">
                            <thead id="tableHead">
                                <!-- Headers injected via JS -->
                            </thead>
                            <tbody id="tableBody">
                                <!-- Rows injected via JS -->
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4 pt-4 border-t border-slate-700/50 text-sm text-slate-400 flex justify-between items-center">
                        <span id="rowCountDisplay">0 records found</span>
                        <span class="text-xs text-green-400"><i class="fa-solid fa-check-circle"></i> Data tersimpan di database</span>
                    </div>
                </div>

            </div>
        </div>

    </main>

    <!-- Loading Overlay -->
    <div id="loadingOverlay" class="fixed inset-0 z-50 hidden flex-col items-center justify-center">
        <div class="loader-ring mb-6"></div>
        <h2 class="text-2xl font-bold text-white mb-2 tracking-widest uppercase">Mengekstraksi Data</h2>
        <p class="text-cyan-400 animate-pulse">Menganalisis struktur kosmik website...</p>
    </div>

    <script>
        document.getElementById('scrapeForm').addEventListener('submit', async function(e) {
            e.submitter.disabled = true;
            e.preventDefault();
            
            const url = document.getElementById('url').value;
            if(!url) return;

            showLoading();

            try {
                const response = await fetch('{{ route('scraper.scrape') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ url: url })
                });

                const result = await response.json();

                if(result.success) {
                    renderData(result.data, result.url);
                    // Reload untuk mengupdate history list (simple way)
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000); // Tunggu sebentar agar user lihat datanya dulu
                } else {
                    alert('Misi Gagal: ' + result.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Terjadi anomali pada sistem: ' + error.message);
            } finally {
                hideLoading();
                e.submitter.disabled = false;
            }
        });

        function loadHistoryData(id, dataObj) {
            // Find the URL from the clicked element
            const items = document.querySelectorAll('.history-item');
            let targetUrl = "History Data";
            items.forEach(item => {
                if(item.getAttribute('onclick').includes(id)) {
                    targetUrl = item.querySelector('.truncate').innerText;
                }
            });
            
            renderData(dataObj, targetUrl);
        }

        function renderData(data, url) {
            document.getElementById('emptyState').classList.add('hidden');
            document.getElementById('dataContainer').classList.remove('hidden');
            document.getElementById('exportTools').classList.remove('hidden');
            
            document.getElementById('currentUrlDisplay').innerHTML = `<i class="fa-solid fa-link mr-1"></i> <a href="${url}" target="_blank" class="text-cyan-400 hover:underline">${url}</a>`;

            const headers = data.headers || [];
            const rows = data.rows || [];

            // Render Headers
            const thead = document.getElementById('tableHead');
            thead.innerHTML = '<tr>' + headers.map(h => `<th>${h}</th>`).join('') + '</tr>';

            // Render Rows
            const tbody = document.getElementById('tableBody');
            if (rows.length === 0) {
                tbody.innerHTML = `<tr><td colspan="${headers.length || 1}" class="text-center py-8 text-slate-500">Tidak ada struktur data yang dapat dikenali.</td></tr>`;
            } else {
                tbody.innerHTML = rows.map(row => {
                    return '<tr>' + headers.map(h => {
                        let val = row[h] || '';
                        if(typeof val === 'object') val = JSON.stringify(val);
                        // Truncate long text
                        if(val.length > 100) val = val.substring(0, 100) + '...';
                        return `<td>${val}</td>`;
                    }).join('') + '</tr>';
                }).join('');
            }

            document.getElementById('rowCountDisplay').innerText = `${rows.length} entri data terekstrak`;
        }

        function showLoading() {
            document.getElementById('loadingOverlay').classList.remove('hidden');
            document.getElementById('loadingOverlay').classList.add('flex');
        }

        function hideLoading() {
            document.getElementById('loadingOverlay').classList.add('hidden');
            document.getElementById('loadingOverlay').classList.remove('flex');
        }
    </script>
</body>
</html>
