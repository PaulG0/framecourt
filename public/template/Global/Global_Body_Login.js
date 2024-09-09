/* Use Strict */

export class Global_Body_Login {
    constructor(container, cookie) {
        this.container = container;
        this.cookie = cookie;
    }

    // Initialisation de la classe
    initialize() {
        console.table(this.cookie);
        this.html = this.getHtml();
        this.container.html(this.html);
        this.bindEvents();
        this.loadData();
    }

    // Génération du HTML pour le composant
    getHtml() {
        return '\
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