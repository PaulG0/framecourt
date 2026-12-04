class Module_popup {
  constructor(title, content) {
    // Create the popup elements
    this.overlay = document.createElement('div');
    this.overlay.classList.add('popup-overlay');

    this.popup = document.createElement('div');
    this.popup.classList.add('popup');

    this.header = document.createElement('div');
    this.header.classList.add('popup-header');

    this.title = document.createElement('span');
    this.title.classList.add('title');

    this.icon = document.createElement('span');
    this.icon.classList.add('icon');

    this.closeBtn = document.createElement('button');
    this.closeBtn.classList.add('close-btn');
    this.closeBtn.innerHTML = '&times;';
    this.closeBtn.addEventListener('click', () => this.remove());

    this.header.appendChild(this.icon);
    this.header.appendChild(this.title);
    this.header.appendChild(this.closeBtn);

    this.content = document.createElement('div');
    this.content.classList.add('popup-content');

    this.footer = document.createElement('div');
    this.footer.classList.add('popup-footer');
    this.footer.style.display = 'none'; // Le footer est caché par défaut

    this.popup.appendChild(this.header);
    this.popup.appendChild(this.content);
    this.popup.appendChild(this.footer);
    this.overlay.appendChild(this.popup);

    // Close the popup if clicking outside of it
    this.overlay.addEventListener('click', (e) => {
      if (e.target === this.overlay) {
        this.remove();
      }
    });

    document.body.appendChild(this.overlay);

    // Set initial title and content
    this.setTitle(title);
    this.setContent(content);
  }

  width(widthClass) {
    this.popup.classList.remove(...this.popup.classList);
    this.popup.classList.add('popup', widthClass);
  }

  height(heightClass) {
    this.popup.classList.add(heightClass);
  }

  setTitle(title, icon = null) {
    this.title.textContent = title;
    if (icon) {
      this.icon.innerHTML = icon;
      this.icon.style.display = 'inline-block';
    } else {
      this.icon.style.display = 'none';
    }
  }

  setContent(html) {
    this.content.innerHTML = html;
  }

  addFooterButtons(buttons) {
    this.footer.style.display = 'flex'; // Affiche le footer

    buttons.forEach(button => {
      const btn = document.createElement('button');
      btn.textContent = button.label;
      btn.classList.add('footer-btn', ...button.classes);
      btn.addEventListener('click', button.onClick);
      this.footer.appendChild(btn);
    });
  }

  show() {
    this.overlay.style.display = 'flex';
    setTimeout(() => this.popup.classList.add('show'), 10);
  }

  remove() {
    this.popup.classList.remove('show');
    setTimeout(() => {
      if (this.overlay && this.overlay.parentNode) {
        this.overlay.parentNode.removeChild(this.overlay);
      }
    }, 300);
  }
}

export default Module_popup;
window.Module_popup = Module_popup;