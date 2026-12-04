/* Use Strict */

export class Business_ClientDetail_pro_projectDetail {
  constructor(container, cookie, ajax, idProject, id_customer, id_customer_pro) {
    this.container       = container;
    this.cookie          = cookie;
    this.ajax            = ajax;
    this.idProject       = idProject;
    this.id_customer     = id_customer;
    this.id_customer_pro = id_customer_pro;
  }

  initialize() {
    this.html = this.getHtml();
    this.container.html(this.html);
    this.loadData();
    this.bindEvents();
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

  getHtml() {
    return `
      <div class="p-6">
        <div class="bg-white rounded-lg shadow-lg p-6 space-y-6">
          <div class="flex flex-wrap items-center justify-between gap-4 border-b border-gray-200 pb-4">
            <div class="flex items-center gap-3">
              <button type="button" class="btn circle" id="back-to-client-pro" title="Retour au client">
                <i class="fa-solid fa-arrow-left mr-1"></i> Retour
              </button>
              <div>
                <h2 class="text-xl font-bold text-gray-800" id="project-detail-title">Détail du projet #${this.escapeHtml(this.idProject)}</h2>
                <p class="text-xs text-gray-500" id="project-detail-subtitle">Chargement des informations...</p>
              </div>
            </div>
            <div id="project-detail-status"></div>
          </div>

          <div class="border-b border-gray-200">
            <nav class="flex flex-wrap gap-2" aria-label="Onglets projet">
              <button type="button" class="project-tab-btn px-4 py-2 text-sm font-medium border-b-2 border-blue-600 text-blue-600" data-tab="product">
                <i class="fa-solid fa-boxes-stacked mr-1"></i> Produits
              </button>
              <button type="button" class="project-tab-btn px-4 py-2 text-sm font-medium border-b-2 border-transparent text-gray-600 hover:text-gray-800" data-tab="document">
                <i class="fa-solid fa-folder-open mr-1"></i> Documents
              </button>
              <button type="button" class="project-tab-btn px-4 py-2 text-sm font-medium border-b-2 border-transparent text-gray-600 hover:text-gray-800" data-tab="solution">
                <i class="fa-solid fa-lightbulb mr-1"></i> Solutions
              </button>
            </nav>
          </div>

          <div id="project-tab-content" class="pt-2"></div>
        </div>
      </div>`;
  }

  loadData() {
    this.ajax.post("Business", "getProjectListCustomerDetail_pro", { id_customer: this.id_customer }, (error, data) => {
      if (!error && Array.isArray(data)) {
        const project = data.find(p => String(p.Id_Business__project) === String(this.idProject));
        if (project) {
          this.container.find("#project-detail-title").text(project.name || `Projet #${this.idProject}`);
          this.container.find("#project-detail-subtitle").text(
              `Réf. #${project.Id_Business__project} • Créé le ${project.date_creation || "—"} • Estimation : ${Standard_money.format(project.estimate || 0)}`
          );
          const statusObj = (window.Business_ClientDetail_pro_project?.PROJECT_STATUSES || []).find(s => s.code === project.status);
          const label = statusObj ? statusObj.label : (project.status || "—");
          const color = statusObj ? statusObj.color : "bg-gray-100 text-gray-700";
          this.container.find("#project-detail-status").html(
              `<span class="inline-block px-3 py-1 rounded-full text-xs font-semibold ${color}">${this.escapeHtml(label)}</span>`
          );
        }
      }
    });

    this.loadTab("product");
  }

  loadTab(tabName) {
    const $tabContainer = this.container.find("#project-tab-content");

    this.container.find(".project-tab-btn").each(function () {
      const active = $(this).attr("data-tab") === tabName;
      $(this)
          .toggleClass("border-blue-600 text-blue-600", active)
          .toggleClass("border-transparent text-gray-600 hover:text-gray-800", !active);
    });

    const TabClasses = {
      product:  window.Business_ClientDetail_pro_projectDetail_Product,
      document: window.Business_ClientDetail_pro_projectDetail_Document,
      solution: window.Business_ClientDetail_pro_projectDetail_Solution,
    };

    const TabClass = TabClasses[tabName];
    if (typeof TabClass === "function") {
      const instance = new TabClass(
          $tabContainer, this.cookie, this.ajax,
          this.idProject, this.id_customer, this.id_customer_pro
      );
      instance.initialize();
    } else {
      $tabContainer.html(`<p class="text-red-500 text-sm">Module d'onglet introuvable : ${this.escapeHtml(tabName)}</p>`);
    }
  }

  bindEvents() {
    const self = this;

    this.container.off("click", ".project-tab-btn").on("click", ".project-tab-btn", function () {
      const tab = $(this).attr("data-tab");
      self.loadTab(tab);
    });

    this.container.off("click", "#back-to-client-pro").on("click", "#back-to-client-pro", () => {
      if (typeof window.Business_ClientDetail_pro === "function") {
        const oldContainer = Core_Display.getContainer();
        const clientView = new window.Business_ClientDetail_pro(
            oldContainer, self.cookie, self.ajax,
            self.id_customer, self.id_customer_pro
        );
        Core_Display.initialize(clientView);
        Core_Display.display();
      } else {
        window.history.back();
      }
    });
  }
}

export default Business_ClientDetail_pro_projectDetail;
window.Business_ClientDetail_pro_projectDetail = Business_ClientDetail_pro_projectDetail;