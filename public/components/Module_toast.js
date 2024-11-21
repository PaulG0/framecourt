class Module_toast {
  static containers = {}; // Stocke les conteneurs pour chaque position

  constructor(title, message, icon = null, position = 'top-right') {
    this.position = position;

    // Crée ou récupère le conteneur pour cette position
    if (!Module_toast.containers[position]) {
      const container = document.createElement('div');
      container.classList.add('toast-container', position);
      document.body.appendChild(container);
      Module_toast.containers[position] = container;
    }

    this.container = Module_toast.containers[position];

    // Crée le toast
    this.toast = document.createElement('div');
    this.toast.classList.add('toast');

    // Ajoute un événement pour fermer le toast au clic
    this.toast.addEventListener('click', () => this.remove());

    // Icon
    if (icon) {
      this.icon = document.createElement('span');
      this.icon.classList.add('toast-icon');
      this.icon.innerHTML = icon;
      this.toast.appendChild(this.icon);
    }

    // Message
    const textContainer = document.createElement('div');
    textContainer.classList.add('toast-message');
    textContainer.innerHTML = `<strong>${title}</strong><br>${message}`;
    this.toast.appendChild(textContainer);

    // Close Button
    this.closeBtn = document.createElement('button');
    this.closeBtn.innerHTML = '&times;';
    this.closeBtn.style.border = 'none';
    this.closeBtn.style.background = 'transparent';
    this.closeBtn.style.cursor = 'pointer';
    this.closeBtn.addEventListener('click', (e) => {
      e.stopPropagation(); // Empêche le clic sur le bouton de fermer l'intégralité du toast
      this.remove();
    });
    this.toast.appendChild(this.closeBtn);

    // Ajoute le toast au conteneur
    this.container.appendChild(this.toast);

    // Auto-remove après 10 secondes
    setTimeout(() => this.remove(), 10000);
  }

  remove() {
  this.toast.classList.add('hide'); // Ajoute la classe d'animation pour la disparition
  setTimeout(() => {
    this.toast.remove();
    // Supprime le conteneur si vide
    if (this.container.childElementCount === 0) {
      this.container.remove();
      delete Module_toast.containers[this.position];
    }
  }, 300); // Délai correspondant à la durée de l'animation
}

}

export default Module_toast;
window.Module_toast = Module_toast;