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
    static initialize(bodyClass) {
        this.bodyClass = bodyClass;

        // Assurer que les conteneurs sont présents dans le DOM
        if (!$(this.bodyContainer).length) console.error('Le conteneur du body est manquant.');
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
  