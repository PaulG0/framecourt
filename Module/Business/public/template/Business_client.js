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
        this.loadData();
        this.bindEvents();
    }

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
            <button class="btn circle" id="addCustomerClient"><i class="fa-solid fa-user-plus  black"></i></button>\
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
        });

         // Lier l'événement de changement au sélecteur dynamique
    $(document).on('change', '.client_type_form', function () {
        let value = $(this).val(); // Récupère la valeur sélectionnée
        let form = self.formAddCustomer(value); // Appelle la fonction formAddCustomer avec la valeur
        $("#content-form").html(form); // Met à jour le contenu du formulaire avec le nouveau formulaire généré
    });

        $('#addCustomerClient').click(function () {
            let form = self.formAddCustomer( $("#typeCustomer").val());
            let windowAdded = new Module_popup("add customer", form);
            windowAdded.width('width10');
            windowAdded.show();
         
        });

    }

 formAddCustomer(type) {
    // Créer une variable pour stocker le HTML
     let formHtml = '<div class="bg-black">\
    <form id="customer-form bg-gray-200" class= "">\
     <!-- Sélecteur de type de client -->\
<div class="mb-4">\
    <label for="client_type_form" class="block text-sm font-medium text-gray-700">Type de client:</label>\
    <select id="client_type_form"  name="client_type_form" class=" client_type_form w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">\
     ';

     if (type == "pro"){
          formHtml += '\
     <option  value="par">Client particulier</option>\
        <option selected value="pro">Client professionnel</option>\
    ';
     }

     else {
          formHtml += '\
   <option selected value="par">Client particulier</option>\
        <option value="pro">Client professionnel</option>\
    ';   
     }

     formHtml += '\
      </select >\
        </div >\
     <div id="content-form">\
     ';
     if (type != "pro" ) {
         formHtml += '\
                 <div class="mb-4">\
                <label for="firstname" class="block text-sm font-medium text-gray-700">Prénom</label>\
                <input type="text" id="firstname" name="firstname" required class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">\
            </div>\
\
            <!-- Champ nom -->\
            <div class="mb-4">\
                <label for="lastname" class="block text-sm font-medium text-gray-700">Nom</label>\
                <input type="text" id="lastname" name="lastname" required class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">\
            </div>\
\
            <!-- Champ date de naissance -->\
            <div class="mb-4">\
                <label for="birthday" class="block text-sm font-medium text-gray-700">Date de naissance</label>\
                <input type="date" id="birthday" name="birthday" required class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">\
            </div>\
\
            <!-- Champ email -->\
            <div class="mb-4">\
                <label for="mail" class="block text-sm font-medium text-gray-700">Email</label>\
                <input type="email" id="mail" name="mail" required class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">\
            </div>\
\
            <!-- Champ téléphone -->\
            <div class="mb-4">\
                <label for="phone" class="block text-sm font-medium text-gray-700">Téléphone</label>\
                <input type="tel" id="phone" name="phone" required class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">\
            </div>\
         ';
     } else {
         formHtml += `\
         <!-- Formulaire pour les champs spécifiques -->\
<div class="space-y-4">\
\
    <!-- Champ Name -->\
    <div>\
        <label for="name" class="block text-sm font-medium text-gray-700">Nom de l'entreprise:</label>\
        <input type="text" id="name" name="name" class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Nom de l'entreprise">\
    </div>\
\
    <!-- Champ VAT Number -->\
    <div>\
        <label for="vat_number" class="block text-sm font-medium text-gray-700">Numéro de TVA:</label>\
        <input type="text" id="vat_number" name="vat_number" class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Numéro de TVA">\
    </div>\
\
    <!-- Champ SIRET -->\
    <div>\
        <label for="siret" class="block text-sm font-medium text-gray-700">Numéro SIRET:</label>\
        <input type="text" id="siret" name="siret" class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Numéro SIRET">\
    </div>\
\
    <!-- Champ SIREN -->\
    <div>\
        <label for="siren" class="block text-sm font-medium text-gray-700">Numéro SIREN:</label>\
        <input type="text" id="siren" name="siren" class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Numéro SIREN">\
    </div>\
\
    <!-- Sélecteur Id_Business__customers_pro_type -->\
    <div>\
        <label for="Id_Business__customers_pro_type" class="block text-sm font-medium text-gray-700">Type de client professionnel:</label>\
        <select id="Id_Business__customers_pro_type" name="Id_Business__customers_pro_type" class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">\
            <!-- Options à gérer plus tard -->\
            <option value="">Sélectionnez un type</option>\
        </select>\
    </div>\
\
</div>\
         `;
     }
     


     formHtml += "</div>\
     </form >\
     </div>";
    // Retourner le HTML
    return formHtml;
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
