/* Use Strict */

export class Business_ClientDetail_pro {
  constructor(container, cookie, ajax, id_customer, id_customer_pro) {
    this.container = container;
    this.cookie = cookie;
    this.ajax = ajax;
    this.id_customer = id_customer;
    this.id_customer_pro = id_customer_pro;
  }

  // Initialisation de la classe
  initialize() {
    this.html = this.getHtml();
    this.container.html(this.html);

    this.loadData();
    this.bindEvents();
  }

  // Génération du HTML pour le composant
  getHtml() {
    return `
    <div class="client-detail-container bg-white shadow-md rounded-lg p-6 m-4">
        <div class="header-section flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-gray-200 mb-4">
            <div class="title">
                <h1 class="text-2xl font-bold text-gray-800">Détails client : <span class="nameCustomers"></span></h1>
                <p class="text-sm text-gray-500">Date création: <span id="Creation_date"></span></p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button 
                    id="viewRelatedCompaniesDetailBtn"
                    class="text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:ring-2 focus:ring-indigo-300 px-4 py-2 rounded-md">
                    <i class="fa-solid fa-eye mr-1"></i> Entreprises liées
                </button>
                <button 
                    id="syncWebClientBtn"
                    class="text-sm font-medium text-white bg-emerald-600 hover:bg-emerald-700 focus:ring-2 focus:ring-emerald-300 px-4 py-2 rounded-md">
                    <i class="fa-solid fa-rotate mr-1"></i> Synchro web
                </button>
                <button 
                    id="editClientDetailProBtn"
                    class="text-sm font-medium text-white bg-blue-500 hover:bg-blue-600 focus:ring-2 focus:ring-blue-300 px-4 py-2 rounded-md">
                    Modifier le client
                </button>
            </div>
        </div>
        
        <div class="info-grid grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
            <div class="info-card bg-gray-50 p-4 rounded-md shadow-sm">
                <h2 class="text-lg font-semibold text-gray-700">Informations Générales</h2>
                <ul class="mt-2 text-sm text-gray-600 space-y-1">
                    <li><strong>Nom:</strong> <span class="nameCustomers"></span></li>
                    <li><strong>SIRET:</strong> <span id="SiretNumber"></span></li>
                    <li><strong>SIREN:</strong> <span id="SirenNumber"></span></li>
                    <li><strong>Numéro TVA:</strong> <span id="VATNumber"></span></li>
                </ul>
            </div>
            <div class="info-card bg-gray-50 p-4 rounded-md shadow-sm">
                <h2 class="text-lg font-semibold text-gray-700">Adresse</h2>
                <ul class="mt-2 text-sm text-gray-600 space-y-1">
                    <li><strong>Pays:</strong> <span id="default_country"></span></li>
                    <li><strong>Ville:</strong> <span id="default_city"></span></li>
                    <li><strong>Code Postal:</strong> <span id="default_cp"></span></li>
                    <li><strong>Adresse:</strong> <span id="default_address"></span></li>
                    <li><strong>Complément d'adresse:</strong> <span id="default_additional_address"></span></li>
                </ul>
            </div>
        </div>
        
        <div class="tabs-section mt-8">
            <div class="tabTest"></div>
        </div>
    </div>
    `;
  }

  // Liaison des événements
  bindEvents() {
    let self = this;

    $("#viewRelatedCompaniesDetailBtn").off("click").on("click", function () {
      self.openRelatedCompaniesModal();
    });

    $("#editClientDetailProBtn").off("click").on("click", function () {
      if (!self.customerData) {
        return;
      }
      let form = self.formEditCustomer(self.customerData);
      let windowEdit = new Module_popup("Modifier le client", form);
      windowEdit.width("width10");
      windowEdit.addFooterButtons([
        {
          label: "Annuler",
          classes: ["btn", "cancel"],
          onClick: () => {
            windowEdit.remove();
          },
        },
        {
          label: "Confirmer",
          classes: ["btn", "success"],
          onClick: () => {
            if (self.submitEditCustomer($(".customer-formEdit"))) {
              windowEdit.remove();
            }
          },
        },
      ]);
      windowEdit.show();
    });

    $("#syncWebClientBtn").off("click").on("click", function () {
      self.syncWebClient($(this));
    });

    let myTabs = new Module_Tab($(".tabTest"));
    this.addressTab = new Business_ClientDetail_pro_Address(null, self.cookie, self.ajax, self.id_customer, self.id_customer_pro);
    this.memberTab = new Business_ClientDetail_pro_MemberList(null, self.cookie, self.ajax, self.id_customer, self.id_customer_pro);
    this.financialTab = new Business_ClientDetail_pro_Financial(null, self.cookie, self.ajax, self.id_customer, self.id_customer_pro, self.customerData);
    this.projectTab = new Business_ClientDetail_pro_project(null, self.cookie, self.ajax, self.id_customer, self.id_customer_pro);

    myTabs.addTabClass(
        "AdressCustomer",
        '<i class="fa-solid fa-map"></i>&nbsp;Adresse ',
        this.addressTab
    );
    myTabs.addTabClass(
        "ContactList",
        ' <i class="fa-solid fa-people-group"></i>&nbsp;Membre',
        this.memberTab
    );
    myTabs.addTabClass(
        "FinancialInfo",
        ' <i class="fa-solid fa-chart-line"></i>&nbsp;Finances',
        this.financialTab
    );
    myTabs.addTabClass(
        "ProjectList",
        ' <i class="fa-solid fa-briefcase"></i>&nbsp;Projet',
        this.projectTab
    );

    myTabs.show();
  }

  // Charger les données si nécessaire
  loadData() {
    let self = this;
    this.getDataCustomers_pro(this.id_customer, function (data) {
      if (!data) {
        return;
      }
      self.customerData = data;
      $(".nameCustomers").html(data.pro_name);
      $("#SiretNumber").html(data.siret);
      $("#SirenNumber").html(data.siren);
      $("#VATNumber").html(data.vat_number);
      $("#Creation_date").html(data.creation_date);

      $("#default_country").html(data.default_country);
      $("#default_city").html(data.default_city);
      $("#default_cp").html(data.default_cp);
      $("#default_address").html(data.default_address);
      $("#default_additional_address").html(data.default_additional_address);

      if (self.financialTab) {
        self.financialTab.customerData = data;
        if (self.financialTab.container) {
          self.financialTab.loadData(data);
        }
      }
    });
  }


  openRelatedCompaniesModal() {
    let self = this;
    const customerName = (this.customerData && this.customerData.pro_name) || "Client";
    const modalContainerId = `relatedCompaniesBody_${Date.now()}`;

    const loadingHtml = `
    <div id="${modalContainerId}" class="w-full">
      <div class="p-6 text-center text-gray-600">
        <i class="fa-solid fa-spinner fa-spin text-2xl text-royalblue-dark mb-2"></i>
        <p>Recherche des entreprises liées en cours...</p>
      </div>
    </div>
  `;

    const popup = new Module_popup(`Entreprises liées — ${this.escapeHtml(customerName)}`, loadingHtml);
    popup.width("width12");
    popup.addFooterButtons([
      {
        label: "Fermer",
        classes: ["btn", "cancel"],
        onClick: () => {
          popup.remove();
        },
      },
    ]);
    popup.show();

    this.ajax.post(
        "Business",
        "getRelatedCompaniesByCustomer",
        {
          id_customer: parseInt(this.id_customer || 0, 10),
          siren: "",
          firstname: "",
          lastname: ""
        },
        (error, response) => {
          const $content = $(`#${modalContainerId}`);

          if (error || !response || response.success === false) {
            const errMsg = (response && response.message) || "Impossible de récupérer les entreprises liées.";
            $content.html(`<div class="p-4 text-center text-red-600 font-medium">${this.escapeHtml(errMsg)}</div>`);
            return;
          }

          const companies = Array.isArray(response.companies) ? response.companies : [];
          if (companies.length === 0) {
            $content.html(`
          <div class="p-6 text-center text-gray-500">
            <i class="fa-solid fa-building-circle-xmark text-2xl mb-2"></i>
            <p>Aucune entreprise liée trouvée pour ce client.</p>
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
                            ? `<button type="button" class="btn small circle success importAndOpenRelatedPro" attr-siren="${self.escapeHtml(comp.siren)}" title="Ajouter à l'ERP et ouvrir la fiche">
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

          $content.find(".openRelatedProDetail").off("click").on("click", function () {
            const targetCustomerId = $(this).attr("attr-data");
            const targetProId = $(this).attr("attr-data_pro");
            popup.remove();
            const detailView = new Business_ClientDetail_pro(self.container, self.cookie, self.ajax, targetCustomerId, targetProId);
            Core_Display.initialize(detailView);
            Core_Display.display();
          });

          $content.find(".importAndOpenRelatedPro").off("click").on("click", function () {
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
              const detailView = new Business_ClientDetail_pro(self.container, self.cookie, self.ajax, res.id_customer, res.id_customer_pro);
              Core_Display.initialize(detailView);
              Core_Display.display();
            });
          });
        }
    );
  }

  escapeHtml(str) {
    return String(str ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
  }

  formEditCustomer(data) {
    const idCustomerPro = data.Id_Business__customers_pro ?? this.id_customer_pro ?? "";
    const formHtml = `
      <div>
        <form id="customer-form" class="customer-formEdit">
          <div id="content-form" class="content-form">
            <input type="hidden" name="client_type_form" id="client_type_form" value="pro">
            <input type="hidden" name="id_customer" id="id_customer" value="${idCustomerPro}">
            <div class="space-y-4">
              <div>
                <label for="name" class="block text-sm font-medium text-gray-700">Nom de l'entreprise:</label>
                <input type="text" value="${data.pro_name ?? ""}" id="name" name="name" class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Nom de l'entreprise">
              </div>
              <div>
                <label for="vat_number" class="block text-sm font-medium text-gray-700">Numéro de TVA:</label>
                <input type="text" value="${data.vat_number ?? ""}" id="vat_number" name="vat_number" class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Numéro de TVA">
              </div>
              <div>
                <label for="siret" class="block text-sm font-medium text-gray-700">Numéro SIRET:</label>
                <input type="text" value="${data.siret ?? ""}" id="siret" name="siret" class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Numéro SIRET">
              </div>
              <div>
                <label for="siren" class="block text-sm font-medium text-gray-700">Numéro SIREN:</label>
                <input type="text" value="${data.siren ?? ""}" id="siren" name="siren" class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Numéro SIREN">
              </div>
              <div>
                <label for="Id_Business__customers_pro_type" class="block text-sm font-medium text-gray-700">Type de client professionnel:</label>
                <select id="Id_Business__customers_pro_type" name="Id_Business__customers_pro_type" class="w-full Id_Business__customers_pro_type p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"></select>
              </div>
            </div>
          </div>
        </form>
      </div>
    `;

    const currentType = data.Id_Business__customers_pro_type;
    this.ajax.get("Business", "CustomerProTypeList", {}, (error, types) => {
      if (error || !Array.isArray(types)) {
        return;
      }
      let optionsHtml = "";
      types.forEach((organisationType) => {
        if (organisationType.name !== undefined) {
          const selected = currentType == organisationType.id ? "selected" : "";
          optionsHtml += `<option ${selected} value="${organisationType.id}">${organisationType.name}</option>`;
        }
      });
      $(".Id_Business__customers_pro_type").html(optionsHtml);
    });

    return formHtml;
  }

  submitEditCustomer($form) {
    if (!$form.length) {
      return false;
    }

    let isValid = true;
    ["#name", "#vat_number", "#siret", "#siren", ".Id_Business__customers_pro_type"].forEach((selector) => {
      const $field = $form.find(selector);
      if (!$field.length || !Core_Form.validateNotEmpty($field)) {
        isValid = false;
      }
    });

    if (!isValid) {
      const warningPopup = new Module_popup_error("Validation échouée", "Validation échouée. Corrigez les erreurs !");
      warningPopup.show();
      return false;
    }

    const formDataToJson = {};
    $form.serializeArray().forEach(({ name, value }) => {
      formDataToJson[name] = value;
    });

    this.ajax.post(
        "Business",
        "CustomerEditForm",
        { dataToSave: JSON.stringify(formDataToJson) },
        (error) => {
          if (error) {
            console.error("Erreur lors de la modification du client :", error);
            return;
          }
          this.loadData();
        }
    );

    return true;
  }

  syncWebClient($btn) {
    if (!this.customerData) {
      return;
    }
    const hasCode =
        (this.customerData.siret && String(this.customerData.siret).trim() !== "") ||
        (this.customerData.siren && String(this.customerData.siren).trim() !== "");
    if (!hasCode) {
      const errPopup = new Module_popup_error(
          "SIRET / SIREN manquant",
          "Veuillez d'abord renseigner un numéro SIRET ou SIREN via « Modifier le client »."
      );
      errPopup.show();
      return;
    }

    const originalHtml = $btn.html();
    $btn.prop("disabled", true).html('<i class="fa-solid fa-spinner fa-spin mr-1"></i> Synchro...');

    this.ajax.post(
        "Business",
        "syncWebCustomerPro",
        {
          id_customer: this.id_customer,
          id_customer_pro: this.id_customer_pro || this.customerData.Id_Business__customers_pro || 0,
        },
        (error, data) => {
          $btn.prop("disabled", false).html(originalHtml);
          if (error || !data || !data.success) {
            const msg = (data && data.message) || "Impossible de synchroniser les informations depuis l'annuaire officiel.";
            const errPopup = new Module_popup_error("Erreur Synchro web", msg);
            errPopup.show();
            return;
          }

          this.loadData();
          if (this.addressTab && typeof this.addressTab.loadData === "function") {
            this.addressTab.loadData();
          }
          if (this.memberTab && typeof this.memberTab.loadData === "function") {
            this.memberTab.loadData();
          }
          const summaryHtml = this.buildSyncSummaryHtml(data);
          const summaryPopup = new Module_popup("Résultat de la synchronisation web", summaryHtml);
          summaryPopup.width("width10");
          summaryPopup.addFooterButtons([
            {
              label: "Fermer",
              classes: ["btn", "success"],
              onClick: () => {
                summaryPopup.remove();
              },
            },
          ]);
          summaryPopup.show();
        }
    );
  }

  buildSyncSummaryHtml(data) {
    const c = data.company || {};
    const a = data.address;
    const dirigeants = data.dirigeants || [];
    const related = data.related_companies || [];

    const dirigeantRows = dirigeants.length
        ? dirigeants
            .map((d) => {
              if (d.type === "personne morale") {
                return `<li class="py-1 border-b border-gray-100"><strong>${d.denomination}</strong> (Personne morale — SIREN ${d.siren || "-"}) ${d.qualite ? `— <em>${d.qualite}</em>` : ""}</li>`;
              }
              return `<li class="py-1 border-b border-gray-100"><strong>${d.firstname} ${d.lastname}</strong> ${d.qualite ? `— <em>${d.qualite}</em>` : ""} ${d.annee_de_naissance ? `(né en ${d.annee_de_naissance})` : ""}</li>`;
            })
            .join("")
        : '<li class="text-gray-500">Aucun dirigeant public trouvé.</li>';

    const relatedRows = related.length
        ? related
            .map((r) => {
              const badge =
                  r.status === "created"
                      ? '<span class="px-2 py-0.5 text-xs rounded bg-green-100 text-green-800">Créée</span>'
                      : '<span class="px-2 py-0.5 text-xs rounded bg-gray-100 text-gray-700">Déjà existante</span>';
              return `<li class="py-1.5 border-b border-gray-100 flex items-center justify-between gap-2">
              <span><strong>${r.name}</strong> — SIREN ${r.siren}${r.city ? ` (${r.city})` : ""}</span>
              ${badge}
            </li>`;
            })
            .join("")
        : '<li class="text-gray-500">Aucune autre entreprise associée trouvée.</li>';

    return `
      <div class="space-y-4 text-sm text-gray-700">
        <div class="bg-gray-50 p-3 rounded-md">
          <h3 class="font-semibold text-gray-800 mb-1">Entreprise mise à jour</h3>
          <p><strong>Nom :</strong> ${c.name || "-"}</p>
          <p><strong>SIREN :</strong> ${c.siren || "-"} | <strong>SIRET :</strong> ${c.siret || "-"}</p>
          <p><strong>TVA :</strong> ${c.vat_number || "-"}</p>
          ${a ? `<p><strong>Siège :</strong> ${a.address}, ${a.cp} ${a.city} (${a.country})</p>` : ""}
        </div>
        <div>
          <h3 class="font-semibold text-gray-800 mb-1">Dirigeants identifiés (${dirigeants.length})</h3>
          <ul class="pl-1">${dirigeantRows}</ul>
        </div>
        <div>
          <h3 class="font-semibold text-gray-800 mb-1">Arborescence — Autres entreprises des dirigeants (${related.length})</h3>
          <ul class="pl-1">${relatedRows}</ul>
        </div>
      </div>
    `;
  }

  getDataCustomers_pro(id_customer, callback) {
    this.ajax.post(
        "Business",
        "getDataCustomers_pro",
        { id_customer: id_customer },
        (error, data) => {
          if (error) {
            console.error(
                "Erreur lors de la récupération des informations d'entreprise :",
                error
            );
            callback(null);
          } else {
            callback(data);
          }
        }
    );
  }

  getListServiceProCustomers_pro(id_customer, callback) {
    this.ajax.post(
        "Business",
        "getListServiceProCustomers_pro",
        { id_customer: id_customer },
        (error, data) => {
          if (error) {
            console.error(
                "Erreur lors de l'acces au service d'entreprise :",
                error
            );
            callback(null);
          } else {
            callback(data);
          }
        }
    );
  }
}

// Export de la classe pour utilisation dans d'autres modules
export default Business_ClientDetail_pro;

window.Business_ClientDetail_pro = Business_ClientDetail_pro;