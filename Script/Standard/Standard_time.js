// Définition de la classe Standard_time avec jQuery
export class Standard_time {

    // Propriétés statiques par défaut
    static defaultFormat = 'YYYY-MM-DD HH:mm:ss'; // Format par défaut
    static defaultTimeZone = Intl.DateTimeFormat().resolvedOptions().timeZone; // Fuseau horaire local par défaut

    /**
     * Formater une date selon un format spécifique.
     * @param {Date | string} date - La date à formater.
     * @param {string} format - Le format à utiliser.
     * @returns {string} Date formatée.
     */
    static formatDate(date, format = this.defaultFormat) {
        const momentDate = moment(date); // Nécessite Moment.js
        return momentDate.tz(this.defaultTimeZone).format(format);
    }

    /**
     * Définir le fuseau horaire par défaut.
     * @param {string} timezone - Le fuseau horaire (ex: "Europe/Paris").
     */
    static setTimeZone(timezone) {
        this.defaultTimeZone = timezone;
    }

    /**
     * Convertir une date dans le fuseau horaire défini.
     * @param {Date | string} date - La date à convertir.
     * @returns {string} Date convertie.
     */
    static convertToTimeZone(date) {
        const momentDate = moment(date); // Nécessite Moment.js
        return momentDate.tz(this.defaultTimeZone).format(this.defaultFormat);
    }

    /**
     * Obtenir l'heure actuelle dans le format et fuseau horaire définis.
     * @returns {string} Heure actuelle formatée.
     */
    static getCurrentTime() {
        return this.formatDate(new Date(), this.defaultFormat);
    }

    /**
     * Modifier le format de date par défaut.
     * @param {string} format - Le nouveau format par défaut.
     */
    static setFormat(format) {
        this.defaultFormat = format;
    }

    /**
     * Retourner une liste des fuseaux horaires disponibles.
     * @returns {Array<string>} Liste des fuseaux horaires.
     */
    static getAvailableTimeZones() {
        return moment.tz.names(); // Nécessite Moment.js avec timezone
    }

    /**
     * Afficher une date sous forme de texte, dans la langue de l'utilisateur.
     * @param {Date | string} date - La date à convertir en texte.
     * @param {string} locale - La langue à utiliser (ex: "fr", "en"). Par défaut: langue du navigateur.
     * @returns {string} Date sous forme textuelle.
     */
    static dateToText(date, locale = navigator.language) {
        const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        const dateObj = new Date(date);
        return dateObj.toLocaleDateString(locale, options);
    }

    /**
     * Afficher l'heure sous forme de texte, dans la langue de l'utilisateur.
     * @param {Date | string} date - La date/heure à convertir en texte.
     * @param {string} locale - La langue à utiliser (ex: "fr", "en"). Par défaut: langue du navigateur.
     * @returns {string} Heure sous forme textuelle.
     */
    static timeToText(date, locale = navigator.language) {
        const options = { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false };
        const dateObj = new Date(date);
        return dateObj.toLocaleTimeString(locale, options);
    }


    /**
     * Retourne la date au format "Vendredi 24 Janvier 2025".
     * @param {Date|string} date - La date à formater (objet Date ou chaîne compatible).
     * @param {string} locale - La langue pour le format (par défaut "fr-FR").
     * @returns {string} - Date formatée en texte.
     */
    static getFormattedDate(date = new Date(), locale = "fr-FR") {
        const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        const parsedDate = (typeof date === "string") ? new Date(date) : date;
        return new Intl.DateTimeFormat(locale, options).format(parsedDate);
    }
}

// Export par défaut
export default Standard_time;

// Exposer la classe à l'objet global
window.Standard_time = Standard_time;
