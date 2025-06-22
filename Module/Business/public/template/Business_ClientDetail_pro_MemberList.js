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
    return this.tablelistMember();
  }

  // Liaison des événements
  bindEvents() {
    let self = this;




    // Recherche de contacts existants
    $("#searchMemberCustomer").on("input", function () {
      let searchQuery = $(this).val().trim();
        self.searchMemberCustomer(searchQuery, self.id_customer,function (data) {
            let tbody = $('#table-member-body');
            tbody.empty();
            data.forEach(item => {
                tbody.append(`
                    <tr class="bg-white hover:bg-gray-100">
                        <td class="p-3 border border-gray-300">${item.nom} ${item.prenom}</td>
                        <td class="p-3 border border-gray-300"><a href="mailto:${item.email}">${item.email}</a></td>
                        <td class="p-3 border border-gray-300">${item.telephone ? `<a href="tel:${item.telephone}">${item.telephone}</a>` : '-'}</td>
                        <td class="p-3 border border-gray-300 text-center">
                            <button class="btn btn-danger delete-member" attr-member="${item.member_id}"><i class="fa-solid fa-trash"></i></button>
                        </td>
                    </tr>
                `);
            });
        });

    });

    // Ajouter un membre
    $("#AddMember").click((e) => {
      let form = self.formAddMember();
      let windowAdded = new Module_popup("Ajouter un membre", form);
      windowAdded.width("width10");

      // Ajouter des boutons au footer de la popup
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
            let form = $("#customer-form-add-member");
            let result = self.validFormMember(form);
            if (result !== false) {
              self.loadData(); // Recharger les données après l'ajout
              windowAdded.remove(); // Fermer la popup
            }
          },
        },
      ]);

      windowAdded.show();
      self.getListServiceProCustomers_pro(self.id_customer_pro,(data)=>{
        let content =""
        data.forEach((item) => {
          content+=`<option value='${item.Id_service_pro}'>${item.name}</option>`;

        });
        $(".service").html(content);

      })
    });

    // Supprimer un membre
    $("#table-member-body").on("click", ".delete-member", (e) => {
      let id_member = $(e.currentTarget).attr("attr-member");
      let windowsremove = new Module_popup_warning(
        "Supprimer le membre",
        "<p>Êtes-vous sûr de vouloir supprimer ce membre ? Cette action est irréversible.</p>"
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
            self.removeMemberSend(self.id_customer_pro, id_member, (data) => {});
            self.loadData(); // Recharger les données après la suppression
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
      self.tablelistMember();
    });
  }

  tablelistMember() {
    let self = this;
    let tablelist = `
            <button class="btn circle" id="AddMember"> Ajouter un membre</button>
            <input type="text" class=" mt-1 width5  px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 " id="searchMemberCustomer">

            <table class="table table-auto w-full border-collapse border border-gray-300 shadow-lg">
                <thead>
                    <tr class="text-white">
                        <th class="p-3 border border-gray-300">Nom Prénom</th>
                        <th class="p-3 border border-gray-300">Email</th>
                        <th class="p-3 border border-gray-300">Téléphone</th>
                        <th class="p-3 border border-gray-300">Actions</th>
                    </tr>
                </thead>
                <tbody id="table-member-body">
                    <!-- Les lignes seront insérées ici dynamiquement -->
                </tbody>
            </table>
        `;

    $(".tableMemberListCustomer").html(tablelist);

    this.getMemberListCustomerDetail_pro(this.id_customer, function (data) {
      if (!data) return;

      let tbody = $("#table-member-body");
      tbody.empty();

      data.forEach((item) => {
        tbody.append(`
                    <tr class="bg-white hover:bg-gray-100">
                        <td class="p-3 border border-gray-300">${item.nom} ${
          item.prenom
        }</td>
                        <td class="p-3 border border-gray-300"><a href="mailto:${
                          item.email
                        }">${item.email}</a></td>
                        <td class="p-3 border border-gray-300">${
                          item.telephone
                            ? `<a href="tel:${item.telephone}">${item.telephone}</a>`
                            : "-"
                        }</td>
                        <td class="p-3 border border-gray-300 text-center">
                            <button class="btn btn-danger delete-member" attr-member="${
                              item.id_contact
                            }"><i class="fa-solid fa-trash"></i></button>
                        </td>
                    </tr>
                `);
      });
    });

    return tablelist;
  }


  formAddMember() {
    // Créer un champ de recherche pour les contacts existants
    let searchContactsHTML = `
            <div>
                <label for="search_contact" class="block text-sm font-medium text-gray-700">Rechercher un Contact</label>
                <input type="text" id="search_contact" name="search_contact" class="search_contact mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500" placeholder="Rechercher un contact...">
                <ul id="contact_search_results" class="mt-2"></ul>
            </div>
        `;

    // Créer un select pour les services existants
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
                    ${searchContactsHTML} <!-- Ajout du champ de recherche de contact -->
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
                    ${serviceSelectHTML} <!-- Ajout du select des services -->
                </div>
            </form>
        `;
  }

  validFormMember(formData) {
    let isValid = true;
    let errorMessages = [];

    let first_name = formData.find(".first_name").val().trim();
    let last_name = formData.find(".last_name").val().trim();
    let email = formData.find(".email").val().trim();
    let phone = formData.find(".phone").val().trim();
    let contactId = formData.find(".search_contact").val().trim(); // ID du contact sélectionné
    let serviceId = formData.find(".service").val().trim(); // ID du service sélectionné

    // Vérification des champs obligatoires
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

    // Si le formulaire est valide, envoyer les données
    let formDataToJson = {};
    formData.serializeArray().forEach(({ name, value }) => {
      formDataToJson[name] = value;
    });
    formDataToJson["id_customer"] = this.id_customer;
    formDataToJson["id_customer_pro"] = this.id_customer_pro;

    formDataToJson = JSON.stringify(formDataToJson);
    this.AddMemberCustomerDetail_pro(formDataToJson, (data) => {
      // Peut-être ajouter des actions après l'ajout
    });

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

  searchMemberCustomer(DataSearch, id_customer, callback) {
    this.ajax.post(
      "Business",
      "searchMemberCustomer",
      { DataSearch: DataSearch, id_customer: id_customer }, // Passer null ou omettre complètement l'argument
      (error, data) => {
        if (error) {
          console.error("Erreur lors de la recherche du contact:", error);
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



  getMemberListCustomerDetail_pro(id_customer, callback) {
    this.ajax.post(
      "Business",
      "getMemberListCustomerDetail_pro",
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
  AddMemberCustomerDetail_pro(dataJson, callback) {
    this.ajax.post(
      "Business",
      "AddMemberCustomerDetail_pro",
      { dataJson: dataJson },
      (error, data) => {
        if (error) {
          console.error("Erreur lors de l'ajout du membre :", error);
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
export default Business_ClientDetail_pro_MemberList;

window.Business_ClientDetail_pro_MemberList = Business_ClientDetail_pro_MemberList;
