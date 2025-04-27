// Définition de la classe Standard_money
export class Standard_money {

  // Propriétés statiques par défaut
  static defaultCurrency = 'EUR'; // Devise par défaut
  static defaultLocale = navigator.language || 'fr-FR'; // Langue par défaut

  /**
   * Formater un nombre en format monétaire.
   * @param {number} amount - Le montant à formater.
   * @param {string} currency - Devise à utiliser.
   * @param {string} locale - Langue à utiliser.
   * @returns {string} Montant formaté.
   */
  static format(amount, currency = this.defaultCurrency, locale = this.defaultLocale) {
      return new Intl.NumberFormat(locale, {
          style: 'currency',
          currency: currency,
          minimumFractionDigits: 2,
          maximumFractionDigits: 2,
      }).format(amount);
  }

  /**
   * Modifier la devise par défaut.
   * @param {string} currency - Nouvelle devise (ex: "USD", "EUR").
   */
  static setCurrency(currency) {
      this.defaultCurrency = currency;
  }

  /**
   * Modifier la langue/locale par défaut.
   * @param {string} locale - Nouvelle locale (ex: "en-US", "fr-FR").
   */
  static setLocale(locale) {
      this.defaultLocale = locale;
  }

  /**
   * Convertir un montant en lettres (actuellement en français uniquement).
   * @param {number} amount - Le montant à convertir.
   * @returns {string} Montant en toutes lettres.
   */
  static numberToWords(amount) {
      if (typeof amount !== "number" || isNaN(amount)) return '';

      const units = ['zéro', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf'];
      const tens = ['dix', 'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize'];
      const decades = ['', '', 'vingt', 'trente', 'quarante', 'cinquante', 'soixante'];

      if (amount < 10) {
          return units[amount];
      } else if (amount < 17) {
          return tens[amount - 10];
      } else if (amount < 20) {
          return 'dix-' + units[amount - 10];
      } else if (amount < 70) {
          const ten = Math.floor(amount / 10);
          const unit = amount % 10;
          return decades[ten] + (unit > 0 ? '-' + units[unit] : '');
      } else if (amount < 80) {
          return 'soixante-' + this.numberToWords(amount - 60);
      } else if (amount < 100) {
          return 'quatre-vingt' + (amount === 80 ? '' : '-' + this.numberToWords(amount - 80));
      } else if (amount < 200) {
          return 'cent' + (amount === 100 ? '' : ' ' + this.numberToWords(amount - 100));
      } else if (amount < 1000) {
          const hundred = Math.floor(amount / 100);
          const rest = amount % 100;
          return units[hundred] + ' cent' + (rest === 0 ? '' : ' ' + this.numberToWords(rest));
      } else if (amount < 2000) {
          return 'mille' + (amount === 1000 ? '' : ' ' + this.numberToWords(amount - 1000));
      } else if (amount < 1000000) {
          const thousand = Math.floor(amount / 1000);
          const rest = amount % 1000;
          return this.numberToWords(thousand) + ' mille' + (rest === 0 ? '' : ' ' + this.numberToWords(rest));
      } else {
          return amount.toString(); // au-delà d'un million, simple fallback
      }
  }

  /**
   * Afficher un montant soit en chiffre soit en lettres selon l'option.
   * @param {number} amount - Le montant à afficher.
   * @param {boolean} inWords - Si true, retourne en lettres, sinon formaté.
   * @returns {string} Représentation du montant.
   */
  static display(amount, inWords = false) {
      if (inWords) {
          return this.numberToWords(Math.floor(amount)) + ' ' + this.getCurrencyName(this.defaultCurrency);
      } else {
          return this.format(amount);
      }
  }

  /**
   * Retourner le nom de la devise (basique, pour EUR et USD).
   * @param {string} currency - Code devise.
   * @returns {string} Nom de la devise.
   */
  static getCurrencyName(currency) {
      switch (currency) {
          case 'EUR': return 'euros';
          case 'USD': return 'dollars';
          case 'GBP': return 'livres';
          default: return currency;
      }
  }

}

// Export par défaut
export default Standard_money;

// Exposer à l'objet global
window.Standard_money = Standard_money;
