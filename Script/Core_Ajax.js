export class Core_Ajax {
    /**
     * Constructeur de la classe Core_Ajax.
     * 
     * @param {string} baseURL - L'URL de base pour les requêtes AJAX.
     */
    constructor(baseURL, DownloadURL) {
        this.baseURL = baseURL; // URL de base
        this.DownloadURL = DownloadURL; // URL de téléchargement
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
    async request(moduleName, requestName, method = 'GET', data = null, callback = () => { }) {
        try {
            // Construction de l'URL pour la requête
            let url = `${this.baseURL}/${encodeURIComponent(moduleName)}/${encodeURIComponent(requestName)}`;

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

            let responseData = null;

            // Vérifie si la réponse est au format JSON
            if (response.headers.get('Content-Type')?.includes('application/json')) {
                const result = JSON.parse(rawResponseText);

                // Gère les erreurs HTTP
                if (!response.ok) {
                    const status = response.status;
                    const msg = result.message || result.error || `Erreur HTTP ${status}`;
                    callback({ code: status, message: msg }, null);
                    return { code: status, message: msg };
                }

                responseData = result.data !== undefined ? result.data : result;
            } else {
                throw new Error(`Réponse non-JSON reçue : ${rawResponseText}`);
            }

            // Exécution du callback de succès
            if (typeof callback === 'function') {
                callback(null, responseData);
            }
            return responseData;

        } catch (error) {
            console.error('Erreur AJAX:', error.message);
            if (typeof callback === 'function') {
                callback({ code: 500, message: error.message || 'Erreur réseau ou serveur' }, null);
            }
            return { code: 500, message: error.message };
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
    async get(moduleName, requestName, data = {}, callback = () => { }) {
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
    async post(moduleName, requestName, data = {}, callback = () => { }) {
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
    async put(moduleName, requestName, data = {}, callback = () => { }) {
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
    async patch(moduleName, requestName, data = {}, callback = () => { }) {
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
    async delete(moduleName, requestName, data = {}, callback = () => { }) {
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
    async head(moduleName, requestName, data = {}, callback = () => { }) {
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
    async connect(moduleName, requestName, data = {}, callback = () => { }) {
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
    async options(moduleName, requestName, data = {}, callback = () => { }) {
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
    async trace(moduleName, requestName, data = {}, callback = () => { }) {
        return await this.request(moduleName, requestName, 'TRACE', data, callback);
    }




/**
 * Upload de fichiers (multipart/form-data)
 * 
 * @param {string} moduleName - Nom du module (ex: "Business")
 * @param {string} requestName - Nom de la requête (ex: "uploadProjectFiles")
 * @param {FormData} formData - Contenu des fichiers et champs à envoyer
 * @param {function} callback - Fonction appelée après la réponse (err, data)
 * @returns {Promise<object|null>}
 */
async upload(moduleName, requestName, formData, callback = () => {}) {
    try {
        // 🔗 Construction de l’URL (même logique que request())
        const url = `${this.baseURL}/${encodeURIComponent(moduleName)}/${encodeURIComponent(requestName)}`;

        // ⚙️ Configuration Fetch : pas de Content-Type ici (laisse le navigateur gérer)
        const options = {
            method: 'POST',
            body: formData
        };

        // 📨 Envoi de la requête
        const response = await fetch(url, options);
        const rawResponseText = await response.text();
        // console.log("Réponse brute upload:", rawResponseText);

        // 🧩 Vérifie si la réponse est JSON
        if (response.headers.get('Content-Type')?.includes('application/json')) {
            const result = JSON.parse(rawResponseText);

            // ⚠️ Gère les erreurs HTTP classiques
            if (!response.ok || (result.code && result.code !== 200)) {
                throw new Error(result.message || `Erreur serveur (${response.status})`);
            }

            // ✅ Succès → passe les données au callback
            callback(null, result.data || result);
            return result.data || result;
        } else {
            throw new Error(`Réponse non-JSON reçue : ${rawResponseText}`);
        }

    } catch (error) {
        console.error('Erreur AJAX upload:', error);
        callback({ code: 403, message: 'Accès interdit' }, null);
        return { code: 403, message: 'Accès interdit' };
    }
}

        downloadFile(fileKey) {
        window.open(`${this.DownloadURL}/${fileKey}`, "_blank");
    }
}

export default Core_Ajax;
window.Core_Ajax = Core_Ajax;
