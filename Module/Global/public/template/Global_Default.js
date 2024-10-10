/* Use Strict */

export class Global_Default {
  
  constructor(container, cookie, ajax) {
    this.container = container;
    this.cookie = cookie;
    this.ajax = ajax;
  }

  // Initialisation de la classe
  initialize() {
    this.html = this.getHtml();
    this.bindEvents();
    this.loadData();
    return this.html;
  }

  // Génération du HTML pour le composant
  getHtml() {

    return '  <div class="bg-white dark:bg-englishgreen-dark p-10 rounded-lg shadow-lg max-w-md w-full">\
coucou moi \
    </div>\
    ';
  }

  // Liaison des événements
  bindEvents() {

  }

  // Charger les données si nécessaire
  loadData() {
    // Implémenter la méthode pour charger des données
  }

}
// Export de la classe pour utilisation dans d'autres modules
export default Global_Default

window.Global_Default = Global_Default;
;