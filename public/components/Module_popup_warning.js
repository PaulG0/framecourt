
class Module_popup_warning extends Module_popup {
  constructor(title, content) {
    super(title, content);
    this.popup.classList.add('popup-warning');
    this.setTitle(title, '<i class="bx bx-error"></i>');
  }
}

export default Module_popup_warning;
window.Module_popup_warning = Module_popup_warning;