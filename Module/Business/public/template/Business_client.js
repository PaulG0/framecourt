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
      <table class="table">\
      <thead>\
        <tr>\
          <th>Client</th>\
          <th>Type</th>\
          <th>Action</th>\
        </tr>\
      </thead>\
      <tbody>\
        <tr>\
          <td>The Sliding Mr. Bones (Next Stop, Pottersville)</td>\
          <td>Malcolm Lockyer</td>\
          <td>1961</td>\
        </tr>\
        <tr>\
          <td>Witchy Woman</td>\
          <td>The Eagles</td>\
          <td>1972</td>\
        </tr>\
        <tr>\
          <td>Shining Star</td>\
          <td>Earth, Wind, and Fire</td>\
          <td>1975</td>\
        </tr>\
      </tbody>\
    </table>\
    </div>\
    </div>\
  ';
  }

  // Liaison des événements
  bindEvents() { }

  // Charger les données si nécessaire
  loadData() {
      // Implémenter la méthode pour charger des données

      this.GetListClient(function (data) { console.log() });
  }


  GetListClient(callback) {
    this.ajax.post("Business",
      "CustomerList",
      null, // Passer null ou omettre complètement l'argument
      callback);
  }


}
// Export de la classe pour utilisation dans d'autres modules
export default Business_client;

window.Business_client = Business_client;
