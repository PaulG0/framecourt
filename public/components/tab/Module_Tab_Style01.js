class Module_Tab_Style01 {
  constructor(container) {
      this.container = container;
      this.tabs = {};
      this.activeTab = null;

      // Style général du conteneur
      this.container.addClass('bg-gray-200 p-4 m-4 rounded-lg shadow-lg');

      // Conteneur pour les onglets (en ligne)
      this.tabList = $('<ul>').addClass(
          'flex space-x-2 border-b border-gray-300 mb-4 text-sm font-medium text-gray-500 dark:text-gray-400'
      );

      // Contenu des onglets
      this.contentContainer = $('<div>').addClass(
          'p-6 bg-gray-50 text-medium text-gray-700 dark:text-gray-300 dark:bg-gray-800 rounded-lg w-full'
      );

      this.container.append(this.tabList, this.contentContainer);
  }

  addTab(id, title, content) {
      if (this.tabs[id]) {
          console.error(`Tab with id '${id}' already exists.`);
          return;
      }

      const tabLink = $(`
          <li>
              <a href="#" class="inline-block px-4 py-2 rounded-t-md hover:text-gray-900 hover:bg-white bg-gray-100 dark:bg-gray-700 dark:hover:bg-gray-600">${title}</a>
          </li>
      `);

      tabLink.on('click', (e) => {
          e.preventDefault();
          this.setActiveTab(id);
      });

      const tabContent = $('<div>').addClass('hidden').html(content);
      this.contentContainer.append(tabContent);

      this.tabs[id] = { title, content: tabContent, tabLink: tabLink.find('a') };
      this.tabList.append(tabLink);

      if (!this.activeTab) {
          this.setActiveTab(id);
      }
  }

  addTabClass(id, title, classInstance) {
      if (this.tabs[id]) {
          console.error(`Tab with id '${id}' already exists.`);
          return;
      }

      const tabLink = $(`
          <li>
              <a href="#" class="inline-block px-4 py-2 rounded-t-md hover:text-gray-900 hover:bg-white bg-gray-100 dark:bg-gray-700 dark:hover:bg-gray-600">${title}</a>
          </li>
      `);

      tabLink.on('click', (e) => {
          e.preventDefault();
          this.setActiveTab(id);
      });

      const tabContent = $('<div>').addClass('hidden');
      this.contentContainer.append(tabContent);

      this.tabs[id] = { title, content: tabContent, tabLink: tabLink.find('a'), classInstance };
      this.tabList.append(tabLink);

      if (typeof classInstance === 'object') {
          if ('container' in classInstance) {
              classInstance.container = tabContent;
          }

          if (typeof classInstance.render === 'function') {
              classInstance.render();
          } else if (typeof classInstance.initialize === 'function') {
              classInstance.initialize();
          } else if (typeof classInstance.getHTML === 'function') {
              tabContent.html(classInstance.getHTML());
          }
      }

      if (!this.activeTab) {
          this.setActiveTab(id);
      }
  }

  setTabTitle(id, newTitle) {
      if (!this.tabs[id]) {
          console.error(`Tab with id '${id}' does not exist.`);
          return;
      }
      this.tabs[id].tabLink.html(newTitle);
      this.tabs[id].title = newTitle;
  }

  setActiveTab(id) {
    if (!this.tabs[id]) {
        console.error(`Tab with id '${id}' does not exist.`);
        return;
    }

    // Masquer l’onglet actif précédent
    if (this.activeTab) {
        this.tabs[this.activeTab].content.addClass('hidden');
        this.tabs[this.activeTab].tabLink
            .removeClass('bg-white text-blue-600 font-semibold border-b-4 border-blue-600')
            .addClass('bg-gray-100');
    }

    // Activer le nouvel onglet
    this.activeTab = id;
    this.tabs[id].content.removeClass('hidden');
    this.tabs[id].tabLink
        .removeClass('bg-gray-100')
        .addClass('bg-white text-blue-600 font-semibold border-b-4 border-blue-600'); // underline
}


  show() {
      this.container.removeClass('hidden');
  }
}

export default Module_Tab_Style01;
window.Module_Tab_Style01 = Module_Tab_Style01;
