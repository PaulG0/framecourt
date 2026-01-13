export class Business_ClientDetail_pro_projectDetail_Document {
    constructor(container, cookie, ajax, idProject, id_customer, id_customer_pro) {
        this.container = container;
        this.cookie = cookie;
        this.ajax = ajax;
        this.idProject = idProject;
        this.id_customer = id_customer;
        this.id_customer_pro = id_customer_pro;
        this.folderStack = []; // historique de navigation
    }

    initialize() {
        this.html = this.getHtml();
        this.container.html(this.html);
        this.loadData();
        this.bindEvents();
        
    }

    getHtml() {
        return `
      <div class="drive-documents space-y-4">
        <div class="flex justify-between items-center">
          <div class="flex gap-2">
            <button class="btn btn-sm back-folder hidden"><i class="fa-solid fa-arrow-left"></i> Retour</button>
            <button class="btn btn-sm add-folder"><i class="fa-solid fa-folder-plus"></i> Nouveau dossier</button>
            <button class="btn btn-sm add-file"><i class="fa-solid fa-upload"></i> Ajouter un fichier</button>
          </div>
        </div>

        <div class="folder-path text-sm text-gray-500 mb-2"></div>

        <!-- Zone drag & drop -->
        <div id="drop-zone" class="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center text-gray-400">
          Glissez vos fichiers ici ou cliquez sur “Ajouter un fichier”
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-4" id="folder-list">
          <!-- Dossiers et fichiers ici -->
        </div>
      </div>`;
    }

    bindEvents() {
        const self = this;

// Création de dossier
this.container.on("click", ".add-folder", function () {
    // 1. On prépare le formulaire
    let $form = $(self.formAddFolder()); 

    // 2. On passe le HTML brut à la popup pour l'affichage
    // On utilise [0].outerHTML pour envoyer la string HTML propre
    let popup = new Module_popup("Créer un dossier", $form[0].outerHTML);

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
                // 3. IMPORTANT : Pour la validation, on doit aller chercher 
                // le formulaire qui est REELLEMENT dans le DOM (celui de la popup)
                let activeForm = $(".form-add-folder").last(); 
                
                if (self.validAddFolder(activeForm)) {
                    // loadData est déjà appelé dans validAddFolder
                    popup.remove();
                }
            },
        },
    ]);

    popup.show();
});

        // Navigation dossiers
        this.container.on("click", ".folder-item", function () {
            const folderId = $(this).data("id");
            const folderName = $(this).data("name");
            self.folderStack.push({ id: folderId, name: folderName });
            self.loadData();
        });

        // Retour dossier parent
        this.container.on("click", ".back-folder", function () {
            self.folderStack.pop();
            self.loadData();
        });

        // Téléchargement fichier
        this.container.on("click", ".file-download", function (e) {
            e.stopPropagation();
            let fileKey = $(this).attr("data-key");

            self.getDownloadSecureLink(fileKey, (secureUrl) => {
                window.open(secureUrl, "_blank");
            });
        });

        // Suppression fichier
        this.container.on("click", ".file-delete", function (e) {
            e.stopPropagation();
            const fileId = $(this).attr("data-idFile");
            self.deleteFile(fileId);
        });

        // Ajout de fichier (input)
        this.container.on("click", ".add-file", function () {
            self.openFileDialog();
        });

        // Gestion du drag & drop
        const dropZone = this.container.find("#drop-zone");

        dropZone.on("dragover", function (e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).addClass("bg-blue-50 border-blue-400");
        });

        dropZone.on("dragleave", function (e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).removeClass("bg-blue-50 border-blue-400");
        });

        dropZone.on("drop", function (e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).removeClass("bg-blue-50 border-blue-400");
            const files = e.originalEvent.dataTransfer.files;
            if (files.length > 0) self.uploadFiles(files);
        });
        // Suppression dossier
        this.container.on("click", ".folder-delete", function (e) {
            e.stopPropagation(); // pour ne pas trigger navigation
            const folderId = $(this).data("idfolder");
            self.deleteFolder(folderId);
        });

        
    }

    // Chargement des dossiers + fichiers
    loadData() {
        const self = this;
        const currentFolderId =
            this.folderStack.length ? this.folderStack[this.folderStack.length - 1].id : 0;

        const pathHtml = this.folderStack.map(f => f.name).join(" / ") || "Racine";
        this.container.find(".folder-path").html(`<strong>Emplacement :</strong> ${pathHtml}`);
        this.container.find(".back-folder").toggleClass("hidden", this.folderStack.length === 0);
       
        const container = $("#folder-list");
        container.empty();

        this.getProjectFolderList(currentFolderId, function (folders) {
            folders.forEach(folder => {
                
container.append(`
  <div class="file-item p-4 border rounded-lg bg-white  shadow hover:shadow-md transition folder-item"
       data-id="${folder.Id_Business__project_folder}" data-name="${folder.name}">
    
    <div class="flex justify-between items-center">
      <div class="text-yellow-600"><i class="fa-solid fa-folder fa-2x"></i></div>
      <div class="flex gap-2">
        <button class="folder-delete text-red-500" data-idFolder="${folder.Id_Business__project_folder}" title="Supprimer">
          <i class="fa-solid fa-trash"></i>
        </button>
      </div>
    </div>

    <div class="mt-2 text-gray-700 font-semibold text-sm truncate">${folder.name}</div>
    <div class="text-xs text-gray-3400">${folder.description || "Sans description"}</div>
  </div>
`);



            });

            // Charger les fichiers du dossier
            self.getProjectFilesByFolder(currentFolderId, files => self.displayFiles(files));
        });
    }




    
    // =========================
    // AFFICHAGE DES FICHIERS
    // =========================
    displayFiles(files) {
        const container = $("#folder-list");

        if (!files || files.length === 0) return;

        files.forEach(file => {
            const icon = this.getFileIcon(file.name);
            container.append(`
        <div class="file-item p-4 border rounded-lg bg-white shadow hover:shadow-md transition">
          <div class="flex justify-between items-center">
            <div class="text-blue-600">${icon}</div>
            <div class="flex gap-2">
              <button class="file-download text-green-600" data-key="${file.file_key}" title="Télécharger">
                <i class="fa-solid fa-download"></i>
              </button>
              <button class="file-delete text-red-500" data-idFile="${file.Id_Business__project_file}" title="Supprimer">
                <i class="fa-solid fa-trash"></i>
              </button>
            </div>
          </div>
          <div class="mt-2 font-semibold text-sm truncate">${file.name}</div>
          <div class="text-xs text-gray-500">${file.date_creation}</div>
        </div>
      `);
        });
    }

    // Icône selon type
    getFileIcon(filename) {
        const ext = filename.split(".").pop().toLowerCase();
        const icons = {
            pdf: "fa-file-pdf text-red-500",
            doc: "fa-file-word text-blue-600",
            docx: "fa-file-word text-blue-600",
            xls: "fa-file-excel text-green-600",
            xlsx: "fa-file-excel text-green-600",
            png: "fa-file-image text-purple-500",
            jpg: "fa-file-image text-purple-500",
            jpeg: "fa-file-image text-purple-500",
            txt: "fa-file-lines text-gray-600",
            default: "fa-file text-gray-400",
        };
        return `<i class="fa-solid ${icons[ext] || icons.default} fa-2x"></i>`;
    }

    // =========================
    // UPLOAD / DOWNLOAD / DELETE
    // =========================

    openFileDialog() {
        const input = $("<input type='file' multiple style='display:none;'>");
        $("body").append(input);
        input.on("change", e => {
            const files = e.target.files;
            this.uploadFiles(files);
            input.remove();
        });
        input.click();
    }

    uploadFiles(files) {
        const self = this;
        const currentFolderId =
            this.folderStack.length ? this.folderStack[this.folderStack.length - 1].id : 0;
        const formData = new FormData();

        formData.append("id_project", this.idProject);
        formData.append("id_folder", currentFolderId);
        for (let i = 0; i < files.length; i++) formData.append("files[]", files[i]);

        this.ajax.upload(
            "Business",
            "uploadProjectFiles",
            formData,
            (err, data) => {
                if (err) {
                    new Module_popup_error("Erreur", "Échec de l’upload.");
                } else {
                    self.loadData();
                }
            }
        );
    }




getDownloadSecureLink(fileKey, callback) {
    this.ajax.post(
        "Business",
        "downloadProjectFile",
        { file_key: fileKey },
        (err, data) => {
            if (err || !data?.secure_url) {
                new Module_popup_error("Erreur", "Impossible de générer le lien de téléchargement.");
                return;
            }

            callback(data.secure_url);
        }
    );
}



      
    deleteFile(fileId) {
    const self = this;

    // Crée la fenêtre d’avertissement
    const windowRemove = new Module_popup_warning(
        "Supprimer le fichier",
        "<p>Êtes-vous sûr de vouloir supprimer ce fichier du projet ? Cette action est irréversible.</p>"
    );

    windowRemove.width("width8");

    // Ajouter les boutons au footer
    windowRemove.addFooterButtons([
        {
            label: "Annuler",
            classes: ["btn", "cancel"],
            onClick: () => {
                windowRemove.remove(); // Ferme la popup
            },
        },
        {
            label: "Confirmer",
            classes: ["btn", "success"],
            onClick: () => {
                self.ajax.post(
                    "Business",
                    "deleteProjectFile",
                    { id_file: fileId },
                    (err, data) => {
                        if (err) {
                            new Module_popup_error("Erreur", "Impossible de supprimer ce fichier.");
                        } else {
                            self.loadData();
                        }
                    }
                );
                windowRemove.remove(); // Ferme la popup après action
            },
        },
    ]);

    windowRemove.show();
}

    // =========================
    // FORMULAIRE D’AJOUT DE DOSSIER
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

validAddFolder($formData) {
    // On cherche UNIQUEMENT à l'intérieur du formulaire de cette popup
    const name = $formData.find(".folder_name").val().trim();
    const description = $formData.find(".folder_description").val().trim();

    if (!name || name.length < 2) {
        new Module_popup_error("Erreur", "Le nom du dossier est requis.");
        return false;
    }

    const parentId = this.folderStack.length
        ? this.folderStack[this.folderStack.length - 1].id
        : null; // Utilisez null ici pour la base de données (si configurée)

    let data = {
        name: name,
        description: description,
        Id_Business__project: this.idProject,
        Id_Business__project_folder_parent: parentId,
    };

    // Important : rafraîchir les données APRÈS le succès de l'Ajax
    const self = this;
    this.createProjectFolder(JSON.stringify(data), function () {
        self.loadData();
    });
    
    return true;
}

    // =========================
    // MÉTHODES AJAX EXISTANTES
    // =========================

    getProjectFolderList(parentFolderId, callback) {
        this.ajax.post(
            "Business",
            "getProjectFolderList",
            { id_project: this.idProject, id_parent_folder: parentFolderId },
            (err, data) => callback(err ? [] : data)
        );
    }

    createProjectFolder(jsonData, callback) {
        //console.log("createProjectFolder", jsonData);
        this.ajax.post(
            "Business",
            "createProjectFolder",
            { dataJson: jsonData },
            (err, data) => callback(data || null)
        );
    }

    getProjectFilesByFolder(folderId, callback) {
        this.ajax.post(
            "Business",
            "getProjectFilesByFolder",
            { id_project: this.idProject, id_folder: folderId },
            (err, data) => callback(err ? [] : data)
        );
    }


    deleteFolder(folderId) {
    const self = this;

    const windowRemove = new Module_popup_warning(
        "Supprimer le dossier",
        "<p>Êtes-vous sûr de vouloir supprimer ce dossier et tout son contenu ? Cette action est irréversible.</p>"
    );
    windowRemove.width("width8");

    windowRemove.addFooterButtons([
        {
            label: "Annuler",
            classes: ["btn", "cancel"],
            onClick: () => windowRemove.remove(),
        },
        {
            label: "Confirmer",
            classes: ["btn", "success"],
            onClick: () => {
                self.ajax.post(
                    "Business",
                    "deleteProjectFolder",
                    { id_folder: folderId },
                    (err, data) => {
                        if (err) {
                            new Module_popup_error("Erreur", "Impossible de supprimer le dossier.");
                        } else {
                            self.loadData();
                        }
                    }
                );
                windowRemove.remove();
            },
        },
    ]);

    windowRemove.show();
}

}

export default Business_ClientDetail_pro_projectDetail_Document;
window.Business_ClientDetail_pro_projectDetail_Document = Business_ClientDetail_pro_projectDetail_Document;
