// Core_Display.js
export class Core_Display {
    static bodyContainer = $('#body');
    static cache = {
        body: null,
    };
    static bodyClass = null;

    /**
     * Initialise les conteneurs avec les sélecteurs spécifiés et charge les imports.
     * @param {string} bodyClass - La classe CSS pour le conteneur du body.
     */
    
    static initialize(bodyClass, nameActivePage) {
        this.bodyClass = bodyClass;

        // Assurer que les conteneurs sont présents dans le DOM
        if (!$(this.bodyContainer).length) console.error('Le conteneur du body est manquant.');

        if (nameActivePage != undefined)
        {
            this.setActivePage(nameActivePage);
        }
    }

    // Fonction pour lire la valeur d'un cookie
    static getCookie(name) {
        const value = `; ${document.cookie}`;
        const parts = value.split(`; ${name}=`);
        
        if (parts.length === 2) {
            let cookieValue = parts.pop().split(';').shift();

            try {
                cookieValue = decodeURIComponent(cookieValue);
                return JSON.parse(cookieValue);
            } catch (e) {
                return cookieValue;
            }
        }
        return undefined;
    }

    
    /**
     * Définit un cookie avec une valeur et une durée de vie en secondes.
     * @param {string} name - Le nom du cookie.
     * @param {string} value - La valeur du cookie.
     * @param {number} maxAge - Durée de vie du cookie en secondes.
     */
    static setCookie(name, value, maxAge) {
        document.cookie = `${name}=${encodeURIComponent(value)}; path=/; max-age=${maxAge}`;
    }

    /**
     * Définit la page active dans un cookie.
     * @param {string} pageName - Le nom de la page active.
     */
    static setActivePage(pageName) {
        // Vérifie si le cookie ActivePage existe
        const existingPage = this.getCookie('PageActive');

        if (existingPage) {
            // Met à jour la valeur du cookie
            this.setCookie('PageActive', pageName, 3600);
            console.log(`Page active mise à jour : ${pageName}`);
        } else {
            // Crée un nouveau cookie avec une durée de 3600 secondes
            this.setCookie('PageActive', pageName, 3600);
            console.log(`Page active définie : ${pageName}`);
        }
    }
    static display() {
        if (this.bodyClass) {
            this.bodyClass.initialize();
        } else {
            console.error('Aucune classe de body n\'a été chargée.');
        }
    }


    static getContainer() {
        return this.bodyContainer;
    }

    
}

// Export de la classe pour utilisation dans d'autres modules
export default Core_Display;

  // Exposer la classe à l'objet global
  window.Core_Display = Core_Display;
  