class Module_Tab_Style01 {
    constructor(container) {
        this.container = container;
        this.tabs = {};
        this.activeTab = null;

        this.container.addClass('bg-gray-200 p-2 sm:p-4 m-2 sm:m-4 rounded-lg shadow-lg');

        this.tabList = $('<ul>').addClass(
            'flex flex-nowrap sm:flex-wrap gap-1.5 sm:gap-2 overflow-x-auto no-scrollbar border-b border-gray-300 mb-3 sm:mb-4 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400'
        );

        this.contentContainer = $('<div>').addClass(
            'p-3 sm:p-6 bg-gray-50 text-medium text-gray-700 dark:text-gray-300 rounded-lg w-full min-w-0 overflow-x-auto'
        );

        this.container.append(this.tabList, this.contentContainer);
    }

    addTab(id, title, content) {
        if (this.tabs[id]) {
            console.error(`Tab with id '${id}' already exists.`);
            return;
        }

        const tabLink = $(`
            <li class="shrink-0">
                <a href="#" class="inline-block whitespace-nowrap px-3 sm:px-4 py-2 rounded-t-md hover:text-gray-900 hover:bg-white bg-gray-100 transition-colors">${title}</a>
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
            <li class="shrink-0">
                <a href="#" class="inline-block whitespace-nowrap px-3 sm:px-4 py-2 rounded-t-md hover:text-gray-900 hover:bg-white bg-gray-100 transition-colors">${title}</a>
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

        if (this.activeTab) {
            this.tabs[this.activeTab].content.addClass('hidden');
            this.tabs[this.activeTab].tabLink
                .removeClass('bg-white text-blue-600 font-semibold border-b-4 border-blue-600')
                .addClass('bg-gray-100');
        }

        this.activeTab = id;
        this.tabs[id].content.removeClass('hidden');
        this.tabs[id].tabLink
            .removeClass('bg-gray-100')
            .addClass('bg-white text-blue-600 font-semibold border-b-4 border-blue-600');
    }

    show() {
        this.container.removeClass('hidden');
    }
}

export default Module_Tab_Style01;
window.Module_Tab_Style01 = Module_Tab_Style01;