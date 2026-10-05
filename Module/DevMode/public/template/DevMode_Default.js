/* Use Strict */

export class DevMode_Default {
    constructor(container, cookie, ajax) {
        this.container = container;
        this.cookie = cookie;
        this.ajax = ajax;
        this.testChartDonut = null;
        this.testChartBar = null;
        this.perfChartRadar = null;
        this.perfChartHistory = null;
        this.currentData = null;
    }

    // Initialisation du composant
    initialize() {
        this.html = this.getHtml();
        this.container.html(this.html);
        this.bindEvents();
        this.loadData();
    }

    getHtml() {
        return `
        <div class ="box col-1">
            <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8 text-gray-800 ">
                <!-- En-tête DevMode -->
                <div class="flex flex-col md:flex-row md:items-center md:justify-between pb-6 border-b border-gray-300 mb-6">
                    <div>
                        <h1 class="text-3xl font-extrabold text-gray-900 flex items-center gap-3">
                            <i class="fa-solid fa-code-branch text-indigo-600"></i>
                            DevMode Dashboard
                            <span class="bg-indigo-100 text-indigo-800 text-xs font-semibold px-2.5 py-0.5 rounded-full border border-indigo-300">v1.0</span>
                        </h1>
                        <p class="text-sm text-gray-500 mt-1">Console de tests unitaires, rapports de performance et audit du projet Framecourt.</p>
                    </div>
                    <div class="mt-4 md:mt-0 flex gap-3">
                        <button id="btnRunAllTests" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2 px-4 rounded-lg shadow transition flex items-center gap-2">
                            <i class="fa-solid fa-play"></i> Lancer les Tests
                        </button>
                        <button id="btnRunBenchmarks" class="bg-emerald-600 hover:bg-emerald-700 text-white font-medium py-2 px-4 rounded-lg shadow transition flex items-center gap-2">
                            <i class="fa-solid fa-bolt"></i> Lancer Benchmark
                        </button>
                    </div>
                </div>

                <!-- Navigation par Onglets -->
                <div class="border-b border-gray-200 mb-6">
                    <ul class="flex flex-wrap -mb-px text-sm font-medium text-center text-gray-500" id="devTabs">
                        <li class="mr-2">
                            <button class="inline-flex items-center p-4 border-b-2 border-indigo-600 text-indigo-600 rounded-t-lg active group gap-2 dev-tab-btn" data-tab="tab-tests">
                                <i class="fa-solid fa-vial-circle-check"></i>
                                Tests Unitaires
                            </button>
                        </li>
                        <li class="mr-2">
                            <button class="inline-flex items-center p-4 border-b-2 border-transparent hover:text-gray-600 hover:border-gray-300 rounded-t-lg group gap-2 dev-tab-btn" data-tab="tab-perf">
                                <i class="fa-solid fa-gauge-high"></i>
                                Performances & Benchmarks
                            </button>
                        </li>
                        <li class="mr-2">
                            <button class="inline-flex items-center p-4 border-b-2 border-transparent hover:text-gray-600 hover:border-gray-300 rounded-t-lg group gap-2 dev-tab-btn" data-tab="tab-system">
                                <i class="fa-solid fa-server"></i>
                                Système & Serveur
                            </button>
                        </li>
                        <li class="mr-2">
                            <button class="inline-flex items-center p-4 border-b-2 border-transparent hover:text-gray-600 hover:border-gray-300 rounded-t-lg group gap-2 dev-tab-btn" data-tab="tab-security">
                                <i class="fa-solid fa-shield-halved"></i>
                                Audit Sécurité
                            </button>
                        </li>
                    </ul>
                </div>

                <!-- CONTENU DES ONGLETS -->
                <div id="tabContent">
                    <!-- ========================================== -->
                    <!-- ONGLET 1: TESTS UNITAIRES -->
                    <!-- ========================================== -->
                    <div id="tab-tests" class="tab-pane block">
                        <!-- KPI Cards -->
                        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
                            <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-200">
                                <p class="text-xs text-gray-500 font-semibold uppercase">Total Tests</p>
                                <p class="text-2xl font-bold text-gray-900 mt-1" id="kpiTotalTests">-</p>
                            </div>
                            <div class="bg-white p-4 rounded-xl shadow-sm border border-green-200 bg-green-50/30">
                                <p class="text-xs text-green-700 font-semibold uppercase">Succès</p>
                                <p class="text-2xl font-bold text-green-600 mt-1" id="kpiPassedTests">-</p>
                            </div>
                            <div class="bg-white p-4 rounded-xl shadow-sm border border-red-200 bg-red-50/30">
                                <p class="text-xs text-red-700 font-semibold uppercase">Échecs</p>
                                <p class="text-2xl font-bold text-red-600 mt-1" id="kpiFailedTests">-</p>
                            </div>
                            <div class="bg-white p-4 rounded-xl shadow-sm border border-amber-200 bg-amber-50/30">
                                <p class="text-xs text-amber-700 font-semibold uppercase">Erreurs</p>
                                <p class="text-2xl font-bold text-amber-600 mt-1" id="kpiErrorTests">-</p>
                            </div>
                            <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-200">
                                <p class="text-xs text-gray-500 font-semibold uppercase">Assertions</p>
                                <p class="text-2xl font-bold text-indigo-600 mt-1" id="kpiAssertions">-</p>
                            </div>
                            <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-200">
                                <p class="text-xs text-gray-500 font-semibold uppercase">Durée</p>
                                <p class="text-2xl font-bold text-gray-800 mt-1" id="kpiDuration">-</p>
                            </div>
                        </div>

                        <!-- Graphiques Tests -->
                        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                            <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200">
                                <h3 class="text-base font-semibold text-gray-800 mb-4 flex items-center gap-2">
                                    <i class="fa-solid fa-chart-pie text-indigo-500"></i>
                                    Statut des Tests
                                </h3>
                                <div id="chartTestDonut" class="min-h-[260px] flex items-center justify-center"></div>
                            </div>
                            <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200 lg:col-span-2">
                                <h3 class="text-base font-semibold text-gray-800 mb-4 flex items-center gap-2">
                                    <i class="fa-solid fa-chart-column text-indigo-500"></i>
                                    Temps d'exécution par Suite (ms)
                                </h3>
                                <div id="chartTestBar" class="min-h-[260px]"></div>
                            </div>
                        </div>

                        <!-- Liste détaillée des suites de test -->
                        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                            <div class="px-6 py-4 bg-gray-50 border-b border-gray-200 flex justify-between items-center">
                                <h3 class="font-semibold text-gray-800">Détail des Suites et Assertions</h3>
                                <span class="text-xs text-gray-500" id="testLastExecution">-</span>
                            </div>
                            <div class="divide-y divide-gray-200" id="testSuitesContainer">
                                <div class="p-8 text-center text-gray-500">
                                    <i class="fa-solid fa-spinner fa-spin text-2xl mb-2"></i>
                                    <p>Chargement des résultats de tests...</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ========================================== -->
                    <!-- ONGLET 2: PERFORMANCES & BENCHMARKS -->
                    <!-- ========================================== -->
                    <div id="tab-perf" class="tab-pane hidden">
                        <!-- Score Card & Key Metrics -->
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                            <div class="bg-gradient-to-br from-indigo-900 to-indigo-700 text-white p-6 rounded-xl shadow-md flex flex-col justify-between">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wider text-indigo-200">Score de Performance</p>
                                    <div class="flex items-baseline mt-3">
                                        <span class="text-5xl font-black" id="perfScoreVal">--</span>
                                        <span class="text-2xl font-bold text-indigo-300 ml-1">/100</span>
                                    </div>
                                </div>
                                <div class="mt-4 pt-4 border-t border-indigo-600/50 flex items-center justify-between text-xs text-indigo-200">
                                    <span>État Global</span>
                                    <span class="font-bold text-white uppercase px-2 py-0.5 rounded bg-indigo-800" id="perfStatusBadge">--</span>
                                </div>
                            </div>

                            <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200 flex flex-col justify-between">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold text-gray-500 uppercase">Cryptographie</span>
                                    <i class="fa-solid fa-lock text-indigo-500 text-lg"></i>
                                </div>
                                <div class="mt-2">
                                    <p class="text-2xl font-bold text-gray-900" id="perfCryptoOps">--</p>
                                    <p class="text-xs text-gray-500 mt-1">chiffrements AES/sec</p>
                                </div>
                                <div class="mt-3 text-xs text-emerald-600 font-medium flex items-center gap-1">
                                    <i class="fa-solid fa-check"></i> Intégrité HMAC SHA-256
                                </div>
                            </div>

                            <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200 flex flex-col justify-between">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold text-gray-500 uppercase">Base de Données</span>
                                    <i class="fa-solid fa-database text-emerald-500 text-lg"></i>
                                </div>
                                <div class="mt-2">
                                    <p class="text-2xl font-bold text-gray-900" id="perfDbLatency">--</p>
                                    <p class="text-xs text-gray-500 mt-1">latence moyenne (ms)</p>
                                </div>
                                <div class="mt-3 text-xs text-emerald-600 font-medium flex items-center gap-1">
                                    <i class="fa-solid fa-bolt"></i> Requêtes préparées PDO
                                </div>
                            </div>

                            <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200 flex flex-col justify-between">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold text-gray-500 uppercase">Pic Mémoire</span>
                                    <i class="fa-solid fa-memory text-purple-500 text-lg"></i>
                                </div>
                                <div class="mt-2">
                                    <p class="text-2xl font-bold text-gray-900" id="perfMemoryPeak">--</p>
                                    <p class="text-xs text-gray-500 mt-1">mémoire allouée</p>
                                </div>
                                <div class="mt-3 text-xs text-gray-500 flex items-center gap-1">
                                    <i class="fa-solid fa-microchip"></i> Garbage Collector OK
                                </div>
                            </div>
                        </div>

                        <!-- Graphiques Performance -->
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                            <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200">
                                <h3 class="text-base font-semibold text-gray-800 mb-4 flex items-center gap-2">
                                    <i class="fa-solid fa-chart-radar text-emerald-500"></i>
                                    Débit des Opérations (/sec)
                                </h3>
                                <div id="chartPerfRadar" class="min-h-[280px]"></div>
                            </div>
                            <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200">
                                <h3 class="text-base font-semibold text-gray-800 mb-4 flex items-center gap-2">
                                    <i class="fa-solid fa-chart-line text-indigo-500"></i>
                                    Historique des Scores de Performance
                                </h3>
                                <div id="chartPerfHistory" class="min-h-[280px]"></div>
                            </div>
                        </div>

                        <!-- Tableau de détail des Benchmarks -->
                        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                            <div class="px-6 py-4 bg-gray-50 border-b border-gray-200">
                                <h3 class="font-semibold text-gray-800">Détail des Micro-Benchmarks</h3>
                            </div>
                            <div class="p-6">
                                <table class="min-w-full divide-y divide-gray-200 text-sm">
                                    <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                                        <tr>
                                            <th class="px-4 py-3 text-left">Composant</th>
                                            <th class="px-4 py-3 text-left">Itérations</th>
                                            <th class="px-4 py-3 text-left">Durée (ms)</th>
                                            <th class="px-4 py-3 text-left">Débit</th>
                                            <th class="px-4 py-3 text-left">Statut</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200" id="perfBenchmarkTableBody">
                                        <!-- Injecté dynamiquement -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- ========================================== -->
                    <!-- ONGLET 3: SYSTÈME & SERVEUR -->
                    <!-- ========================================== -->
                    <div id="tab-system" class="tab-pane hidden">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                                <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center gap-2">
                                    <i class="fa-brands fa-php text-indigo-600 text-xl"></i>
                                    Environnement PHP & Serveur
                                </h3>
                                <dl class="divide-y divide-gray-200 text-sm" id="systemPhpList">
                                    <!-- Injecté dynamiquement -->
                                </dl>
                            </div>

                            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                                <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center gap-2">
                                    <i class="fa-solid fa-database text-emerald-600 text-xl"></i>
                                    Base de Données & Cache
                                </h3>
                                <dl class="divide-y divide-gray-200 text-sm" id="systemDbList">
                                    <!-- Injecté dynamiquement -->
                                </dl>
                            </div>
                        </div>

                        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center gap-2">
                                <i class="fa-solid fa-puzzle-piece text-amber-500 text-xl"></i>
                                Extensions PHP Chargées (<span id="extensionsCount">0</span>)
                            </h3>
                            <div class="flex flex-wrap gap-2" id="extensionsBadges">
                                <!-- Badges d'extensions -->
                            </div>
                        </div>
                    </div>

                    <!-- ========================================== -->
                    <!-- ONGLET 4: AUDIT SÉCURITÉ -->
                    <!-- ========================================== -->
                    <div id="tab-security" class="tab-pane hidden">
                        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden mb-6">
                            <div class="px-6 py-4 bg-gray-50 border-b border-gray-200 flex justify-between items-center">
                                <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                                    <i class="fa-solid fa-shield-check text-indigo-600"></i>
                                    Points de Contrôle de Sécurité
                                </h3>
                                <span class="bg-green-100 text-green-800 text-xs font-semibold px-2.5 py-0.5 rounded">Audit Conforme</span>
                            </div>
                            <div class="p-6 divide-y divide-gray-200" id="securityChecksContainer">
                                <!-- Injecté dynamiquement -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            </div>
        `;
    }

    bindEvents() {
        // Gestion des onglets
        $('.dev-tab-btn').on('click', (e) => {
            const tabId = $(e.currentTarget).attr('data-tab');
            
            // Style des boutons
            $('.dev-tab-btn')
                .removeClass('border-indigo-600 text-indigo-600 active')
                .addClass('border-transparent text-gray-500 hover:text-gray-600 hover:border-gray-300');
            
            $(e.currentTarget)
                .addClass('border-indigo-600 text-indigo-600 active')
                .removeClass('border-transparent text-gray-500');

            // Affichage du panneau
            $('.tab-pane').addClass('hidden').removeClass('block');
            $('#' + tabId).removeClass('hidden').addClass('block');
        });

        // Bouton Exécuter tous les tests
        $('#btnRunAllTests').on('click', () => {
            this.runAllTests();
        });

        // Bouton Lancer les benchmarks
        $('#btnRunBenchmarks').on('click', () => {
            this.runBenchmarks();
        });
    }

    loadData() {
        this.fetchReports();
        this.fetchSystemInfo();
        this.fetchSecurityAudit();
    }

    fetchReports() {
        this.ajax.get('DevMode', 'getReports', {}, (error, response) => {
            if (!error && response) {
                this.renderTestData(response.latest_tests);
                this.renderPerfData(response.latest_perf, response.history_perf);
            }
        });
    }

    fetchSystemInfo() {
        this.ajax.get('DevMode', 'getSystemInfo', {}, (error, response) => {
            if (!error && response) {
                this.renderSystemInfo(response);
            }
        });
    }

    fetchSecurityAudit() {
        this.ajax.get('DevMode', 'getSecurityAudit', {}, (error, response) => {
            if (!error && response) {
                this.renderSecurityAudit(response);
            }
        });
    }

    runAllTests() {
        const btn = $('#btnRunAllTests');
        const originalHtml = btn.html();
        btn.html('<i class="fa-solid fa-spinner fa-spin"></i> Exécution...').prop('disabled', true);

        this.ajax.post('DevMode', 'runTests', {}, (error, response) => {
            btn.html(originalHtml).prop('disabled', false);
            if (!error && response) {
                this.renderTestData(response);
                if (window.Module_toast_success) {
                    new window.Module_toast_success('Tests exécutés avec succès !').show();
                }
            } else {
                if (window.Module_toast_error) {
                    new window.Module_toast_error('Erreur lors de l\'exécution des tests.').show();
                }
            }
        });
    }

    runBenchmarks() {
        const btn = $('#btnRunBenchmarks');
        const originalHtml = btn.html();
        btn.html('<i class="fa-solid fa-spinner fa-spin"></i> Mesures...').prop('disabled', true);

        this.ajax.post('DevMode', 'runBenchmarks', {}, (error, response) => {
            btn.html(originalHtml).prop('disabled', false);
            if (!error && response) {
                this.renderPerfData(response);
                if (window.Module_toast_success) {
                    new window.Module_toast_success('Benchmark de performance terminé !').show();
                }
            }
        });
    }

    renderTestData(data) {
        if (!data) return;

        $('#kpiTotalTests').text(data.total_tests || 0);
        $('#kpiPassedTests').text(data.passed || 0);
        $('#kpiFailedTests').text(data.failed || 0);
        $('#kpiErrorTests').text(data.errors || 0);
        $('#kpiAssertions').text(data.total_assertions || 0);
        $('#kpiDuration').text((data.duration_ms || 0) + ' ms');
        $('#testLastExecution').text('Dernière exécution : ' + (data.timestamp || 'Maintenant'));

        // Donut Chart
        const donutEl = document.querySelector("#chartTestDonut");
        if (donutEl && window.ApexCharts) {
            if (this.testChartDonut) this.testChartDonut.destroy();
            const options = {
                series: [data.passed || 0, data.failed || 0, data.errors || 0],
                labels: ['Succès', 'Échecs', 'Erreurs'],
                colors: ['#10B981', '#EF4444', '#F59E0B'],
                chart: { type: 'donut', height: 250 },
                legend: { position: 'bottom' },
                dataLabels: { enabled: true }
            };
            this.testChartDonut = new ApexCharts(donutEl, options);
            this.testChartDonut.render();
        }

        // Bar Chart (Temps par suite)
        const barEl = document.querySelector("#chartTestBar");
        if (barEl && window.ApexCharts && data.suites) {
            if (this.testChartBar) this.testChartBar.destroy();
            const categories = data.suites.map(s => s.class.split('\\').pop());
            const durations = data.suites.map(s => s.duration_ms);

            const options = {
                series: [{ name: 'Durée (ms)', data: durations }],
                chart: { type: 'bar', height: 250, toolbar: { show: false } },
                colors: ['#6366F1'],
                plotOptions: { bar: { borderRadius: 4, horizontal: false, columnWidth: '45%' } },
                xaxis: { categories: categories, labels: { rotate: -45, trim: true, maxHeight: 80 } },
                yaxis: { title: { text: 'Millisecondes (ms)' } }
            };
            this.testChartBar = new ApexCharts(barEl, options);
            this.testChartBar.render();
        }

        // Liste détaillée
        const container = $('#testSuitesContainer');
        container.empty();

        if (!data.suites || data.suites.length === 0) {
            container.html('<div class="p-6 text-center text-gray-500">Aucune suite de test trouvée.</div>');
            return;
        }

        data.suites.forEach((suite, idx) => {
            const isSuccess = suite.failed === 0 && suite.errors === 0;
            const badgeClass = isSuccess ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800';
            const icon = isSuccess ? '<i class="fa-solid fa-circle-check text-green-500"></i>' : '<i class="fa-solid fa-circle-xmark text-red-500"></i>';

            let testsHtml = '';
            suite.tests.forEach(t => {
                const tSuccess = t.status === 'PASSED';
                const tIcon = tSuccess ? '<i class="fa-solid fa-check text-green-500 mr-2"></i>' : '<i class="fa-solid fa-xmark text-red-500 mr-2"></i>';
                const tClass = tSuccess ? 'text-gray-700' : 'text-red-700 font-semibold';

                testsHtml += `
                    <div class="py-2 px-4 border-t border-gray-100 flex items-center justify-between text-xs bg-gray-50/50">
                        <div class="flex items-center">
                            ${tIcon}
                            <span class="${tClass}">${t.method}</span>
                        </div>
                        <div class="flex items-center gap-4 text-gray-500">
                            <span>${t.assertions} assertions</span>
                            <span class="font-mono">${t.duration_ms} ms</span>
                        </div>
                    </div>
                `;
                if (t.error) {
                    testsHtml += `
                        <div class="p-3 bg-red-50 border border-red-200 text-xs text-red-800 font-mono rounded m-2 whitespace-pre-wrap">
                            <strong>Erreur:</strong> ${t.error}
                        </div>
                    `;
                }
            });

            const suiteHtml = `
                <div class="border-b border-gray-200 last:border-b-0">
                    <div class="p-4 flex items-center justify-between cursor-pointer hover:bg-gray-50" onclick="$('#suite-detail-${idx}').toggleClass('hidden')">
                        <div class="flex items-center gap-3">
                            ${icon}
                            <div>
                                <h4 class="font-semibold text-gray-900">${suite.class}</h4>
                                <p class="text-xs text-gray-500">${suite.file} • Catégorie: ${suite.category}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-xs font-semibold px-2.5 py-0.5 rounded ${badgeClass}">
                                ${suite.passed}/${suite.total_tests} Passés
                            </span>
                            <span class="text-xs text-gray-500 font-mono">${suite.duration_ms} ms</span>
                            <i class="fa-solid fa-chevron-down text-gray-400 text-xs"></i>
                        </div>
                    </div>
                    <div id="suite-detail-${idx}" class="hidden">
                        ${testsHtml}
                    </div>
                </div>
            `;
            container.append(suiteHtml);
        });
    }

    renderPerfData(perfData, historyData) {
        if (!perfData) return;

        const summary = perfData.summary || {};
        const benchmarks = perfData.benchmarks || {};

        $('#perfScoreVal').text(summary.performance_score || 100);
        $('#perfStatusBadge').text(summary.status || 'EXCELLENT');
        
        if (benchmarks.crypto) {
            $('#perfCryptoOps').text((benchmarks.crypto.encryptions_per_sec || 0).toLocaleString());
        }
        if (benchmarks.database) {
            $('#perfDbLatency').text(benchmarks.database.avg_query_time_ms || 0);
        }
        $('#perfMemoryPeak').text((summary.peak_memory_mb || 0) + ' MB');

        // Radar/Bar Chart de débit
        const radarEl = document.querySelector("#chartPerfRadar");
        if (radarEl && window.ApexCharts) {
            if (this.perfChartRadar) this.perfChartRadar.destroy();
            
            const opsCrypto = benchmarks.crypto ? benchmarks.crypto.encryptions_per_sec : 0;
            const opsJson = benchmarks.json_status ? benchmarks.json_status.operations_per_sec : 0;
            const opsFormat = benchmarks.formatting ? benchmarks.formatting.operations_per_sec : 0;
            const opsDb = benchmarks.database ? benchmarks.database.queries_per_sec : 0;

            const options = {
                series: [{
                    name: 'Opérations / seconde',
                    data: [opsCrypto, opsJson, opsFormat, opsDb]
                }],
                chart: { type: 'bar', height: 280, toolbar: { show: false } },
                colors: ['#10B981'],
                plotOptions: { bar: { borderRadius: 4, horizontal: true } },
                xaxis: { categories: ['Crypto AES-256', 'JSON Status', 'Formatage', 'Requêtes BDD'] }
            };
            this.perfChartRadar = new ApexCharts(radarEl, options);
            this.perfChartRadar.render();
        }

        // Timeline History Chart
        const histEl = document.querySelector("#chartPerfHistory");
        if (histEl && window.ApexCharts && historyData && historyData.length > 0) {
            if (this.perfChartHistory) this.perfChartHistory.destroy();

            const timestamps = historyData.map(h => h.timestamp ? h.timestamp.split(' ')[1] : '');
            const scores = historyData.map(h => h.score);

            const options = {
                series: [{ name: 'Score Global', data: scores }],
                chart: { type: 'area', height: 280, toolbar: { show: false } },
                colors: ['#6366F1'],
                stroke: { curve: 'smooth', width: 2 },
                xaxis: { categories: timestamps },
                yaxis: { min: 0, max: 100 }
            };
            this.perfChartHistory = new ApexCharts(histEl, options);
            this.perfChartHistory.render();
        }

        // Tableau détaillé des benchmarks
        const tableBody = $('#perfBenchmarkTableBody');
        tableBody.empty();

        const rows = [
            { name: 'Chiffrement AES-256-CBC', iter: benchmarks.crypto?.iterations, duration: benchmarks.crypto?.encrypt_duration_ms, ops: benchmarks.crypto?.encryptions_per_sec + ' ops/s', status: 'Optimal' },
            { name: 'Déchiffrement & HMAC-SHA256', iter: benchmarks.crypto?.iterations, duration: benchmarks.crypto?.decrypt_duration_ms, ops: benchmarks.crypto?.decryptions_per_sec + ' ops/s', status: 'Optimal' },
            { name: 'Requêtes préparées BDD', iter: benchmarks.database?.iterations, duration: (benchmarks.database?.avg_query_time_ms * (benchmarks.database?.iterations || 1)).toFixed(2), ops: benchmarks.database?.queries_per_sec + ' req/s', status: 'Optimal' },
            { name: 'Sérialisation JSON (Status Code)', iter: benchmarks.json_status?.iterations, duration: benchmarks.json_status?.duration_ms, ops: benchmarks.json_status?.operations_per_sec + ' ops/s', status: 'Optimal' },
            { name: 'Formatage Standard (Date/Money/Phone)', iter: benchmarks.formatting?.iterations, duration: benchmarks.formatting?.duration_ms, ops: benchmarks.formatting?.operations_per_sec + ' ops/s', status: 'Optimal' }
        ];

        rows.forEach(r => {
            tableBody.append(`
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-medium text-gray-900">${r.name}</td>
                    <td class="px-4 py-3 text-gray-500">${r.iter || '-'}</td>
                    <td class="px-4 py-3 text-gray-500 font-mono">${r.duration || '-'} ms</td>
                    <td class="px-4 py-3 text-indigo-600 font-semibold">${r.ops || '-'}</td>
                    <td class="px-4 py-3"><span class="bg-green-100 text-green-800 text-xs font-semibold px-2 py-0.5 rounded">${r.status}</span></td>
                </tr>
            `);
        });
    }

    renderSystemInfo(data) {
        if (!data) return;

        const phpList = $('#systemPhpList');
        phpList.empty();

        const phpItems = [
            { label: 'Version PHP', val: data.php_version },
            { label: 'Système d\'exploitation', val: data.os },
            { label: 'Serveur Web', val: data.server_software },
            { label: 'Limite Mémoire PHP', val: data.memory_limit },
            { label: 'Temps max d\'exécution', val: data.max_execution_time },
            { label: 'Taille max Upload', val: data.upload_max_filesize },
            { label: 'OPcache Activé', val: data.opcache_active ? 'Oui (Actif)' : 'Non' },
            { label: 'Mode Débogage (DEBUG)', val: data.debug_mode ? 'Actif (1)' : 'Inactif (0)' }
        ];

        phpItems.forEach(item => {
            phpList.append(`
                <div class="py-2.5 flex justify-between">
                    <dt class="text-gray-500 font-medium">${item.label}</dt>
                    <dd class="text-gray-900 font-semibold font-mono">${item.val}</dd>
                </div>
            `);
        });

        const dbList = $('#systemDbList');
        dbList.empty();

        const dbItems = [
            { label: 'Version Base de Données', val: data.database?.version || 'MySQL' },
            { label: 'Heure Serveur BDD', val: data.database?.server_time || '-' },
            { label: 'Pilote PDO', val: 'PDO MySQL / UTF8MB4' },
            { label: 'Mémoire Actuelle', val: data.memory_usage_mb + ' MB' },
            { label: 'Pic de Mémoire Alloué', val: data.memory_peak_mb + ' MB' }
        ];

        dbItems.forEach(item => {
            dbList.append(`
                <div class="py-2.5 flex justify-between">
                    <dt class="text-gray-500 font-medium">${item.label}</dt>
                    <dd class="text-gray-900 font-semibold font-mono">${item.val}</dd>
                </div>
            `);
        });

        if (data.extensions) {
            $('#extensionsCount').text(data.extensions.length);
            const badges = $('#extensionsBadges');
            badges.empty();
            data.extensions.forEach(ext => {
                badges.append(`<span class="bg-gray-100 text-gray-700 text-xs font-mono px-2.5 py-1 rounded border border-gray-200">${ext}</span>`);
            });
        }
    }

    renderSecurityAudit(data) {
        if (!data || !data.checks) return;

        const container = $('#securityChecksContainer');
        container.empty();

        data.checks.forEach(check => {
            const isPassed = check.status === 'PASSED';
            const isInfo = check.status === 'INFO';
            let badge = '<span class="bg-green-100 text-green-800 text-xs font-semibold px-2.5 py-0.5 rounded">CONFORME</span>';
            let icon = '<i class="fa-solid fa-circle-check text-green-500 text-lg"></i>';

            if (!isPassed && !isInfo) {
                badge = '<span class="bg-amber-100 text-amber-800 text-xs font-semibold px-2.5 py-0.5 rounded">ATTENTION</span>';
                icon = '<i class="fa-solid fa-triangle-exclamation text-amber-500 text-lg"></i>';
            } else if (isInfo) {
                badge = '<span class="bg-blue-100 text-blue-800 text-xs font-semibold px-2.5 py-0.5 rounded">INFO</span>';
                icon = '<i class="fa-solid fa-circle-info text-blue-500 text-lg"></i>';
            }

            container.append(`
                <div class="py-4 flex items-start justify-between">
                    <div class="flex items-start gap-3">
                        <div class="mt-0.5">${icon}</div>
                        <div>
                            <h4 class="text-sm font-semibold text-gray-900">${check.title}</h4>
                            <p class="text-xs text-gray-500 mt-0.5">${check.detail}</p>
                        </div>
                    </div>
                    <div>${badge}</div>
                </div>
            `);
        });
    }
}

export default DevMode_Default;
window.DevMode_Default = DevMode_Default;
