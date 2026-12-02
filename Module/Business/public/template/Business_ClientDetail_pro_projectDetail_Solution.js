/* Use Strict */

export class Business_ClientDetail_pro_projectDetail_Solution {
    static SOLUTION_STATUSES = [
        { code: "PRO", label: "Proposée", color: "bg-blue-100 text-blue-800" },
        { code: "VAL", label: "Validée",  color: "bg-emerald-100 text-emerald-800" },
        { code: "WIP", label: "En cours", color: "bg-yellow-100 text-yellow-800" },
        { code: "REJ", label: "Refusée",  color: "bg-red-100 text-red-800" },
    ];

    constructor(container, cookie, ajax, idProject, id_customer, id_customer_pro) {
        this.container = container;
        this.cookie = cookie;
        this.ajax = ajax;
        this.idProject = idProject;
        this.id_customer = id_customer;
        this.id_customer_pro = id_customer_pro;
        this.solutionsList = [];
    }

    initialize() {
        this.html = this.getHtml();
        this.container.html(this.html);
        this.loadData();
        this.bindEvents();
    }

    statusBadge(code) {
        const s = Business_ClientDetail_pro_projectDetail_Solution.SOLUTION_STATUSES.find(x => x.code === code);
        const label = s ? s.label : (code || "Proposée");
        const color = s ? s.color : "bg-gray-100 text-gray-700";
        return `<span class="inline-block px-2 py-0.5 rounded text-xs font-semibold ${color}">${this.escapeHtml(label)}</span>`;
    }

    getHtml() {
        return `
      <div class="project-solutions-container space-y-4">
        <div class="flex flex-wrap justify-between items-center gap-3">
          <div>
            <h3 class="text-base font-semibold text-gray-800">Solutions proposées & retenues</h3>
            <p class="text-xs text-gray-500">Suivi des propositions techniques et fonctionnelles associées au projet</p>
          </div>
          <button type="button" class="btn circle" id="AddSolutionToProject">
            <i class="fa-solid fa-plus mr-1"></i> Ajouter une solution
          </button>
        </div>

        <div class="w-full overflow-x-auto rounded-lg shadow-lg">
          <table class="table table-auto w-full border-collapse border border-gray-300">
            <thead class="bg-gray-100 text-gray-700 text-sm uppercase">
              <tr>
                <th class="p-3 border border-gray-300 text-left">Solution</th>
                <th class="p-3 border border-gray-300 text-left">Description</th>
                <th class="p-3 border border-gray-300 text-center">Statut</th>
                <th class="p-3 border border-gray-300 text-right">Coût estimé (€)</th>
                <th class="p-3 border border-gray-300 text-center">Actions</th>
              </tr>
            </thead>
            <tbody id="table-solution-project-body">
              <!-- Lignes dynamiques -->
            </tbody>
          </table>
        </div>
      </div>`;
    }

    bindEvents() {
        const self = this;

        // Ajouter une solution
        this.container.off("click", "#AddSolutionToProject").on("click", "#AddSolutionToProject", () => {
            const form = self.formAddSolution();
            const popup = new Module_popup("Ajouter une solution au projet", form);
            popup.width("width10");

            popup.addFooterButtons([
                {
                    label: "Annuler",
                    classes: ["btn", "cancel"],
                    onClick: () => popup.remove(),
                },
                {
                    label: "Confirmer",
                    classes: ["btn", "success"],
                    onClick: () => {
                        const $form = $(".form-add-project-solution");
                        if (self.validFormSolution($form, () => self.loadData()) !== false) {
                            popup.remove();
                        }
                    },
                },
            ]);

            popup.show();
        });

        // Voir les détails d'une solution (icône œil)
        this.container.off("click", ".view-solution-project").on("click", ".view-solution-project", (e) => {
            const idx = parseInt($(e.currentTarget).attr("data-index"), 10);
            const item = Array.isArray(self.solutionsList) ? self.solutionsList[idx] : null;
            if (!item) return;

            const title = self.escapeHtml(item.name || item.title || "Solution");
            const statusHtml = self.statusBadge(item.status || "PRO");
            const cost = item.cost !== undefined && item.cost !== null && item.cost !== ""
                ? Standard_money.format(item.cost)
                : "-";

            const detailHtml = `
              <div class="space-y-3 text-sm text-gray-700">
                <div class="flex items-center justify-between border-b pb-2">
                  <span class="font-semibold text-gray-800 text-base">${title}</span>
                  ${statusHtml}
                </div>
                <p><strong>Coût estimé :</strong> ${cost}</p>
                ${item.date_creation ? `<p><strong>Date d'ajout :</strong> ${self.escapeHtml(item.date_creation)}</p>` : ""}
                <div>
                  <span class="block font-semibold mb-1">Description détaillée :</span>
                  <div class="p-3 bg-gray-50 rounded border border-gray-200 whitespace-pre-wrap text-gray-700">
                    ${self.escapeHtml(item.description || "Aucune description renseignée.")}
                  </div>
                </div>
              </div>
            `;

            const popup = new Module_popup(`Détails de la solution — ${title}`, detailHtml);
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

        // Supprimer une solution
        this.container.off("click", ".delete-solution-project").on("click", ".delete-solution-project", (e) => {
            const solutionId = $(e.currentTarget).attr("data-solution");
            const confirmPopup = new Module_popup_warning(
                "Supprimer la solution",
                "<p>Êtes-vous sûr de vouloir supprimer cette solution du projet ? Cette action est irréversible.</p>"
            );
            confirmPopup.width("width8");

            confirmPopup.addFooterButtons([
                {
                    label: "Annuler",
                    classes: ["btn", "cancel"],
                    onClick: () => confirmPopup.remove(),
                },
                {
                    label: "Confirmer",
                    classes: ["btn", "success"],
                    onClick: () => {
                        self.deleteProjectSolution(solutionId, () => {
                            self.loadData();
                            confirmPopup.remove();
                        });
                    },
                },
            ]);

            confirmPopup.show();
        });
    }

    loadData() {
        const self = this;
        this.getProjectSolutionList(this.idProject, (data) => {
            const tbody = self.container.find("#table-solution-project-body");
            tbody.empty();

            if (!data || !Array.isArray(data) || data.length === 0) {
                self.solutionsList = [];
                tbody.append(`
                  <tr class="bg-white">
                    <td colspan="5" class="p-4 text-center text-gray-500">Aucune solution enregistrée pour ce projet.</td>
                  </tr>
                `);
                return;
            }

            self.solutionsList = data;

            data.forEach((item, index) => {
                const solId = item.Id_Business__project_solution ?? item.id ?? "";
                const name = self.escapeHtml(item.name || item.title || "-");
                const desc = self.escapeHtml(item.description || "-");
                const cost = item.cost !== undefined && item.cost !== null && item.cost !== ""
                    ? Standard_money.format(item.cost)
                    : "-";

                tbody.append(`
                  <tr class="bg-white hover:bg-gray-50 text-sm">
                    <td class="p-3 border border-gray-300 font-medium">${name}</td>
                    <td class="p-3 border border-gray-300 text-gray-600 max-w-md truncate" title="${desc}">${desc}</td>
                    <td class="p-3 border border-gray-300 text-center whitespace-nowrap">${self.statusBadge(item.status)}</td>
                    <td class="p-3 border border-gray-300 text-right whitespace-nowrap">${cost}</td>
                    <td class="p-3 border border-gray-300 text-center whitespace-nowrap">
                      <div class="inline-flex items-center justify-center gap-1">
                        <button type="button" class="btn small circle view-solution-project" data-index="${index}" title="Voir les détails de la solution">
                          <i class="fa-solid fa-eye"></i>
                        </button>
                        <button type="button" class="btn btn-danger small circle delete-solution-project" data-solution="${solId}" title="Supprimer la solution">
                          <i class="fa-solid fa-trash"></i>
                        </button>
                      </div>
                    </td>
                  </tr>
                `);
            });
        });
    }

    formAddSolution() {
        const statusOptions = Business_ClientDetail_pro_projectDetail_Solution.SOLUTION_STATUSES
            .map(s => `<option value="${s.code}">${s.label}</option>`)
            .join("");

        return `
          <form class="form-add-project-solution space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700">Titre de la solution</label>
              <input type="text" name="name" class="solution_name mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm" required>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700">Statut</label>
                <select name="status" class="solution_status mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm">
                  ${statusOptions}
                </select>
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700">Coût estimé HT (€)</label>
                <input type="number" step="0.01" name="cost" class="solution_cost mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm">
              </div>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">Description</label>
              <textarea name="description" rows="4" class="solution_description mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm"></textarea>
            </div>
          </form>
        `;
    }

    validFormSolution($form, onSuccess) {
        const name = ($form.find(".solution_name").val() || "").trim();
        const status = $form.find(".solution_status").val() || "PRO";
        const cost = $form.find(".solution_cost").val();
        const description = ($form.find(".solution_description").val() || "").trim();

        if (!name || name.length < 2) {
            new Module_popup_error("Validation échouée", "Le titre de la solution est obligatoire (2 caractères minimum).").show();
            return false;
        }

        const payload = {
            id_project: this.idProject,
            name: name,
            status: status,
            cost: cost !== "" ? parseFloat(cost) : null,
            description: description,
        };

        this.addProjectSolution(JSON.stringify(payload), () => {
            if (typeof onSuccess === "function") {
                onSuccess();
            }
        });

        return true;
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

    getProjectSolutionList(id_project, callback) {
        this.ajax.post(
            "Business",
            "getProjectSolutionList",
            { id_project: id_project },
            (error, data) => {
                if (error) {
                    console.error("getProjectSolutionList:", error);
                    callback([]);
                } else {
                    callback(data);
                }
            }
        );
    }

    addProjectSolution(dataJson, callback) {
        this.ajax.post(
            "Business",
            "addProjectSolution",
            { dataJson: dataJson },
            (error, data) => {
                if (error) {
                    console.error("addProjectSolution:", error);
                    callback(null);
                } else {
                    callback(data);
                }
            }
        );
    }

    deleteProjectSolution(id_solution, callback) {
        this.ajax.post(
            "Business",
            "deleteProjectSolution",
            { id_solution: id_solution },
            (error, data) => {
                if (error) {
                    console.error("deleteProjectSolution:", error);
                    callback(null);
                } else {
                    callback(data);
                }
            }
        );
    }
}

export default Business_ClientDetail_pro_projectDetail_Solution;
window.Business_ClientDetail_pro_projectDetail_Solution = Business_ClientDetail_pro_projectDetail_Solution;