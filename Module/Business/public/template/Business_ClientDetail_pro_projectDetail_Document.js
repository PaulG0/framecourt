/* Use Strict */
export class Business_ClientDetail_pro_projectDetail_Document {
  constructor(container, cookie, ajax, idProject, id_customer, id_customer_pro) {
    this.container = container;
    this.cookie = cookie;
    this.ajax = ajax;
    this.idProject = idProject;
    this.id_customer = id_customer;
    this.id_customer_pro = id_customer_pro;
    this.folderStack = []; // Historique des dossiers ouverts
  }

  initialize() {
    this.html = this.getHtml();
    this.container.html(this.html);
    this.loadData();
    this.bindEvents();
  }

  // =========================
  // TEMPLATE HTML PRINCIPAL
  // =========================
  getHtml() {
    return `
      <div class="drive-documents space-y-4">
        <div class="flex justify-between items-center">
          <button class="btn btn-sm back-folder hidden">
            <i class="fa-solid fa-arrow-left"></i> Retour
          </button>
          <button class="btn btn-sm add-folder">
            <i class="fa-solid fa-folder-plus"></i> Nouveau dossier
          </button>
        </div>
        <div class="folder-path text-sm text-gray-500 mb-2"></div>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4" id="folder-list"></div>
      </div>`;
  }

  // =========================
  // GESTION DES ÉVÉNEMENTS
  // =========================
  bindEvents() {
    let self = this;

    // Création de dossier
    this.container.on("click", ".add-folder", function () {
      let formAddFolder = self.formAddFolder();
      let popup = new Module_popup("Créer un dossier", formAddFolder);

      popup.addFooterButtons([
        {
          label: "Annuler",
          classes: ["btn", "cancel"],
          onClick: () => popup.remove(),
        },
        {
          label: "Créer",
          classes: ["btn", "success"],
          onClick: () => {
            let form = $(".form-add-folder");
            if (self.validAddFolder(form)) {
              self.loadData();
              popup.remove();
            }
          },
        },
      ]);

      popup.show();
    });

    // Navigation dans les dossiers
    this.container.on("click", ".folder-item", function () {
      let folderId = $(this).data("id");
      let folderName = $(this).data("name");
      self.folderStack.push({ id: folderId, name: folderName });
      self.loadData();
    });

    // Retour dossier parent
    this.container.on("click", ".back-folder", function () {
      self.folderStack.pop();
      self.loadData();
    });

    // Ouvrir un fichier
    this.container.on("click", ".file-item", function () {
      let filePath = $(this).data("path");
      self.openFile(filePath);
    });
  }

  // =========================
  // CHARGEMENT DES DONNÉES
  // =========================
  loadData() {
    let self = this;
    let  currentFolderId = this.folderStack.length;

    // Affichage du chemin de navigation
    let pathHtml = this.folderStack.map(f => f.name).join(" / ") || "Racine";
    this.container.find(".folder-path").html(`<strong>Emplacement :</strong> ${pathHtml}`);
    this.container.find(".back-folder").toggleClass("hidden", this.folderStack.length === 0);

    let container = $("#folder-list");
    container.empty();

    // Récupération des dossiers
    this.getProjectFolderList(currentFolderId , function (folders) {
      if (folders.length) {
        folders.forEach(folder => {
          container.append(`
            <div class="folder-item cursor-pointer p-4 border rounded-lg shadow hover:shadow-md bg-white transition"
                 data-id="${folder.Id_Business_project_folder}" data-name="${folder.name}">
              <div class="text-yellow-600"><i class="fa-solid fa-folder fa-2x"></i></div>
              <div class="mt-2 font-semibold text-sm">${folder.name}</div>
              <div class="text-xs text-gray-500">${folder.description || "Sans description"}</div>
            </div>
          `);
        });
      }

      // Récupération des fichiers du dossier courant
      self.getProjectFilesByFolder(currentFolderId, function (files) {
        self.displayFiles(files);
      });
    });
  }

  // =========================
  // AFFICHAGE DES FICHIERS
  // =========================
  displayFiles(files) {
    let container = $("#folder-list");

    if (!files.length && container.html().trim() === "") {
      container.html(`<div class="text-gray-400 col-span-full">Aucun document ici.</div>`);
      return;
    }

    files.forEach(file => {
      container.append(`
        <div class="file-item cursor-pointer p-4 border rounded-lg shadow hover:shadow-md bg-white transition"
             data-id="${file.Id_Business_project_file}" data-path="${file.file_key}">
          <div class="text-blue-600"><i class="fa-solid fa-file fa-2x"></i></div>
          <div class="mt-2 font-semibold text-sm truncate">${file.name}</div>
          <div class="text-xs text-gray-500">${file.date_creation}</div>
        </div>
      `);
    });
  }

  // =========================
  // FORMULAIRE CRÉATION DOSSIER
  // =========================
  formAddFolder() {
    return `
      <form class="form-add-folder space-y-4">
        <div>
          <label class="text-sm font-medium">Nom du dossier</label>
          <input type="text" name="name" class="folder_name w-full border rounded p-2" required>
        </div>
        <div>
          <label class="text-sm font-medium">Description</label>
          <textarea name="description" class="folder_description w-full border rounded p-2" rows="3"></textarea>
        </div>
      </form>`;
  }

  // =========================
  // VALIDATION ET CRÉATION DOSSIER
  // =========================
  validAddFolder(formData) {
    let name = formData.find(".folder_name").val().trim();
    let description = formData.find(".folder_description").val().trim();

    if (!name || name.length < 2) {
      new Module_popup_error("Erreur", "Le nom du dossier est requis.");
      return false;
    }

    let data = {
      name: name,
      description: description,
      Id_Business_project: this.idProject,
      Id_Business_project_folder_1: this.folderStack.length
        ? this.folderStack[this.folderStack.length - 1].id
        : null,
    };

    this.createProjectFolder(data, function () {});
    return true;
  }

  // =========================
  // OUVERTURE FICHIER
  // =========================
  openFile(filePath) {
    if (!filePath) {
      new Module_popup_error("Erreur", "Fichier introuvable.");
      return;
    }
    window.open(`/uploads/${filePath}`, "_blank");
  }

  // =========================
  // MÉTHODES AJAX
  // =========================
  getProjectFolderList(parentFolderId, callback) {
    this.ajax.post(
      "Business",
      "getProjectFolderList",
      {
        id_project: this.idProject,
        id_parent_folder: parentFolderId || 0,
      },
      (err, data) => {
        if (err) {
          console.error("Erreur chargement dossiers", err);
          callback([]);
        } else {
          callback(data);
        }
      }
    );
  }

  createProjectFolder(data, callback) {
    this.ajax.post(
      "Business",
      "createProjectFolder",
      data,
      (err, result) => {
        if (err) {
          console.error("Erreur création dossier", err);
          callback(null);
        } else {
          callback(result);
        }
      }
    );
  }

  getProjectFilesByFolder(folderId, callback) {
    this.ajax.post(
      "Business",
      "getProjectFilesByFolder",
      {
        id_project: this.idProject,
        id_folder: folderId || 0,
      },
      (err, data) => {
        if (err) {
          console.error("Erreur chargement fichiers", err);
          callback([]);
        } else {
          callback(data);
        }
      }
    );
  }
}

export default Business_ClientDetail_pro_projectDetail_Document;
window.Business_ClientDetail_pro_projectDetail_Document = Business_ClientDetail_pro_projectDetail_Document;
