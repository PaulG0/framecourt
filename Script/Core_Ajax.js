import CryptoJS from 'crypto-js'; // Assure-toi d'installer crypto-js avec npm ou d'utiliser un lien CDN

export class Core_Ajax {
    constructor(baseURL, encryptionKey) {
        this.baseURL = baseURL; // URL de base
        this.encryptionKey = encryptionKey; // Clé de chiffrement (devrait être stockée en sécurité)
    }

    // Méthode pour chiffrer les données
    encryptData(data) {
        return CryptoJS.AES.encrypt(JSON.stringify(data), this.encryptionKey).toString();
    }

    // Méthode pour déchiffrer les données
    decryptData(encryptedData) {
        const bytes = CryptoJS.AES.decrypt(encryptedData, this.encryptionKey);
        return JSON.parse(bytes.toString(CryptoJS.enc.Utf8));
    }

    // Méthode générique pour effectuer des requêtes AJAX
    async request(moduleName, requestName, method = 'GET', data = null, callback = () => {}) {
        try {
            // Nouvelle structure d'URL : module/action
            let url = `${this.baseURL}/${encodeURIComponent(moduleName)}/${encodeURIComponent(requestName)}`;

            // Chiffrement des données si nécessaire
            if (data) {
                data = this.encryptData(data);
            }

            // Gestion des données pour GET, DELETE, HEAD, OPTIONS, TRACE, CONNECT (paramètres URL)
            if (['GET', 'DELETE', 'HEAD', 'OPTIONS', 'TRACE', 'CONNECT'].includes(method.toUpperCase()) && data) {
                const queryParams = new URLSearchParams({ data }).toString();
                url += `?${queryParams}`; // Ajouter les paramètres à l'URL
            }

            const options = {
                method: method.toUpperCase(),
                headers: {
                    'Content-Type': 'application/json'
                }
            };

            // Gestion des données pour POST, PUT, PATCH (envoyées dans le corps de la requête)
            if (['POST', 'PUT', 'PATCH'].includes(method.toUpperCase()) && data) {
                options.body = JSON.stringify({ data });
            }

            // Exécution de la requête
            const response = await fetch(url, options);
            
            // Pour les méthodes HEAD, CONNECT, et TRACE, il n'y a pas de corps de réponse
            if (['HEAD', 'CONNECT', 'TRACE'].includes(method.toUpperCase())) {
                callback(null, response.status); // On renvoie le status pour ces méthodes
                return response.status;
            }

            // Pour les autres méthodes, on récupère le corps de la réponse
            const result = await response.json();

            if (!response.ok) {
                throw new Error(result.message || `HTTP error! Status: ${response.status}`);
            }

            // Déchiffrement des données reçues
            if (result.data) {
                result.data = this.decryptData(result.data);
            }

            // Appel du callback avec uniquement la partie `data` de la réponse
            callback(null, result.data);
            return result.data; // Retourne uniquement `data`
        } catch (error) {
            // Gérer les erreurs en masquant les détails dans la console et afficher un message générique
            console.error('Erreur AJAX:', error.message); // Afficher uniquement le message d'erreur dans la console
            // Appel du callback avec un message d'erreur générique
            callback({ code: 403, message: 'Accès interdit' }, null); // Message d'erreur générique pour l'utilisateur
            return { code: 403, message: 'Accès interdit' }; // Message d'erreur générique pour l'utilisateur
        }
    }

    // Méthode pour GET
    async get(moduleName, requestName, data = {}, callback = () => {}) {
        return await this.request(moduleName, requestName, 'GET', data, callback);
    }

    // Méthode pour POST
    async post(moduleName, requestName, data = {}, callback = () => {}) {
        return await this.request(moduleName, requestName, 'POST', data, callback);
    }

    // Méthode pour PUT
    async put(moduleName, requestName, data = {}, callback = () => {}) {
        return await this.request(moduleName, requestName, 'PUT', data, callback);
    }

    // Méthode pour PATCH
    async patch(moduleName, requestName, data = {}, callback = () => {}) {
        return await this.request(moduleName, requestName, 'PATCH', data, callback);
    }

    // Méthode pour DELETE
    async delete(moduleName, requestName, data = {}, callback = () => {}) {
        return await this.request(moduleName, requestName, 'DELETE', data, callback);
    }

    // Méthode pour HEAD
    async head(moduleName, requestName, data = {}, callback = () => {}) {
        return await this.request(moduleName, requestName, 'HEAD', data, callback);
    }

    // Méthode pour CONNECT
    async connect(moduleName, requestName, data = {}, callback = () => {}) {
        return await this.request(moduleName, requestName, 'CONNECT', data, callback);
    }

    // Méthode pour OPTIONS
    async options(moduleName, requestName, data = {}, callback = () => {}) {
        return await this.request(moduleName, requestName, 'OPTIONS', data, callback);
    }

    // Méthode pour TRACE
    async trace(moduleName, requestName, data = {}, callback = () => {}) {
        return await this.request(moduleName, requestName, 'TRACE', data, callback);
    }
}
