class Module_popup_info extends Module_popup {
  constructor(title, content) {
    super(title, content);
    this.popup.classList.add('popup-info');
    this.setTitle(title, '<i class="bx bx-info-circle"></i>');
  }
}

export default Module_popup_info;
window.Module_popup_info = Module_popup_info;