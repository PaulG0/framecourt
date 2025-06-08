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
        <div class="header-section flex items-center justify-between pb-4 border-b border-gray-200 mb-4">
            <div class="title">
                <h1 class="text-2xl font-bold text-gray-800">Détails client : <span class="nameCustomers"><span> </h1>
                <p class="text-sm text-gray-500">Date création: <span id="Creation_date"><span></p>
            </div>
            <button 
                class="text-sm font-medium text-white bg-blue-500 hover:bg-blue-600 focus:ring-2 focus:ring-blue-300 px-4 py-2 rounded-md">
                Modifier le client
            </button>
        </div>
        
        <div class="info-grid grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
            <div class="info-card bg-gray-50 p-4 rounded-md shadow-sm">
                <h2 class="text-lg font-semibold text-gray-700">Informations Générales</h2>
                <ul class="mt-2 text-sm text-gray-600 space-y-1">
                    <li><strong>Nom:</strong> <span class="nameCustomers"><span></li>
                    <li><strong>SIRET:</strong> <span id="SiretNumber"><span></li>
                    <li><strong>SIREN:</strong> <span id="SirenNumber"><span></li>
                    <li><strong>Numéro TVA:</strong> <span id="VATNumber"><span></li>
                </ul>
            </div>
            <div class="info-card bg-gray-50 p-4 rounded-md shadow-sm">
                <h2 class="text-lg font-semibold text-gray-700">Adresse</h2>
                <ul class="mt-2 text-sm text-gray-600 space-y-1">

                    <li><strong>Pays:</strong> <span id="default_country"><span></li>
                    <li><strong>Ville:</strong> <span id="default_city"><span></li>
                    <li><strong>Code Postal:</strong> <span id="default_cp"><span></li>
                    <li><strong>Adresse:</strong> <span id="default_address"><span></li>
                    <li><strong>Complément d'adresse:</strong> <span id="default_additional_address"><span></li>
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
    let myTabs = new Module_Tab($(".tabTest"));
    //let tableAdresseCustomer = tableAdresseCustomer();
    myTabs.addTab(
      "AdressCustomer",
      '<i class="fa-solid fa-map"></i>&nbsp;Adresse ',
      this.tableAdresseCustomer()
    );
    myTabs.addTab(
      "ContactList",
      ' <i class="fa-solid fa-people-group"></i>&nbsp;Membre',
      this.tablelistMember()
    );    
    myTabs.addTab(
        "ProjectList",
        ' <i class="fa-solid fa-briefcase"></i>&nbsp;Projet',
        this.tablelistProject()
      );
    myTabs.show();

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


    $("#AddProject").click((e) => {
      let form = self.formAddProject();
      let windowAdded = new Module_popup("Ajouter un projet ", form);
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
            let form = $("#customer-form-add-project");
            let result = self.validFormProject(form);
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
    $("#table-project-body").on("click", ".delete-project", (e) => {
      let id_project = $(e.currentTarget).attr("attr-project");
      let windowsremove = new Module_popup_warning(
        "Supprimer le projet",
        "<p>Êtes-vous sûr de vouloir supprimer ce projet ? Cette action est irréversible.</p>"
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
            self.removeProjectSend(id_project, (data) => {});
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
      self.tableAdresseCustomer();
      self.tablelistMember();
      self.tablelistProject();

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

  tablelistProject(){
    let self = this;
    let tablelist = `
            <button class="btn circle" id="AddProject"> Ajouter un projet</button>
            <table class="table table-auto w-full border-collapse border border-gray-300 shadow-lg">
                <thead>
                    <tr class="text-white">
                        <th class="p-3 border border-gray-300">Nom / Référence</th>
                        <th class="p-3 border border-gray-300">Date creation</th>
                        <th class="p-3 border border-gray-300">Suivi</th>
                        <th class="p-3 border border-gray-300">Estimation</th>
                        <th class="p-3 border border-gray-300">Actions</th>
                    </tr>
                </thead>
                <tbody id="table-project-body">
                    <!-- Les lignes seront insérées ici dynamiquement -->
                </tbody>
            </table>
        `;

    $(".tableprojectListCustomer").html(tablelist);
this.getProjectListCustomerDetail_pro(this.id_customer, function (data) {

      if (!data) return;

      let tbody = $("#table-project-body");
      tbody.empty();

      data.forEach((item) => {
        tbody.append(`
                    <tr class="bg-white hover:bg-gray-100">
                        <td class="p-3 border border-gray-300">${item.name}</td>
                        <td class="p-3 border border-gray-300">${item.date_creation}</td>
                        <td class="p-3 border border-gray-300">${item.status}</td>
                        <td class="p-3 border border-gray-300">${Standard_money.format(item.estimate)}</td>
                        <td class="p-3 border border-gray-300 text-center">
                            <button class="btn btn-danger delete-project" attr-project="${item.Id_Business__project}"><i class="fa-solid fa-trash"></i></button>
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
  formAddProject() {
    return `
      <form id="customer-form-add-project" class="customer-form-add-project space-y-4">
        <div class="grid grid-cols-1 gap-4">
          <div>
            <label for="date_creation_project" class="block text-sm font-medium text-gray-700">Date de création</label>
            <input type="date" id="date_creation_project" name="date_creation_project" class="date_creation_project mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
          </div>
          <div>
            <label for="Name_project" class="block text-sm font-medium text-gray-700">Statut</label>
            <input type="text" id="Name_project" name="Name_project" placeholder="EX: NEW" class="Name_project mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
          </div>
        </div>
      </form>
    `;
  }
  validFormProject(formData) {
    let isValid = true;
    let errorMessages = [];
    let date_creation = formData.find(".date_creation_project").val().trim();
    let name = formData.find(".Name_project").val().trim();
  
    if (!date_creation) {
      isValid = false;
      errorMessages.push("La date de création est obligatoire.");
    }
  
    if (!name) {
      isValid = false;
      errorMessages.push("Le statut est obligatoire.");
    } else if (name.length < 1) {
      isValid = false;
      errorMessages.push("Le nom doit contenir minimum 2 caractères.");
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
  
    // Construction du JSON à envoyer
    let formDataToJson = {};
    formData.serializeArray().forEach(({ name, value }) => {
      formDataToJson[name] = value;
    });
  
    formDataToJson["id_customer"] = this.id_customer;
  
    this.AddProjectCustomer(JSON.stringify(formDataToJson), (data) => {
      // Action post-soumission (rafraîchissement, message, etc.)
    });
  
    return true;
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

  removeProjectSend(id_project, callback){
    this.ajax.post(
      "Business",
      "removeProjectSend",
      {
        id_project: id_project,
      }, // Passer null ou omettre complètement l'argument
      (error, data) => {
        if (error) {
          console.error(
            "Erreur lors de la suppression du projet :",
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

  AddProjectCustomer(dataJson, callback) {
    this.ajax.post(
      "Business",
      "AddProjectCustomer",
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
  

  getProjectListCustomerDetail_pro(id_customer,callback){
    this.ajax.post(
      "Business",
      "getProjectListCustomerDetail_pro",
      { id_customer: id_customer }, // Passer null ou omettre complètement l'argument
      (error, data) => {
        if (error) {
          console.error(
            "Erreur lors de l'acces au projet d'entreprise :",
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
export default Business_ClientDetail_pro;

window.Business_ClientDetail_pro = Business_ClientDetail_pro;
