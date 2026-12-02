/* Use Strict */

export class Business_ClientDetail_private {
  constructor(container, cookie, ajax, id_customer) {
    this.container    = container;
    this.cookie       = cookie;
    this.ajax         = ajax;
    this.id_customer  = parseInt(id_customer, 10) || 0;
    this.customerData = null;
  }

  initialize() {
    this.html = this.getHtml();
    this.container.html(this.html);
    this.bindEvents();
    this.loadData();
  }

  getHtml() {
    return `
    <div class="client-detail-container bg-white shadow-md rounded-lg p-6 m-4">
      <div class="header-section flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-gray-200 mb-4">
        <div class="title">
          <h1 class="text-2xl font-bold text-gray-800">Détails client particulier : <span class="privateFullName"></span></h1>
          <p class="text-sm text-gray-500">Date création: <span id="PrivateCreationDate"></span></p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <button
            id="backToClientsPrivateBtn"
            class="text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 px-4 py-2 rounded-md border border-gray-300">
            <i class="fa-solid fa-arrow-left mr-1"></i> Retour
          </button>
          <button
            id="viewRelatedCompaniesPrivateBtn"
            class="text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:ring-2 focus:ring-indigo-300 px-4 py-2 rounded-md">
            <i class="fa-solid fa-eye mr-1"></i> Entreprises liées
          </button>
          <button
            id="editClientDetailPrivateBtn"
            class="text-sm font-medium text-white bg-blue-500 hover:bg-blue-600 focus:ring-2 focus:ring-blue-300 px-4 py-2 rounded-md">
            Modifier le client
          </button>
        </div>
      </div>

      <div class="info-grid grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
        <div class="info-card bg-gray-50 p-4 rounded-md shadow-sm">
          <h2 class="text-lg font-semibold text-gray-700">Informations Générales</h2>
          <ul class="mt-2 text-sm text-gray-600 space-y-1">
            <li><strong>Prénom :</strong> <span id="PrivateFirstname"></span></li>
            <li><strong>Nom :</strong> <span id="PrivateLastname"></span></li>
            <li><strong>Date de naissance :</strong> <span id="PrivateBirthday"></span></li>
            <li><strong>Email :</strong> <span id="PrivateMail"></span></li>
            <li><strong>Téléphone :</strong> <span id="PrivatePhone"></span></li>
          </ul>
        </div>
        <div class="info-card bg-gray-50 p-4 rounded-md shadow-sm">
          <h2 class="text-lg font-semibold text-gray-700">Adresse</h2>
          <ul class="mt-2 text-sm text-gray-600 space-y-1">
            <li><strong>Pays :</strong> <span id="default_country"></span></li>
            <li><strong>Ville :</strong> <span id="default_city"></span></li>
            <li><strong>Code Postal :</strong> <span id="default_cp"></span></li>
            <li><strong>Adresse :</strong> <span id="default_address"></span></li>
            <li><strong>Complément d'adresse :</strong> <span id="default_additional_address"></span></li>
          </ul>
        </div>
      </div>

      <div class="tabs-section mt-8">
        <div class="tabPrivate"></div>
      </div>
    </div>
    `;
  }

  bindEvents() {
    const self = this;

    $("#backToClientsPrivateBtn").off("click").on("click", function () {
      const listView = new Business_client(self.container, self.cookie, self.ajax);
      Core_Display.initialize(listView);
      Core_Display.display();
    });

    $("#viewRelatedCompaniesPrivateBtn").off("click").on("click", function () {
      self.openRelatedCompaniesModal();
    });

    $("#editClientDetailPrivateBtn").off("click").on("click", function () {
      if (!self.customerData) return;
      const form = self.formEditCustomer(self.customerData);
      const windowEdit = new Module_popup("Modifier le client", form);
      windowEdit.width("width10");
      windowEdit.addFooterButtons([
        { label: "Annuler", classes: ["btn", "cancel"], onClick: () => windowEdit.remove() },
        {
          label: "Confirmer",
          classes: ["btn", "success"],
          onClick: () => {
            self.submitEditCustomer($(".customer-formEdit"), windowEdit);
          },
        },
      ]);
      windowEdit.show();
    });

    this.renderTabs();
  }

  renderTabs() {
    const $tabContainer = this.container.find(".tabPrivate");
    if (!$tabContainer.length) return;

    $tabContainer.empty();
    this.myTabs = new Module_Tab($tabContainer);

    this.addressTab = new Business_ClientDetail_pro_Address(null, this.cookie, this.ajax, this.id_customer, 0);
    this.projectTab = new Business_ClientDetail_pro_project(null, this.cookie, this.ajax, this.id_customer, 0);

    this.myTabs.addTab(
        "address",
        '<i class="fa-solid fa-map"></i>&nbsp;Adresse',
        `<div class="tableaddressListCustomer"></div>`
    );

    this.myTabs.addTab(
        "relatedCompanies",
        '<i class="fa-solid fa-building"></i>&nbsp;Entreprises liées',
        `<div class="privateRelatedCompaniesTab"></div>`
    );

    this.myTabs.addTab(
        "project",
        '<i class="fa-solid fa-briefcase"></i>&nbsp;Projet',
        `<div class="tableprojectListCustomer"></div>`
    );

    this.addressTab.container = this.myTabs.tabs["address"].content.find(".tableaddressListCustomer");
    this.addressTab.initialize();

    this.renderRelatedCompaniesTab(
        this.myTabs.tabs["relatedCompanies"].content.find(".privateRelatedCompaniesTab")
    );

    this.projectTab.container = this.myTabs.tabs["project"].content.find(".tableprojectListCustomer");
    this.projectTab.initialize();

    this.myTabs.setActiveTab("address");
  }

  loadData() {
    const self = this;
    this.ajax.post(
        "Business",
        "getDataCustomers_private",
        { id_customer: this.id_customer },
        (error, rawData) => {
          const data = Array.isArray(rawData) ? (rawData[0] || null) : rawData;
          if (error || !data || Object.keys(data).length === 0) {
            console.error("Erreur lors du chargement du client particulier :", error, rawData);
            return;
          }

          const resolvedCustomerId = parseInt(data.Id_Business__customers || data.id_customer || 0, 10);
          if (resolvedCustomerId > 0 && self.id_customer !== resolvedCustomerId) {
            self.id_customer = resolvedCustomerId;
            if (self.addressTab) {
              self.addressTab.id_customer = resolvedCustomerId;
              self.addressTab.initialize();
            }
            if (self.projectTab) {
              self.projectTab.id_customer = resolvedCustomerId;
              self.projectTab.initialize();
            }
          }

          self.customerData = data;
          const fullName = `${data.firstname || ""} ${data.lastname || ""}`.trim() || "Particulier";
          const displayBirthday = (data.birthday && data.birthday !== "0000-00-00") ? data.birthday : "-";

          $(".privateFullName").text(fullName);
          $("#PrivateCreationDate").text(data.creation_date || "-");
          $("#PrivateFirstname").text(data.firstname || "-");
          $("#PrivateLastname").text(data.lastname || "-");
          $("#PrivateBirthday").text(displayBirthday);
          $("#PrivateMail").html(data.mail ? `<a href="mailto:${self.escapeHtml(data.mail)}" class="text-blue-600 hover:underline">${self.escapeHtml(data.mail)}</a>` : "-");
          $("#PrivatePhone").html(data.phone ? `<a href="tel:${self.escapeHtml(data.phone)}" class="text-blue-600 hover:underline">${self.escapeHtml(data.phone)}</a>` : "-");

          $("#default_country").text(data.default_country || "-");
          $("#default_city").text(data.default_city || "-");
          $("#default_cp").text(data.default_cp || "-");
          $("#default_address").text(data.default_address || "-");
          $("#default_additional_address").text(data.default_additional_address || "-");

          if (self.myTabs && self.myTabs.tabs["relatedCompanies"]) {
            self.renderRelatedCompaniesTab(
                self.myTabs.tabs["relatedCompanies"].content.find(".privateRelatedCompaniesTab")
            );
          }
        }
    );
  }

  buildRelatedPayload() {
    return {
      id_customer: parseInt(this.id_customer || 0, 10),
      siren: "",
      firstname: (this.customerData && this.customerData.firstname) ? String(this.customerData.firstname).trim() : "",
      lastname: (this.customerData && this.customerData.lastname) ? String(this.customerData.lastname).trim() : ""
    };
  }

  renderRelatedCompaniesTab($target) {
    const self = this;
    const payload = this.buildRelatedPayload();

    if (!payload.id_customer && !payload.firstname && !payload.lastname) {
      $target.html(`
        <div class="p-6 text-center text-gray-500 text-sm">
          <i class="fa-solid fa-spinner fa-spin mr-2"></i>Chargement des informations du client...
        </div>
      `);
      return;
    }

    $target.html(`
      <div class="p-6 text-center text-gray-500 text-sm">
        <i class="fa-solid fa-spinner fa-spin mr-2"></i>Recherche des entreprises liées...
      </div>
    `);

    this.ajax.post(
        "Business",
        "getRelatedCompaniesByCustomer",
        payload,
        (error, response) => {
          if (error || !response || response.success === false) {
            const msg = (response && response.message) || "Impossible de récupérer les entreprises liées.";
            $target.html(`<div class="p-4 text-center text-red-600 text-sm">${self.escapeHtml(msg)}</div>`);
            return;
          }
          self.renderCompaniesTable($target, response.companies || [], null);
        }
    );
  }

  openRelatedCompaniesModal() {
    const self = this;
    const customerName = this.customerData
        ? `${this.customerData.firstname || ""} ${this.customerData.lastname || ""}`.trim()
        : "Particulier";
    const modalContainerId = `privateRelatedModal_${Date.now()}`;

    const popup = new Module_popup(
        `Entreprises liées — ${this.escapeHtml(customerName)}`,
        `<div id="${modalContainerId}" class="w-full"><div class="p-6 text-center text-gray-600"><i class="fa-solid fa-spinner fa-spin text-2xl mb-2"></i><p>Recherche en cours...</p></div></div>`
    );
    popup.width("width12");
    popup.addFooterButtons([
      { label: "Fermer", classes: ["btn", "cancel"], onClick: () => popup.remove() },
    ]);
    popup.show();

    this.ajax.post(
        "Business",
        "getRelatedCompaniesByCustomer",
        this.buildRelatedPayload(),
        (error, response) => {
          const $content = $(`#${modalContainerId}`);
          if (error || !response || response.success === false) {
            const msg = (response && response.message) || "Impossible de récupérer les entreprises liées.";
            $content.html(`<div class="p-4 text-center text-red-600 font-medium">${self.escapeHtml(msg)}</div>`);
            return;
          }
          self.renderCompaniesTable($content, response.companies || [], popup);
        }
    );
  }

  renderCompaniesTable($target, companies, popupToClose) {
    const self = this;
    if (!Array.isArray(companies) || companies.length === 0) {
      $target.html(`
        <div class="p-6 text-center text-gray-500 text-sm">
          <i class="fa-solid fa-building-circle-xmark text-2xl mb-2 block"></i>
          Aucune entreprise liée trouvée pour ce client.
        </div>
      `);
      return;
    }

    const rowsHtml = companies.map((comp) => {
      const badgeHtml = comp.in_erp
          ? `<span class="px-2 py-1 text-xs font-semibold rounded bg-green-100 text-green-800">Dans l'ERP</span>`
          : `<span class="px-2 py-1 text-xs font-semibold rounded bg-blue-100 text-blue-800">Annuaire officiel</span>`;

      const actionBtn = comp.in_erp && comp.id_customer > 0
          ? `<button type="button" class="btn small circle openRelatedProDetail" attr-data="${comp.id_customer}" attr-data_pro="${comp.id_customer_pro}" title="Ouvrir la fiche entreprise">
             <i class="fa-solid fa-magnifying-glass"></i>
           </button>`
          : (comp.siren
              ? `<button type="button" class="btn small circle success importAndOpenRelatedPro" attr-siren="${self.escapeHtml(comp.siren)}" title="Ajouter à l'ERP et ouvrir la fiche">
               <i class="fa-solid fa-plus"></i>
             </button>`
              : `<span class="text-xs text-gray-400">-</span>`);

      return `
        <tr>
          <td class="font-medium">${self.escapeHtml(comp.name || "-")}</td>
          <td>${self.escapeHtml(comp.siren || "-")}</td>
          <td>${self.escapeHtml(comp.city || "-")}</td>
          <td>${self.escapeHtml(comp.role || "-")}</td>
          <td>${badgeHtml}</td>
          <td class="text-center">${actionBtn}</td>
        </tr>`;
    }).join("");

    $target.html(`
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
          <tbody>${rowsHtml}</tbody>
        </table>
      </div>
    `);

    $target.find(".openRelatedProDetail").off("click").on("click", function () {
      const targetCustomerId = $(this).attr("attr-data");
      const targetProId = $(this).attr("attr-data_pro");
      if (popupToClose) popupToClose.remove();
      const detailView = new Business_ClientDetail_pro(self.container, self.cookie, self.ajax, targetCustomerId, targetProId);
      Core_Display.initialize(detailView);
      Core_Display.display();
    });

    $target.find(".importAndOpenRelatedPro").off("click").on("click", function () {
      const $btn = $(this);
      const targetSiren = $btn.attr("attr-siren") || "";
      if (!targetSiren) return;
      $btn.prop("disabled", true).html('<i class="fa-solid fa-spinner fa-spin"></i>');
      self.ajax.post("Business", "importCompanyBySiren", { siren: targetSiren }, (err, res) => {
        if (err || !res || !res.success || !res.id_customer) {
          $btn.prop("disabled", false).html('<i class="fa-solid fa-plus"></i>');
          return;
        }
        if (popupToClose) popupToClose.remove();
        const detailView = new Business_ClientDetail_pro(self.container, self.cookie, self.ajax, res.id_customer, res.id_customer_pro);
        Core_Display.initialize(detailView);
        Core_Display.display();
      });
    });
  }

  formEditCustomer(data) {
    const privateId = data.Id_Business__customers_private || this.id_customer;
    const rawBirthday = (data.birthday && data.birthday !== "0000-00-00") ? data.birthday : "";
    return `
      <form id="customer-form" class="customer-formEdit space-y-4">
        <input type="hidden" name="client_type_form" id="client_type_form" value="par">
        <input type="hidden" name="id_customer" id="id_customer" value="${privateId}">
        <div>
          <label for="firstname" class="block text-sm font-medium text-gray-700">Prénom *</label>
          <input type="text" id="firstname" name="firstname" value="${this.escapeHtml(data.firstname || "")}" class="w-full p-2.5 border border-gray-300 rounded-md">
        </div>
        <div>
          <label for="lastname" class="block text-sm font-medium text-gray-700">Nom *</label>
          <input type="text" id="lastname" name="lastname" value="${this.escapeHtml(data.lastname || "")}" class="w-full p-2.5 border border-gray-300 rounded-md">
        </div>
        <div>
          <label for="birthday" class="block text-sm font-medium text-gray-700">Date de naissance</label>
          <input type="date" id="birthday" name="birthday" value="${this.escapeHtml(rawBirthday)}" class="w-full p-2.5 border border-gray-300 rounded-md">
        </div>
        <div>
          <label for="mail" class="block text-sm font-medium text-gray-700">Email</label>
          <input type="email" id="mail" name="mail" value="${this.escapeHtml(data.mail || "")}" class="w-full p-2.5 border border-gray-300 rounded-md">
        </div>
        <div>
          <label for="phone" class="block text-sm font-medium text-gray-700">Téléphone</label>
          <input type="tel" id="phone" name="phone" value="${this.escapeHtml(data.phone || "")}" class="w-full p-2.5 border border-gray-300 rounded-md">
        </div>
      </form>
    `;
  }

  submitEditCustomer($form, popupInstance) {
    const firstname = ($form.find("#firstname").val() || "").trim();
    const lastname  = ($form.find("#lastname").val() || "").trim();
    if (!firstname || !lastname) {
      new Module_popup_error("Validation échouée", "Le prénom et le nom sont obligatoires.").show();
      return false;
    }

    const payload = {};
    $form.serializeArray().forEach(({ name, value }) => {
      payload[name] = value;
    });

    const self = this;
    this.ajax.post("Business", "CustomerEditForm", { dataToSave: JSON.stringify(payload) }, (error, response) => {
      if (error || (response && response.success === false)) {
        new Module_popup_error("Erreur", (response && response.message) || "Impossible d'enregistrer les modifications.").show();
        return;
      }
      if (popupInstance) popupInstance.remove();
      self.loadData();
    });
    return true;
  }

  escapeHtml(str) {
    return String(str ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");
  }
}

export default Business_ClientDetail_private;
window.Business_ClientDetail_private = Business_ClientDetail_private;