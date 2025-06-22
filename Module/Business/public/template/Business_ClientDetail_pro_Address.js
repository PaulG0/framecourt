/* Use Strict */

export class Business_ClientDetail_pro_Address {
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
    return this.tableAdresseCustomer();
  }

  // Liaison des événements
  bindEvents() {
    let self = this;

    $("#AddAddress").click((e) => {
      let form = self.formAddAdresse();
      let windowAdded = new Module_popup("Ajouter une adresse ", form);
      windowAdded.width("width10");

      // Ajouter des boutons au footer
      windowAdded.addFooterButtons([
        {
          label: "Annuler",
          classes: ["btn", "cancel"],
          onClick: () => {
            windowAdded.remove(); // Fermer la popup
          },
        },
        {
          label: "Confirmer",
          classes: ["btn", "success"],
          onClick: () => {
            let form = $("#customer-form-add-adresse");
            let result = self.validFormAddress(form);
            if (result != false) {
              self.loadData();
              windowAdded.remove(); // Fermer la popup
            }
          },
        },
      ]);

      windowAdded.show();
    });
    
    $("#table-address-body").on("click", ".delete-address", (e) => {
      let id_address = $(e.currentTarget).attr("attr-address");

      let windowsremove = new Module_popup_warning(
        "Dissocier l'adresse",
        "<p>Êtes-vous sûr de vouloir dissocier et supprimer cette adresse de l'entreprise ? Cette action est irréversible.</p>"
      );
      windowsremove.width("width8");

      // Ajouter des boutons au footer
      windowsremove.addFooterButtons([
        {
          label: "Annuler",
          classes: ["btn", "cancel"],
          onClick: () => {
            windowsremove.remove(); // Fermer la popup
          },
        },
        {
          label: "Confirmer",
          classes: ["btn", "success"],
          onClick: () => {
            self.removeAddressSend(self.id_customer, id_address, (data) => {});
            self.loadData();
            windowsremove.remove(); // Fermer la popup
          },
        },
      ]);

      windowsremove.show();
    });

  }

  // Charger les données si nécessaire
  loadData() {
    // Implémenter la méthode pour charger des données
    let self = this;
    this.getDataCustomers_pro(this.id_customer, function (data) {
      self.tableAdresseCustomer();
    });
  }
  tableAdresseCustomer() {
    let self = this;
    let tablelist = `
            <button class="btn circle" id="AddAddress">Ajouter une adresse</button>\
            <table class="table table-auto w-full border-collapse border border-gray-300 shadow-lg">
                <thead>
                    <tr class="text-white">
                        <th class="p-3 border border-gray-300">Pays</th>
                        <th class="p-3 border border-gray-300">Ville</th>
                        <th class="p-3 border border-gray-300">Code Postal</th>
                        <th class="p-3 border border-gray-300">Adresse</th>
                        <th class="p-3 border border-gray-300">Adresse complémentaire</th>
                        <th class="p-3 border border-gray-300">Information Rapide</th>
                        <th class="p-3 border border-gray-300">Actions</th> <!-- Nouvelle colonne pour les actions -->
                    </tr>
                </thead>
                <tbody id="table-address-body">
                    <!-- Les lignes seront insérées ici dynamiquement -->
                </tbody>
            </table>
        `;

    // Insérer le tableau dans le conteneur avant d'ajouter les données
    $(".tableAddressListCustomer").html(tablelist);

    // Récupérer les données et les insérer dans le tableau
    this.getAdresseListCustomerDetail_pro(this.id_customer, function (data) {
      if (!data) return;

      let tbody = $("#table-address-body");
      tbody.empty(); // Vider le tbody pour éviter les doublons

      data.forEach((item) => {
        tbody.append(`
                    <tr class="bg-white hover:bg-gray-100">
                        <td class="p-3 border border-gray-300">${
                          item.country
                        }</td>
                        <td class="p-3 border border-gray-300">${item.city}</td>
                        <td class="p-3 border border-gray-300">${item.cp}</td>
                        <td class="p-3 border border-gray-300">${
                          item.address
                        }</td>
                        <td class="p-3 border border-gray-300">${
                          item.additional_address || "-"
                        }</td>
                        <td class="p-3 border border-gray-300 text-center">
                        
                            ${
                              item.is_default
                                ? '<span class="px-2 py-1 rounded"><i class="fa-solid fa-check text-royalgreen"></i></span>'
                                : ""
                            }
                        </td>
                        <td class="p-3 border border-gray-300 text-center">
                        ${
                          item.is_default
                            ? ""
                            : `<button class="btn btn-danger delete-address" attr-address="`+item.address_id+`" ><i class="fa-solid fa-trash"></i></button>`
                        }
                            
                        </td>
                    </tr>
                `);
      });
    });

    return tablelist;
  }
 

  formAddAdresse() {
    return `\
        <form id="customer-form-add-adresse" class=" customer-form-add-adresse space-y-4">\
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">\
                <div>\
                    <label for="country" class="block text-sm font-medium text-gray-700">Pays</label>\
                    <input type="text" id="country" name="country" \
                        class=" country mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">\
                </div>\
                <div>\
                    <label for="city" class="block text-sm font-medium text-gray-700">Ville</label>\
                    <input type="text" id="city" name="city" \
                        class=" city mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">\
                </div>\
            </div>\
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">\
                <div>\
                    <label for="cp" class="block text-sm font-medium text-gray-700">Code Postal</label>\
                    <input type="text" id="cp" name="cp" \
                        class=" cp mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">\
                </div>\
                <div>\
                    <label for="address" class="block text-sm font-medium text-gray-700">Adresse</label>\
                    <input type="text" id="address" name="address" \
                        class=" address mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">\
                </div>\
            </div>\
            <div>\
                <label for="additional_address" class="block text-sm font-medium text-gray-700">Complément d'adresse</label>\
                <input type="text" id="additional_address" name="additional_address" \
                    class=" additional_address mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">\
            </div>\
            <div class="flex items-center">\
                <input type="checkbox" id="is_default" name="is_default" class=" is_default h-4 w-4 text-blue-600 border-gray-300 rounded">\
                <label for="" class=" ml-2 block text-sm text-gray-900">Définir comme adresse par défaut</label>\
            </div>\
        </form>\
        `;
  }

  validFormAddress(formData) {
    let self = this;
    let form = $(".customer-form-add-adresse");
    let isValid = true;
    let errorMessages = [];

    let country = form.find(".country").val().trim();
    let city = form.find(".city").val().trim();
    let cp = form.find(".cp").val().trim();
    let address = form.find(".address").val().trim();
    let additional_address = form.find(".additional_address").val().trim();
    let is_default = form.find(".is_default").is(":checked");

    // Vérification des champs obligatoires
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

    // Affichage des erreurs si le formulaire est invalide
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
    // Parcourir tous les champs du formulaire
    formData.serializeArray().forEach(({ name, value }) => {
      // Ajouter chaque champ au JSON (en utilisant son attribut 'name')
      formDataToJson[name] = value;
    });
    formDataToJson["id_customer"] = this.id_customer;

    formDataToJson = JSON.stringify(formDataToJson);
    this.AddAddressCustomerDetail_pro(formDataToJson, (data) => {});

    return true;
  }

  getDataCustomers_pro(id_customer, callback) {
    this.ajax.post(
      "Business",
      "getDataCustomers_pro",
      { id_customer: id_customer }, // Passer null ou omettre complètement l'argument
      (error, data) => {
        if (error) {
          console.error(
            "Erreur lors de la récupération des informations d'entreprise :",
            error
          );
          callback(null); // Passe `null` comme donnée en cas d'erreur
        } else {
          callback(data); // Passe les données en cas de succès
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
      }, // Passer null ou omettre complètement l'argument
      (error, data) => {
        if (error) {
          console.error(
            "Erreur lors de la suppression d'addresse d'entreprise :",
            error
          );
          callback(null); // Passe `null` comme donnée en cas d'erreur
        } else {
          callback(data); // Passe les données en cas de succès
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
      }, // Passer null ou omettre complètement l'argument
      (error, data) => {
        if (error) {
          console.error(
            "Erreur lors de la suppression d'addresse d'entreprise :",
            error
          );
          callback(null); // Passe `null` comme donnée en cas d'erreur
        } else {
          callback(data); // Passe les données en cas de succès
        }
      }
    );
  }


  getAdresseListCustomerDetail_pro(id_customer, callback) {
    this.ajax.post(
      "Business",
      "getAdresseListCustomerDetail_pro",
      { id_customer: id_customer }, // Passer null ou omettre complètement l'argument
      (error, data) => {
        if (error) {
          console.error(
            "Erreur lors de l'ajout d'addresse d'entreprise :",
            error
          );
          callback(null); // Passe `null` comme donnée en cas d'erreur
        } else {
          callback(data); // Passe les données en cas de succès
        }
      }
    );
  }
  AddAddressCustomerDetail_pro(dataJson, callback) {
    this.ajax.post(
      "Business",
      "AddAddressCustomerDetail_pro",
      { dataJson: dataJson }, // Passer null ou omettre complètement l'argument
      (error, data) => {
        if (error) {
          console.error(
            "Erreur lors de la récupération des type legaux d'entreprise :",
            error
          );
          callback(null); // Passe `null` comme donnée en cas d'erreur
        } else {
          callback(data); // Passe les données en cas de succès
        }
      }
    );
  }
  getListServiceProCustomers_pro(id_customer,callback){
    this.ajax.post(
      "Business",
      "getListServiceProCustomers_pro",
      { id_customer: id_customer }, // Passer null ou omettre complètement l'argument
      (error, data) => {
        if (error) {
          console.error(
            "Erreur lors de l'acces au service d'entreprise :",
            error
          );
          callback(null); // Passe `null` comme donnée en cas d'erreur
        } else {
          callback(data); // Passe les données en cas de succès
        }
      }
    );
  }
}
// Export de la classe pour utilisation dans d'autres modules
export default Business_ClientDetail_pro_Address;

window.Business_ClientDetail_pro_Address = Business_ClientDetail_pro_Address;
