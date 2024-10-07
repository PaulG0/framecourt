export class Core_Form {
  // Ajouter une erreur sur un champ de saisie
  static addError(inputElement, errorMessage) {
      this.clearSuccess(inputElement);  // Retirer l'état de succès s'il est présent

      // Ajouter une classe d'erreur avec Tailwind CSS
      inputElement.classList.add('border-red-500');

      // Ajouter un message d'erreur sous le champ
      let errorElement = inputElement.nextElementSibling;
      if (!errorElement || !errorElement.classList.contains('error-message')) {
          errorElement = document.createElement('span');
          errorElement.classList.add('error-message', 'text-red-500', 'text-sm');
          inputElement.parentNode.insertBefore(errorElement, inputElement.nextSibling);
      }
      errorElement.innerText = errorMessage;
  }

  // Retirer l'erreur d'un champ de saisie
  static removeError(inputElement) {
      inputElement.classList.remove('border-red-500');

      // Retirer le message d'erreur
      const errorElement = inputElement.nextElementSibling;
      if (errorElement && errorElement.classList.contains('error-message')) {
          errorElement.remove();
      }
  }

  // Ajouter un succès (validation) sur un champ de saisie
  static addSuccess(inputElement) {
      this.removeError(inputElement); // Retirer l'état d'erreur s'il est présent

      // Ajouter une classe de succès avec Tailwind CSS
      inputElement.classList.add('border-green-500');

      // Ajouter un indicateur de succès sous le champ (facultatif)
      let successElement = inputElement.nextElementSibling;
      if (!successElement || !successElement.classList.contains('success-message')) {
          successElement = document.createElement('span');
          successElement.classList.add('success-message', 'text-green-500', 'text-sm');
          inputElement.parentNode.insertBefore(successElement, inputElement.nextSibling);
      }
      successElement.innerText = 'Valid input';
  }

  // Retirer l'état de succès d'un champ de saisie
  static clearSuccess(inputElement) {
      inputElement.classList.remove('border-green-500');

      // Retirer le message de succès
      const successElement = inputElement.nextElementSibling;
      if (successElement && successElement.classList.contains('success-message')) {
          successElement.remove();
      }
  }

  // Ajouter une astuce (hint) sur un champ de saisie
  static addHint(inputElement, hintMessage) {
      let hintElement = inputElement.nextElementSibling;
      if (!hintElement || !hintElement.classList.contains('input-hint')) {
          hintElement = document.createElement('span');
          hintElement.classList.add('input-hint', 'text-blue-500', 'text-sm');
          inputElement.parentNode.insertBefore(hintElement, inputElement.nextSibling);
      }
      hintElement.innerText = hintMessage;
  }

  // Retirer l'astuce d'un champ de saisie
  static removeHint(inputElement) {
      const hintElement = inputElement.nextElementSibling;
      if (hintElement && hintElement.classList.contains('input-hint')) {
          hintElement.remove();
      }
  }

  // Valider un input selon une fonction de validation
  static isValidInput(inputElement, validationFunction) {
      const value = inputElement.value;
      return validationFunction(value);
  }

  // Vérifier si une entrée est vide et gérer les erreurs automatiquement
  static validateNotEmpty(inputElement) {
      const value = inputElement.value.trim();
      if (Core_Data.isEmpty(value)) {
          this.addError(inputElement, 'This field cannot be empty');
          return false;
      } else {
          this.addSuccess(inputElement);
          return true;
      }
  }

  // Valider un email
  static validateEmail(inputElement) {
      const value = inputElement.value.trim();
      if (!Core_Data.isEmail(value)) {
          this.addError(inputElement, 'Invalid email address');
          return false;
      } else {
          this.addSuccess(inputElement);
          return true;
      }
  }
}

export default Core_Form;
window.Core_Form = Core_Form;
