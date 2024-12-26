class Module_toast_error extends Module_toast {
  constructor(title, message, position = 'top-right') {
    super(title, message, '<i class="bx bx-x-circle"></i>', position);
    this.toast.classList.add('toast-error');
  }
}
export default Module_toast_error;
window.Module_toast_error = Module_toast_error;