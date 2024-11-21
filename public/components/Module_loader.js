class Module_loader {
  constructor(type = 'spinner', message = 'Chargement en cours...', container = document.body, blockInteraction = false, size = '40px', color = '#3498db') {
    this.type = type; // Type de loader ('spinner' ou 'dots')
    this.message = message; // Message à afficher pendant le chargement
    this.container = container instanceof jQuery ? container[0] : container; // Si jQuery, prendre le premier élément du tableau jQuery
    this.blockInteraction = blockInteraction; // Si true, bloque les interactions
    this.size = size; // Taille du loader (par défaut 40px)
    this.color = color; // Couleur du loader (par défaut #3498db)

    this.loader = document.createElement('div');
    this.loader.classList.add('module-loader'); // Classe de base pour le loader
    
    // Si le blockInteraction est true, l'overlay sera activé, sinon il ne l'est pas
    if (this.blockInteraction) {
      this.overlay = document.createElement('div');
      this.overlay.classList.add('module-loader-overlay');
      this.container.appendChild(this.overlay); // Ajouter l'overlay au container
    }

    this.loaderContent = document.createElement('div');
    this.loaderContent.classList.add('module-loader-content');
    
    this.messageElement = document.createElement('p');
    this.messageElement.classList.add('loader-message');
    this.messageElement.textContent = this.message;

    // Création de l'animation selon le type de loader
    if (this.type === 'spinner') {
      this.spinner = document.createElement('div');
      this.spinner.classList.add('spinner');
      this.spinner.style.width = this.size;
      this.spinner.style.height = this.size;
      this.spinner.style.borderTopColor = this.color; // Change la couleur du spinner
      this.loaderContent.appendChild(this.spinner);
    } else if (this.type === 'dots') {
      this.dots = document.createElement('div');
      this.dots.classList.add('dots');
      this.dots.style.color = this.color; // Change la couleur des dots
      this.loaderContent.appendChild(this.dots);
    }

    this.loaderContent.appendChild(this.messageElement);
    this.loader.appendChild(this.loaderContent);
    this.container.appendChild(this.loader); // Ajout du loader au conteneur spécifié
  }

  // Affiche le loader
  show() {
    this.loader.style.display = 'block'; // Affiche le loader
  }

  // Cache le loader
  hide() {
    this.loader.style.display = 'none'; // Cache le loader
    if (this.blockInteraction) {
      this.overlay.style.display = 'none'; // Cache l'overlay si le blocage des interactions est activé
    }
  }

  // Permet de modifier la taille du loader après sa création
  setSize(size) {
    this.size = size;
    if (this.type === 'spinner') {
      this.spinner.style.width = this.size;
      this.spinner.style.height = this.size;
    }
  }

  // Permet de modifier la couleur du loader après sa création
  setColor(color) {
    this.color = color;
    if (this.type === 'spinner') {
      this.spinner.style.borderTopColor = this.color;
    } else if (this.type === 'dots') {
      this.dots.style.color = this.color;
    }
  }

  // Permet de changer le type de loader après sa création (ex: 'spinner' ou 'dots')
  setType(type) {
    this.type = type;
    this.loader.innerHTML = ''; // Clear previous loader content
    this.loaderContent = document.createElement('div');
    this.loaderContent.classList.add('module-loader-content');
    
    if (this.type === 'spinner') {
      this.spinner = document.createElement('div');
      this.spinner.classList.add('spinner');
      this.spinner.style.width = this.size;
      this.spinner.style.height = this.size;
      this.spinner.style.borderTopColor = this.color;
      this.loaderContent.appendChild(this.spinner);
    } else if (this.type === 'dots') {
      this.dots = document.createElement('div');
      this.dots.classList.add('dots');
      this.dots.style.color = this.color;
      this.loaderContent.appendChild(this.dots);
    }
    
    this.loader.appendChild(this.loaderContent);
  }
}

export default Module_loader;
window.Module_loader = Module_loader;
