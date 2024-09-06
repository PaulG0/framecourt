// Core_Display.js
export class Core_Display {
    constructor() {
        // Initialise les conteneurs avec des sélecteurs par défaut
        this.headerContainer = $('#header');
        this.bodyContainer = $('#body');
        this.footerContainer = $('#footer');

        // Conteneurs de cache pour les classes (initialement null)
        this.cache = {
            header: null,
            body: null,
            footer: null
        };

        this.headerClass = null;
        this.bodyClass = null;
        this.footerClass = null;

    }

    /**
     * Initialise les conteneurs avec les sélecteurs spécifiés et charge les imports.
     * @param {string} headerClass - La classe CSS pour le conteneur du header.
     * @param {string} bodyClass - La classe CSS pour le conteneur du body.
     * @param {string} footerClass - La classe CSS pour le conteneur du footer.
     */
    initialize(headerClass, bodyClass, footerClass) {

        console.log(headerClass);
        console.log(bodyClass);
        console.log(footerClass);
        this.headerClass = headerClass;
        this.bodyClass = bodyClass;
        this.footerClass = footerClass;

        // Assurer que les conteneurs sont présents dans le DOM
        if (!$(this.headerContainer).length) console.error('Le conteneur du header est manquant.');
        if (!$(this.bodyContainer).length) console.error('Le conteneur du body est manquant.');
        if (!$(this.footerContainer).length) console.error('Le conteneur du footer est manquant.');

        // Charger les scripts et les styles
        this.loadScripts();
    }

    // Fonction pour lire la valeur d'un cookie
    getCookie(name) {
        const value = `; ${document.cookie}`;
        const parts = value.split(`; ${name}=`);
        if (parts.length === 2) return parts.pop().split(';').shift();
    }

    // Fonction pour charger les scripts dynamiquement
    async loadScripts() {
        const cookieValue = this.getCookie('module_paths');
        if (cookieValue) {
            try {
                const decodedCookieValue = decodeURIComponent(cookieValue);
                const modulePaths = JSON.parse(decodedCookieValue);

                for (const section of ['js', 'scripts']) {
                    if (Array.isArray(modulePaths[section])) {
                        for (const file of modulePaths[section]) {
                            try {
                                // Utilisez un chemin absolu ici si nécessaire
                                await import(file.startsWith('/') ? file : `/${file}`);
                            } catch (error) {
                                console.error(`Erreur lors du chargement du fichier ${file}:`, error);
                            }
                        }
                    }
                }
            } catch (error) {
                console.error('Erreur lors du décodage ou de l\'analyse du cookie module_paths:', error);
            }
        } else {
            console.error('Aucun cookie de chemin de module trouvé.');
        }
    }



    // Autres méthodes de la classe Core_Display...

    displayHeader() {
        if (this.headerClass) {
            this.headerContainer.html(this.headerClass.initialize());
            this.headerClass.bindEvents();
        } else {
            console.error('Aucune classe de header n\'a été chargée.');
        }
    }

    displayBody() {
        if (this.bodyClass) {
            this.bodyClass.initialize();
        } else {
            console.error('Aucune classe de body n\'a été chargée.');
        }
    }

    displayFooter() {
        if (this.footerClass) {
            this.footerContainer.html(this.footerClass.initialize());
            this.footerClass.bindEvents();
        } else {
            console.error('Aucune classe de footer n\'a été chargée.');
        }
    }


    /**
     * Remplace les contenus des trois conteneurs : header, body, et footer.
     */
    displayAll() {
        this.displayHeader();
        this.displayBody();
        this.displayFooter();
    }

    // Méthodes utilitaires pour récupérer les sélecteurs des conteneurs
    getHeaderContainer() {
        return this.headerContainer;
    }

    getBodyContainer() {
        return this.bodyContainer;
    }

    getFooterContainer() {
        return this.footerContainer;
    }

    // Méthode utilitaire pour récupérer tous les conteneurs
    getContainerAll() {
        return {
            header: this.headerContainer,
            body: this.bodyContainer,
            footer: this.footerContainer
        };
    }
}

// Export de la classe pour utilisation dans d'autres modules
export default Core_Display;
