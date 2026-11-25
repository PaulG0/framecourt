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
        <div class="flex flex-wrap justify-between items-center gap-3">
          <div class="flex flex-wrap gap-2">
            <button class="btn btn-sm back-folder hidden"><i class="fa-solid fa-arrow-left"></i> Retour</button>
            <button class="btn btn-sm add-folder"><i class="fa-solid fa-folder-plus"></i> Nouveau dossier</button>
            <button class="btn btn-sm add-file"><i class="fa-solid fa-upload"></i> Ajouter un fichier</button>
          </div>
          <div class="relative w-full sm:w-64">
            <input type="text" id="doc-search-input" class="w-full border border-gray-300 rounded-md pl-8 pr-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Rechercher un dossier ou fichier...">
            <i class="fa-solid fa-magnifying-glass text-gray-400 absolute left-2.5 top-2.5 text-xs"></i>
          </div>
        </div>

        <div class="folder-path text-sm text-gray-600 mb-2 flex flex-wrap items-center gap-1"></div>

        <!-- Zone drag & drop -->
        <div id="drop-zone" class="border-2 border-dashed border-gray-300 rounded-lg p-5 text-center text-gray-500 cursor-pointer hover:border-blue-400 transition">
          <i class="fa-solid fa-cloud-arrow-up text-xl mb-1 text-blue-500"></i>
          <div>Glissez vos fichiers ici ou cliquez sur « Ajouter un fichier » <span class="text-xs text-gray-400">(PDF, images, DOCX, XLSX, CSV, TXT, ZIP — max 25 Mo)</span></div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 mt-4" id="folder-list">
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

        // Fil d'Ariane cliquable
        this.container.on("click", ".breadcrumb-item", function () {
            const level = parseInt($(this).attr("data-level"), 10);
            if (level < 0) {
                self.folderStack = [];
            } else {
                self.folderStack = self.folderStack.slice(0, level + 1);
            }
            self.loadData();
        });

        // Filtrage instantané
        this.container.on("input", "#doc-search-input", function () {
            const q = $(this).val().trim().toLowerCase();
            self.container.find("#folder-list .file-item").each(function () {
                const name = ($(this).attr("data-search-name") || "").toLowerCase();
                $(this).toggle(!q || name.includes(q));
            });
        });

        // Visualisation fichier
        this.container.on("click", ".file-preview", function (e) {
            e.stopPropagation();
            const fileKey = $(this).attr("data-key");
            const fileName = $(this).attr("data-name");
            self.previewFile(fileKey, fileName);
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

        let breadcrumb = `<button type="button" class="breadcrumb-item text-blue-600 hover:underline font-medium" data-level="-1">Racine</button>`;
        this.folderStack.forEach((f, idx) => {
            breadcrumb += ` <span class="text-gray-400">/</span> <button type="button" class="breadcrumb-item text-blue-600 hover:underline font-medium" data-level="${idx}">${this.escapeHtml(f.name)}</button>`;
        });
        this.container.find(".folder-path").html(`<strong>Emplacement :</strong> ${breadcrumb}`);
        this.container.find(".back-folder").toggleClass("hidden", this.folderStack.length === 0);
       
        const container = this.container.find("#folder-list");
        container.empty();

        this.getProjectFolderList(currentFolderId, function (folders) {
            (folders || []).forEach(folder => {
                
container.append(`
  <div class="file-item p-4 border rounded-lg bg-white shadow hover:shadow-md transition cursor-pointer folder-item"
       data-id="${folder.Id_Business__project_folder}" data-name="${self.escapeHtml(folder.name)}" data-search-name="${self.escapeHtml(folder.name)}">
    
    <div class="flex justify-between items-center">
      <div class="text-yellow-500"><i class="fa-solid fa-folder fa-2x"></i></div>
      <div class="flex gap-2">
        <button class="folder-delete text-red-500 hover:text-red-700" data-idFolder="${folder.Id_Business__project_folder}" title="Supprimer">
          <i class="fa-solid fa-trash"></i>
        </button>
      </div>
    </div>

    <div class="mt-2 text-gray-700 font-semibold text-sm truncate" title="${self.escapeHtml(folder.name)}">${self.escapeHtml(folder.name)}</div>
    <div class="text-xs text-gray-400 truncate">${self.escapeHtml(folder.description || "Sans description")}</div>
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
        const container = this.container.find("#folder-list");

        if (!files || files.length === 0) return;

        files.forEach(file => {
            const icon = this.getFileIcon(file.name);
            const safeName = this.escapeHtml(file.name);
            container.append(`
        <div class="file-item p-4 border rounded-lg bg-white shadow hover:shadow-md transition" data-search-name="${safeName}">
          <div class="flex justify-between items-center">
            <div class="text-blue-600 cursor-pointer file-preview" data-key="${file.file_key}" data-name="${safeName}" title="Visualiser">${icon}</div>
            <div class="flex gap-2">
              <button class="file-preview text-blue-600 hover:text-blue-800" data-key="${file.file_key}" data-name="${safeName}" title="Visualiser">
                <i class="fa-solid fa-eye"></i>
              </button>
              <button class="file-download text-green-600 hover:text-green-800" data-key="${file.file_key}" title="Télécharger">
                <i class="fa-solid fa-download"></i>
              </button>
              <button class="file-delete text-red-500 hover:text-red-700" data-idFile="${file.Id_Business__project_file}" title="Supprimer">
                <i class="fa-solid fa-trash"></i>
              </button>
            </div>
          </div>
          <div class="mt-2 font-semibold text-sm truncate cursor-pointer file-preview" data-key="${file.file_key}" data-name="${safeName}" title="${safeName}">${safeName}</div>
          <div class="text-xs text-gray-500">${file.date_creation || ""}</div>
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
                if (err || (data && data.success === false)) {
                    const msg = (data && data.message) || "Échec de l’upload.";
                    const errPopup = new Module_popup_error("Erreur d'upload", msg);
                    errPopup.show();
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

    escapeHtml(str) {
        return String(str ?? "")
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    loadScriptOnce(src) {
        return new Promise((resolve, reject) => {
            if (document.querySelector(`script[src="${src}"]`)) {
                resolve();
                return;
            }
            const script = document.createElement("script");
            script.src = src;
            script.onload = resolve;
            script.onerror = reject;
            document.head.appendChild(script);
        });
    }

    previewFile(fileKey, fileName) {
        this.getDownloadSecureLink(fileKey, (secureUrl) => {
            const ext = (fileName.split(".").pop() || "").toLowerCase();
            const inlineUrl = secureUrl + (secureUrl.includes("?") ? "&" : "?") + "inline=1";
            const containerId = "doc-preview-" + Date.now();
            const contentHtml = `<div id="${containerId}" style="width:100%;height:72vh;overflow:auto;display:flex;align-items:center;justify-content:center;" class="text-gray-500 text-sm">
                <i class="fa-solid fa-spinner fa-spin mr-2"></i> Chargement de l'aperçu...
            </div>`;

            const popup = new Module_popup(`Aperçu : ${this.escapeHtml(fileName)}`, contentHtml);
            popup.width("width12");
            popup.addFooterButtons([
                {
                    label: "Télécharger",
                    classes: ["btn", "success"],
                    onClick: () => window.open(secureUrl, "_blank"),
                },
                {
                    label: "Fermer",
                    classes: ["btn", "cancel"],
                    onClick: () => popup.remove(),
                },
            ]);
            popup.show();

            const $target = $(`#${containerId}`);

            if (ext === "pdf") {
                $target.html(`<iframe src="${inlineUrl}" style="width:100%;height:100%;border:none;border-radius:0.375rem;"></iframe>`);
            } else if (["png", "jpg", "jpeg", "gif", "webp"].includes(ext)) {
                $target.html(`<img src="${inlineUrl}" alt="${this.escapeHtml(fileName)}" style="max-width:100%;max-height:100%;object-fit:contain;border-radius:0.375rem;box-shadow:0 2px 8px rgba(0,0,0,0.15);">`);
            } else if (["txt", "csv"].includes(ext)) {
                fetch(inlineUrl)
                    .then((r) => r.text())
                    .then((text) => {
                        if (ext === "csv") {
                            const rows = text.split(/\r?\n/).filter(Boolean).slice(0, 200);
                            const tableHtml = rows
                                .map((row, idx) => {
                                    const cells = row.split(/[;,]/).map((c) => `<${idx === 0 ? "th" : "td"} class="border px-2 py-1 text-left text-xs">${this.escapeHtml(c)}</${idx === 0 ? "th" : "td"}>`).join("");
                                    return `<tr class="${idx === 0 ? "bg-gray-100 font-semibold" : ""}">${cells}</tr>`;
                                })
                                .join("");
                            $target.html(`<div style="width:100%;height:100%;overflow:auto;"><table class="w-full border-collapse border">${tableHtml}</table></div>`);
                        } else {
                            $target.html(`<pre style="width:100%;height:100%;overflow:auto;" class="bg-gray-50 p-4 rounded text-xs text-gray-800 whitespace-pre-wrap">${this.escapeHtml(text)}</pre>`);
                        }
                    })
                    .catch(() => $target.html(`<p class="text-red-500">Impossible de lire le fichier.</p>`));
            } else if (ext === "docx") {
                this.loadScriptOnce("/public/vendor/mammoth.browser.min.js")
                    .then(() => fetch(inlineUrl))
                    .then((r) => r.arrayBuffer())
                    .then((buf) => window.mammoth.convertToHtml({ arrayBuffer: buf }))
                    .then((res) => {
                        $target.html(`<div style="width:100%;height:100%;overflow:auto;" class="bg-white p-6 rounded border prose max-w-none text-gray-800">${res.value || "<em>Document vide</em>"}</div>`);
                    })
                    .catch(() => {
                        $target.html(`<p class="text-gray-600">Aperçu DOCX indisponible. Utilisez le bouton <strong>Télécharger</strong> ci-dessous.</p>`);
                    });
            } else if (["xlsx", "xls"].includes(ext)) {
                this.loadScriptOnce("/public/vendor/xlsx.full.min.js")
                    .then(() => fetch(inlineUrl))
                    .then((r) => r.arrayBuffer())
                    .then((buf) => {
                        const wb = window.XLSX.read(buf, { type: "array" });
                        const firstSheet = wb.Sheets[wb.SheetNames[0]];
                        const html = window.XLSX.utils.sheet_to_html(firstSheet);
                        $target.html(`<div style="width:100%;height:100%;overflow:auto;" class="bg-white p-4 rounded border text-xs">${html}</div>`);
                    })
                    .catch(() => {
                        $target.html(`<p class="text-gray-600">Aperçu Excel indisponible. Utilisez le bouton <strong>Télécharger</strong> ci-dessous.</p>`);
                    });
            } else {
                $target.html(`<div class="text-center space-y-2">
                    <p class="text-gray-600">L'aperçu direct n'est pas disponible pour les fichiers <strong>.${this.escapeHtml(ext)}</strong>.</p>
                    <p class="text-xs text-gray-400">Cliquez sur « Télécharger » ci-dessous pour ouvrir le fichier.</p>
                </div>`);
            }
        });
    }

}

export default Business_ClientDetail_pro_projectDetail_Document;
window.Business_ClientDetail_pro_projectDetail_Document = Business_ClientDetail_pro_projectDetail_Document;
