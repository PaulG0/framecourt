class Module_Tab {
    constructor(container) {
        this.container = container;
        this.tabs = {};
        this.activeTab = null;

        // Colonne sur mobile (onglets empilés en haut, contenu en dessous), ligne sur desktop (onglets à gauche, contenu à droite)
        this.container.addClass('flex flex-col md:flex-row bg-gray-200 p-2 sm:p-4 m-2 sm:m-4 rounded-lg shadow-lg');

        // Liste d'onglets toujours empilée verticalement (les uns en dessous des autres)
        this.tabList = $('<ul>').addClass(
            'flex flex-col space-y-2 sm:space-y-3 text-sm font-medium text-gray-500 dark:text-gray-400 w-full md:w-48 md:me-4 mb-4 md:mb-0 shrink-0'
        );

        // Contenu principal protégé contre les débordements horizontaux
        this.contentContainer = $('<div>').addClass(
            'p-3 sm:p-6 bg-gray-50 text-medium text-gray-500 dark:text-gray-400 rounded-lg w-full min-w-0 overflow-x-auto'
        );

        this.container.append(this.tabList, this.contentContainer);
    }

    addTab(id, title, content) {
        if (this.tabs[id]) {
            console.error(`Tab with id '${id}' already exists.`);
            return;
        }

        const tabLink = $(`
            <a href="#" class="flex items-center px-4 py-3 rounded-lg hover:text-gray-900 bg-gray-50 hover:bg-gray-100 w-full transition-colors">
                ${title}
            </a>
        `);

        tabLink.on('click', (e) => {
            e.preventDefault();
            this.setActiveTab(id);
        });

        const tabItem = $('<li>').addClass('w-full').append(tabLink);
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
                .addClass('hover:text-gray-900 bg-gray-50 hover:bg-gray-100');
        }

        this.activeTab = id;
        this.tabs[id].content.removeClass('hidden');
        this.tabs[id].tabLink
            .addClass('text-white bg-royalblue-dark dark:bg-royalblue-dark active')
            .removeClass('hover:text-gray-900 bg-gray-50 hover:bg-gray-100');
    }

    addTabClass(id, title, classInstance) {
        if (this.tabs[id]) {
            console.error(`Un onglet avec l’ID '${id}' existe déjà.`);
            return;
        }

        const tabLink = $(`
            <a href="#" class="flex items-center px-4 py-3 rounded-lg hover:text-gray-900 bg-gray-50 hover:bg-gray-100 w-full transition-colors">
                ${title}
            </a>
        `);

        tabLink.on('click', (e) => {
            e.preventDefault();
            this.setActiveTab(id);
        });

        const tabItem = $('<li>').addClass('w-full').append(tabLink);
        this.tabList.append(tabItem);

        const tabContent = $('<div>').addClass('hidden');
        this.contentContainer.append(tabContent);

        this.tabs[id] = {
            title,
            content: tabContent,
            tabLink,
            classInstance
        };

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

    show() {
        this.container.removeClass('hidden');
    }
}

export default Module_Tab;
window.Module_Tab = Module_Tab;