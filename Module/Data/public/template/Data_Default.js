/* Use Strict */

export class Data_Default {
    constructor(container, cookie, ajax) {
        this.container = container;
        this.cookie = cookie;
        this.ajax = ajax;
    }

    initialize() {
        this.container.html(this.getHtml());
        this.loader = new window.Module_loader(
            "spinner",
            "Analyse des serveurs de bases de données...",
            $("#servers-loader-zone")
        );
        this.bindEvents();
        this.loadServersOverview(false);
    }

    getHtml() {
        return `
            <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                <div class="box justify-between items-center">
                    <div class="flex items-center gap-3">
                        <span class="icon-left"><i class="fa-solid fa-database text-royalblue-dark"></i></span>
                        <div>
                            <h1 class="text-xl font-bold text-gray-800">Serveurs de Bases de Données</h1>
                            <p class="text-sm text-gray-600">État en temps réel, volumétrie et détail des tables par connexion enregistrée.</p>
                        </div>
                    </div>
                    <button id="btn-refresh-servers" class="btn rounded flex items-center gap-2 mt-3 sm:mt-0">
                        <i class="fa-solid fa-rotate"></i>
                        <span>Actualiser</span>
                    </button>
                </div>

                <!-- Synthèse globale -->
                <div class="flex flex-wrap justify-between">
                    <div class="box col-4">
                        <div class="content">
                            <span class="text-xs font-semibold text-gray-500 uppercase">Serveurs actifs</span>
                            <div id="stat-servers-online" class="mt-2 text-3xl font-bold text-royalgreen">-</div>
                            <p class="text-xs text-gray-500 mt-1">Connexions configurées</p>
                        </div>
                    </div>
                    <div class="box col-4">
                        <div class="content">
                            <span class="text-xs font-semibold text-gray-500 uppercase">Tables totales</span>
                            <div id="stat-servers-tables" class="mt-2 text-3xl font-bold text-royalblue-dark">-</div>
                            <p class="text-xs text-gray-500 mt-1">Tous serveurs confondus</p>
                        </div>
                    </div>
                    <div class="box col-4">
                        <div class="content">
                            <span class="text-xs font-semibold text-gray-500 uppercase">Enregistrements</span>
                            <div id="stat-servers-rows" class="mt-2 text-3xl font-bold text-indigo-600">-</div>
                            <p class="text-xs text-gray-500 mt-1">Lignes estimées</p>
                        </div>
                    </div>
                    <div class="box col-4">
                        <div class="content">
                            <span class="text-xs font-semibold text-gray-500 uppercase">Espace disque BDD</span>
                            <div id="stat-servers-size" class="mt-2 text-3xl font-bold text-purple-700">-</div>
                            <p class="text-xs text-gray-500 mt-1">Données + Index</p>
                        </div>
                    </div>
                </div>

                <div id="servers-loader-zone"></div>

                <!-- Liste des serveurs -->
                <div id="servers-list-container" class="space-y-4"></div>
            </div>
        `;
    }

    bindEvents() {
        $("#btn-refresh-servers").on("click", () => {
            this.loadServersOverview(true);
        });

        this.container.on("click", ".btn-toggle-tables", function () {
            const targetId = $(this).data("target");
            $("#" + targetId).toggleClass("hidden");
        });
    }

    loadServersOverview(notify = false) {
        this.loader.show();
        this.ajax.get("Data", "ServersOverview", null, (error, data) => {
            this.loader.hide();

            if (error || !data || data.status !== "success") {
                const msg = (error && error.message)
                    || (data && data.message)
                    || "Impossible de récupérer l'état des serveurs.";
                new window.Module_toast_error("Erreur BDD", msg);
                $("#servers-list-container").html(`
                    <div class="box border-l-4 border-royalred">
                        <div class="content text-royalred font-semibold">${this.escapeHtml(msg)}</div>
                    </div>
                `);
                return;
            }

            const s = data.summary;
            $("#stat-servers-online").text(`${s.online_servers} / ${s.total_servers}`);
            $("#stat-servers-tables").text(Number(s.total_tables || 0).toLocaleString("fr-FR"));
            $("#stat-servers-rows").text(Number(s.total_rows || 0).toLocaleString("fr-FR"));
            $("#stat-servers-size").text(s.total_size_formatted || "0 o");

            const cardsHtml = data.servers.map((srv, idx) => this.renderServerCard(srv, idx)).join("");
            $("#servers-list-container").html(cardsHtml);

            data.servers.forEach((srv, idx) => {
                if (srv.status === "online" && Array.isArray(srv.tables) && srv.tables.length > 0) {
                    const tableComponent = new window.Data_ServerTable($(`#server-tables-${idx}`), srv.tables);
                    tableComponent.render();
                }
            });

            if (notify) {
                new window.Module_toast_success(
                    "Serveurs actualisés",
                    `${s.online_servers}/${s.total_servers} serveur(s) en ligne.`
                );
            }
        });
    }

    renderServerCard(srv, idx) {
        const esc = (val) => this.escapeHtml(val);
        const isOnline = srv.status === "online";

        const statusBadge = isOnline
            ? '<span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-green-100 text-royalgreen">En ligne</span>'
            : '<span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-red-100 text-royalred">Hors ligne</span>';

        const modeBadge = srv.read_only
            ? '<span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Lecture seule</span>'
            : '<span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-blue-100 text-royalblue-dark">Lecture / Écriture</span>';

        const extBadges = (srv.extensions || []).map(ext =>
            `<span class="px-2 py-0.5 text-xs rounded bg-purple-100 text-purple-800">${esc(ext.extname)} ${esc(ext.extversion)}</span>`
        ).join(" ");

        const tableCollapseId = `server-tables-${idx}`;
        let tablesSection = "";

        if (!isOnline) {
            tablesSection = `<p class="text-sm text-royalred mt-3 font-semibold">Erreur : ${esc(srv.error || "Connexion impossible")}</p>`;
        } else if (!srv.tables || srv.tables.length === 0) {
            tablesSection = `<p class="text-sm text-gray-500 mt-3">Aucune table dans cette base.</p>`;
        } else {
            tablesSection = `
                <div class="mt-4 w-full">
                    <button type="button" class="btn small rounded btn-toggle-tables" data-target="${tableCollapseId}">
                        <i class="fa-solid fa-table mr-1"></i>Détail des ${srv.table_count} table(s)
                    </button>
                    <div id="${tableCollapseId}" class="hidden"></div>
                </div>
            `;
        }

        return `
            <div class="box border-l-4 ${isOnline ? "border-royalgreen" : "border-royalred"}">
                <div class="content w-full">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-gray-300">
                        <div class="flex items-center gap-3 flex-wrap">
                            <h3 class="text-lg font-bold text-gray-800">
                                Connexion : <span class="font-mono text-royalblue-dark">${esc(srv.connection)}</span>
                            </h3>
                            ${statusBadge}
                            ${modeBadge}
                            ${extBadges}
                        </div>
                        <div class="text-xs text-gray-600 font-mono">
                            ${esc((srv.type || "").toUpperCase())} • ${esc(srv.host)}:${esc(srv.port)} / <strong>${esc(srv.database)}</strong>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mt-3 text-sm">
                        <div class="bg-white p-3 rounded shadow-sm">
                            <span class="text-gray-500 block text-xs">Version SGBD</span>
                            <span class="font-semibold text-gray-800">${esc(srv.version || "-")}</span>
                        </div>
                        <div class="bg-white p-3 rounded shadow-sm">
                            <span class="text-gray-500 block text-xs">Nombre de tables</span>
                            <span class="font-semibold text-gray-800">${Number(srv.table_count || 0).toLocaleString("fr-FR")}</span>
                        </div>
                        <div class="bg-white p-3 rounded shadow-sm">
                            <span class="text-gray-500 block text-xs">Lignes totales</span>
                            <span class="font-semibold text-gray-800">${Number(srv.total_rows || 0).toLocaleString("fr-FR")}</span>
                        </div>
                        <div class="bg-white p-3 rounded shadow-sm">
                            <span class="text-gray-500 block text-xs">Taille de la base</span>
                            <span class="font-semibold text-purple-700">${esc(srv.size_formatted || "0 o")}</span>
                        </div>
                    </div>

                    ${tablesSection}
                </div>
            </div>
        `;
    }

    escapeHtml(val) {
        return String(val ?? "").replace(/[&<>"']/g, (m) => ({
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#039;"
        }[m]));
    }
}

export default Data_Default;
window.Data_Default = Data_Default;