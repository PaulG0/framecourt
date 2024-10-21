/* Use Strict */

export class Buisness_Default {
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
    <div class="text-gray-800">\
\
    <!-- Main Content -->\
    <div class="pl-64"> <!-- Ajout du padding pour compenser la largeur du menu fixe -->\
\
        <!-- Header -->\
        <header class="bg-gray-200 p-4 shadow-md">\
            <div class="max-w-7xl mx-auto">\
                <h1 class="text-3xl font-bold text-gray-700">Dashboard</h1>\
            </div>\
        </header>\
\
        <!-- Main content -->\
        <main class="bg-royalblue-dark min-h-screen text-white">\
            <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">\
\
                <!-- Right Side: Main dashboard content -->\
                <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">\
\
                    <!-- Widget 1 -->\
                    <div class="bg-white shadow-md rounded-lg p-6 text-gray-800">\
                        <h2 class="text-lg font-semibold">Total Users</h2>\
                        <div class="mt-4 text-3xl font-bold text-blue-600">1,254</div>\
                        <p class="text-sm text-gray-600 mt-2">Since last week</p>\
                    </div>\
\
                    <!-- Widget 2 -->\
                    <div class="bg-white shadow-md rounded-lg p-6 text-gray-800">\
                        <h2 class="text-lg font-semibold">Total Sales</h2>\
                        <div class="mt-4 text-3xl font-bold text-green-600">$23,456</div>\
                        <p class="text-sm text-gray-600 mt-2">This month</p>\
                    </div>\
\
                    <!-- Widget 3 -->\
                    <div class="bg-white shadow-md rounded-lg p-6 text-gray-800">\
                        <h2 class="text-lg font-semibold">Pending Tasks</h2>\
                        <div class="mt-4 text-3xl font-bold text-red-600">7</div>\
                        <p class="text-sm text-gray-600 mt-2">As of today</p>\
                    </div>\
\
                    <!-- Widget 4 -->\
                    <div class="bg-white shadow-md rounded-lg p-6 text-gray-800">\
                        <h2 class="text-lg font-semibold">Monthly Revenue</h2>\
                        <div class="mt-4 text-3xl font-bold text-purple-600">$12,300</div>\
                        <p class="text-sm text-gray-600 mt-2">Updated 5 mins ago</p>\
                    </div>\
\
                    <!-- Widget 5 -->\
                    <div class="bg-white shadow-md rounded-lg p-6 text-gray-800">\
                        <h2 class="text-lg font-semibold">Support Tickets</h2>\
                        <div class="mt-4 text-3xl font-bold text-yellow-600">15</div>\
                        <p class="text-sm text-gray-600 mt-2">Open cases</p>\
                    </div>\
\
                    <!-- Widget 6 -->\
                    <div class="bg-white shadow-md rounded-lg p-6 text-gray-800">\
                        <h2 class="text-lg font-semibold">New Users</h2>\
                        <div class="mt-4 text-3xl font-bold text-indigo-600">84</div>\
                        <p class="text-sm text-gray-600 mt-2">This week</p>\
                    </div>\
\
                </section>\
\
            </div>\
        </main>\
\
    </div>\
\
</div>\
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
export default Buisness_Default;

window.Buisness_Default = Buisness_Default;
