/* Use Strict */

export class Business_ClientDetail_pro_project {

  static PROJECT_STATUSES = [
    { code: "NEW", label: "Nouveau",     color: "bg-blue-100 text-blue-800" },
    { code: "WIP", label: "En cours",    color: "bg-yellow-100 text-yellow-800" },
    { code: "WAI", label: "En attente",  color: "bg-gray-100 text-gray-700" },
    { code: "REV", label: "En révision", color: "bg-purple-100 text-purple-800" },
    { code: "END", label: "Terminé",     color: "bg-green-100 text-green-800" },
    { code: "CAN", label: "Annulé",      color: "bg-red-100 text-red-800" },
  ];

  constructor(container, cookie, ajax, id_customer, id_customer_pro) {
    this.container       = container;
    this.cookie          = cookie;
    this.ajax            = ajax;
    this.id_customer     = id_customer;
    this.id_customer_pro = id_customer_pro;
    this.projectsList    = [];
  }

  /** Retourne un badge HTML coloré pour un code statut */
  statusBadge(code) {
    const s     = Business_ClientDetail_pro_project.PROJECT_STATUSES.find(x => x.code === code);
    const label = s ? s.label : (code || "—");
    const color = s ? s.color : "bg-gray-100 text-gray-600";
    return `<span class="inline-block px-2 py-0.5 rounded text-xs font-semibold ${color}">${label}</span>`;
  }

  escapeHtml(str) {
    if (!str) return "";
    return String(str)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");
  }

  // ── Cycle de vie ──────────────────────────────────────────────
  initialize() {
    this.html = this.getHtml();
    this.container.html(this.html);
    this.loadData();
    this.bindEvents();
  }

  getHtml() {
    return this.tablelistProject();
  }

  loadData() {
    this.getDataCustomers_pro(this.id_customer, () => {
      this.tablelistProject();
    });
  }

  // ── Événements ───────────────────────────────────────────────
  bindEvents() {
    const self = this;

    // Ajouter un projet
    this.container.off("click", "#AddProject").on("click", "#AddProject", () => {
      const form        = self.formAddProject();
      const windowAdded = new Module_popup("Ajouter un projet", form);
      windowAdded.width("width10");
      windowAdded.addFooterButtons([
        { label: "Annuler",   classes: ["btn","cancel"],  onClick: () => windowAdded.remove() },
        { label: "Confirmer", classes: ["btn","success"], onClick: () => {
            const $form = $(".customer-form-add-project");
            if (self.validFormProject($form, () => self.tablelistProject()) !== false) {
              windowAdded.remove();
            }
          }},
      ]);
      windowAdded.show();
    });

    // Aperçu rapide du projet (icône œil)
    this.container.off("click", ".quick-view-project").on("click", ".quick-view-project", (e) => {
      const idx  = parseInt($(e.currentTarget).attr("data-index"), 10);
      const item = Array.isArray(self.projectsList) ? self.projectsList[idx] : null;
      if (!item) return;

      const idProject  = item.Id_Business__project;
      const name       = self.escapeHtml(item.name || "—");
      const dateCreat  = self.escapeHtml(item.date_creation || "—");
      const statusHtml = self.statusBadge(item.status || "");
      const estimate   = Standard_money.format(item.estimate);

      const detailHtml = `
        <div class="space-y-3 text-sm text-gray-700">
          <div class="flex items-center justify-between border-b pb-2">
            <span class="font-semibold text-gray-800 text-base">${name}</span>
            ${statusHtml}
          </div>
          <p><strong>Référence / ID :</strong> #${idProject}</p>
          <p><strong>Date de création :</strong> ${dateCreat}</p>
          <p><strong>Estimation :</strong> ${estimate}</p>
          ${item.description ? `<p><strong>Description :</strong> ${self.escapeHtml(item.description)}</p>` : ""}
        </div>
      `;

      const popup = new Module_popup(`Aperçu du projet — ${name}`, detailHtml);
      popup.width("width8");
      popup.addFooterButtons([
        { label: "Fermer", classes: ["btn","cancel"], onClick: () => popup.remove() },
        { label: "Ouvrir le projet", classes: ["btn","success"], onClick: () => {
            popup.remove();
            const oldContainer = Core_Display.getContainer();
            const newbodyClass = new Business_ClientDetail_pro_projectDetail(
                oldContainer, self.cookie, self.ajax,
                idProject, self.id_customer, self.id_customer_pro
            );
            Core_Display.initialize(newbodyClass);
            Core_Display.display();
          }},
      ]);
      popup.show();
    });

    // Supprimer un projet
    this.container.off("click", ".delete-project").on("click", ".delete-project", (e) => {
      const id_project   = $(e.currentTarget).attr("attr-project");
      const confirmPopup = new Module_popup_warning(
          "Supprimer le projet",
          "<p>Êtes-vous sûr de vouloir supprimer ce projet ? Cette action est irréversible.</p>"
      );
      confirmPopup.width("width8");
      confirmPopup.addFooterButtons([
        { label: "Annuler",   classes: ["btn","cancel"],  onClick: () => confirmPopup.remove() },
        { label: "Confirmer", classes: ["btn","success"], onClick: () => {
            self.removeProjectSend(id_project, () => {
              confirmPopup.remove();
              self.tablelistProject();
            });
          }},
      ]);
      confirmPopup.show();
    });

    // Voir le détail complet du projet
    this.container.off("click", ".spec-info-project").on("click", ".spec-info-project", (e) => {
      const id_project  = $(e.currentTarget).attr("attr-project");
      const oldContainer = Core_Display.getContainer();
      const newbodyClass = new Business_ClientDetail_pro_projectDetail(
          oldContainer, self.cookie, self.ajax,
          id_project, self.id_customer, self.id_customer_pro
      );
      Core_Display.initialize(newbodyClass);
      Core_Display.display();
    });

    // Renommer un projet
    this.container.off("click", ".rename-project").on("click", ".rename-project", (e) => {
      const id_project  = $(e.currentTarget).attr("attr-project");
      const currentName = $(e.currentTarget).attr("attr-name") || "";
      const form = `
        <form class="form-rename-project space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700">Nom / Référence</label>
            <input type="text" id="rename_project_name"
              value="${self.escapeHtml(currentName)}"
              class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
          </div>
        </form>`;
      const popup = new Module_popup("Renommer le projet", form);
      popup.width("width8");
      popup.addFooterButtons([
        { label: "Annuler",   classes: ["btn","cancel"],  onClick: () => popup.remove() },
        { label: "Confirmer", classes: ["btn","success"], onClick: () => {
            const newName = $("#rename_project_name").val().trim();
            if (!newName) return;
            self.updateProject(id_project, { name: newName }, () => {
              popup.remove();
              self.tablelistProject();
            });
          }},
      ]);
      popup.show();
    });

    // Changer le statut d'un projet
    this.container.off("click", ".change-status-project").on("click", ".change-status-project", (e) => {
      const id_project  = $(e.currentTarget).attr("attr-project");
      const currentCode = $(e.currentTarget).attr("attr-status") || "";
      const options = Business_ClientDetail_pro_project.PROJECT_STATUSES
          .map(s => `<option value="${s.code}" ${s.code === currentCode ? "selected" : ""}>${s.label}</option>`)
          .join("");
      const form = `
        <form class="form-status-project space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700">Nouveau statut</label>
            <select id="project_new_status"
              class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
              ${options}
            </select>
          </div>
        </form>`;
      const popup = new Module_popup("Changer le statut", form);
      popup.width("width8");
      popup.addFooterButtons([
        { label: "Annuler",   classes: ["btn","cancel"],  onClick: () => popup.remove() },
        { label: "Confirmer", classes: ["btn","success"], onClick: () => {
            const newStatus = $("#project_new_status").val();
            self.updateProject(id_project, { status: newStatus }, () => {
              popup.remove();
              self.tablelistProject();
            });
          }},
      ]);
      popup.show();
    });
  }

  // ── Rendu tableau ────────────────────────────────────────────
  tablelistProject() {
    const self = this;
    const tablelist = `
      <button class="btn circle mb-3" id="AddProject">
        <i class="fa-solid fa-plus mr-1"></i> Ajouter un projet
      </button>
      <table class="table table-auto w-full border-collapse border border-gray-300 shadow-lg">
        <thead>
          <tr class="text-white">
            <th class="p-3 border border-gray-300">Nom / Référence</th>
            <th class="p-3 border border-gray-300">Date création</th>
            <th class="p-3 border border-gray-300">Statut</th>
            <th class="p-3 border border-gray-300">Estimation</th>
            <th class="p-3 border border-gray-300 text-center">Actions</th>
          </tr>
        </thead>
        <tbody id="table-project-body">
          <!-- Les lignes seront insérées ici dynamiquement -->
        </tbody>
      </table>`;

    $(".tableprojectListCustomer").html(tablelist);

    this.getProjectListCustomerDetail_pro(this.id_customer, (data) => {
      const tbody = $("#table-project-body");
      tbody.empty();

      if (!data || !Array.isArray(data) || data.length === 0) {
        this.projectsList = [];
        tbody.append(`
          <tr class="bg-white">
            <td colspan="5" class="p-4 text-center text-gray-500">Aucun projet enregistré.</td>
          </tr>
        `);
        return;
      }

      this.projectsList = data;

      data.forEach((item, index) => {
        const name       = self.escapeHtml(item.name || "");
        const idProject  = item.Id_Business__project;
        const statusCode = item.status || "";
        tbody.append(`
          <tr class="bg-white hover:bg-gray-50">
            <td class="p-3 border border-gray-300 font-medium">${name}</td>
            <td class="p-3 border border-gray-300 text-gray-500 text-sm">${self.escapeHtml(item.date_creation || "")}</td>
            <td class="p-3 border border-gray-300">${self.statusBadge(statusCode)}</td>
            <td class="p-3 border border-gray-300">${Standard_money.format(item.estimate)}</td>
            <td class="p-3 border border-gray-300">
              <div class="flex gap-1 justify-center flex-wrap">
                <button type="button" class="btn circle quick-view-project"
                  data-index="${index}"
                  title="Aperçu rapide">
                  <i class="fa-solid fa-eye"></i>
                </button>
                <button type="button" class="btn circle spec-info-project"
                  attr-project="${idProject}"
                  title="Voir le détail">
                  <i class="fa-solid fa-magnifying-glass"></i>
                </button>
                <button type="button" class="btn circle rename-project"
                  attr-project="${idProject}"
                  attr-name="${name}"
                  title="Renommer">
                  <i class="fa-solid fa-pencil"></i>
                </button>
                <button type="button" class="btn circle change-status-project"
                  attr-project="${idProject}"
                  attr-status="${self.escapeHtml(statusCode)}"
                  title="Changer le statut">
                  <i class="fa-solid fa-rotate"></i>
                </button>
                <button type="button" class="btn circle btn-danger delete-project"
                  attr-project="${idProject}"
                  title="Supprimer">
                  <i class="fa-solid fa-trash"></i>
                </button>
              </div>
            </td>
          </tr>`);
      });
    });

    return tablelist;
  }

  // ── Formulaire d'ajout ───────────────────────────────────────
  formAddProject() {
    const statusOptions = Business_ClientDetail_pro_project.PROJECT_STATUSES
        .map(s => `<option value="${s.code}">${s.label}</option>`)
        .join("");
    return `
      <form id="customer-form-add-project" class="customer-form-add-project space-y-4">
        <div class="grid grid-cols-1 gap-4">
          <div>
            <label for="Name_project" class="block text-sm font-medium text-gray-700">Nom / Référence</label>
            <input type="text" id="Name_project" name="Name_project" placeholder="Ex : Dossier 2025-001"
              class="Name_project mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
          </div>
          <div>
            <label for="status_project" class="block text-sm font-medium text-gray-700">Statut initial</label>
            <select id="status_project" name="status_project"
              class="status_project mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
              ${statusOptions}
            </select>
          </div>
          <div>
            <label for="date_creation_project" class="block text-sm font-medium text-gray-700">Date de création</label>
            <input type="date" id="date_creation_project" name="date_creation_project"
              class="date_creation_project mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
          </div>
        </div>
      </form>`;
  }

  validFormProject(formData, onSuccess) {
    const errors        = [];
    const date_creation = formData.find(".date_creation_project").val().trim();
    const name          = formData.find(".Name_project").val().trim();

    if (!date_creation) errors.push("La date de création est obligatoire.");
    if (!name)          errors.push("Le nom / référence est obligatoire.");

    if (errors.length > 0) {
      new Module_popup_error("Validation échouée", errors.join("<br>")).show();
      return false;
    }

    const payload = {};
    formData.serializeArray().forEach(({ name, value }) => { payload[name] = value; });
    payload["id_customer"] = this.id_customer;

    this.AddProjectCustomer(JSON.stringify(payload), () => {
      if (typeof onSuccess === "function") {
        onSuccess();
      }
    });
    return true;
  }

  // ── Appels AJAX ──────────────────────────────────────────────
  getDataCustomers_pro(id_customer, callback) {
    this.ajax.post("Business", "getDataCustomers_pro", { id_customer }, (error, data) => {
      if (error) { console.error("getDataCustomers_pro:", error); callback(null); }
      else        callback(data);
    });
  }

  getProjectListCustomerDetail_pro(id_customer, callback) {
    this.ajax.post("Business", "getProjectListCustomerDetail_pro", { id_customer }, (error, data) => {
      if (error) { console.error("getProjectListCustomerDetail_pro:", error); callback(null); }
      else        callback(data);
    });
  }

  removeProjectSend(id_project, callback) {
    this.ajax.post("Business", "removeProjectSend", { id_project }, (error, data) => {
      if (error) { console.error("removeProjectSend:", error); callback(null); }
      else        callback(data);
    });
  }

  AddProjectCustomer(dataJson, callback) {
    this.ajax.post("Business", "AddProjectCustomer", { dataJson }, (error, data) => {
      if (error) { console.error("AddProjectCustomer:", error); callback(null); }
      else        callback(data);
    });
  }

  /** Met à jour le nom et/ou le statut d'un projet */
  updateProject(id_project, fields, callback) {
    this.ajax.post("Business", "updateProject", { id_project, ...fields }, (error, data) => {
      if (error) { console.error("updateProject:", error); callback(null); }
      else        callback(data);
    });
  }
}

// Export de la classe pour utilisation dans d'autres modules
export default Business_ClientDetail_pro_project;
window.Business_ClientDetail_pro_project = Business_ClientDetail_pro_project;
