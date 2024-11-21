/* Use Strict */

export class Business_client {
    constructor(container, cookie, ajax) {
        this.container = container;
        this.cookie = cookie;
        this.ajax = ajax;
    }

    // Initialisation de la classe
    initialize() {
        this.html = this.getHtml();
        this.container.html(this.html);
        this.bindEvents();
        this.loadData();
    }

    // Génération du HTML pour le composant
    getHtml() {

        return '\
      <div class="box col-1">\
        <div class="header">\
    <i class="bx bxs-user-badge icon-left"></i>\
Liste des clients \
     </div>\
      <div class="content">\
        <select class="form select width4 inverted" id="typeCustomer">\
            <option value="all">Tout type client</option>\
            <option value="pro">Professionnelle</option>\
            <option value="par">Particulier</option>\
        </select >\
      <table class="table" id="CustomerList">\
      <thead>\
        <tr>\
          <th>Client</th>\
          <th>Type</th>\
          <th>Action</th>\
        </tr>\
      </thead>\
      <tbody class="CustomerListTbody">\
      </tbody>\
    </table>\
    </div>\
    </div>\
  ';
    }

    // Liaison des événements
    bindEvents() {
        let self = this;
        $("#compagnyChoice").change(function () {
            let value = $("#typeCustomer").val();
            self.loadData(value);
        });
        $("#typeCustomer").change(function () {
            let value = $(this).val();
            self.loadData(value);

/*
            let pop = new Module_popup();

            // Configure la popup
            pop.width('width16');
            pop.height('height16');
            pop.setTitle('Super Titre', '<i class="bx bx-info-circle"></i>');

            pop.setContent('<p>Contenu de la popup en HTML</p>');

            // Affiche la popup
            pop.show();*/
// Success popup
let successPopup = new Module_popup_success("Succès!", "Votre opération a réussi.");
successPopup.show();

// Warning popup
let warningPopup = new Module_popup_warning("Attention!", "Quelque chose pourrait mal tourner.");
warningPopup.show();

// Error popup
let errorPopup = new Module_popup_error("Erreur!", "Une erreur est survenue.");
errorPopup.show();

// Info popup
let infoPopup = new Module_popup_info("Info", "Voici des informations importantes.");
infoPopup.show();


        });


    }

    // Charger les données si nécessaire
    loadData(type) {
        if (type == undefined) {
            type = "all"
        }
        this.GetListClient((data) => {
            if (!data) {
                console.error("Aucune donnée reçue ou erreur lors du chargement des clients.");
                $('.CustomerListTbody').html("<tr><td colspan='3'>Erreur de chargement</td></tr>");
                return;
            }

            let finalContent = "";
            data.forEach((client) => {
                if (client.pro_name && (type == "all" || type == "pro")) {
                    finalContent += `<tr>
                    <td>${client.pro_name}</td>
                    <td>pro</td>
                    <td></td>
                </tr>`;
                } else {
                    if ((type == "all" || type == "par") && (client.lastname != undefined)) {
                        finalContent += `<tr>
                    <td>${client.firstname || ''} ${client.lastname }</td>
                    <td>particulier</td>
                    <td></td>
                    </tr>`;
                    } 
                }
            });

            $('.CustomerListTbody').html(finalContent);
        });
    }





    GetListClient(callback) {
        this.ajax.post(
            "Business",
            "CustomerList",
            {},
            (error, data) => {
                if (error) {
                    console.error("Erreur lors de la récupération des clients :", error);
                    callback(null); // Passe `null` comme donnée en cas d'erreur
                } else {
                    callback(data); // Passe les données en cas de succès
                }
            }
        );
    }



}
// Export de la classe pour utilisation dans d'autres modules
export default Business_client;

window.Business_client = Business_client;
