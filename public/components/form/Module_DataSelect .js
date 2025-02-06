class Module_DataSelect {
  constructor(container, options = [], isKeyValue = false) {
      this.container = container;
      this.options = options; // Options de sélection (peut être un tableau simple ou clé-valeur)
      this.isKeyValue = isKeyValue; // Détermine si les options sont sous forme de clé-valeur
      this.selectedOptions = []; // Options sélectionnées
      this.searchTerm = ''; // Terme de recherche

      // Conteneur pour le select et la recherche
      this.searchContainer = $('<div>').addClass('relative');
      this.selectContainer = $('<div>').addClass('w-full');

      // Zone de recherche
      this.searchInput = $('<input>')
          .attr('type', 'text')
          .addClass('w-full px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-gray-800 dark:text-white')
          .attr('placeholder', 'Rechercher...')
          .on('input', (e) => this.filterOptions(e));

      // Liste des options (initialement masquée)
      this.optionList = $('<div>').addClass('absolute w-full mt-1 bg-white dark:bg-gray-800 rounded-lg shadow-lg z-10 max-h-60 overflow-y-auto hidden');

      this.container.append(this.searchContainer);
      this.searchContainer.append(this.searchInput, this.optionList);

      // Si les options sont de type clé-valeur, on prépare les valeurs internes
      this.displayOptions = this.isKeyValue ? this.prepareKeyValueOptions() : this.options;
  }

  // Préparer les options clé-valeur
  prepareKeyValueOptions() {
      return this.options.map(option => ({
          display: option.text,
          value: option.value
      }));
  }

  // Fonction pour filtrer les options en fonction de la recherche
  filterOptions(e) {
      this.searchTerm = e.target.value.toLowerCase();
      this.optionList.empty();
      this.displayOptions.forEach(option => {
          const optionText = this.isKeyValue ? option.display : option;
          if (optionText.toLowerCase().includes(this.searchTerm)) {
              const optionItem = $('<div>')
                  .addClass('px-4 py-2 text-sm text-gray-700 dark:text-gray-300 cursor-pointer hover:bg-gray-100 dark:hover:bg-gray-700')
                  .text(optionText)
                  .on('click', () => this.toggleOption(option));
              this.optionList.append(optionItem);
          }
      });
      this.optionList.removeClass('hidden');
  }

  // Ajouter ou enlever une option sélectionnée
  toggleOption(option) {
      const optionValue = this.isKeyValue ? option.value : option;
      const index = this.selectedOptions.indexOf(optionValue);
      if (index !== -1) {
          this.selectedOptions.splice(index, 1);
      } else {
          this.selectedOptions.push(optionValue);
      }

      this.updateSelectedDisplay();
  }

  // Mettre à jour l'affichage des options sélectionnées
  updateSelectedDisplay() {
      const selectedText = this.selectedOptions.map(value => {
          if (this.isKeyValue) {
              const option = this.displayOptions.find(opt => opt.value === value);
              return option ? option.display : '';
          }
          return value;
      }).join(', ');

      this.searchInput.val(selectedText);
  }

  // Fermer la liste des options
  closeOptions() {
      this.optionList.addClass('hidden');
  }

  // Rendre visible le composant
  show() {
      this.container.removeClass('hidden');
  }
}

export default Module_DataSelect;
window.Module_DataSelect = Module_DataSelect;
