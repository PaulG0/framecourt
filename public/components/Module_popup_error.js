class Module_popup_error extends Module_popup {
  constructor(title, content) {
    super(title, content);
    this.popup.classList.add('popup-error');
    this.setTitle(title, '<i class="bx bx-x-circle"></i>');
  }
}
export default Module_popup_error;
window.Module_popup_error = Module_popup_error;