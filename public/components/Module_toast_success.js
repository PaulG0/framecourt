class Module_toast_success extends Module_toast {
  constructor(title, message, position = 'top-right') {
    super(title, message, '<i class="bx bx-check-circle"></i>', position);
    this.toast.classList.add('toast-success');
  }
}
export default Module_toast_success;
window.Module_toast_success = Module_toast_success;