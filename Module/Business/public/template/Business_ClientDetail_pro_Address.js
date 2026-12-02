/* Use Strict */

export class Business_ClientDetail_pro_Address {
  constructor(container, cookie, ajax, id_customer, id_customer_pro) {
    this.container = container;
    this.cookie = cookie;
    this.ajax = ajax;
    this.id_customer = id_customer;
    this.id_customer_pro = id_customer_pro;
    this.addressList = [];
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
      <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <button class="btn circle" id="AddAddress">
          <i class="fa-solid fa-plus mr-1"></i> Ajouter une adresse
        </button>
      </div>
      <div class="w-full overflow-x-auto rounded-lg shadow-lg">
        <table class="table table-auto w-full border-collapse border border-gray-300">
          <thead>
            <tr class="text-white">
              <th class="p-3 border border-gray-300 whitespace-nowrap">Pays</th>
              <th class="p-3 border border-gray-300 whitespace-nowrap">Ville</th>
              <th class="p-3 border border-gray-300 whitespace-nowrap">Code Postal</th>
              <th class="p-3 border border-gray-300 whitespace-nowrap">Adresse</th>
              <th class="p-3 border border-gray-300 whitespace-nowrap">Adresse complémentaire</th>
              <th class="p-3 border border-gray-300 whitespace-nowrap">Information Rapide</th>
              <th class="p-3 border border-gray-300 whitespace-nowrap">Actions</th>
            </tr>
          </thead>
          <tbody id="table-address-body">
            <!-- Les lignes seront insérées ici dynamiquement -->
          </tbody>
        </table>
      </div>
    `;
  }

  // Liaison des événements
  bindEvents() {
    let self = this;

    $("#AddAddress").off("click").on("click", () => {
      let form = self.formAddAdresse();
      let windowAdded = new Module_popup("Ajouter une adresse", form);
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
            let $form = $("#customer-form-add-adresse");
            self.validFormAddress($form, () => {
              self.loadData();
              windowAdded.remove();
            });
          },
        },
      ]);

      windowAdded.show();
    });

    // Consultation des détails d'une adresse (icône œil)
    $("#table-address-body").off("click", ".view-address").on("click", ".view-address", (e) => {
      let idx = parseInt($(e.currentTarget).attr("data-index"), 10);
      let item = Array.isArray(self.addressList) ? self.addressList[idx] : null;
      if (!item) return;

      let detailHtml = `
        <div class="space-y-3 text-sm text-gray-700">
          <div class="flex items-center justify-between border-b pb-2">
            <span class="font-semibold text-gray-800">${self.escapeHtml(item.city || "-")} (${self.escapeHtml(item.cp || "-")})</span>
            ${
          item.is_default
              ? '<span class="px-2 py-0.5 text-xs rounded bg-emerald-100 text-emerald-800 font-semibold">Adresse par défaut</span>'
              : '<span class="px-2 py-0.5 text-xs rounded bg-gray-100 text-gray-700">Adresse secondaire</span>'
      }
          </div>
          <p><strong>Pays :</strong> ${self.escapeHtml(item.country || "-")}</p>
          <p><strong>Code Postal :</strong> ${self.escapeHtml(item.cp || "-")}</p>
          <p><strong>Ville :</strong> ${self.escapeHtml(item.city || "-")}</p>
          <p><strong>Adresse :</strong> ${self.escapeHtml(item.address || "-")}</p>
          <p><strong>Complément d'adresse :</strong> ${self.escapeHtml(item.additional_address || "-")}</p>
        </div>
      `;

      let popup = new Module_popup("Détails de l'adresse", detailHtml);
      popup.width("width8");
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
    });

    $("#table-address-body").off("click", ".delete-address").on("click", ".delete-address", (e) => {
      let id_address = $(e.currentTarget).attr("attr-address");

      let windowsremove = new Module_popup_warning(
          "Dissocier l'adresse",
          "<p>Êtes-vous sûr de vouloir dissocier et supprimer cette adresse de l'entreprise ? Cette action est irréversible.</p>"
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
            self.removeAddressSend(self.id_customer, id_address, () => {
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
    this.getAdresseListCustomerDetail_pro(this.id_customer, (data) => {
      let tbody = $("#table-address-body");
      tbody.empty();

      if (!data || !Array.isArray(data) || data.length === 0) {
        this.addressList = [];
        tbody.append(`
          <tr class="bg-white">
            <td colspan="7" class="p-4 text-center text-gray-500">Aucune adresse enregistrée.</td>
          </tr>
        `);
        return;
      }

      this.addressList = data;

      data.forEach((item, index) => {
        tbody.append(`
          <tr class="bg-white hover:bg-gray-100">
            <td class="p-3 border border-gray-300 whitespace-nowrap">${this.escapeHtml(item.country || "-")}</td>
            <td class="p-3 border border-gray-300 whitespace-nowrap">${this.escapeHtml(item.city || "-")}</td>
            <td class="p-3 border border-gray-300 whitespace-nowrap">${this.escapeHtml(item.cp || "-")}</td>
            <td class="p-3 border border-gray-300">${this.escapeHtml(item.address || "-")}</td>
            <td class="p-3 border border-gray-300">${this.escapeHtml(item.additional_address || "-")}</td>
            <td class="p-3 border border-gray-300 text-center">
              ${
            item.is_default
                ? '<span class="px-2 py-1 rounded" title="Adresse par défaut"><i class="fa-solid fa-check text-royalgreen"></i></span>'
                : ""
        }
            </td>
            <td class="p-3 border border-gray-300 text-center whitespace-nowrap">
              <div class="inline-flex items-center justify-center gap-1">
                <button type="button" class="btn small circle view-address" data-index="${index}" title="Voir les détails de l'adresse">
                  <i class="fa-solid fa-eye"></i>
                </button>
                ${
            item.is_default
                ? ""
                : `<button type="button" class="btn danger small circle delete-address" attr-address="${item.address_id}" title="Supprimer l'adresse"><i class="fa-solid fa-trash"></i></button>`
        }
              </div>
            </td>
          </tr>
        `);
      });
    });
  }

  escapeHtml(str) {
    return String(str ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
  }

  formAddAdresse() {
    return `
      <form id="customer-form-add-adresse" class="customer-form-add-adresse space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label for="country" class="block text-sm font-medium text-gray-700">Pays</label>
            <input type="text" id="country" name="country"
              class="country mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
          </div>
          <div>
            <label for="city" class="block text-sm font-medium text-gray-700">Ville</label>
            <input type="text" id="city" name="city"
              class="city mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
          </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label for="cp" class="block text-sm font-medium text-gray-700">Code Postal</label>
            <input type="text" id="cp" name="cp"
              class="cp mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
          </div>
          <div>
            <label for="address" class="block text-sm font-medium text-gray-700">Adresse</label>
            <input type="text" id="address" name="address"
              class="address mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
          </div>
        </div>
        <div>
          <label for="additional_address" class="block text-sm font-medium text-gray-700">Complément d'adresse</label>
          <input type="text" id="additional_address" name="additional_address"
            class="additional_address mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
        </div>
        <div class="flex items-center">
          <input type="checkbox" id="is_default" name="is_default" class="is_default h-4 w-4 text-blue-600 border-gray-300 rounded">
          <label for="is_default" class="ml-2 block text-sm text-gray-900">Définir comme adresse par défaut</label>
        </div>
      </form>
    `;
  }

  validFormAddress(formData, onSuccess) {
    let form = $(".customer-form-add-adresse");
    let isValid = true;
    let errorMessages = [];

    let country = form.find(".country").val().trim();
    let city = form.find(".city").val().trim();
    let cp = form.find(".cp").val().trim();
    let address = form.find(".address").val().trim();

    if (!country) {
      isValid = false;
      errorMessages.push("Le champ 'Pays' est obligatoire.");
    }
    if (!city) {
      isValid = false;
      errorMessages.push("Le champ 'Ville' est obligatoire.");
    }
    if (!cp) {
      isValid = false;
      errorMessages.push("Le champ 'Code Postal' est obligatoire.");
    }
    if (!address) {
      isValid = false;
      errorMessages.push("Le champ 'Adresse' est obligatoire.");
    }

    if (!isValid) {
      let errorPopup = new Module_popup_error(
          "Validation échouée",
          errorMessages.join("<br>")
      );
      errorPopup.show();
      return false;
    }

    let formDataToJson = {};
    formData.serializeArray().forEach(({ name, value }) => {
      formDataToJson[name] = value;
    });
    formDataToJson["is_default"] = form.find(".is_default").is(":checked");
    formDataToJson["id_customer"] = this.id_customer;

    this.AddAddressCustomerDetail_pro(JSON.stringify(formDataToJson), () => {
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
            console.error("Erreur lors de la récupération des informations d'entreprise :", error);
            callback(null);
          } else {
            callback(data);
          }
        }
    );
  }

  removeAddressSend(id_customer, id_address, callback) {
    this.ajax.post(
        "Business",
        "removeAddressSend",
        {
          id_customer: id_customer,
          id_address: id_address,
        },
        (error, data) => {
          if (error) {
            console.error("Erreur lors de la suppression d'adresse d'entreprise :", error);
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
            console.error("Erreur lors de la suppression du membre :", error);
            callback(null);
          } else {
            callback(data);
          }
        }
    );
  }

  getAdresseListCustomerDetail_pro(id_customer, callback) {
    this.ajax.post(
        "Business",
        "getAdresseListCustomerDetail_pro",
        { id_customer: id_customer },
        (error, data) => {
          if (error) {
            console.error("Erreur lors de la récupération des adresses :", error);
            callback(null);
          } else {
            callback(data);
          }
        }
    );
  }

  AddAddressCustomerDetail_pro(dataJson, callback) {
    this.ajax.post(
        "Business",
        "AddAddressCustomerDetail_pro",
        { dataJson: dataJson },
        (error, data) => {
          if (error) {
            console.error("Erreur lors de l'ajout d'adresse d'entreprise :", error);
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
            console.error("Erreur lors de l'accès au service d'entreprise :", error);
            callback(null);
          } else {
            callback(data);
          }
        }
    );
  }
}

export default Business_ClientDetail_pro_Address;
window.Business_ClientDetail_pro_Address = Business_ClientDetail_pro_Address;
