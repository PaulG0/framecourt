/* Use Strict */

export class Global_Login {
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
    return (
      '\
        <div class="bg-white dark:bg-englishgreen-dark p-10 rounded-lg shadow-lg max-w-md w-full">\
        <h1 class="text-4xl font-bold  text-englishgreen-dark dark:text-englishgreen-light text-center">'+this.cookie['APP_NAME']+'</h1>\
        <h2 class="text-2xl font-bold mb-6 text-englishgreen-dark dark:text-englishgreen-light text-center">Connexion</h2>\
            <div class="mb-4">\
                <label for="username" class="block text-englishgreen-dark dark:text-englishgreen-light mb-2">Nom d′utilisateur</label>\
                <input type="text" id="username" class="w-full p-3 border rounded-lg bg-englishgreen-light dark:bg-englishgreen-dark text-englishgreen-dark dark:text-englishgreen-light focus:outline-none focus:ring-2 focus:ring-englishgreen-dark">\
            </div>\
            <div class="mb-6">\
                <label for="password" class="block text-englishgreen-dark dark:text-englishgreen-light mb-2">Mot de passe</label>\
                <input type="password" id="password" class="w-full p-3 border rounded-lg bg-englishgreen-light dark:bg-englishgreen-dark text-englishgreen-dark dark:text-englishgreen-light focus:outline-none focus:ring-2 focus:ring-englishgreen-dark">\
            </div>\
            <button  class="SubmitBTN w-full bg-englishgreen-dark hover:bg-englishgreen-dark text-white font-bold py-3 px-4 rounded-lg focus:outline-none focus:ring-2 focus:ring-englishgreen-dark transition duration-300">\
                Connexion\
            </button>\
         </div>\
    '
    );
  }

  // Liaison des événements
  bindEvents() {
    let self = this;
    $(".SubmitBTN").click(function (e) {
      self.getFormData();
    });
  }

  getFormData() {
    let Login = $("#username").val();
    let password = $("#password").val();

    if (Core_Data.isEmpty(Login)) {
      Core_Form.addError(
        $("#username"),
        "Le champ Login ne peut pas être vide."
      );
    } else {
      Core_Form.removeError($("#username"));
    }

    if (Core_Data.isEmpty(password)) {
      Core_Form.addError(
        $("#password"),
        "Le champ Mot de passe ne peut pas être vide."
      );
    } else {
      Core_Form.removeError($("#password"));
    }

    // Si les deux champs sont valides, on peut procéder
    if (!Core_Data.isEmpty(Login) && !Core_Data.isEmpty(password)) {
      console.log(
        "Les deux champs sont valides, vous pouvez soumettre le formulaire."
      );
      this.sendData(Login, password);
    }
  }

  sendData(Login, password) {
    let self = this;
    this.connectLogin(Login, password, (error, data) => {
      if (error) {
        console.error("Erreur de connexion:", error.message);
        return;
      }

      console.log("Réponse de la requête :", data);

      // Vérifiez si data n'est pas null
      if (!data) {
        console.error("La réponse de l'AJAX est vide ou nulle.");
        return;
      }

      // Accédez à data.data.status
      const status = data["status"]; // Récupération de la valeur de status

      // Afficher la valeur de status dans la console
      console.log("Status de la réponse :", status);

      // Vérifiez la valeur de status
      if (status === "success") {
        let bodyClass = new Global_Default(
          self.container,
          self.cookie,
          self.ajax
        );
        bodyClass.initialize();
      } else {
        Core_Form.addError(null, data.message);
      }
    });
  }

  // Charger les données si nécessaire
  loadData() {
    // Implémenter la méthode pour charger des données
  }

  connectLogin(Login, password, callback) {
    this.ajax.post(
      "Global",
      "connectLogin",
      { Login: Login, password: password },
      callback
    );
  }
}
// Export de la classe pour utilisation dans d'autres modules
export default Global_Login;
