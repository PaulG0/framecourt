class Module_toast_warning extends Module_toast {
  constructor(title, message, position = 'top-right') {
    super(title, message, '<i class="bx bx-error"></i>', position);
    this.toast.classList.add('toast-warning');
  }
}
export default Module_toast_warning;
window.Module_toast_warning = Module_toast_warning;
