// Définition de la classe Standard_money
export class Standard_money {

    static defaultCurrency = 'EUR';
    static defaultLocale = navigator.language || 'fr-FR';

    static format(amount, currency = this.defaultCurrency, locale = this.defaultLocale) {
        return new Intl.NumberFormat(locale, {
            style: 'currency',
            currency: currency,
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }).format(amount);
    }
    
    static setCurrency(currency) {
        this.defaultCurrency = currency;
    }

    static setLocale(locale) {
        this.defaultLocale = locale;
    }

    static display(amount, inWords = false) {
        if (inWords) {
            return this.numberToWords(Math.floor(amount)) + ' ' + this.getCurrencyName(this.defaultCurrency);
        } else {
            return this.format(amount);
        }
    }

    static getCurrencyName(currency) {
        switch (currency) {
            case 'EUR': return 'euros';
            case 'USD': return 'dollars';
            case 'GBP': return 'livres';
            default: return currency;
        }
    }

    static numberToWords(amount) {
        if (typeof amount !== "number" || isNaN(amount)) return '';

        if (amount === 0) return 'zéro';

        const units = ['zéro', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf'];
        const tens = ['dix', 'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize', 'dix-sept', 'dix-huit', 'dix-neuf'];
        const decades = ['', '', 'vingt', 'trente', 'quarante', 'cinquante', 'soixante', 'soixante-dix', 'quatre-vingt', 'quatre-vingt-dix'];

        const numberToWordsBelow1000 = (n) => {
            let words = '';

            const hundred = Math.floor(n / 100);
            const rest = n % 100;

            if (hundred > 0) {
                if (hundred === 1) {
                    words += 'cent';
                } else {
                    words += units[hundred] + ' cent';
                }
                if (rest > 0) words += ' ';
            }

            if (rest > 0) {
                if (rest < 10) {
                    words += units[rest];
                } else if (rest < 20) {
                    words += tens[rest - 10];
                } else {
                    let ten = Math.floor(rest / 10);
                    let unit = rest % 10;
                    if (ten === 7 || ten === 9) {
                        words += decades[ten - 1];
                        rest = rest - (ten - 1) * 10;
                        if (rest > 0) {
                            words += '-' + tens[rest - 10];
                        }
                    } else {
                        words += decades[ten];
                        if (unit > 0) {
                            if (unit === 1 && (ten === 1 || ten === 7 || ten === 9)) {
                                words += ' et un';
                            } else {
                                words += '-' + units[unit];
                            }
                        }
                    }
                }
            }

            return words;
        };

        const parts = [];
        const billions = Math.floor(amount / 1_000_000_000);
        if (billions > 0) {
            parts.push((billions > 1 ? this.numberToWords(billions) + ' milliards' : 'un milliard'));
            amount %= 1_000_000_000;
        }

        const millions = Math.floor(amount / 1_000_000);
        if (millions > 0) {
            parts.push((millions > 1 ? this.numberToWords(millions) + ' millions' : 'un million'));
            amount %= 1_000_000;
        }

        const thousands = Math.floor(amount / 1000);
        if (thousands > 0) {
            if (thousands === 1) {
                parts.push('mille');
            } else {
                parts.push(this.numberToWords(thousands) + ' mille');
            }
            amount %= 1000;
        }

        if (amount > 0) {
            parts.push(numberToWordsBelow1000(amount));
        }

        return parts.join(' ');
    }

}

// Export par défaut
export default Standard_money;

window.Standard_money = Standard_money;
