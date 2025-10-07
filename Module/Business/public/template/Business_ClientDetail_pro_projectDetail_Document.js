export class Business_ClientDetail_pro_projectDetail_Document {
    constructor(container, cookie, ajax, idProject, id_customer, id_customer_pro) {
        this.container = container;
        this.cookie = cookie;
        this.ajax = ajax;
        this.idProject = idProject;
        this.id_customer = id_customer;
        this.id_customer_pro = id_customer_pro;

        this.folderStack = []; // Pour gérer l’historique de navigation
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
          <button class="btn btn-sm back-folder hidden"><i class="fa-solid fa-arrow-left"></i> Retour</button>
          <button class="btn btn-sm add-folder"><i class="fa-solid fa-folder-plus"></i> Nouveau dossier</button>
        </div>
        <div class="folder-path text-sm text-gray-500 mb-2"></div>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4" id="folder-list">
          <!-- Dossiers et fichiers ici -->
        </div>
      </div>`;
    }

    bindEvents() {
        let self = this;

        this.container.on("click", ".add-folder", function () {

            let FormAddFolder =  self.formAddFolder();
            let popup = new Module_popup("Créer un dossier", FormAddFolder);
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

        this.container.on("click", ".folder-item", function () {
            const folderId = $(this).data("id");
            const folderName = $(this).data("name");
            self.folderStack.push({ id: folderId, name: folderName });
            self.loadData();
        });

        this.container.on("click", ".back-folder", function () {
            self.folderStack.pop();
            self.loadData();
        });
    }

    loadData() {
        const self = this;
        const currentFolderId = this.folderStack.length ? this.folderStack[this.folderStack.length - 1].id : 0;

        // Affichage du chemin
        const pathHtml = this.folderStack.map(f => f.name).join(" / ") || "Racine";
        this.container.find(".folder-path").html(`<strong>Emplacement :</strong> ${pathHtml}`);
        this.container.find(".back-folder").toggleClass("hidden", this.folderStack.length === 0);

        this.getProjectFolderList(currentFolderId, function (folders) {
            const container = $("#folder-list");
            container.empty();

            if (!folders.length) {
                container.html(`<div class="text-gray-400 col-span-full">Aucun dossier ici.</div>`);
                return;
            }

            folders.forEach(folder => {
                container.append(`
          <div class="folder-item cursor-pointer p-4 border rounded-lg shadow hover:shadow-md bg-white transition"
               data-id="${folder.Id_Business__project_folder}" data-name="${folder.name}">
            <div class="text-royalblue-dark"><i class="fa-solid fa-folder fa-2x"></i></div>
            <div class="mt-2 font-semibold text-sm">${folder.name}</div>
            <div class="text-xs text-gray-500">${folder.description || "Sans description"}</div>
          </div>
        `);
            });
        });
    }

    // Formulaire de création d’un dossier
    formAddFolder() {
        const parentId = this.folderStack.length ? this.folderStack[this.folderStack.length - 1].id : null;
        const html = `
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
        return(html);
    }

    // Validation et envoi
    validAddFolder(formData) {
        const name = formData.find(".folder_name").val().trim();
        const description = formData.find(".folder_description").val().trim();

        if (!name || name.length < 2) {
            new Module_popup_error("Erreur", "Le nom du dossier est requis.");
            return false;
        }

        let data = {
            name: name,
            description: description,
            Id_Business__project: this.idProject,
            Id_Business__project_folder_parent: this.folderStack.length
                ? this.folderStack[this.folderStack.length - 1].id
                : null,
        };
        data = JSON.stringify(data)
        console.log( typeof data)
        this.createProjectFolder(data,  function(){});

        return true;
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
                id_parent_folder: parentFolderId,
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

    createProjectFolder(jsonData, callback) {
        this.ajax.post(
            "Business",
            "createProjectFolder",
            { dataJson: jsonData },
            (err, data) => {
                if (err) {
                    console.error("Erreur création dossier", err);
                    callback(null);
                } else {
                    callback(data);
                }
            }
        );
    }
}

export default Business_ClientDetail_pro_projectDetail_Document;
window.Business_ClientDetail_pro_projectDetail_Document = Business_ClientDetail_pro_projectDetail_Document;