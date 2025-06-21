class Module_Tab {
    constructor(container) {
        this.container = container;
        this.tabs = {};
        this.activeTab = null;

        // Ajout de marges autour du conteneur principal
        this.container.addClass('md:flex bg-gray-200 p-4 m-4 rounded-lg shadow-lg'); // Ajout de `m-4` pour les marges externes

        this.tabList = $('<ul>').addClass(
            'flex-column space-y-4 text-sm font-medium text-gray-500 dark:text-gray-400 md:me-4 mb-4 md:mb-0'
        );
        this.contentContainer = $('<div>').addClass(
            'p-6 bg-gray-50 text-medium text-gray-500 dark:text-gray-400 dark:bg-gray-800 rounded-lg w-full'
        );

        this.container.append(this.tabList, this.contentContainer);
    }

    addTab(id, title, content) {
        if (this.tabs[id]) {
            console.error(`Tab with id '${id}' already exists.`);
            return;
        }

        const tabLink = $(`
            <a href="#" class="inline-flex items-center px-4 py-3 rounded-lg hover:text-gray-900 bg-gray-50 hover:bg-gray-100 w-48 dark:bg-gray-800 dark:hover:bg-gray-700 dark:hover:text-white">
                ${title}
            </a>
        `);

        tabLink.on('click', (e) => {
            e.preventDefault();
            this.setActiveTab(id);
        });

        const tabItem = $('<li>').append(tabLink);
        this.tabList.append(tabItem);

        const tabContent = $('<div>').addClass('hidden').html(content);
        this.contentContainer.append(tabContent);

        this.tabs[id] = { title, content: tabContent, tabLink };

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

        if (this.activeTab) {
            this.tabs[this.activeTab].content.addClass('hidden');
            this.tabs[this.activeTab].tabLink
                .removeClass('text-white bg-royalblue-dark dark:bg-royalblue-dark active')
                .addClass('hover:text-gray-900 bg-gray-50 hover:bg-gray-100 dark:bg-gray-800 dark:hover:bg-gray-700 dark:hover:text-white');
        }

        this.activeTab = id;
        this.tabs[id].content.removeClass('hidden');
        this.tabs[id].tabLink
            .addClass('text-white bg-royalblue-dark dark:bg-royalblue-dark active')
            .removeClass('hover:text-gray-900 bg-gray-50 hover:bg-gray-100 dark:bg-gray-800 dark:hover:bg-gray-700 dark:hover:text-white');
    }

    addTabClass(id, title, classInstance) {
        if (this.tabs[id]) {
            console.error(`Un onglet avec l’ID '${id}' existe déjà.`);
            return;
        }
    
        // Création de l’onglet visuel (le bouton)
        const tabLink = $(`<a href="#" class="inline-flex items-center px-4 py-3 rounded-lg hover:text-gray-900 bg-gray-50 hover:bg-gray-100 w-48 dark:bg-gray-800 dark:hover:bg-gray-700 dark:hover:text-white">${title}</a>`);
    
        tabLink.on('click', (e) => {
            e.preventDefault();
            this.setActiveTab(id);
        });
    
        const tabItem = $('<li>').append(tabLink);
        this.tabList.append(tabItem);
    
        // Création du conteneur pour le contenu de l’onglet
        const tabContent = $('<div>').addClass('hidden');
        this.contentContainer.append(tabContent);
    
        // Enregistrement du contenu et des éléments dans l’objet
        this.tabs[id] = {
            title,
            content: tabContent,
            tabLink,
            classInstance
        };
    
        // Associer dynamiquement le container à la classe (si possible)
        if (typeof classInstance === 'object') {
            if ('container' in classInstance) {
                classInstance.container = tabContent;
            }
    
            // Si une méthode render() ou initialize() existe, l'appeler
            if (typeof classInstance.render === 'function') {
                classInstance.render();
            } else if (typeof classInstance.initialize === 'function') {
                classInstance.initialize();
            } else if (typeof classInstance.getHTML === 'function') {
                tabContent.html(classInstance.getHTML());
            }
        }
    
        // Affiche l'onglet si c’est le premier
        if (!this.activeTab) {
            this.setActiveTab(id);
        }
    }
    


    show() {
        this.container.removeClass('hidden');
    }
}

export default Module_Tab;
window.Module_Tab = Module_Tab
