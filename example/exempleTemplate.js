
// Exemple de classe héritée
class HeaderTemplate extends Template {
    constructor(data) {
        super(data);
    }

    // Surcharger pour retourner le HTML spécifique
    getHtml() {
        return `
            <header class="bg-blue-500 text-white p-4">
                <h1>${this.data.title}</h1>
            </header>
        `;
    }

    // Surcharger pour insérer le HTML dans le DOM
    display(html) {
        const element = document.getElementById('header-container');
        if (element) {
            element.innerHTML = html;
        }
    }

    // Surcharger pour lier les événements
    bindEvents() {
        // Ajouter ici les événements spécifiques

    }
}


// vue
// Utilisation
document.addEventListener('DOMContentLoaded', () => {
    const headerData = { title: 'Bienvenue sur mon site' };
    const headerTemplate = new HeaderTemplate(headerData);
    const headerView = new HeaderView(headerTemplate);

    headerView.display();
});
