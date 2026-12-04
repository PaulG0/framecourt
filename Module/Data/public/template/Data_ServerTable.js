/* Use Strict */

export class Data_ServerTable {
    /**
     * @param {jQuery} container - Conteneur cible où injecter le tableau
     * @param {Array}  tables    - Liste des tables d'un serveur
     */
    constructor(container, tables = []) {
        this.container = container instanceof jQuery ? container : $(container);
        this.tables = Array.isArray(tables) ? [...tables] : [];
        this.searchTerm = "";
        this.sortKey = "total_bytes";
        this.sortAsc = false;
    }

    render() {
        this.container.html(`
            <div class="mt-3 bg-white p-4 rounded-lg shadow-sm border border-gray-200">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-3">
                    <div class="relative w-full sm:w-80">
                        <input type="text"
                               class="server-table-search w-full pl-9 pr-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-gray-800"
                               placeholder="Filtrer par table ou moteur...">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                    </div>
                    <div class="server-table-count text-xs text-gray-500 font-medium"></div>
                </div>
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                            <tr>
                                <th data-sort="table_name" class="cursor-pointer select-none">
                                    <div class="th-filter">Table <i class="fa-solid fa-sort filter-icon"></i></div>
                                </th>
                                <th data-sort="engine" class="cursor-pointer select-none">
                                    <div class="th-filter">Moteur / Schéma <i class="fa-solid fa-sort filter-icon"></i></div>
                                </th>
                                <th data-sort="row_count" class="cursor-pointer select-none">
                                    <div class="th-filter">Lignes <i class="fa-solid fa-sort filter-icon"></i></div>
                                </th>
                                <th data-sort="data_bytes" class="cursor-pointer select-none">
                                    <div class="th-filter">Données <i class="fa-solid fa-sort filter-icon"></i></div>
                                </th>
                                <th data-sort="index_bytes" class="cursor-pointer select-none">
                                    <div class="th-filter">Index <i class="fa-solid fa-sort filter-icon"></i></div>
                                </th>
                                <th data-sort="total_bytes" class="cursor-pointer select-none">
                                    <div class="th-filter">Taille totale <i class="fa-solid fa-sort-down filter-icon"></i></div>
                                </th>
                            </tr>
                        </thead>
                        <tbody class="server-table-body"></tbody>
                    </table>
                </div>
            </div>
        `);

        this.bindEvents();
        this.refreshRows();
    }

    bindEvents() {
        this.container.find(".server-table-search").on("input", (e) => {
            this.searchTerm = $(e.currentTarget).val().toLowerCase().trim();
            this.refreshRows();
        });

        this.container.find("thead th[data-sort]").on("click", (e) => {
            const key = $(e.currentTarget).data("sort");
            if (this.sortKey === key) {
                this.sortAsc = !this.sortAsc;
            } else {
                this.sortKey = key;
                this.sortAsc = (key === "table_name" || key === "engine");
            }
            this.updateSortIcons();
            this.refreshRows();
        });
    }

    updateSortIcons() {
        this.container.find("thead th[data-sort] .filter-icon")
            .removeClass("fa-sort-up fa-sort-down")
            .addClass("fa-sort");

        const activeIcon = this.container.find(`thead th[data-sort="${this.sortKey}"] .filter-icon`);
        activeIcon.removeClass("fa-sort").addClass(this.sortAsc ? "fa-sort-up" : "fa-sort-down");
    }

    getFilteredAndSorted() {
        const filtered = this.tables.filter((t) => {
            if (!this.searchTerm) return true;
            const name = String(t.table_name || "").toLowerCase();
            const engine = String(t.engine || "").toLowerCase();
            return name.includes(this.searchTerm) || engine.includes(this.searchTerm);
        });

        return filtered.sort((a, b) => {
            const valA = a[this.sortKey];
            const valB = b[this.sortKey];

            if (typeof valA === "number" && typeof valB === "number") {
                return this.sortAsc ? valA - valB : valB - valA;
            }
            return this.sortAsc
                ? String(valA || "").localeCompare(String(valB || ""), "fr")
                : String(valB || "").localeCompare(String(valA || ""), "fr");
        });
    }

    refreshRows() {
        const rows = this.getFilteredAndSorted();
        const tbody = this.container.find(".server-table-body");
        this.container.find(".server-table-count").text(`${rows.length} / ${this.tables.length} table(s)`);

        if (rows.length === 0) {
            tbody.html(`
                <tr>
                    <td colspan="6" class="text-center text-gray-500 py-4">Aucune table correspondante.</td>
                </tr>
            `);
            return;
        }

        const html = rows.map((t) => `
            <tr>
                <td class="font-mono text-xs">${this.escapeHtml(t.table_name)}</td>
                <td class="text-xs text-gray-500">${this.escapeHtml(t.engine || "-")}</td>
                <td class="text-right">${Number(t.row_count || 0).toLocaleString("fr-FR")}</td>
                <td class="text-right">${this.escapeHtml(t.data_formatted)}</td>
                <td class="text-right">${this.escapeHtml(t.index_formatted)}</td>
                <td class="text-right font-semibold">${this.escapeHtml(t.total_formatted)}</td>
            </tr>
        `).join("");

        tbody.html(html);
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

export default Data_ServerTable;
window.Data_ServerTable = Data_ServerTable;