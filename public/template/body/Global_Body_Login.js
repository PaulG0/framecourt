/* Use Strict */

export class Global_Body_Login {
  constructor(container, containerHeader, containerBody, containerFooter, containerAll) {
    this.container = container;
    this.containerHeader = containerHeader;
    this.containerBody = containerBody;
    this.containerFooter = containerFooter;
    this.containerAll = containerAll;
  }

  // Initialisation de la classe
  initialize() {
    this.html = this.getHtml();
    this.container.innerHTML = this.html;
    this.bindEvents();
    this.loadData();
  }

  // Génération du HTML pour le composant
  getHtml() {
    return '\
      <div id="LoginBox" class="bg-gray-100 dark:bg-gray-900 transition duration-500">\
        <div class="flex justify-center items-center min-h-screen">\
          <div class="bg-white dark:bg-gray-800 p-8 rounded-lg shadow-lg max-w-md w-full">\
            <h2 class="text-2xl font-bold mb-6 text-gray-900 dark:text-gray-100 text-center">Login</h2>\
            \
            <form>\
              <div class="mb-4">\
                <label for="username" class="block text-gray-700 dark:text-gray-300 mb-2">Username</label>\
                <input type="text" id="username" class="w-full p-3 border rounded-lg bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-blue-500">\
              </div>\
\
              <div class="mb-6">\
                <label for="password" class="block text-gray-700 dark:text-gray-300 mb-2">Password</label>\
                <input type="password" id="password" class="w-full p-3 border rounded-lg bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-blue-500">\
              </div>\
\
              <button type="submit" class="w-full bg-blue-500 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition duration-300">Login</button>\
            </form>\
\
            <div class="mt-6 text-center">\
              <button id="theme-toggle" class="text-gray-600 dark:text-gray-400">\
                Switch to Dark Mode\
              </button>\
            </div>\
          </div>\
        </div>\
      </div>\
    ';
  }

  // Liaison des événements
  bindEvents() {
    let themeToggleBtn = document.getElementById('theme-toggle');
    let bodyElement = this.containerBody;

    themeToggleBtn.addEventListener('click', () => {
      console.log('Button clicked');
      bodyElement.classList.toggle('dark');
      console.log('Body classes:', bodyElement.classList);

      if (bodyElement.classList.contains('dark')) {
        themeToggleBtn.textContent = 'Switch to Light Mode';
      } else {
        themeToggleBtn.textContent = 'Switch to Dark Mode';
      }
    });
  }




  // Charger les données si nécessaire
  loadData() {
    // Implémenter la méthode pour charger des données
  }
}
