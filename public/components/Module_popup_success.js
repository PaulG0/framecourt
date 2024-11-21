class Module_popup_success extends Module_popup {
  constructor(title, content) {
    super(title, content);
    this.popup.classList.add('popup-success');
    this.setTitle(title, '<i class="bx bx-check-circle"></i>');
  }
}
export default Module_popup_success;
window.Module_popup_success = Module_popup_success;
