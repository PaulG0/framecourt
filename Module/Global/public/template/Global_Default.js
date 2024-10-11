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
    return '\
    <div class="text-gray-800">\
\
    <!-- Menu latéral fixé à gauche -->\
    <aside class="fixed inset-y-0 left-0 w-64 bg-gray-200 text-gray-800 p-6 h-screen shadow-lg">\
        <h2 class="text-lg font-semibold">Menu</h2>\
        <ul class="mt-4 space-y-2">\
            <li class="text-gray-600">Dashboard Overview</li>\
            <li class="text-gray-600">User Management</li>\
            <li class="text-gray-600">Sales Reports</li>\
            <li class="text-gray-600">Settings</li>\
        </ul>\
\
        <h3 class="text-lg font-semibold mt-8">Quick Info</h3>\
        <p class="mt-4 text-gray-600">\
            Latest updates, notifications, or any other quick information can go here.\
        </p>\
    </aside>\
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
  bindEvents() {}

  // Charger les données si nécessaire
  loadData() {
    // Implémenter la méthode pour charger des données

    this.MenuListData(function(data){console.log});
  }

  MenuListData(callback) {
    this.ajax.get(
      "Global",
      "MenuListData",
      null, // Passer null ou omettre complètement l'argument
      callback
    );
}

}
// Export de la classe pour utilisation dans d'autres modules
export default Global_Default;

window.Global_Default = Global_Default;
