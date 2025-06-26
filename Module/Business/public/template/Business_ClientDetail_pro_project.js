/* Use Strict */

export class Business_ClientDetail_pro_project {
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
    return this.tablelistProject();
  }

  // Liaison des événements
  bindEvents() {
    let self = this;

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
            let form = $(".customer-form-add-project");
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

    $("#table-project-body").on("click", ".spec-info-project", (e) => {
      let id_project = $(e.currentTarget).attr("attr-project");
      let oldContainer=Core_Display.getContainer();
      let newbodyClass = new Business_ClientDetail_pro_projectDetail(oldContainer,self.cookie, self.ajax,id_project,self.id_customer,self.id_customer_pro);
    
            Core_Display.initialize(newbodyClass);
            Core_Display.display();
    });
    
    
  }

  // Charger les données si nécessaire
  loadData() {
    // Implémenter la méthode pour charger des données
    let self = this;
    this.getDataCustomers_pro(this.id_customer, function (data) {
      self.tablelistProject();

    });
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
                            <button class="btn circle btn-danger delete-project" attr-project="${item.Id_Business__project}"><i class="fa-solid fa-trash"></i></button>
                            <button class="btn circle spec-info-project" attr-project="${item.Id_Business__project}"><i class="fa-solid fa-magnifying-glass"></i></button>
                        </td>
                    </tr>
                `);
      });
    });
    return tablelist;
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

}
// Export de la classe pour utilisation dans d'autres modules
export default Business_ClientDetail_pro_project;

window.Business_ClientDetail_pro_project = Business_ClientDetail_pro_project;
