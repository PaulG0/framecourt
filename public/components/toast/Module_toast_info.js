
class Module_toast_info extends Module_toast {
  constructor(title, message, position = 'top-right') {
    super(title, message, '<i class="bx bx-info-circle"></i>', position);
    this.toast.classList.add('toast-info');
  }
}
export default Module_toast_info;
window.Module_toast_info = Module_toast_info;