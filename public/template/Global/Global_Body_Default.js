/* Use Strict */

export class Global_Body_Default {
  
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

    return 'helloworld';
  }

  // Liaison des événements
  bindEvents() {

  }

  // Charger les données si nécessaire
  loadData() {
    // Implémenter la méthode pour charger des données
  }

}