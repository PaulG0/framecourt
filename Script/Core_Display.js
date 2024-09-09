// Core_Display.js
export class Core_Display {
    constructor() {
        this.bodyContainer = $('#body');
        

        // Conteneurs de cache pour les classes (initialement null)
        this.cache = {
            body: null,
        };

        this.bodyClass = null;

    }

    /**
     * Initialise les conteneurs avec les sélecteurs spécifiés et charge les imports.
     * @param {string} headerClass - La classe CSS pour le conteneur du header.
     * @param {string} bodyClass - La classe CSS pour le conteneur du body.
     * @param {string} footerClass - La classe CSS pour le conteneur du footer.
     */
    initialize( bodyClass) {
        this.bodyClass = bodyClass;

        // Assurer que les conteneurs sont présents dans le DOM
        if (!$(this.bodyContainer).length) console.error('Le conteneur du body est manquant.');

    }

    // Fonction pour lire la valeur d'un cookie
    getCookie(name) {
        const value = `; ${document.cookie}`;
        const parts = value.split(`; ${name}=`);
        
        if (parts.length === 2) {
            // Récupère la valeur du cookie
            let cookieValue = parts.pop().split(';').shift();
    
            try {
                // Décoder le cookie avant de le parser en JSON
                cookieValue = decodeURIComponent(cookieValue);
                
                // Tente de décoder en JSON
                return JSON.parse(cookieValue);
            } catch (e) {
                // Si la valeur n'est pas du JSON valide, retourne la valeur brute
                return cookieValue;
            }
        }
    
        // Si le cookie n'existe pas, retourner undefined
        return undefined;
    }
    
    

    display() {
        if (this.bodyClass) {
            this.bodyClass.initialize();
        } else {
            console.error('Aucune classe de body n\'a été chargée.');
        }
    }




    getContainer() {
        return this.bodyContainer;
    }



}

// Export de la classe pour utilisation dans d'autres modules
export default Core_Display;
