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
    ';
    }

    // Liaison des événements
    bindEvents() { }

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
