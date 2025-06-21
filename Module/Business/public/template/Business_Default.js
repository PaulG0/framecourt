/* Use Strict */

export class Business_Default {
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
       coucou\
        <div class="tabTest m-8"></div>\
    ';
    }

    // Liaison des événements
    bindEvents() {
        let myTabs = new Module_Tab($('.tabTest'));
        myTabs.addTab('tab1', ' <i class="fa-solid fa-person"></i> Tab 1', '<p>Contenu du premier onglet</p>');
        myTabs.addTabClass('tab2', ' <i class="fa-solid fa-person"></i> Tab 2', new Global_Default(null,this.cookie ,this.ajax));
        myTabs.show();


     }

    // Charger les données si nécessaire
    loadData() {
        // Implémenter la méthode pour charger des données

        //this.MenuListData(function (data) { console.log() });
    }

   /* MenuListData(callback) {
        this.ajax.get(
            "Global",
            "MenuListData",
            null, // Passer null ou omettre complètement l'argument
            callback
        );
    }*/

}
// Export de la classe pour utilisation dans d'autres modules
export default Business_Default;

window.Business_Default = Business_Default;
