/* Use Strict */

export class Business_ClientDetail_pro_Financial {
    constructor(container, cookie, ajax, id_customer, id_customer_pro, customerData = null) {
        this.container = container;
        this.cookie = cookie;
        this.ajax = ajax;
        this.id_customer = id_customer;
        this.id_customer_pro = id_customer_pro;
        this.customerData = customerData;
        this.charts = [];
    }

    initialize() {
        this.html = this.getHtml();
        this.container.html(this.html);
        this.loadData();
        this.bindEvents();
    }

    getHtml() {
        return `
      <div class="financial-tab-container space-y-6">
        <!-- En-tête -->
        <div class="bg-gray-50 p-4 rounded-md shadow-sm flex flex-wrap items-center justify-between gap-2">
          <div>
            <h2 class="text-lg font-semibold text-gray-800">
              <i class="fa-solid fa-chart-line text-emerald-600 mr-2"></i>Analyse Financière & Structurelle
            </h2>
            <p class="text-xs text-gray-500">Données issues des registres officiels (INSEE, RNE / INPI, BODACC)</p>
          </div>
          <span id="financialLastSync" class="text-xs text-gray-500 bg-white px-3 py-1 rounded border border-gray-200"></span>
        </div>

        <!-- État vide -->
        <div id="financialEmptyState" class="hidden bg-gray-50 p-6 rounded-md border border-dashed border-gray-300 text-center text-sm text-gray-500">
          <i class="fa-solid fa-circle-info text-blue-500 text-xl mb-2 block"></i>
          Aucune donnée financière synchronisée pour ce client. Cliquez sur <strong>« Synchro web »</strong> en haut de la fiche pour récupérer les informations.
        </div>

        <!-- Contenu principal -->
        <div id="financialContent" class="space-y-6">
          <!-- 1. KPIs Principaux -->
          <div id="financialSummaryBadges" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-3 text-sm"></div>

          <!-- 2. Graphiques principaux : Évolution CA/Rentabilité & Répartition -->
          <div id="financialChartsWrapper" class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div class="lg:col-span-2 bg-white p-4 rounded-md shadow-sm border border-gray-200">
              <div class="flex items-center justify-between mb-2">
                <h3 class="text-sm font-semibold text-gray-700">
                  <i class="fa-solid fa-chart-area text-blue-500 mr-1.5"></i>Évolution de l'activité et de la rentabilité
                </h3>
                <span class="text-xs text-gray-400">En euros (€)</span>
              </div>
              <div id="chartFinancialEvolution" class="w-full" style="min-height: 290px;"></div>
            </div>

            <div class="bg-white p-4 rounded-md shadow-sm border border-gray-200">
              <div class="flex items-center justify-between mb-2">
                <h3 class="text-sm font-semibold text-gray-700">
                  <i class="fa-solid fa-chart-pie text-purple-500 mr-1.5"></i>Répartition du dernier exercice
                </h3>
                <span id="chartRepartitionYear" class="text-xs text-gray-400"></span>
              </div>
              <div id="chartFinancialRepartition" class="w-full" style="min-height: 290px;"></div>
            </div>
          </div>

          <!-- 3. Graphiques secondaires : Ratios financiers & Évolution des salariés -->
          <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="bg-white p-4 rounded-md shadow-sm border border-gray-200">
              <div class="flex items-center justify-between mb-2">
                <h3 class="text-sm font-semibold text-gray-700">
                  <i class="fa-solid fa-scale-balanced text-amber-500 mr-1.5"></i>Évolution des ratios financiers
                </h3>
                <span class="text-xs text-gray-400">Structure & Solvabilité</span>
              </div>
              <div id="chartFinancialRatios" class="w-full" style="min-height: 260px;"></div>
            </div>

            <div class="bg-white p-4 rounded-md shadow-sm border border-gray-200">
              <div class="flex items-center justify-between mb-2">
                <h3 class="text-sm font-semibold text-gray-700">
                  <i class="fa-solid fa-users text-cyan-600 mr-1.5"></i>Évolution du nombre de salariés
                </h3>
                <span class="text-xs text-gray-400">Effectif moyen annuel</span>
              </div>
              <div id="chartFinancialEmployees" class="w-full" style="min-height: 260px;"></div>
            </div>
          </div>

          <!-- 4. Alertes BODACC / Procédures collectives -->
          <div id="financialProceduresSection" class="hidden bg-red-50 border border-red-200 p-4 rounded-md shadow-sm">
            <h3 class="text-sm font-semibold text-red-800 mb-2">
              <i class="fa-solid fa-triangle-exclamation mr-1.5"></i>Alertes BODACC & Procédures Collectives
            </h3>
            <div id="financialProceduresList" class="text-xs text-red-700 space-y-1"></div>
          </div>

          <!-- 5. Actionnaires, Dirigeants & Établissements -->
          <div id="financialExtraGrid" class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <!-- Actionnaires / Bénéficiaires effectifs -->
            <div class="bg-white p-4 rounded-md shadow-sm border border-gray-200">
              <h3 class="text-sm font-semibold text-gray-700 border-b border-gray-100 pb-2 mb-3">
                <i class="fa-solid fa-hand-holding-dollar text-emerald-600 mr-1.5"></i>Actionnaires & Bénéficiaires
              </h3>
              <ul id="financialShareholdersList" class="divide-y divide-gray-100 text-xs text-gray-700"></ul>
            </div>

            <!-- Dirigeants -->
            <div class="bg-white p-4 rounded-md shadow-sm border border-gray-200">
              <h3 class="text-sm font-semibold text-gray-700 border-b border-gray-100 pb-2 mb-3">
                <i class="fa-solid fa-user-tie text-indigo-600 mr-1.5"></i>Gouvernance & Dirigeants
              </h3>
              <ul id="financialDirigeantsList" class="divide-y divide-gray-100 text-xs text-gray-700"></ul>
            </div>

            <!-- Établissements -->
            <div class="bg-white p-4 rounded-md shadow-sm border border-gray-200">
              <h3 class="text-sm font-semibold text-gray-700 border-b border-gray-100 pb-2 mb-3">
                <i class="fa-solid fa-store text-teal-600 mr-1.5"></i>Établissements
              </h3>
              <ul id="financialEtablissementsList" class="divide-y divide-gray-100 text-xs text-gray-700"></ul>
            </div>
          </div>

          <!-- 6. Tableau détaillé des bilans -->
          <div class="bg-white p-4 rounded-md shadow-sm border border-gray-200">
            <h3 class="text-sm font-semibold text-gray-700 mb-3">
              <i class="fa-solid fa-table text-emerald-600 mr-1.5"></i>Historique détaillé des bilans
            </h3>
            <div id="financialBilansTable" class="overflow-x-auto"></div>
          </div>
        </div>
      </div>
    `;
    }

    bindEvents() {
        let self = this;

        // Clic sur l'œil d'un actionnaire ou dirigeant -> entreprises liées
        this.container.off("click", ".viewEntityRelatedCompanies").on("click", ".viewEntityRelatedCompanies", function () {
            const label = $(this).attr("attr-label") || "Entité";
            const siren = $(this).attr("attr-siren") || "";
            const firstname = $(this).attr("attr-firstname") || "";
            const lastname = $(this).attr("attr-lastname") || "";
            self.openEntityRelatedModal({ label, siren, firstname, lastname });
        });

        // Clic sur l'œil d'un établissement -> détails de l'établissement
        this.container.off("click", ".viewEtablissementDetail").on("click", ".viewEtablissementDetail", function () {
            const idx = parseInt($(this).attr("data-index"), 10);
            const etab = Array.isArray(self.currentEtablissements) ? self.currentEtablissements[idx] : null;
            if (!etab) return;

            const isSiege = etab.est_siege || etab.is_siege;
            const detailHtml = `
              <div class="space-y-3 text-sm text-gray-700">
                <div class="flex items-center justify-between border-b pb-2">
                  <span class="font-semibold text-gray-800">SIRET : ${self.escapeHtml(etab.siret || "-")}</span>
                  ${isSiege
                ? '<span class="px-2 py-0.5 text-xs rounded bg-emerald-100 text-emerald-800 font-semibold">Établissement Siège</span>'
                : '<span class="px-2 py-0.5 text-xs rounded bg-gray-100 text-gray-700">Établissement Secondaire</span>'}
                </div>
                <p><strong>Adresse :</strong> ${self.escapeHtml(etab.adresse || etab.address || "-")}</p>
                <p><strong>Code postal / Ville :</strong> ${self.escapeHtml(etab.code_postal || etab.cp || "-")} ${self.escapeHtml(etab.ville || etab.city || "")}</p>
                ${etab.activite_principale || etab.naf ? `<p><strong>Code NAF / APE :</strong> ${self.escapeHtml(etab.activite_principale || etab.naf)}</p>` : ""}
                ${etab.etat_administratif ? `<p><strong>État administratif :</strong> ${self.escapeHtml(etab.etat_administratif)}</p>` : ""}
                ${etab.date_creation ? `<p><strong>Date de création :</strong> ${self.escapeHtml(etab.date_creation)}</p>` : ""}
              </div>
            `;

            const popup = new Module_popup("Détails de l'établissement", detailHtml);
            popup.width("width8");
            popup.addFooterButtons([
                {
                    label: "Fermer",
                    classes: ["btn", "cancel"],
                    onClick: () => popup.remove(),
                },
            ]);
            popup.show();
        });
    }

    openEntityRelatedModal({ label, siren, firstname, lastname }) {
        let self = this;
        const modalContainerId = `entityRelatedCompaniesBody_${Date.now()}`;

        const loadingHtml = `
          <div id="${modalContainerId}" class="w-full">
            <div class="p-6 text-center text-gray-600">
              <i class="fa-solid fa-spinner fa-spin text-2xl text-royalblue-dark mb-2"></i>
              <p>Recherche des entreprises liées à <strong>${this.escapeHtml(label)}</strong>...</p>
            </div>
          </div>
        `;

        const popup = new Module_popup(`Entreprises liées — ${this.escapeHtml(label)}`, loadingHtml);
        popup.width("width12");
        popup.addFooterButtons([
            {
                label: "Fermer",
                classes: ["btn", "cancel"],
                onClick: () => popup.remove(),
            },
        ]);
        popup.show();

        const payload = {
            id_customer: parseInt(this.id_customer || 0, 10),
            siren: siren,
            firstname: firstname,
            lastname: lastname,
        };

        this.ajax.post(
            "Business",
            "getRelatedCompaniesByCustomer",
            payload,
            (error, response) => {
                const $content = $(`#${modalContainerId}`);

                if (error || !response || response.success === false) {
                    const errMsg = (response && response.message) || "Impossible de récupérer les entreprises liées.";
                    $content.html(`<div class="p-4 text-center text-red-600 font-medium">${this.escapeHtml(errMsg)}</div>`);
                    return;
                }

                let companies = Array.isArray(response.companies) ? response.companies : [];

                // Filtrer sur la personne cliquée si plusieurs dirigeants sont remontés
                if (firstname || lastname) {
                    const fullTarget = `${firstname} ${lastname}`.trim().toLowerCase();
                    const filtered = companies.filter((c) => {
                        const r = String(c.role || "").toLowerCase();
                        return r.includes(fullTarget) || (lastname && r.includes(lastname.toLowerCase()));
                    });
                    if (filtered.length > 0) {
                        companies = filtered;
                    }
                }

                if (companies.length === 0) {
                    $content.html(`
                      <div class="p-6 text-center text-gray-500">
                        <i class="fa-solid fa-building-circle-xmark text-2xl mb-2"></i>
                        <p>Aucune autre entreprise liée trouvée pour ${this.escapeHtml(label)}.</p>
                      </div>
                    `);
                    return;
                }

                const rowsHtml = companies
                    .map((comp) => {
                        const badgeHtml = comp.in_erp
                            ? `<span class="px-2 py-1 text-xs font-semibold rounded bg-green-100 text-green-800">Dans l'ERP</span>`
                            : `<span class="px-2 py-1 text-xs font-semibold rounded bg-blue-100 text-blue-800">Annuaire officiel</span>`;

                        const actionBtn =
                            comp.in_erp && comp.id_customer > 0
                                ? `<button type="button" class="btn small circle openRelatedProDetail" attr-data="${comp.id_customer}" attr-data_pro="${comp.id_customer_pro}" title="Ouvrir la fiche entreprise">
                                     <i class="fa-solid fa-magnifying-glass"></i>
                                   </button>`
                                : (comp.siren
                                    ? `<button type="button" class="btn small circle success importAndOpenRelatedPro" attr-siren="${this.escapeHtml(comp.siren)}" title="Ajouter à l'ERP et ouvrir la fiche">
                                         <i class="fa-solid fa-plus"></i>
                                       </button>`
                                    : `<span class="text-xs text-gray-400">-</span>`);

                        return `
                          <tr>
                            <td class="font-medium">${this.escapeHtml(comp.name || "-")}</td>
                            <td>${this.escapeHtml(comp.siren || "-")}</td>
                            <td>${this.escapeHtml(comp.city || "-")}</td>
                            <td>${this.escapeHtml(comp.role || "-")}</td>
                            <td>${badgeHtml}</td>
                            <td class="text-center">${actionBtn}</td>
                          </tr>
                        `;
                    })
                    .join("");

                $content.html(`
                  <div class="overflow-x-auto">
                    <table class="table">
                      <thead>
                        <tr>
                          <th>Entreprise</th>
                          <th>SIREN</th>
                          <th>Ville</th>
                          <th>Rôle / Lien</th>
                          <th>Source</th>
                          <th>Fiche</th>
                        </tr>
                      </thead>
                      <tbody>
                        ${rowsHtml}
                      </tbody>
                    </table>
                  </div>
                `);

                $content.find(".openRelatedProDetail").on("click", function () {
                    const targetCustomerId = $(this).attr("attr-data");
                    const targetProId = $(this).attr("attr-data_pro");
                    popup.remove();
                    const detailView = new Business_ClientDetail_pro(Core_Display.getContainer(), self.cookie, self.ajax, targetCustomerId, targetProId);
                    Core_Display.initialize(detailView);
                    Core_Display.display();
                });

                $content.find(".importAndOpenRelatedPro").on("click", function () {
                    const $btn = $(this);
                    const targetSiren = $btn.attr("attr-siren") || "";
                    if (!targetSiren) return;
                    $btn.prop("disabled", true).html('<i class="fa-solid fa-spinner fa-spin"></i>');
                    self.ajax.post("Business", "importCompanyBySiren", { siren: targetSiren }, (err, res) => {
                        if (err || !res || !res.success || !res.id_customer) {
                            $btn.prop("disabled", false).html('<i class="fa-solid fa-plus"></i>');
                            return;
                        }
                        popup.remove();
                        const detailView = new Business_ClientDetail_pro(Core_Display.getContainer(), self.cookie, self.ajax, res.id_customer, res.id_customer_pro);
                        Core_Display.initialize(detailView);
                        Core_Display.display();
                    });
                });
            }
        );
    }

    loadData(prefetchedData = null) {
        if (prefetchedData) {
            this.customerData = prefetchedData;
            this.renderFinancialSection(prefetchedData);
            return;
        }

        if (this.customerData) {
            const cached = this.customerData;
            this.customerData = null;
            this.renderFinancialSection(cached);
            return;
        }

        this.getDataCustomers_pro(this.id_customer, (data) => {
            if (!data) {
                this.renderFinancialSection(null);
                return;
            }
            this.renderFinancialSection(data);
        });
    }

    destroyCharts() {
        this.charts.forEach((chart) => {
            if (chart && typeof chart.destroy === "function") {
                chart.destroy();
            }
        });
        this.charts = [];
    }

    ensureApexCharts(callback) {
        if (typeof window.ApexCharts !== "undefined") {
            callback();
            return;
        }
        const existing = document.querySelector('script[data-apexcharts="1"]');
        if (existing) {
            existing.addEventListener("load", callback);
            return;
        }
        const script = document.createElement("script");
        script.src = "https://cdn.jsdelivr.net/npm/apexcharts";
        script.setAttribute("data-apexcharts", "1");
        script.onload = callback;
        script.onerror = () => console.warn("Impossible de charger ApexCharts.");
        document.head.appendChild(script);
    }

    formatEuro(val) {
        if (val === null || val === undefined || val === "") return "-";
        const num = Number(val);
        if (Number.isNaN(num)) return "-";
        return new Intl.NumberFormat("fr-FR", {
            style: "currency",
            currency: "EUR",
            maximumFractionDigits: 0,
        }).format(num);
    }

    formatCompactEuro(val) {
        if (val === null || val === undefined || Number.isNaN(Number(val))) return "-";
        return new Intl.NumberFormat("fr-FR", {
            style: "currency",
            currency: "EUR",
            notation: "compact",
            maximumFractionDigits: 1,
        }).format(Number(val));
    }

    formatRatio(val, suffix = "%") {
        if (val === null || val === undefined || val === "") return "-";
        const num = Number(val);
        if (Number.isNaN(num)) return "-";
        return `${num.toFixed(2)}${suffix}`;
    }

    calcEvolutionBadge(current, previous) {
        if (
            current === null ||
            current === undefined ||
            previous === null ||
            previous === undefined ||
            Number(previous) === 0
        ) {
            return "";
        }
        const cur = Number(current);
        const prev = Number(previous);
        const pct = ((cur - prev) / Math.abs(prev)) * 100;
        const isPositive = pct >= 0;
        const color = isPositive ? "text-emerald-700 bg-emerald-50" : "text-red-700 bg-red-50";
        const arrow = isPositive ? "▲" : "▼";
        return `<span class="inline-block ml-1.5 px-1.5 py-0.5 rounded text-[11px] font-medium ${color}">${arrow} ${Math.abs(pct).toFixed(1)}%</span>`;
    }

    escapeHtml(str) {
        if (str === null || str === undefined) return "";
        return String(str)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#39;");
    }

    extractEmployeeSeries(fp, bilans) {
        const mapByYear = new Map();

        [...bilans].reverse().forEach((b) => {
            const year = String(b.exercice || "").trim();
            const raw = b.effectif ?? b.effectifs ?? b.effectif_moyen;
            if (year && raw !== null && raw !== undefined && raw !== "" && !Number.isNaN(Number(raw))) {
                mapByYear.set(year, Number(raw));
            }
        });

        const hist = fp.effectifs_historique || fp.historique_effectifs || fp.employees_history || [];
        if (Array.isArray(hist)) {
            hist.forEach((item) => {
                const year = String(item.annee || item.exercice || item.year || "").trim();
                const raw = item.effectif ?? item.effectifs ?? item.count ?? item.valeur;
                if (year && raw !== null && raw !== undefined && raw !== "" && !Number.isNaN(Number(raw))) {
                    mapByYear.set(year, Number(raw));
                }
            });
        }

        const sortedYears = Array.from(mapByYear.keys()).sort();
        return {
            years: sortedYears,
            counts: sortedYears.map((y) => mapByYear.get(y)),
        };
    }

    renderFinancialSection(fullData) {
        this.destroyCharts();
        const $empty = this.container.find("#financialEmptyState");
        const $content = this.container.find("#financialContent");

        const fp = fullData && fullData.financial_profile ? fullData.financial_profile : null;
        const lastSync = fullData ? fullData.financial_last_sync : null;

        if (!fp) {
            $empty.removeClass("hidden");
            $content.addClass("hidden");
            this.container.find("#financialLastSync").text("");
            return;
        }

        $empty.addClass("hidden");
        $content.removeClass("hidden");
        this.container
            .find("#financialLastSync")
            .html(lastSync ? `<i class="fa-regular fa-clock mr-1"></i>Dernière synchro : <strong>${this.escapeHtml(lastSync)}</strong>` : "");

        const bilans = Array.isArray(fp.bilans) ? fp.bilans : [];
        const latest = bilans[0] || {};
        const prev = bilans[1] || {};
        const empSeries = this.extractEmployeeSeries(fp, bilans);

        const capitalTxt =
            fp.capital_social !== null && fp.capital_social !== undefined
                ? this.formatEuro(fp.capital_social)
                : "Non publié";

        const procedures = Array.isArray(fp.procedures_collectives) ? fp.procedures_collectives : [];
        const alertPc =
            procedures.length > 0
                ? `<span class="text-red-600 font-semibold">${procedures.length} alerte(s)</span>`
                : `<span class="text-emerald-700 font-semibold">Sain (0)</span>`;

        const isMaskedZero = (bilan, val) => {
            if (val === null || val === undefined || val === "") return true;
            const num = Number(val);
            if (Number.isNaN(num)) return true;
            // Si CA == 0 mais résultat net != 0 (compte de résultat déposé confidentiel INPI)
            const caNum = Number(bilan?.chiffre_affaires || 0);
            const rnNum = Number(bilan?.resultat_net || 0);
            return num === 0 && caNum === 0 && rnNum !== 0;
        };

        const formatKpiMoney = (bilan, val) => {
            if (isMaskedZero(bilan, val)) {
                return `<span class="text-gray-400 font-medium text-sm" title="Compte de résultat non publié ou déposé sous option de confidentialité">Confidentiel</span>`;
            }
            return this.formatEuro(val);
        };

        const caMasked = isMaskedZero(latest, latest.chiffre_affaires);
        const prevCaMasked = isMaskedZero(prev, prev.chiffre_affaires);
        const ebeMasked = isMaskedZero(latest, latest.ebe);

        const netMargin =
            !caMasked && latest.chiffre_affaires && Number(latest.chiffre_affaires) !== 0 && latest.resultat_net !== undefined
                ? `Marge nette : ${((Number(latest.resultat_net) / Number(latest.chiffre_affaires)) * 100).toFixed(1)}% du CA`
                : "Marge nette : N.C. (CA confidentiel)";

        const ebeMargin =
            !caMasked && !ebeMasked && latest.chiffre_affaires && Number(latest.chiffre_affaires) !== 0 && latest.ebe !== undefined
                ? `Taux EBE : ${((Number(latest.ebe) / Number(latest.chiffre_affaires)) * 100).toFixed(1)}% du CA`
                : "Taux EBE : N.C. (données confidentielles)";

        const etatCode = String(fp.etat_administratif || "A").toUpperCase();
        const etatBadge =
            etatCode === "C"
                ? `<span class="px-1.5 py-0.5 rounded bg-red-100 text-red-700 font-semibold">Cessée</span>`
                : `<span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 font-semibold">Active</span>`;

        const latestEmp = empSeries.counts.length ? empSeries.counts[empSeries.counts.length - 1] : null;
        const prevEmp = empSeries.counts.length > 1 ? empSeries.counts[empSeries.counts.length - 2] : null;
        const effectifDisplay =
            latestEmp !== null
                ? `${latestEmp} salarié${latestEmp > 1 ? "s" : ""}${this.calcEvolutionBadge(latestEmp, prevEmp)}`
                : this.escapeHtml(String(fp.effectif || fp.tranche_effectif || fp.effectifs || "-"));

        this.container.find("#financialSummaryBadges").html(`
      <div class="bg-white p-3.5 rounded-md border border-gray-200 shadow-sm" title="Capital social déclaré au registre du commerce (BODACC)">
        <div class="text-xs text-gray-500">Capital social</div>
        <div class="font-bold text-gray-800 text-base mt-0.5">${capitalTxt}</div>
        <div class="text-[11px] text-gray-400 mt-1">Catégorie : <strong>${this.escapeHtml(fp.categorie_entreprise || "-")}</strong></div>
      </div>
      <div class="bg-white p-3.5 rounded-md border border-gray-200 shadow-sm" title="Chiffre d'affaires hors taxes du dernier exercice déposé">
        <div class="text-xs text-gray-500">Chiffre d'affaires (${latest.exercice || "-"})</div>
        <div class="font-bold text-gray-800 text-base mt-0.5">
          ${formatKpiMoney(latest, latest.chiffre_affaires)}${!caMasked && !prevCaMasked ? this.calcEvolutionBadge(latest.chiffre_affaires, prev.chiffre_affaires) : ""}
        </div>
        <div class="text-[11px] text-gray-400 mt-1">N-1 : ${prevCaMasked ? "Confidentiel" : this.formatEuro(prev.chiffre_affaires)}</div>
      </div>
      <div class="bg-white p-3.5 rounded-md border border-gray-200 shadow-sm" title="Bénéfice ou perte nette après impôts">
        <div class="text-xs text-gray-500">Résultat Net (${latest.exercice || "-"})</div>
        <div class="font-bold ${Number(latest.resultat_net) < 0 ? "text-red-600" : "text-emerald-700"} text-base mt-0.5">
          ${this.formatEuro(latest.resultat_net)}${this.calcEvolutionBadge(latest.resultat_net, prev.resultat_net)}
        </div>
        <div class="text-[11px] text-gray-400 mt-1">${netMargin}</div>
      </div>
      <div class="bg-white p-3.5 rounded-md border border-gray-200 shadow-sm" title="Excédent Brut d'Exploitation : rentabilité opérationnelle avant amortissements et impôts">
        <div class="text-xs text-gray-500">EBE (${latest.exercice || "-"})</div>
        <div class="font-bold text-gray-800 text-base mt-0.5">
          ${formatKpiMoney(latest, latest.ebe)}${!ebeMasked && !isMaskedZero(prev, prev.ebe) ? this.calcEvolutionBadge(latest.ebe, prev.ebe) : ""}
        </div>
        <div class="text-[11px] text-gray-400 mt-1">${ebeMargin}</div>
      </div>
      <div class="bg-white p-3.5 rounded-md border border-gray-200 shadow-sm" title="Effectif salarié estimé (INSEE / bilans)">
        <div class="text-xs text-gray-500">Effectif salariés</div>
        <div class="font-bold text-gray-800 text-base mt-0.5">${effectifDisplay}</div>
        <div class="text-[11px] text-gray-400 mt-1">${empSeries.years.length ? `Année ${empSeries.years[empSeries.years.length - 1]}` : "Dernière déclaration"}</div>
      </div>
      <div class="bg-white p-3.5 rounded-md border border-gray-200 shadow-sm" title="Procédures collectives enregistrées au BODACC et état administratif INSEE">
        <div class="text-xs text-gray-500">Santé BODACC</div>
        <div class="text-base mt-0.5">${alertPc}</div>
        <div class="text-[11px] text-gray-400 mt-1">Entreprise : ${etatBadge}</div>
      </div>
    `);

        this.renderProcedures(procedures);
        this.renderGovernanceAndEstablishments(fp, fullData);

        this.ensureApexCharts(() => {
            if (bilans.length > 0) {
                this.container.find("#financialChartsWrapper").removeClass("hidden");
                this.renderFinancialCharts(bilans);
            } else {
                this.container.find("#financialChartsWrapper").addClass("hidden");
                this.container.find("#chartFinancialRatios").html(
                    '<p class="text-xs text-gray-400 italic py-12 text-center">Ratios indisponibles (aucun bilan public).</p>'
                );
            }
            this.renderEmployeeChart(empSeries);
        });

        this.renderBilansTable(bilans);
    }

    renderProcedures(procedures) {
        const $sec = this.container.find("#financialProceduresSection");
        if (!procedures.length) {
            $sec.addClass("hidden");
            return;
        }
        $sec.removeClass("hidden");
        const listHtml = procedures
            .map((p) => {
                if (typeof p === "string") return `<div>• ${this.escapeHtml(p)}</div>`;
                return `<div>• <strong>${this.escapeHtml(p.type || p.famille || "Procédure")}</strong> ${p.date ? `(${this.escapeHtml(p.date)})` : ""} : ${this.escapeHtml(p.detail || p.tribunal || "")}</div>`;
            })
            .join("");
        this.container.find("#financialProceduresList").html(listHtml);
    }

    renderGovernanceAndEstablishments(fp, fullData) {
        // --- Actionnaires / Bénéficiaires effectifs ---
        const actionnaires =
            fp.actionnaires ||
            fp.beneficiaires_effectifs ||
            fp.shareholders ||
            fullData?.actionnaires ||
            [];

        if (Array.isArray(actionnaires) && actionnaires.length > 0) {
            const actHtml = actionnaires
                .map((a) => {
                    const isMorale = a.type === "personne morale" || Boolean(a.denomination || a.siren);
                    const fName = a.firstname || a.prenom || "";
                    const lName = a.lastname || a.nom || "";
                    const name = isMorale
                        ? a.denomination || a.nom || "-"
                        : `${fName} ${lName}`.trim() || "-";

                    const parts = a.pourcentage_parts ?? a.parts ?? a.capital_pct ?? a.pourcentage;
                    const votes = a.pourcentage_votes ?? a.votes;
                    const badgeParts =
                        parts !== null && parts !== undefined && parts !== ""
                            ? `<span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-semibold">${Number(parts).toFixed(1)}% parts</span>`
                            : "";
                    const badgeVotes =
                        votes !== null && votes !== undefined && votes !== ""
                            ? `<span class="px-2 py-0.5 rounded bg-gray-100 text-gray-600 text-[11px]">${Number(votes).toFixed(1)}% votes</span>`
                            : "";

                    return `
            <li class="py-2 flex items-center justify-between gap-2">
              <div class="min-w-0">
                <div class="font-semibold text-gray-800 truncate">${this.escapeHtml(name)}</div>
                <div class="text-[11px] text-gray-400">
                  ${isMorale ? `Personne morale${a.siren ? ` • SIREN ${this.escapeHtml(a.siren)}` : ""}` : "Personne physique"}
                  ${a.nationalite ? ` • ${this.escapeHtml(a.nationalite)}` : ""}
                </div>
              </div>
              <div class="flex items-center gap-2 shrink-0">
                <div class="flex flex-col items-end gap-1">
                  ${badgeParts}
                  ${badgeVotes}
                </div>
                <button type="button"
                  class="btn small circle viewEntityRelatedCompanies"
                  attr-label="${this.escapeHtml(name)}"
                  attr-siren="${this.escapeHtml(a.siren || "")}"
                  attr-firstname="${this.escapeHtml(isMorale ? "" : fName)}"
                  attr-lastname="${this.escapeHtml(isMorale ? "" : lName)}"
                  title="Voir les entreprises liées">
                  <i class="fa-solid fa-eye"></i>
                </button>
              </div>
            </li>`;
                })
                .join("");
            this.container.find("#financialShareholdersList").html(actHtml);
        } else {
            this.container.find("#financialShareholdersList").html(
                '<li class="py-4 text-gray-400 italic">Actionnariat / bénéficiaires effectifs non publiés ou non disponibles.</li>'
            );
        }

        // --- Dirigeants ---
        const dirigeants = fp.dirigeants || fullData?.dirigeants || [];
        if (Array.isArray(dirigeants) && dirigeants.length > 0) {
            const dirHtml = dirigeants
                .map((d) => {
                    const isMorale = d.type === "personne morale";
                    const fName = d.firstname || d.prenom || "";
                    const lName = d.lastname || d.nom || "";
                    const name = isMorale
                        ? d.denomination
                        : `${fName} ${lName}`.trim();
                    return `
            <li class="py-2 flex items-center justify-between gap-2">
              <div class="min-w-0">
                <span class="font-semibold text-gray-800">${this.escapeHtml(name || "-")}</span>
                ${d.annee_de_naissance ? `<span class="text-gray-400 ml-1">(né en ${this.escapeHtml(d.annee_de_naissance)})</span>` : ""}
              </div>
              <div class="flex items-center gap-1.5 shrink-0">
                <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-medium">${this.escapeHtml(d.qualite || d.fonction || "Dirigeant")}</span>
                <button type="button"
                  class="btn small circle viewEntityRelatedCompanies"
                  attr-label="${this.escapeHtml(name || "Dirigeant")}"
                  attr-siren="${this.escapeHtml(d.siren || "")}"
                  attr-firstname="${this.escapeHtml(isMorale ? "" : fName)}"
                  attr-lastname="${this.escapeHtml(isMorale ? "" : lName)}"
                  title="Voir les autres entreprises de ce dirigeant">
                  <i class="fa-solid fa-eye"></i>
                </button>
              </div>
            </li>`;
                })
                .join("");
            this.container.find("#financialDirigeantsList").html(dirHtml);
        } else {
            this.container.find("#financialDirigeantsList").html(
                '<li class="py-4 text-gray-400 italic">Aucun dirigeant public renseigné.</li>'
            );
        }

        // --- Établissements ---
        const etablissements = fp.etablissements || [];
        this.currentEtablissements = Array.isArray(etablissements) ? etablissements : [];
        if (this.currentEtablissements.length > 0) {
            const etabHtml = this.currentEtablissements
                .map((e, idx) => {
                    const badge =
                        e.est_siege || e.is_siege
                            ? '<span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-medium">Siège</span>'
                            : '<span class="px-2 py-0.5 rounded bg-gray-100 text-gray-600">Secondaire</span>';
                    return `
            <li class="py-2 flex items-center justify-between gap-2">
              <div class="min-w-0">
                <div class="font-medium text-gray-800">SIRET ${this.escapeHtml(e.siret || "-")}</div>
                <div class="text-gray-500 truncate">${this.escapeHtml(e.adresse || e.address || "")} ${this.escapeHtml(e.code_postal || e.cp || "")} ${this.escapeHtml(e.ville || e.city || "")}</div>
              </div>
              <div class="flex items-center gap-1.5 shrink-0">
                ${badge}
                <button type="button"
                  class="btn small circle viewEtablissementDetail"
                  data-index="${idx}"
                  title="Voir les détails de l'établissement">
                  <i class="fa-solid fa-eye"></i>
                </button>
              </div>
            </li>`;
                })
                .join("");
            this.container.find("#financialEtablissementsList").html(etabHtml);
        } else {
            this.container.find("#financialEtablissementsList").html(
                '<li class="py-4 text-gray-400 italic">Aucun établissement secondaire listé.</li>'
            );
        }
    }

    renderFinancialCharts(bilans) {
        const chrono = [...bilans].reverse();
        const categories = chrono.map((b) => String(b.exercice || "-"));

        const elEvo = this.container.find("#chartFinancialEvolution")[0];
        if (elEvo) {
            elEvo.innerHTML = "";
            const evoChart = new window.ApexCharts(elEvo, {
                chart: {
                    type: "bar",
                    height: 290,
                    toolbar: { show: true },
                    fontFamily: "inherit",
                },
                series: [
                    {
                        name: "Chiffre d'affaires",
                        type: "column",
                        data: chrono.map((b) => (b.chiffre_affaires !== undefined && b.chiffre_affaires !== null ? Number(b.chiffre_affaires) : null)),
                    },
                    {
                        name: "Marge brute",
                        type: "column",
                        data: chrono.map((b) => (b.marge_brute !== undefined && b.marge_brute !== null ? Number(b.marge_brute) : null)),
                    },
                    {
                        name: "EBE",
                        type: "line",
                        data: chrono.map((b) => (b.ebe !== undefined && b.ebe !== null ? Number(b.ebe) : null)),
                    },
                    {
                        name: "Résultat net",
                        type: "line",
                        data: chrono.map((b) => (b.resultat_net !== undefined && b.resultat_net !== null ? Number(b.resultat_net) : null)),
                    },
                ],
                colors: ["#3b82f6", "#93c5fd", "#f59e0b", "#10b981"],
                stroke: {
                    width: [0, 0, 3, 3],
                    curve: "smooth",
                },
                plotOptions: {
                    bar: {
                        columnWidth: "48%",
                        borderRadius: 4,
                    },
                },
                dataLabels: { enabled: false },
                xaxis: { categories },
                yaxis: {
                    labels: {
                        formatter: (val) => this.formatCompactEuro(val),
                    },
                },
                tooltip: {
                    y: {
                        formatter: (val) => this.formatEuro(val),
                    },
                },
                legend: { position: "top" },
            });
            evoChart.render();
            this.charts.push(evoChart);
        }

        const latest = bilans[0] || {};
        this.container.find("#chartRepartitionYear").text(latest.exercice ? `Exercice ${latest.exercice}` : "");
        const elRep = this.container.find("#chartFinancialRepartition")[0];
        if (elRep) {
            elRep.innerHTML = "";
            const ca = Math.max(0, Number(latest.chiffre_affaires || 0));
            const resNet = Math.max(0, Number(latest.resultat_net || 0));
            const ebe = Math.max(0, Number(latest.ebe || 0));
            const ebit = Math.max(0, Number(latest.ebit || 0));

            let labels = [];
            let series = [];

            if (ca > 0) {
                const chargesExploit = Math.max(0, ca - ebe);
                const dotations = Math.max(0, ebe - ebit);
                const impotsEtFin = Math.max(0, ebit - resNet);

                if (ebe > 0 || ebit > 0) {
                    labels = ["Charges d'exploitation", "Dotations & Amort.", "Impôts & Financier", "Résultat net"];
                    series = [chargesExploit, dotations, impotsEtFin, resNet];
                } else {
                    labels = ["Charges totales", "Résultat net"];
                    series = [Math.max(0, ca - resNet), resNet];
                }
            }

            const totalSeries = series.reduce((a, b) => a + b, 0);
            if (totalSeries > 0) {
                const repChart = new window.ApexCharts(elRep, {
                    chart: {
                        type: "donut",
                        height: 290,
                        fontFamily: "inherit",
                    },
                    labels,
                    series,
                    colors: ["#94a3b8", "#fbbf24", "#f87171", "#10b981"],
                    dataLabels: {
                        enabled: true,
                        formatter: (val) => `${val.toFixed(1)}%`,
                    },
                    plotOptions: {
                        pie: {
                            donut: {
                                size: "62%",
                                labels: {
                                    show: true,
                                    total: {
                                        show: true,
                                        label: "CA Total",
                                        formatter: () => this.formatCompactEuro(ca),
                                    },
                                },
                            },
                        },
                    },
                    tooltip: {
                        y: {
                            formatter: (val) => this.formatEuro(val),
                        },
                    },
                    legend: { position: "bottom", fontSize: "11px" },
                });
                repChart.render();
                this.charts.push(repChart);
            } else {
                elRep.innerHTML =
                    '<p class="text-xs text-gray-400 italic py-16 text-center">Données insuffisantes pour calculer la répartition.</p>';
            }
        }

        const elRatios = this.container.find("#chartFinancialRatios")[0];
        if (elRatios) {
            elRatios.innerHTML = "";
            const ratiosChart = new window.ApexCharts(elRatios, {
                chart: {
                    type: "line",
                    height: 260,
                    toolbar: { show: false },
                    fontFamily: "inherit",
                },
                series: [
                    {
                        name: "Taux d'endettement (%)",
                        data: chrono.map((b) => (b.taux_endettement !== undefined && b.taux_endettement !== null ? Number(b.taux_endettement) : null)),
                    },
                    {
                        name: "Autonomie financière (%)",
                        data: chrono.map((b) => (b.autonomie_financiere !== undefined && b.autonomie_financiere !== null ? Number(b.autonomie_financiere) : null)),
                    },
                    {
                        name: "Ratio de liquidité",
                        data: chrono.map((b) => (b.ratio_liquidite !== undefined && b.ratio_liquidite !== null ? Number(b.ratio_liquidite) : null)),
                    },
                ],
                colors: ["#ef4444", "#10b981", "#6366f1"],
                stroke: { width: 3, curve: "smooth" },
                markers: { size: 4 },
                xaxis: { categories },
                yaxis: {
                    labels: {
                        formatter: (val) => (val !== null ? val.toFixed(1) : "-"),
                    },
                },
                tooltip: {
                    y: {
                        formatter: (val, { seriesIndex }) =>
                            val === null ? "-" : seriesIndex === 2 ? val.toFixed(2) : `${val.toFixed(2)}%`,
                    },
                },
                legend: { position: "top" },
            });
            ratiosChart.render();
            this.charts.push(ratiosChart);
        }
    }

    renderEmployeeChart(empSeries) {
        const elEmp = this.container.find("#chartFinancialEmployees")[0];
        if (!elEmp) return;
        elEmp.innerHTML = "";

        if (!empSeries.years.length) {
            elEmp.innerHTML =
                '<p class="text-xs text-gray-400 italic py-16 text-center">Historique des effectifs non publié pour cette entreprise.</p>';
            return;
        }

        const empChart = new window.ApexCharts(elEmp, {
            chart: {
                type: "area",
                height: 260,
                toolbar: { show: false },
                fontFamily: "inherit",
            },
            series: [
                {
                    name: "Effectif salariés",
                    data: empSeries.counts,
                },
            ],
            colors: ["#0891b2"],
            fill: {
                type: "gradient",
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.4,
                    opacityTo: 0.05,
                },
            },
            stroke: {
                width: 3,
                curve: "smooth",
            },
            markers: {
                size: 5,
            },
            dataLabels: {
                enabled: true,
                formatter: (val) => `${val}`,
            },
            xaxis: {
                categories: empSeries.years,
            },
            yaxis: {
                min: 0,
                forceNiceScale: true,
                labels: {
                    formatter: (val) => Math.round(val),
                },
            },
            tooltip: {
                y: {
                    formatter: (val) => `${val} salarié${val > 1 ? "s" : ""}`,
                },
            },
        });
        empChart.render();
        this.charts.push(empChart);
    }

    renderBilansTable(bilans) {
        if (!bilans.length) {
            this.container.find("#financialBilansTable").html(
                '<p class="text-xs text-gray-500 italic">Aucun bilan public disponible (comptes confidentiels ou non déposés).</p>'
            );
            return;
        }

        const decodeTypeBilan = (code, isMasked) => {
            const c = String(code || "").toUpperCase();
            if (c === "C") return isMasked ? "Complet (CR confidentiel)" : "Complet";
            if (c === "S") return "Simplifié";
            if (c === "K") return "Consolidé";
            return code || "-";
        };

        const formatCellMoney = (b, val) => {
            if (val === null || val === undefined || val === "") {
                return '<span class="text-gray-400 italic" title="Donnée non publiée">N.C.</span>';
            }
            const num = Number(val);
            const caZero = Number(b.chiffre_affaires || 0) === 0;
            const rnNonZero = Number(b.resultat_net || 0) !== 0;
            if (num === 0 && caZero && rnNonZero) {
                return '<span class="text-gray-400 italic" title="Compte de résultat déposé sous option de confidentialité">N.C.</span>';
            }
            return this.formatEuro(num);
        };

        const formatLiquidite = (val) => {
            if (val === null || val === undefined || val === "" || Number.isNaN(Number(val))) return "-";
            const num = Number(val);
            const ratioX = (num / 100).toFixed(2);
            const cls = num >= 100 ? "text-emerald-700 bg-emerald-50" : "text-red-700 bg-red-50";
            return `<span class="px-1.5 py-0.5 rounded font-medium ${cls}" title="Ratio ${ratioX}x (${num >= 100 ? "Actif circulant supérieur aux dettes court terme" : "Tension de trésorerie court terme"})">${num.toFixed(1)}%</span>`;
        };

        const formatAutonomie = (val) => {
            if (val === null || val === undefined || val === "" || Number.isNaN(Number(val))) return "-";
            const num = Number(val);
            const cls = num >= 20 ? "text-emerald-700" : "text-amber-600";
            return `<span class="font-medium ${cls}" title="Capitaux propres / Total bilan (seuil recommandé ≥ 20%)">${num.toFixed(1)}%</span>`;
        };

        const rows = bilans
            .map((b, idx) => {
                const prev = bilans[idx + 1] || {};
                const caMasked = Number(b.chiffre_affaires || 0) === 0 && Number(b.resultat_net || 0) !== 0;
                const prevCaMasked = Number(prev.chiffre_affaires || 0) === 0 && Number(prev.resultat_net || 0) !== 0;
                const caEvo = !caMasked && !prevCaMasked ? this.calcEvolutionBadge(b.chiffre_affaires, prev.chiffre_affaires) : "";
                const rnClass = Number(b.resultat_net) < 0 ? "text-red-600" : "text-emerald-700";
                const eff = b.effectif ?? b.effectifs ?? b.effectif_moyen;
                const typeLabel = decodeTypeBilan(b.type_bilan, caMasked);

                return `
      <tr class="border-b border-gray-200 hover:bg-gray-50">
        <td class="px-3 py-2 font-medium whitespace-nowrap">
          ${this.escapeHtml(b.exercice)}
          <span class="ml-1 px-1.5 py-0.5 rounded bg-gray-100 text-[10px] text-gray-600" title="Type de bilan INPI">${this.escapeHtml(typeLabel)}</span>
        </td>
        <td class="px-3 py-2 text-right whitespace-nowrap">${formatCellMoney(b, b.chiffre_affaires)}${caEvo}</td>
        <td class="px-3 py-2 text-right whitespace-nowrap">${formatCellMoney(b, b.marge_brute)}</td>
        <td class="px-3 py-2 text-right whitespace-nowrap">${formatCellMoney(b, b.ebe)}</td>
        <td class="px-3 py-2 text-right whitespace-nowrap">${formatCellMoney(b, b.ebit)}</td>
        <td class="px-3 py-2 text-right font-semibold whitespace-nowrap ${rnClass}">${this.formatEuro(b.resultat_net)}</td>
        <td class="px-3 py-2 text-right whitespace-nowrap">${eff !== null && eff !== undefined && eff !== "" ? `${eff} sal.` : "-"}</td>
        <td class="px-3 py-2 text-right whitespace-nowrap">${this.formatRatio(b.taux_endettement)}</td>
        <td class="px-3 py-2 text-right whitespace-nowrap">${formatAutonomie(b.autonomie_financiere)}</td>
        <td class="px-3 py-2 text-right whitespace-nowrap">${formatLiquidite(b.ratio_liquidite)}</td>
      </tr>
    `;
            })
            .join("");

        this.container.find("#financialBilansTable").html(`
      <p class="text-[11px] text-gray-500 mb-2">
        <strong>N.C.</strong> = Compte de résultat déposé sous option de confidentialité •
        <strong>EBE</strong> = Excédent Brut d'Exploitation •
        <strong>EBIT</strong> = Résultat d'exploitation •
        <strong>Autonomie fin.</strong> = Capitaux propres / Total bilan •
        <strong>Liquidité</strong> = Actif circulant / Dettes court terme (sain ≥ 100%).
      </p>
      <table class="min-w-full text-xs text-left text-gray-700 bg-white rounded border border-gray-200">
        <thead class="bg-gray-100 text-gray-600 uppercase">
          <tr>
            <th class="px-3 py-2">Exercice</th>
            <th class="px-3 py-2 text-right" title="Chiffre d'affaires HT">CA & Évolution</th>
            <th class="px-3 py-2 text-right" title="CA - Coûts directs">Marge brute</th>
            <th class="px-3 py-2 text-right" title="Excédent Brut d'Exploitation">EBE</th>
            <th class="px-3 py-2 text-right" title="Résultat d'exploitation">EBIT</th>
            <th class="px-3 py-2 text-right" title="Bénéfice ou perte nette">Résultat net</th>
            <th class="px-3 py-2 text-right">Effectif</th>
            <th class="px-3 py-2 text-right" title="Dettes financières / Capitaux propres">Endettement</th>
            <th class="px-3 py-2 text-right" title="Capitaux propres / Total bilan">Autonomie fin.</th>
            <th class="px-3 py-2 text-right" title="Actif circulant / Dettes court terme">Liquidité</th>
          </tr>
        </thead>
        <tbody>${rows}</tbody>
      </table>
    `);
    }

    getDataCustomers_pro(id_customer, callback) {
        this.ajax.post(
            "Business",
            "getDataCustomers_pro",
            { id_customer: id_customer },
            (error, data) => {
                if (error) {
                    console.error("Erreur lors de la récupération des informations financières :", error);
                    callback(null);
                } else {
                    callback(data);
                }
            }
        );
    }
}

export default Business_ClientDetail_pro_Financial;
window.Business_ClientDetail_pro_Financial = Business_ClientDetail_pro_Financial;
