export class Core_Ajax {
    /**
     * Constructeur de la classe Core_Ajax.
     * 
     * @param {string} baseURL - L'URL de base pour les requêtes AJAX.
     */
    constructor(baseURL) {
        this.baseURL = baseURL; // URL de base
        console.log(baseURL);
    }

    /**
     * Méthode générique pour effectuer des requêtes AJAX.
     * 
     * @param {string} moduleName - Le nom du module.
     * @param {string} requestName - Le nom de la requête.
     * @param {string} method - La méthode HTTP (GET, POST, etc.).
     * @param {object|null} data - Les données à envoyer (pour POST, PUT, etc.).
     * @param {function} callback - Fonction de callback pour traiter la réponse.
     * @returns {Promise<object|null>} - Retourne les données de la réponse ou une erreur.
     */
    async request(moduleName, requestName, method = 'GET', data = null, callback = () => {}) {
        try {
            // Construction de l'URL pour la requête
            let url = `${this.baseURL}/${encodeURIComponent(moduleName)}/${encodeURIComponent(requestName)}`;

            // Affiche les données avant envoi
            console.log(`Envoi de la requête ${method} à ${url} avec les données :`, data);

            // Ajoute les paramètres de requête pour les méthodes qui le nécessitent
            if (['GET', 'DELETE', 'HEAD', 'OPTIONS', 'TRACE', 'CONNECT'].includes(method.toUpperCase()) && data) {
                const queryParams = new URLSearchParams(data).toString();
                url += `?${queryParams}`;
            }

            // Configuration des options de la requête
            const options = {
                method: method.toUpperCase(),
                headers: {
                    'Content-Type': 'application/json'
                }
            };

            // Ajoute les données dans le corps de la requête pour POST, PUT, PATCH
            if (['POST', 'PUT', 'PATCH'].includes(method.toUpperCase()) && data) {
                options.body = JSON.stringify(data);
            }

            // Envoi de la requête AJAX
            const response = await fetch(url, options);
            const rawResponseText = await response.text();
            console.log('Réponse brute:', rawResponseText);

            // Vérifie si la réponse est au format JSON
            if (response.headers.get('Content-Type')?.includes('application/json')) {
                const result = JSON.parse(rawResponseText);
                
                // Gère les erreurs HTTP
                if (!response.ok) {
                    throw new Error(result.message || `HTTP error! Status: ${response.status}`);
                }
                
                // Passe uniquement les données au callback
                callback(null, result.data);
                return result.data; // Renvoie également uniquement les données
            } else {
                throw new Error(`Réponse non-JSON reçue : ${rawResponseText}`);
            }

        } catch (error) {
            // Gère les erreurs et appelle le callback avec l'erreur
            console.error('Erreur AJAX:', error.message);
            callback({ code: 403, message: 'Accès interdit' }, null);
            return { code: 403, message: 'Accès interdit' };
        }
    }

    /**
     * Méthode pour effectuer une requête GET.
     * 
     * @param {string} moduleName - Le nom du module.
     * @param {string} requestName - Le nom de la requête.
     * @param {object} data - Les données envoyées (paramètres de requête).
     * @param {function} callback - Fonction de callback pour traiter la réponse.
     * @returns {Promise<object|null>} - Retourne les données de la réponse.
     */
    async get(moduleName, requestName, data = {}, callback = () => {}) {
        return await this.request(moduleName, requestName, 'GET', data, callback);
    }

    /**
     * Méthode pour effectuer une requête POST.
     * 
     * @param {string} moduleName - Le nom du module.
     * @param {string} requestName - Le nom de la requête.
     * @param {object} data - Les données envoyées (corps de la requête).
     * @param {function} callback - Fonction de callback pour traiter la réponse.
     * @returns {Promise<object|null>} - Retourne les données de la réponse.
     */
    async post(moduleName, requestName, data = {}, callback = () => {}) {
        return await this.request(moduleName, requestName, 'POST', data, callback);
    }
    
    /**
     * Méthode pour effectuer une requête PUT.
     * 
     * @param {string} moduleName - Le nom du module.
     * @param {string} requestName - Le nom de la requête.
     * @param {object} data - Les données envoyées (corps de la requête).
     * @param {function} callback - Fonction de callback pour traiter la réponse.
     * @returns {Promise<object|null>} - Retourne les données de la réponse.
     */
    async put(moduleName, requestName, data = {}, callback = () => {}) {
        return await this.request(moduleName, requestName, 'PUT', data, callback);
    }

    /**
     * Méthode pour effectuer une requête PATCH.
     * 
     * @param {string} moduleName - Le nom du module.
     * @param {string} requestName - Le nom de la requête.
     * @param {object} data - Les données envoyées (corps de la requête).
     * @param {function} callback - Fonction de callback pour traiter la réponse.
     * @returns {Promise<object|null>} - Retourne les données de la réponse.
     */
    async patch(moduleName, requestName, data = {}, callback = () => {}) {
        return await this.request(moduleName, requestName, 'PATCH', data, callback);
    }

    /**
     * Méthode pour effectuer une requête DELETE.
     * 
     * @param {string} moduleName - Le nom du module.
     * @param {string} requestName - Le nom de la requête.
     * @param {object} data - Les données envoyées (corps de la requête).
     * @param {function} callback - Fonction de callback pour traiter la réponse.
     * @returns {Promise<object|null>} - Retourne les données de la réponse.
     */
    async delete(moduleName, requestName, data = {}, callback = () => {}) {
        return await this.request(moduleName, requestName, 'DELETE', data, callback);
    }

    /**
     * Méthode pour effectuer une requête HEAD.
     * 
     * @param {string} moduleName - Le nom du module.
     * @param {string} requestName - Le nom de la requête.
     * @param {object} data - Les données envoyées (paramètres de requête).
     * @param {function} callback - Fonction de callback pour traiter la réponse.
     * @returns {Promise<object|null>} - Retourne les données de la réponse.
     */
    async head(moduleName, requestName, data = {}, callback = () => {}) {
        return await this.request(moduleName, requestName, 'HEAD', data, callback);
    }

    /**
     * Méthode pour effectuer une requête CONNECT.
     * 
     * @param {string} moduleName - Le nom du module.
     * @param {string} requestName - Le nom de la requête.
     * @param {object} data - Les données envoyées (paramètres de requête).
     * @param {function} callback - Fonction de callback pour traiter la réponse.
     * @returns {Promise<object|null>} - Retourne les données de la réponse.
     */
    async connect(moduleName, requestName, data = {}, callback = () => {}) {
        return await this.request(moduleName, requestName, 'CONNECT', data, callback);
    }

    /**
     * Méthode pour effectuer une requête OPTIONS.
     * 
     * @param {string} moduleName - Le nom du module.
     * @param {string} requestName - Le nom de la requête.
     * @param {object} data - Les données envoyées (paramètres de requête).
     * @param {function} callback - Fonction de callback pour traiter la réponse.
     * @returns {Promise<object|null>} - Retourne les données de la réponse.
     */
    async options(moduleName, requestName, data = {}, callback = () => {}) {
        return await this.request(moduleName, requestName, 'OPTIONS', data, callback);
    }

    /**
     * Méthode pour effectuer une requête TRACE.
     * 
     * @param {string} moduleName - Le nom du module.
     * @param {string} requestName - Le nom de la requête.
     * @param {object} data - Les données envoyées (paramètres de requête).
     * @param {function} callback - Fonction de callback pour traiter la réponse.
     * @returns {Promise<object|null>} - Retourne les données de la réponse.
     */
    async trace(moduleName, requestName, data = {}, callback = () => {}) {
        return await this.request(moduleName, requestName, 'TRACE', data, callback);
    }
}

window.Core_Ajax = Core_Ajax;
