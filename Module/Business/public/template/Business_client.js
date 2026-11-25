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

        

        $('#addCustomerClient').click(function () {
            // Crée le formulaire de base
            let form = self.formAddCustomer($("#typeCustomer").val());
            
            // Initialise la popup avec le formulaire
            let windowAdded = new Module_popup("Ajouter un client", form);
            windowAdded.width('width10');
            
            // Ajouter des boutons au footer
            windowAdded.addFooterButtons([
                {
                    label: 'Annuler',
                    classes: ['btn', 'cancel'],
                    onClick: () => {
                        windowAdded.remove(); // Fermer la popup
                    }
                },
                {
                    label: 'Confirmer',
                    classes: ['btn', 'success'],
                    onClick: () => {
                        let formData = $("#customer-form");
                        self.formControleAddCustomers(formData);
                        windowAdded.remove(); // Fermer la popup
                    }
                }
            ]);
            
            windowAdded.show();

            // L'événement doit être délégué au conteneur parent qui persiste dans le DOM
            $('.client_type_form').change(function () {
                let value = $(this).val(); // Récupère la nouvelle valeur sélectionnée
                let updatedForm = self.formAddCustomer(value); // Génère un nouveau formulaire
                $(".content-form").html($(updatedForm).find(".content-form").html()); // Met à jour uniquement la partie du contenu du formulaire
            });
        });

        $('#CustomerList').on("click", '.editCustomerClient', function () {

            let index = $(this).attr('data-index');
            let data = self.clientsList && self.clientsList[index] ? self.clientsList[index] : JSON.parse($(this).attr('attr-data'));
            // Crée le formulaire de base
            let form = self.formEditCustomer($(this).attr('attr-type'), data);
            
            // Initialise la popup avec le formulaire
            let windowEdit = new Module_popup("Modifier", form);
            windowEdit.width('width10');
            
            // Ajouter des boutons au footer
            windowEdit.addFooterButtons([
                {
                    label: 'Annuler',
                    classes: ['btn', 'cancel'],
                    onClick: () => {
                        
                        windowEdit.remove(); // Fermer la popup
                    }
                },
                {
                    label: 'Confirmer',
                    classes: ['btn', 'success'],
                    onClick: () => {
                        let formData = $(".customer-formEdit");
                        if (self.formControleEditCustomers(formData)) {
                            windowEdit.remove(); // Fermer la popup
                        }

                    }
                }
            ]);
            
            windowEdit.show();


        });

        $('#CustomerList').on("click", '.viewDetailCustomersPro',function () {
            let id_customer_pro = $(this).attr("attr-data_pro")
            let idCustomer = $(this).attr("attr-data");
            let newbodyClass = new Business_ClientDetail_pro(self.container,self.cookie, self.ajax,idCustomer,id_customer_pro);
            Core_Display.initialize(newbodyClass);
            Core_Display.display();
        })
    }

    formAddCustomer(type) {
        let self = this;
        // Créer une variable pour stocker le HTML
        let formHtml = '<div class="">\
    <form id="customer-form" class="customer-form">\
     <!-- Sélecteur de type de client -->\
<div class="mb-4">\
    <label for="client_type_form" class="block text-sm font-medium client_type_form text-gray-700">Type de client:</label>\
    <select id="client_type_form"  name="client_type_form" class=" client_type_form w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">\
     ';

        if (type == "pro") {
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
     <div id="content-form" class="content-form">\
     ';
        if (type != "pro") {
            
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
        <select id="Id_Business__customers_pro_type" name="Id_Business__customers_pro_type" class="w-full Id_Business__customers_pro_type p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">\
        </select>\
    </div>\
\
</div>\
         `;
        }



        formHtml += "</div>\
     </form >\
     </div>";

        if (type == "pro") {
            this.CustomerProTypeList((data) => {
                let listOptionTypeCustomerPRo = "";
                data.forEach((organisationType) => {
                    listOptionTypeCustomerPRo += "<option value='" +
                        organisationType.id + "'>" + organisationType.name + "</option>";
                });
                $('#Id_Business__customers_pro_type').html(listOptionTypeCustomerPRo);
            });

        }
        // Retourner le HTML
        return formHtml;
    }

    formEditCustomer(type , data) {
        let self = this;
        // Créer une variable pour stocker le HTML
        let formHtml = '<div class="">\
    <form id="customer-form" class="customer-formEdit">\
     <!-- Sélecteur de type de client -->\
     <div id="content-form" class="content-form">\
        <input type="hidden" name="client_type_form" id="client_type_form" value="'+ type +'">\
        <input type="hidden" name="id_customer" id="id_customer" value="'+ data['Id_Business__customers_type'] + '">\
        ';
        if (type != "pro") {
            
            formHtml += '\
                 <div class="mb-4">\
                    <label for="firstname" class="block text-sm font-medium text-gray-700">Prénom</label>\
                    <input type="text" id="firstname" value="'+data['firstname']+'" name="firstname" required class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">\
                </div>\
    \
                <!-- Champ nom -->\
                <div class="mb-4">\
                    <label for="lastname" class="block text-sm font-medium text-gray-700">Nom</label>\
                    <input type="text" value="'+ data['lastname']+'" id="lastname" name="lastname" required class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">\
                </div>\
    \
                <!-- Champ date de naissance -->\
                <div class="mb-4">\
                    <label for="birthday" class="block text-sm font-medium text-gray-700">Date de naissance</label>\
                    <input type="date" id="birthday" value="'+ data['birthday']+'" name="birthday" required class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">\
                </div>\
    \
                <!-- Champ email -->\
                <div class="mb-4">\
                    <label for="mail" class="block text-sm font-medium text-gray-700">Email</label>\
                    <input type="email" id="mail" value="'+ data['mail']+'" name="mail" required class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">\
                </div>\
    \
                <!-- Champ téléphone -->\
                <div class="mb-4">\
                    <label for="phone" class="block text-sm font-medium text-gray-700">Téléphone</label>\
                    <input type="tel" id="phone" value="'+ data['phone']+'" name="phone" required class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">\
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
        <input type="text" value="`+ data['pro_name']+`"  id="name" name="name" class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Nom de l'entreprise">\
    </div>\
\
    <!-- Champ VAT Number -->\
    <div>\
        <label for="vat_number" class="block text-sm font-medium text-gray-700">Numéro de TVA:</label>\
        <input type="text" value="`+ data['vat_number']+`" id="vat_number" name="vat_number" class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Numéro de TVA">\
    </div>\
\
    <!-- Champ SIRET -->\
    <div>\
        <label for="siret" class="block text-sm font-medium text-gray-700">Numéro SIRET:</label>\
        <input type="text" value="`+ data['siret']+`" id="siret" name="siret" class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Numéro SIRET">\
    </div>\
\
    <!-- Champ SIREN -->\
    <div>\
        <label for="siren" class="block text-sm font-medium text-gray-700">Numéro SIREN:</label>\
        <input type="text" value="`+ data['siren']+`" id="siren" name="siren" class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Numéro SIREN">\
    </div>\
\
    <!-- Sélecteur Id_Business__customers_pro_type -->\
    <div>\
        <label for="Id_Business__customers_pro_type" class="block text-sm font-medium text-gray-700">Type de client professionnel:</label>\
        <select id="Id_Business__customers_pro_type" name="Id_Business__customers_pro_type" class="w-full Id_Business__customers_pro_type p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">\
        </select>\
    </div>\
\
</div>\
         `;
        }



        formHtml += "</div>\
     </form >\
     </div>";

        let customerTypeEdit = data['Id_Business__customers_pro_type'];
        if (type == "pro") {
            this.CustomerProTypeList((data) => {
                let listOptionTypeCustomerPRo = "";
                let selectcustomerOption = "";
                data.forEach((organisationType) => {
                    if (customerTypeEdit == organisationType.id)
                    {
                        selectcustomerOption = "selected";
                    } else {
                        selectcustomerOption = "";
                    }
                    if (organisationType.name != undefined) {
                    listOptionTypeCustomerPRo += "<option "+ selectcustomerOption + " value='" +
                        organisationType.id + "'>" + organisationType.name + "</option>";                        
                    }
                });
                $('.Id_Business__customers_pro_type').html(listOptionTypeCustomerPRo);
            });

        }
        // Retourner le HTML
        return formHtml;
    }

    formControleAddCustomers(formData) {

        const $form = $("#customer-form");
        let isValid = true;

        if (!$form.length) {
            console.error("Formulaire introuvable !");
            return false;
        }

        // Validation des champs communs
        const type = $form.find("#client_type_form").val();
        if (!type) {
            isValid = false;
        }

        if (type === "pro") {
            // Validation des champs professionnels
            ["#name", "#vat_number", "#siret", "#siren", ".Id_Business__customers_pro_type"].forEach(selector => {
                const $field = $form.find(selector);
                if (!$field.length) {
                    console.error(`Le champ ${selector} est introuvable !`);
                    isValid = false;
                } else if (!Core_Form.validateNotEmpty($field)) {
                    console.error(`Le champ ${selector} est vide ou invalide.`);
                    isValid = false;
                }
            });
        } else {
            // Validation des champs particuliers
            ["#firstname", "#lastname", "#birthday", "#mail", "#phone"].forEach(selector => {
                const $field = $form.find(selector);
                if (!$field.length) {
                    console.error(`Le champ ${selector} est introuvable !`);
                    isValid = false;
                } else if (!Core_Form.validateNotEmpty($field)) {
                    console.error(`Le champ ${selector} est vide ou invalide.`);
                    isValid = false;
                }
            });
        }

        if (isValid) {
        // console.log("Tous les champs sont valides.");
            let formDataToJson = {};
        // Parcourir tous les champs du formulaire
        formData.serializeArray().forEach(({ name, value }) => {
            // Ajouter chaque champ au JSON (en utilisant son attribut 'name')
            formDataToJson[name] = value;
        });
            
            formDataToJson = JSON.stringify(formDataToJson);
            this.CustomerSaveForm(formDataToJson, (data) => { });
            let value = $("#typeCustomer").val();
            this.loadData(value);
            
        } else {
            let warningFormAddCustomer = new Module_popup_error("Validation échouée", "Validation échouée. Corrigez les erreurs !");
            warningFormAddCustomer.show();
            console.warn("Validation échouée. Corrigez les erreurs !");
        }
    }
       formControleEditCustomers(formData) {

        const $form = $(".customer-formEdit");
        let isValid = true;

        if (!$form.length) {
            console.error("Formulaire introuvable !");
            return false;
        }

        // Validation des champs communs
        const type = $form.find("#client_type_form").val();
        if (!type) {
            isValid = false;
        }

        if (type === "pro") {
            // Validation des champs professionnels
            ["#name", "#vat_number", "#siret", "#siren", ".Id_Business__customers_pro_type"].forEach(selector => {
                const $field = $form.find(selector);
                if (!$field.length) {
                    console.error(`Le champ ${selector} est introuvable !`);
                    isValid = false;
                } else if (!Core_Form.validateNotEmpty($field)) {
                    console.error(`Le champ ${selector} est vide ou invalide.`);
                    isValid = false;
                }
            });
        } else {
            // Validation des champs particuliers
            ["#firstname", "#lastname", "#birthday", "#mail", "#phone"].forEach(selector => {
                const $field = $form.find(selector);
                if (!$field.length) {
                    console.error(`Le champ ${selector} est introuvable !`);
                    isValid = false;
                } else if (!Core_Form.validateNotEmpty($field)) {
                    console.error(`Le champ ${selector} est vide ou invalide.`);
                    isValid = false;
                }
            });
        }

        if (isValid) {
            let formDataToJson = {};
            // Parcourir tous les champs du formulaire
            formData.serializeArray().forEach(({ name, value }) => {
                // Ajouter chaque champ au JSON (en utilisant son attribut 'name')
                formDataToJson[name] = value;
            });

            formDataToJson = JSON.stringify(formDataToJson);
            this.CustomerEditForm(formDataToJson, () => {
                let value = $("#typeCustomer").val();
                this.loadData(value);
            });
            return true;
        } else {
            let warningFormAddCustomer = new Module_popup_error("Validation échouée", "Validation échouée. Corrigez les erreurs !");
            warningFormAddCustomer.show();
            console.warn("Validation échouée. Corrigez les erreurs !");
            return false;
        }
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

            this.clientsList = data;
            let finalContent = "";
            data.forEach((client, index) => {
                if (client.pro_name && (type == "all" || type == "pro")) {

                    finalContent += `<tr>
                    <td>${client.pro_name}</td>
                    <td>pro</td>
                    <td>
                        <button class="btn circle editCustomerClient" data-index="${index}" attr-type="pro"><i class="fa-solid fa-user-pen black"></i></button>\
                        <button class="btn circle viewDetailCustomersPro" attr-data_pro='${client.id_customer_pro}' attr-data='${client.Id_Business__customers}'  attr-type="pro"><i class="fa-solid fa-magnifying-glass "></i></button>\
                    
                        </td>
                </tr>`;
                } else {
                    if ((type == "all" || type == "par") && (client.lastname != undefined)) {
                        finalContent += `<tr>
                    <td>${client.firstname || ''} ${client.lastname}</td>
                    <td>particulier</td>
                    <td>
                        <button class="btn circle editCustomerClient" data-index="${index}" attr-type="par"><i class="fa-solid fa-user-pen black"></i></button>\
                    </td>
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

    CustomerProTypeList(callback) {
        this.ajax.get(
            'Business',
            'CustomerProTypeList',
            {},
            (error, data) => {
                if (error) {
                    console.error("Erreur lors de la récupération des type legaux d'entreprise :", error);
                    callback(null); // Passe `null` comme donnée en cas d'erreur
                } else {
                    callback(data); // Passe les données en cas de succès
                }
            }
        )
    }

    CustomerSaveForm(dataToSave, callback) {
        this.ajax.post('Business', 'CustomerSaveForm', {
            dataToSave: dataToSave
        },
            (error, data) => {
                if (error) {
                    console.error("Erreur lors de la récupération des type legaux d'entreprise :", error);
                    callback(null); // Passe `null` comme donnée en cas d'erreur
                } else {
                    callback(data); // Passe les données en cas de succès
                }
            });
    }
    
    CustomerEditForm(dataToSave, callback) {
        this.ajax.post('Business', 'CustomerEditForm', {
            dataToSave: dataToSave
        },
            (error, data) => {
                if (error) {
                    console.error("Erreur lors de la récupération des type legaux d'entreprise :", error);
                    callback(null); // Passe `null` comme donnée en cas d'erreur
                } else {
                    callback(data); // Passe les données en cas de succès
                }
            });
    }

    

}
// Export de la classe pour utilisation dans d'autres modules
export default Business_client;

window.Business_client = Business_client;
