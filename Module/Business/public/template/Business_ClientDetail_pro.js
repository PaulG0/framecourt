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
                <p class="text-sm text-gray-500">Date Création: <span id="Creation_date"><span></p>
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
                    <li><strong>Rue:</strong> 123 Rue de Paris</li>
                    <li><strong>Ville:</strong> Lyon</li>
                    <li><strong>Code Postal:</strong> 69000</li>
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
        myTabs.addTab('tab1', ' <i class="fa-solid fa-person"></i> Tab 1', '<p>Contenu du premier onglet</p>');
        myTabs.addTab('tab2', ' <i class="fa-solid fa-person"></i> Tab 2', '<p>Contenu du second onglet</p>');
        myTabs.show();


     }

    // Charger les données si nécessaire
    loadData() {
        // Implémenter la méthode pour charger des données

        this.getDataCustomers_pro(this.id_customer, function (data) {
            console.log(data);
            $('.nameCustomers').html(data.pro_name);
            $('#SiretNumber').html(data.siret);
            $('#SirenNumber').html(data.siren);
            $('#VATNumber').html(data.vat_number);
            $('#Creation_date').html(data.creation_date);
            
            
        });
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

}
// Export de la classe pour utilisation dans d'autres modules
export default Business_ClientDetail_pro;

window.Business_ClientDetail_pro = Business_ClientDetail_pro;
