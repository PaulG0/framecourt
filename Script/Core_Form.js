// Définition de la classe Core_Form avec jQuery
export class Core_Form {
  
    // Ajouter une erreur sur un champ de saisie
    static addError($inputElement, errorMessage) {
        if (!$inputElement || !$inputElement.length) {
            console.error("Form error:", errorMessage);
            return;
        }

        this.clearSuccess($inputElement);  // Retirer l'état de succès s'il est présent
  
        // Ajouter une classe d'erreur avec Tailwind CSS
        $inputElement.addClass('border-red-500');
  
        // Ajouter un message d'erreur sous le champ
        let $errorElement = $inputElement.next('.error-message');
        if (!$errorElement.length) {
            // Créer un nouvel élément pour afficher l'erreur
            $errorElement = $('<span>').addClass('error-message text-red-500 text-sm');
            $inputElement.after($errorElement); // Insérer après l'élément input
        }
        $errorElement.text(errorMessage); // Afficher le message d'erreur
    }
  
    // Retirer l'erreur d'un champ de saisie
    static removeError($inputElement) {
        if (!$inputElement || !$inputElement.length) return;

        // Retirer la classe d'erreur
        $inputElement.removeClass('border-red-500');
  
        // Retirer le message d'erreur
        const $errorElement = $inputElement.next('.error-message');
        if ($errorElement.length) {
            $errorElement.remove(); // Retirer l'élément d'erreur du DOM
        }
    }
  
    // Ajouter un succès (validation) sur un champ de saisie
    static addSuccess($inputElement) {
        if (!$inputElement || !$inputElement.length) return;

        this.removeError($inputElement); // Retirer l'état d'erreur s'il est présent
  
        // Ajouter une classe de succès avec Tailwind CSS
        $inputElement.addClass('border-green-500');
  
        // Ajouter un indicateur de succès sous le champ (facultatif)
        let $successElement = $inputElement.next('.success-message');
        if (!$successElement.length) {
            $successElement = $('<span>').addClass('success-message text-green-500 text-sm');
            $inputElement.after($successElement); // Insérer après l'élément input
        }
        $successElement.text('Valid input'); // Afficher le message de succès
    }
  
    // Retirer l'état de succès d'un champ de saisie
    static clearSuccess($inputElement) {
        if (!$inputElement || !$inputElement.length) return;

        // Retirer la classe de succès
        $inputElement.removeClass('border-green-500');
  
        // Retirer le message de succès
        const $successElement = $inputElement.next('.success-message');
        if ($successElement.length) {
            $successElement.remove(); // Retirer l'élément de succès du DOM
        }
    }
  
    // Ajouter une astuce (hint) sur un champ de saisie
    static addHint($inputElement, hintMessage) {
        let $hintElement = $inputElement.next('.input-hint');
        if (!$hintElement.length) {
            $hintElement = $('<span>').addClass('input-hint text-blue-500 text-sm');
            $inputElement.after($hintElement); // Insérer après l'élément input
        }
        $hintElement.text(hintMessage); // Afficher le message d'astuce
    }
  
    // Retirer l'astuce d'un champ de saisie
    static removeHint($inputElement) {
        const $hintElement = $inputElement.next('.input-hint');
        if ($hintElement.length) {
            $hintElement.remove(); // Retirer l'élément d'astuce du DOM
        }
    }
  
    // Valider un input selon une fonction de validation
    static isValidInput($inputElement, validationFunction) {
        const value = $inputElement.val();
        return validationFunction(value); // Retourner le résultat de la validation
    }
  
    // Vérifier si une entrée est vide et gérer les erreurs automatiquement
    static validateNotEmpty($inputElement) {
        const value = $inputElement.val().trim();
        if (Core_Data.isEmpty(value)) {
            this.addError($inputElement, 'Ce champ ne peut être vide'); // Ajouter une erreur si le champ est vide
            return false; // Retourner false si la validation échoue
        } else {
            this.addSuccess($inputElement); // Ajouter un succès si la validation passe
            return true; // Retourner true si la validation réussit
        }
    }
  
    // Valider un email
    static validateEmail($inputElement) {
        const value = $inputElement.val().trim();
        if (!Core_Data.isEmail(value)) {
            this.addError($inputElement, 'Invalid email address'); // Ajouter une erreur si l'email est invalide
            return false; // Retourner false si la validation échoue
        } else {
            this.addSuccess($inputElement); // Ajouter un succès si la validation passe
            return true; // Retourner true si la validation réussit
        }
    }
  }
  
  // Exporter la classe Core_Form
  export default Core_Form;
  
  // Exposer la classe à l'objet global
  window.Core_Form = Core_Form;
  