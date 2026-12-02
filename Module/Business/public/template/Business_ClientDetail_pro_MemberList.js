/* Use Strict */

export class Business_ClientDetail_pro_MemberList {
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
      <div class="mb-4 flex flex-wrap items-center gap-2">
        <button class="btn circle" id="AddMember">
          <i class="fa-solid fa-user-plus mr-1"></i> Ajouter un membre
        </button>
        <input type="text" class="width5 px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500" id="searchMemberCustomer" placeholder="Rechercher un membre...">
      </div>

      <div class="w-full overflow-x-auto rounded-lg shadow-lg">
        <table class="table table-auto w-full border-collapse border border-gray-300">
          <thead>
            <tr class="text-white">
              <th class="p-3 border border-gray-300">Nom Prénom</th>
              <th class="p-3 border border-gray-300">Email</th>
              <th class="p-3 border border-gray-300">Téléphone</th>
              <th class="p-3 border border-gray-300 text-center">Parts (%)</th>
              <th class="p-3 border border-gray-300 text-center">Actions</th>
            </tr>
          </thead>
          <tbody id="table-member-body">
            <!-- Les lignes seront insérées ici dynamiquement -->
          </tbody>
        </table>
      </div>

      <div id="moralEntitiesWrapper" class="mt-6 bg-white border border-gray-200 rounded-lg shadow-sm p-4 hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
          <h3 class="text-sm font-semibold text-gray-800">
            <i class="fa-solid fa-building-user text-indigo-600 mr-1.5"></i>Propriétaires & Dirigeants — Personnes Morales
          </h3>
          <span id="stakeholdersTotalShareBadge" class="text-xs px-2.5 py-1 rounded bg-gray-100 text-gray-700 font-medium"></span>
        </div>
        <div class="overflow-x-auto">
          <table class="table table-auto w-full border-collapse border border-gray-200 text-xs">
            <thead>
              <tr class="text-white">
                <th class="p-2.5 border border-gray-200">Raison sociale</th>
                <th class="p-2.5 border border-gray-200">SIREN</th>
                <th class="p-2.5 border border-gray-200">Rôle / Qualité</th>
                <th class="p-2.5 border border-gray-200 text-center">Parts (%)</th>
                <th class="p-2.5 border border-gray-200 text-center">Statut ERP</th>
                <th class="p-2.5 border border-gray-200 text-center">Actions</th>
              </tr>
            </thead>
            <tbody id="table-moral-entities-body"></tbody>
          </table>
        </div>
      </div>
    `;
  }

  // Liaison des événements
  bindEvents() {
    let self = this;

    // Recherche de contacts existants
    $("#searchMemberCustomer").off("input").on("input", function () {
      let searchQuery = $(this).val().trim();
      if (!searchQuery) {
        self.loadData();
        return;
      }
      self.searchMemberCustomer(searchQuery, self.id_customer, function (data) {
        self.renderRows(data);
      });
    });

    // Consultation des entreprises liées à un membre (icône œil)
    $("#table-member-body").off("click", ".view-member-companies").on("click", ".view-member-companies", function () {
      const firstname = $(this).attr("attr-firstname") || "";
      const lastname = $(this).attr("attr-lastname") || "";
      const fullName = `${firstname} ${lastname}`.trim() || "Membre";
      self.openMemberRelatedModal({ fullName, firstname, lastname });
    });

    // Édition du pourcentage de parts d'un membre (personne physique)
    $("#table-member-body").off("click", ".edit-member-share").on("click", ".edit-member-share", function () {
      const idContact = parseInt($(this).attr("attr-member") || "0", 10);
      const label = $(this).attr("attr-label") || "Membre";
      const currentPct = $(this).attr("attr-pct") || "";
      self.openShareModal({
        entityType: "personne physique",
        idContact,
        siren: "",
        label,
        currentPct,
      });
    });

    // Édition du pourcentage de parts d'une personne morale
    $("#table-moral-entities-body").off("click", ".edit-moral-share").on("click", ".edit-moral-share", function () {
      const siren = $(this).attr("attr-siren") || "";
      const label = $(this).attr("attr-label") || "Personne morale";
      const currentPct = $(this).attr("attr-pct") || "";
      self.openShareModal({
        entityType: "personne morale",
        idContact: 0,
        siren,
        label,
        currentPct,
      });
    });

    // Ouvrir la fiche d'une personne morale déjà dans l'ERP
    $("#table-moral-entities-body").off("click", ".open-moral-detail").on("click", ".open-moral-detail", function () {
      const targetCust = $(this).attr("attr-cust");
      const targetPro = $(this).attr("attr-pro");
      const detailView = new Business_ClientDetail_pro(Core_Display.getContainer(), self.cookie, self.ajax, targetCust, targetPro);
      Core_Display.initialize(detailView);
      Core_Display.display();
    });

    // Ajouter & synchroniser une personne morale absente de l'ERP
    $("#table-moral-entities-body").off("click", ".import-moral-entity").on("click", ".import-moral-entity", function () {
      const $btn = $(this);
      const siren = $btn.attr("attr-siren") || "";
      if (!siren) return;
      $btn.prop("disabled", true).html('<i class="fa-solid fa-spinner fa-spin"></i>');
      self.ajax.post("Business", "importCompanyBySiren", { siren }, (error, response) => {
        if (error || !response || !response.success) {
          $btn.prop("disabled", false).html('<i class="fa-solid fa-plus"></i>');
          new Module_popup_error("Erreur", (response && response.message) || "Impossible d'ajouter cette société.").show();
          return;
        }
        self.loadData();
      });
    });

    // Ajouter un membre
    $("#AddMember").off("click").on("click", () => {
      let form = self.formAddMember();
      let windowAdded = new Module_popup("Ajouter un membre", form);
      windowAdded.width("width10");

      windowAdded.addFooterButtons([
        {
          label: "Annuler",
          classes: ["btn", "cancel"],
          onClick: () => {
            windowAdded.remove();
          },
        },
        {
          label: "Confirmer",
          classes: ["btn", "success"],
          onClick: () => {
            let $form = $("#customer-form-add-member");
            let result = self.validFormMember($form, () => {
              self.loadData();
            });
            if (result !== false) {
              windowAdded.remove();
            }
          },
        },
      ]);

      windowAdded.show();
      self.getListServiceProCustomers_pro(self.id_customer_pro, (data) => {
        if (!Array.isArray(data)) return;
        let content = '<option value="">Sélectionner un service</option>';
        data.forEach((item) => {
          content += `<option value='${item.Id_service_pro}'>${this.escapeHtml(item.name)}</option>`;
        });
        $(".service").html(content);
      });
    });

    // Supprimer un membre
    $("#table-member-body").off("click", ".delete-member").on("click", ".delete-member", (e) => {
      let id_member = $(e.currentTarget).attr("attr-member");
      let windowsremove = new Module_popup_warning(
          "Supprimer le membre",
          "<p>Êtes-vous sûr de vouloir supprimer ce membre ? Cette action est irréversible.</p>"
      );
      windowsremove.width("width8");

      windowsremove.addFooterButtons([
        {
          label: "Annuler",
          classes: ["btn", "cancel"],
          onClick: () => {
            windowsremove.remove();
          },
        },
        {
          label: "Confirmer",
          classes: ["btn", "success"],
          onClick: () => {
            self.removeMemberSend(self.id_customer_pro, id_member, () => {
              self.loadData();
              windowsremove.remove();
            });
          },
        },
      ]);

      windowsremove.show();
    });
  }

  // Charger les données dans le tableau
  loadData() {
    this.getMemberListCustomerDetail_pro(this.id_customer, (data) => {
      this.currentMembers = Array.isArray(data) ? data : [];
      this.renderRows(data);
      this.loadStakeholdersSummary();
    });
  }

  loadStakeholdersSummary() {
    this.ajax.post(
      "Business",
      "getStakeholdersSummary",
      { id_customer: this.id_customer, id_customer_pro: this.id_customer_pro },
      (error, response) => {
        if (error || !response || !response.success) return;
        this.renderMoralEntities(response.moral_entities || [], response.stored_shares || {});
      }
    );
  }

  renderMoralEntities(entities, storedShares) {
    const $wrapper = $("#moralEntitiesWrapper");
    const $tbody = $("#table-moral-entities-body");
    if (!Array.isArray(entities) || entities.length === 0) {
      $wrapper.addClass("hidden");
      return;
    }

    $wrapper.removeClass("hidden");
    let totalPct = 0;
    (this.currentMembers || []).forEach((m) => {
      if (m.percent_action !== null && m.percent_action !== undefined && m.percent_action !== "") {
        totalPct += Number(m.percent_action) || 0;
      }
    });
    entities.forEach((e) => {
      if (e.percent_action !== null && e.percent_action !== undefined) {
        totalPct += Number(e.percent_action) || 0;
      }
    });

    $("#stakeholdersTotalShareBadge").html(
      totalPct > 0
        ? `Total réparti : <strong class="${totalPct > 100 ? "text-red-600" : "text-emerald-700"}">${totalPct.toFixed(1)}%</strong>`
        : "Parts non renseignées"
    );

    const rows = entities.map((e) => {
      const pctBadge = e.percent_action !== null && e.percent_action !== undefined
        ? `<span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-semibold">${Number(e.percent_action).toFixed(1)}%</span>`
        : `<span class="text-gray-400">-</span>`;

      const statusBadge = e.in_erp
        ? `<span class="px-2 py-0.5 rounded bg-green-100 text-green-800 font-semibold">Dans l'ERP</span>`
        : `<span class="px-2 py-0.5 rounded bg-blue-100 text-blue-800 font-semibold">Annuaire officiel</span>`;

      const actionFiche = e.in_erp && e.id_customer > 0
        ? `<button type="button" class="btn small circle open-moral-detail" attr-cust="${e.id_customer}" attr-pro="${e.id_customer_pro}" title="Ouvrir la fiche entreprise">
             <i class="fa-solid fa-magnifying-glass"></i>
           </button>`
        : (e.siren
            ? `<button type="button" class="btn small circle success import-moral-entity" attr-siren="${this.escapeHtml(e.siren)}" title="Ajouter & synchroniser cette société">
                 <i class="fa-solid fa-plus"></i>
               </button>`
            : `-`);

      return `
        <tr class="bg-white hover:bg-gray-50">
          <td class="p-2.5 border border-gray-200 font-semibold text-gray-800">${this.escapeHtml(e.denomination)}</td>
          <td class="p-2.5 border border-gray-200">${this.escapeHtml(e.siren || "-")}</td>
          <td class="p-2.5 border border-gray-200">${this.escapeHtml(e.qualite || "-")}</td>
          <td class="p-2.5 border border-gray-200 text-center">
            <div class="inline-flex items-center gap-1.5">
              ${pctBadge}
              <button type="button" class="btn small circle edit-moral-share"
                attr-siren="${this.escapeHtml(e.siren || "")}"
                attr-label="${this.escapeHtml(e.denomination)}"
                attr-pct="${e.percent_action ?? ""}"
                title="Définir les parts (%)">
                <i class="fa-solid fa-percent"></i>
              </button>
            </div>
          </td>
          <td class="p-2.5 border border-gray-200 text-center">${statusBadge}</td>
          <td class="p-2.5 border border-gray-200 text-center">${actionFiche}</td>
        </tr>`;
    }).join("");

    $tbody.html(rows);
  }

  openShareModal({ entityType, idContact, siren, label, currentPct }) {
    const self = this;
    const formHtml = `
      <div class="space-y-3 text-sm">
        <p class="text-gray-600">Définir la part du capital détenue par <strong>${this.escapeHtml(label)}</strong> :</p>
        <div>
          <label for="stakeholderShareInput" class="block text-xs font-medium text-gray-700 mb-1">Pourcentage de parts (%)</label>
          <input type="number" id="stakeholderShareInput" min="0" max="100" step="0.1"
            value="${this.escapeHtml(currentPct)}"
            class="w-full p-2.5 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500" placeholder="Ex : 50">
        </div>
      </div>`;

    const popup = new Module_popup("Parts de l'entreprise (%)", formHtml);
    popup.width("width8");
    popup.addFooterButtons([
      { label: "Annuler", classes: ["btn", "cancel"], onClick: () => popup.remove() },
      {
        label: "Enregistrer",
        classes: ["btn", "success"],
        onClick: () => {
          const val = $("#stakeholderShareInput").val();
          self.ajax.post(
            "Business",
            "saveStakeholderShare",
            {
              id_customer_pro: self.id_customer_pro,
              entity_type: entityType,
              id_contact: idContact || 0,
              siren: siren || "",
              label: label || "",
              percent: String(val === "" ? "0" : val),
            },
            (err, res) => {
              popup.remove();
              if (!err && res && res.success) {
                self.loadData();
              }
            }
          );
        },
      },
    ]);
    popup.show();
  }

  renderRows(data) {
    let tbody = $("#table-member-body");
    tbody.empty();

    if (!data || !Array.isArray(data) || data.length === 0) {
      tbody.append(`
        <tr class="bg-white">
          <td colspan="5" class="p-4 text-center text-gray-500">Aucun membre enregistré.</td>
        </tr>
      `);
      return;
    }

    data.forEach((item) => {
      const nom = item.nom || "";
      const prenom = item.prenom || "";
      const fullName = `${nom} ${prenom}`.trim() || "-";
      const memberId = item.id_contact ?? item.member_id ?? "";
      const hasShare = item.percent_action !== null && item.percent_action !== undefined && item.percent_action !== "";
      const shareHtml = hasShare
        ? `<span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-semibold text-xs">${Number(item.percent_action).toFixed(1)}%</span>`
        : `<span class="text-gray-400 text-xs">-</span>`;

      tbody.append(`
        <tr class="bg-white hover:bg-gray-100">
          <td class="p-3 border border-gray-300">${this.escapeHtml(fullName)}</td>
          <td class="p-3 border border-gray-300">${
          item.email ? `<a href="mailto:${this.escapeHtml(item.email)}">${this.escapeHtml(item.email)}</a>` : "-"
      }</td>
          <td class="p-3 border border-gray-300">${
          item.telephone ? `<a href="tel:${this.escapeHtml(item.telephone)}">${this.escapeHtml(item.telephone)}</a>` : "-"
      }</td>
          <td class="p-3 border border-gray-300 text-center whitespace-nowrap">
            <div class="inline-flex items-center gap-1.5">
              ${shareHtml}
              <button type="button" class="btn small circle edit-member-share"
                attr-member="${memberId}"
                attr-label="${this.escapeHtml(`${prenom} ${nom}`.trim())}"
                attr-pct="${item.percent_action ?? ""}"
                title="Définir les parts (%)">
                <i class="fa-solid fa-percent"></i>
              </button>
            </div>
          </td>
          <td class="p-3 border border-gray-300 text-center whitespace-nowrap">
            <div class="inline-flex items-center justify-center gap-1">
              <button type="button" class="btn small circle view-member-companies"
                attr-firstname="${this.escapeHtml(prenom)}"
                attr-lastname="${this.escapeHtml(nom)}"
                title="Voir les entreprises liées à ce membre">
                <i class="fa-solid fa-eye"></i>
              </button>
              <button type="button" class="btn btn-danger small circle delete-member" attr-member="${memberId}" title="Supprimer le membre">
                <i class="fa-solid fa-trash"></i>
              </button>
            </div>
          </td>
        </tr>
      `);
    });
  }

  openMemberRelatedModal({ fullName, firstname, lastname }) {
    let self = this;
    const modalContainerId = `memberRelatedCompaniesBody_${Date.now()}`;

    const loadingHtml = `
      <div id="${modalContainerId}" class="w-full">
        <div class="p-6 text-center text-gray-600">
          <i class="fa-solid fa-spinner fa-spin text-2xl text-royalblue-dark mb-2"></i>
          <p>Recherche des entreprises liées à <strong>${this.escapeHtml(fullName)}</strong>...</p>
        </div>
      </div>
    `;

    const popup = new Module_popup(`Entreprises liées — ${this.escapeHtml(fullName)}`, loadingHtml);
    popup.width("width12");
    popup.addFooterButtons([
      {
        label: "Fermer",
        classes: ["btn", "cancel"],
        onClick: () => popup.remove(),
      },
    ]);
    popup.show();

    this.ajax.post(
        "Business",
        "getRelatedCompaniesByCustomer",
        {
          id_customer: this.id_customer,
          firstname: firstname,
          lastname: lastname,
        },
        (error, response) => {
          const $content = $(`#${modalContainerId}`);

          if (error || !response || response.success === false) {
            const errMsg = (response && response.message) || "Impossible de récupérer les entreprises liées.";
            $content.html(`<div class="p-4 text-center text-red-600 font-medium">${this.escapeHtml(errMsg)}</div>`);
            return;
          }

          let companies = Array.isArray(response.companies) ? response.companies : [];

          // Filtrer sur le membre cliqué si plusieurs personnes sont remontées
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
              <p>Aucune entreprise liée trouvée pour ${this.escapeHtml(fullName)}.</p>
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
                        : `<span class="text-xs text-gray-400">-</span>`;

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

  formAddMember() {
    let searchContactsHTML = `
      <div>
        <label for="search_contact" class="block text-sm font-medium text-gray-700">Rechercher un Contact</label>
        <input type="text" id="search_contact" name="search_contact" class="search_contact mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500" placeholder="Rechercher un contact...">
        <ul id="contact_search_results" class="mt-2"></ul>
      </div>
    `;

    let serviceSelectHTML = `
      <div>
        <label for="service" class="block text-sm font-medium text-gray-700">Services liés</label>
        <select id="service" name="service" class="service mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
          <option value="">Sélectionner un service</option>
        </select>
      </div>
    `;

    return `
      <form id="customer-form-add-member" class="customer-form-add-member space-y-4">
        <div class="grid grid-cols-1 gap-4">
          ${searchContactsHTML}
          <div>
            <label for="first_name" class="block text-sm font-medium text-gray-700">Nom</label>
            <input type="text" id="first_name" name="first_name" class="first_name mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
          </div>
          <div>
            <label for="last_name" class="block text-sm font-medium text-gray-700">Prénom</label>
            <input type="text" id="last_name" name="last_name" class="last_name mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
          </div>
          <div>
            <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
            <input type="email" id="email" name="email" class="email mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
          </div>
          <div>
            <label for="phone" class="block text-sm font-medium text-gray-700">Téléphone</label>
            <input type="text" id="phone" name="phone" class="phone mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
          </div>
          ${serviceSelectHTML}
        </div>
      </form>
    `;
  }

  validFormMember(formData, onSuccess) {
    let isValid = true;
    let errorMessages = [];

    let first_name = formData.find(".first_name").val().trim();
    let last_name = formData.find(".last_name").val().trim();
    let email = formData.find(".email").val().trim();
    let phone = formData.find(".phone").val().trim();
    let contactId = formData.find(".search_contact").val().trim();
    let serviceId = formData.find(".service").val().trim();

    if (!first_name) {
      isValid = false;
      errorMessages.push("Le champ 'Nom' est obligatoire.");
    }

    if (!last_name) {
      isValid = false;
      errorMessages.push("Le champ 'Prénom' est obligatoire.");
    }

    if (!email) {
      isValid = false;
      errorMessages.push("Le champ 'Email' est obligatoire.");
    }

    if (!phone) {
      isValid = false;
      errorMessages.push("Le champ 'Téléphone' est obligatoire.");
    }

    if (!contactId && !first_name && !last_name) {
      isValid = false;
      errorMessages.push(
          "Il faut soit sélectionner un contact existant, soit créer un nouveau contact."
      );
    }

    if (!serviceId) {
      isValid = false;
      errorMessages.push("Le champ 'Service' est obligatoire.");
    }

    if (!isValid) {
      let errorPopup = new Module_popup_error(
          "Validation échouée",
          errorMessages.join("<br>")
      );
      errorPopup.show();
      console.warn("Validation échouée:", errorMessages);
      return false;
    }

    let formDataToJson = {};
    formData.serializeArray().forEach(({ name, value }) => {
      formDataToJson[name] = value;
    });
    formDataToJson["id_customer"] = this.id_customer;
    formDataToJson["id_customer_pro"] = this.id_customer_pro;

    formDataToJson = JSON.stringify(formDataToJson);
    this.AddMemberCustomerDetail_pro(formDataToJson, () => {
      if (typeof onSuccess === "function") {
        onSuccess();
      }
    });

    return true;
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

  searchMemberCustomer(DataSearch, id_customer, callback) {
    this.ajax.post(
        "Business",
        "searchMemberCustomer",
        { DataSearch: DataSearch, id_customer: id_customer },
        (error, data) => {
          if (error) {
            console.error("Erreur lors de la recherche du contact:", error);
            callback(null);
          } else {
            callback(data);
          }
        }
    );
  }

  removeMemberSend(id_customer, id_member, callback) {
    this.ajax.post(
        "Business",
        "removeMemberSend",
        {
          id_customer: id_customer,
          id_member: id_member,
        },
        (error, data) => {
          if (error) {
            console.error(
                "Erreur lors de la suppression du membre :",
                error
            );
            callback(null);
          } else {
            callback(data);
          }
        }
    );
  }

  getMemberListCustomerDetail_pro(id_customer, callback) {
    this.ajax.post(
        "Business",
        "getMemberListCustomerDetail_pro",
        { id_customer: id_customer },
        (error, data) => {
          if (error) {
            console.error(
                "Erreur lors de la récupération des membres :",
                error
            );
            callback(null);
          } else {
            callback(data);
          }
        }
    );
  }

  AddMemberCustomerDetail_pro(dataJson, callback) {
    this.ajax.post(
        "Business",
        "AddMemberCustomerDetail_pro",
        { dataJson: dataJson },
        (error, data) => {
          if (error) {
            console.error("Erreur lors de l'ajout du membre :", error);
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

export default Business_ClientDetail_pro_MemberList;
window.Business_ClientDetail_pro_MemberList = Business_ClientDetail_pro_MemberList;