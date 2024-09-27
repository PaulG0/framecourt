export class Core_Ajax {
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
     * @param {object|null} data - Les données à envoyer.
     * @param {function} callback - Fonction de callback pour traiter la réponse.
     */
    async request(moduleName, requestName, method = 'GET', data = null, callback = () => {}) {
        try {
            // Construire l'URL : baseURL/moduleName/requestName
            let url = `${this.baseURL}/${encodeURIComponent(moduleName)}/${encodeURIComponent(requestName)}`;

            // Gestion des paramètres URL pour les méthodes GET et similaires
            if (['GET', 'DELETE', 'HEAD', 'OPTIONS', 'TRACE', 'CONNECT'].includes(method.toUpperCase()) && data) {
                const queryParams = new URLSearchParams(data).toString();
                url += `?${queryParams}`;
            }

            const options = {
                method: method.toUpperCase(),
                headers: {
                    'Content-Type': 'application/json'
                }
            };

            // Gestion des données pour POST, PUT, PATCH (envoyées dans le corps de la requête)
            if (['POST', 'PUT', 'PATCH'].includes(method.toUpperCase()) && data) {
                options.body = JSON.stringify(data);
            }

            // Exécution de la requête
            const response = await fetch(url, options);

            // Gestion des réponses pour les méthodes sans corps de réponse
            if (['HEAD', 'CONNECT', 'TRACE'].includes(method.toUpperCase())) {
                callback(null, response.status);
                return response.status;
            }

            // Gestion des autres réponses avec un corps
            const result = await response.json();

            // Si la requête a échoué, lever une erreur
            if (!response.ok) {
                throw new Error(result.message || `HTTP error! Status: ${response.status}`);
            }

            // Appel du callback avec la partie `data` de la réponse
            callback(null, result.data);
            return result.data;
        } catch (error) {
            console.error('Erreur AJAX:', error.message);
            // Appel du callback avec un message d'erreur générique
            callback({ code: 403, message: 'Accès interdit' }, null);
            return { code: 403, message: 'Accès interdit' };
        }
    }

    /**
     * Méthode pour effectuer une requête GET.
     * 
     * @param {string} moduleName - Le nom du module.
     * @param {string} requestName - Le nom de la requête.
     * @param {object} data - Les données envoyées.
     * @param {function} callback - Fonction de callback pour traiter la réponse.
     */
    async get(moduleName, requestName, data = {}, callback = () => {}) {
        return await this.request(moduleName, requestName, 'GET', data, callback);
    }

    /**
     * Méthode pour effectuer une requête POST.
     * 
     * @param {string} moduleName - Le nom du module.
     * @param {string} requestName - Le nom de la requête.
     * @param {object} data - Les données envoyées.
     * @param {function} callback - Fonction de callback pour traiter la réponse.
     */
    async post(moduleName, requestName, data = {}, callback = () => {}) {
        return await this.request(moduleName, requestName, 'POST', data, callback);
    }

    /**
     * Méthode pour effectuer une requête PUT.
     * 
     * @param {string} moduleName - Le nom du module.
     * @param {string} requestName - Le nom de la requête.
     * @param {object} data - Les données envoyées.
     * @param {function} callback - Fonction de callback pour traiter la réponse.
     */
    async put(moduleName, requestName, data = {}, callback = () => {}) {
        return await this.request(moduleName, requestName, 'PUT', data, callback);
    }

    /**
     * Méthode pour effectuer une requête PATCH.
     * 
     * @param {string} moduleName - Le nom du module.
     * @param {string} requestName - Le nom de la requête.
     * @param {object} data - Les données envoyées.
     * @param {function} callback - Fonction de callback pour traiter la réponse.
     */
    async patch(moduleName, requestName, data = {}, callback = () => {}) {
        return await this.request(moduleName, requestName, 'PATCH', data, callback);
    }

    /**
     * Méthode pour effectuer une requête DELETE.
     * 
     * @param {string} moduleName - Le nom du module.
     * @param {string} requestName - Le nom de la requête.
     * @param {object} data - Les données envoyées.
     * @param {function} callback - Fonction de callback pour traiter la réponse.
     */
    async delete(moduleName, requestName, data = {}, callback = () => {}) {
        return await this.request(moduleName, requestName, 'DELETE', data, callback);
    }

    /**
     * Méthode pour effectuer une requête HEAD.
     * 
     * @param {string} moduleName - Le nom du module.
     * @param {string} requestName - Le nom de la requête.
     * @param {object} data - Les données envoyées.
     * @param {function} callback - Fonction de callback pour traiter la réponse.
     */
    async head(moduleName, requestName, data = {}, callback = () => {}) {
        return await this.request(moduleName, requestName, 'HEAD', data, callback);
    }

    /**
     * Méthode pour effectuer une requête CONNECT.
     * 
     * @param {string} moduleName - Le nom du module.
     * @param {string} requestName - Le nom de la requête.
     * @param {object} data - Les données envoyées.
     * @param {function} callback - Fonction de callback pour traiter la réponse.
     */
    async connect(moduleName, requestName, data = {}, callback = () => {}) {
        return await this.request(moduleName, requestName, 'CONNECT', data, callback);
    }

    /**
     * Méthode pour effectuer une requête OPTIONS.
     * 
     * @param {string} moduleName - Le nom du module.
     * @param {string} requestName - Le nom de la requête.
     * @param {object} data - Les données envoyées.
     * @param {function} callback - Fonction de callback pour traiter la réponse.
     */
    async options(moduleName, requestName, data = {}, callback = () => {}) {
        return await this.request(moduleName, requestName, 'OPTIONS', data, callback);
    }

    /**
     * Méthode pour effectuer une requête TRACE.
     * 
     * @param {string} moduleName - Le nom du module.
     * @param {string} requestName - Le nom de la requête.
     * @param {object} data - Les données envoyées.
     * @param {function} callback - Fonction de callback pour traiter la réponse.
     */
    async trace(moduleName, requestName, data = {}, callback = () => {}) {
        return await this.request(moduleName, requestName, 'TRACE', data, callback);
    }
}
