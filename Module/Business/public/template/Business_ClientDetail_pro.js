/* Use Strict */

export class Business_ClientDetail_pro{
    constructor(container, cookie, ajax , id_customer) {
        this.container = container;
        this.cookie = cookie;
        this.ajax = ajax;
        this.id_customer = id_customer;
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
        let myTabs = new Module_Tab($('.tabTest'));
        //let tableAdresseCustomer = tableAdresseCustomer();
        
        myTabs.addTab('AdressCustomer', '<i class="fa-solid fa-map"></i>&nbsp;Adresse ', this.tableAdresseCustomer());
        myTabs.addTab('tab2', ' <i class="fa-solid fa-person"></i> Tab 2', '<p>Contenu du second onglet</p>');
        myTabs.show();


     }

    // Charger les données si nécessaire
    loadData() {
        // Implémenter la méthode pour charger des données

        this.getDataCustomers_pro(this.id_customer, function (data) {
            $('.nameCustomers').html(data.pro_name);
            $('#SiretNumber').html(data.siret);
            $('#SirenNumber').html(data.siren);
            $('#VATNumber').html(data.vat_number);
            $('#Creation_date').html(data.creation_date);
            

            $('#default_country').html(data.default_country);
            $('#default_city').html(data.default_city);
            $('#default_cp').html(data.default_cp);
            $('#default_address').html(data.default_address);
            $('#default_additional_address').html(data.default_additional_address);
            
        });
    }
    tableAdresseCustomer() {
        let self = this;
        let tablelist = `
            <table class="table table-auto w-full border-collapse border border-gray-300 shadow-lg">
                <thead>
                    <tr class=" text-white">
                        <th class="p-3 border border-gray-300">Pays</th>
                        <th class="p-3 border border-gray-300">Ville</th>
                        <th class="p-3 border border-gray-300">Code Postal</th>
                        <th class="p-3 border border-gray-300">Adresse</th>
                        <th class="p-3 border border-gray-300">Adresse complémentaire</th>
                        <th class="p-3 border border-gray-300">Adresse par défaut</th>
                    </tr>
                </thead>
                <tbody id="table-address-body">
                    <!-- Les lignes seront insérées ici dynamiquement -->
                </tbody>
            </table>
        `;
    
        // Insérer le tableau dans le conteneur avant d'ajouter les données
        $('.tableAddressListCustomer').html(tablelist);
    
        // Récupérer les données et les insérer dans le tableau
        this.getAdresseListCustomerDetail_pro(this.id_customer, function (data) {
            if (!data) return;
    
            let tbody = $('#table-address-body');
            tbody.empty(); // Vider le tbody pour éviter les doublons
    
            data.forEach(item => {
                tbody.append(`
                    <tr class="bg-white hover:bg-gray-100">
                        <td class="p-3 border border-gray-300">${item.country}</td>
                        <td class="p-3 border border-gray-300">${item.city}</td>
                        <td class="p-3 border border-gray-300">${item.cp}</td>
                        <td class="p-3 border border-gray-300">${item.address}</td>
                        <td class="p-3 border border-gray-300">${item.additional_address || '-'}</td>
                        <td class="p-3 border border-gray-300 text-center">
                            ${item.is_default ? '<span class=" text-white px-2 py-1 rounded">✔</span>' : ''}
                        </td>
                    </tr>
                `);
            });
        });
    
        return tablelist;
    }
    


   getDataCustomers_pro(id_customer, callback) {
        this.ajax.post(
            "Business",
            "getDataCustomers_pro",
            {id_customer : id_customer}, // Passer null ou omettre complètement l'argument
             (error, data) => {
                if (error) {
                    console.error("Erreur lors de la récupération des type legaux d'entreprise :", error);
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
            {id_customer : id_customer}, // Passer null ou omettre complètement l'argument
             (error, data) => {
                if (error) {
                    console.error("Erreur lors de la récupération des type legaux d'entreprise :", error);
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
