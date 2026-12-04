/* Use Strict */

export class Business_client {
    constructor(container, cookie, ajax) {
        this.container = container;
        this.cookie = cookie;
        this.ajax = ajax;

        this.clientsList = [];
        this.currentPage = 1;
        this.itemsPerPage = 15;
        this.searchQuery = "";
    }

    initialize() {
        this.html = this.getHtml();
        this.container.html(this.html);
        this.loadData();
        this.bindEvents();
    }

    getHtml() {
        return `
      <div class="box col-1">
        <div class="header">
            <i class="bx bxs-user-badge icon-left"></i>
            Liste des clients 
        </div>
        <div class="content">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div class="flex flex-wrap items-center gap-2">
                    <select class="form select width4 inverted" id="typeCustomer">
                        <option value="all">Tout type client</option>
                        <option value="pro">Professionnelle</option>
                        <option value="par">Particulier</option>
                    </select>
                    <input type="text" id="searchCustomerInput"
                        class="px-3 py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                        placeholder="Rechercher un client, SIREN...">
                    <button class="btn circle" id="addCustomerClient" title="Ajouter un client">
                        <i class="fa-solid fa-user-plus black"></i>
                    </button>
                </div>

                <div class="flex items-center gap-2 text-sm text-gray-600">
                    <label for="customerPageSize">Afficher :</label>
                    <select id="customerPageSize" class="px-2 py-1.5 border border-gray-300 rounded-md bg-white">
                        <option value="10">10</option>
                        <option value="15" selected>15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
            </div>

            <table class="table" id="CustomerList">
                <thead>
                    <tr>
                        <th>Client</th>
                        <th>Type</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody class="CustomerListTbody">
                </tbody>
            </table>

            <div id="customerPaginationBar" class="flex flex-wrap items-center justify-between gap-3 mt-4 pt-3 border-t border-gray-200 text-sm">
                <div id="customerPaginationInfo" class="text-gray-600"></div>
                <div id="customerPaginationControls" class="flex items-center gap-1"></div>
            </div>
        </div>
      </div>
    `;
    }

    bindEvents() {
        let self = this;

        $("#compagnyChoice").off("change.businessClient").on("change.businessClient", function () {
            self.currentPage = 1;
            self.loadData($("#typeCustomer").val());
        });

        $("#typeCustomer").off("change").on("change", function () {
            self.currentPage = 1;
            self.renderClientTable();
        });

        $("#searchCustomerInput").off("input").on("input", function () {
            self.searchQuery = ($(this).val() || "").trim().toLowerCase();
            self.currentPage = 1;
            self.renderClientTable();
        });

        $("#customerPageSize").off("change").on("change", function () {
            self.itemsPerPage = parseInt($(this).val(), 10) || 15;
            self.currentPage = 1;
            self.renderClientTable();
        });

        $('#addCustomerClient').off("click").on("click", function () {
            self.openAddCustomerModal();
        });

        $('#CustomerList').off("click", '.editCustomerClient').on("click", '.editCustomerClient', function () {
            let index = parseInt($(this).attr('data-index'), 10);
            let data = (!isNaN(index) && self.clientsList[index]) ? self.clientsList[index] : null;
            if (!data) return;
            self.openEditCustomerModal($(this).attr('attr-type'), data);
        });

        $('#CustomerList').off("click", '.viewDetailCustomersPro').on("click", '.viewDetailCustomersPro', function () {
            let id_customer_pro = $(this).attr("attr-data_pro");
            let idCustomer = $(this).attr("attr-data");
            let newbodyClass = new Business_ClientDetail_pro(self.container, self.cookie, self.ajax, idCustomer, id_customer_pro);
            Core_Display.initialize(newbodyClass);
            Core_Display.display();
        });

        $('#CustomerList').off("click", '.viewDetailCustomersPrivate').on("click", '.viewDetailCustomersPrivate', function () {
            let idCustomer = parseInt($(this).attr("attr-data"), 10) || 0;
            let newbodyClass = new Business_ClientDetail_private(self.container, self.cookie, self.ajax, idCustomer);
            Core_Display.initialize(newbodyClass);
            Core_Display.display();
        });

        $('#CustomerList').off("click", '.viewRelatedCompanies').on("click", '.viewRelatedCompanies', function () {
            let idCustomer = parseInt($(this).attr("attr-data"), 10) || 0;
            let customerName = $(this).attr("attr-name") || "Client";
            let firstname = $(this).attr("attr-firstname") || "";
            let lastname = $(this).attr("attr-lastname") || "";
            self.openRelatedCompaniesModal(idCustomer, customerName, firstname, lastname);
        });

        $('#CustomerList').off("click", '.deleteCustomerClient').on("click", '.deleteCustomerClient', function () {
            let idCustomer = parseInt($(this).attr("attr-data"), 10) || 0;
            let customerName = $(this).attr("attr-name") || "ce client";
            let customerType = $(this).attr("attr-type") === "pro" ? "professionnel" : "particulier";

            let confirmHtml = `
                <div class="p-4 space-y-3">
                    <p class="text-gray-800">
                        Voulez-vous vraiment supprimer définitivement le client ${customerType}
                        <strong>${self.escapeHtml(customerName)}</strong> ?
                    </p>
                    <p class="text-sm text-red-600 bg-red-50 p-3 rounded border border-red-200">
                        <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                        Cette action est irréversible et supprimera également tous ses projets, offres, fichiers, adresses et liaisons associées.
                    </p>
                </div>
            `;

            let confirmPopup = new Module_popup("Confirmer la suppression", confirmHtml);
            confirmPopup.width('width8');
            confirmPopup.addFooterButtons([
                {
                    label: 'Annuler',
                    classes: ['btn', 'cancel'],
                    onClick: () => confirmPopup.remove()
                },
                {
                    label: 'Supprimer définitivement',
                    classes: ['btn', 'danger'],
                    onClick: () => {
                        self.deleteCustomer(idCustomer, (response) => {
                            confirmPopup.remove();
                            if (response && response.success) {
                                self.loadData($("#typeCustomer").val());
                            } else {
                                let errMsg = (response && response.message) ? response.message : "Erreur lors de la suppression du client.";
                                new Module_popup_error("Suppression impossible", errMsg).show();
                            }
                        });
                    }
                }
            ]);
            confirmPopup.show();
        });
    }

    openAddCustomerModal() {
        const self = this;
        const initialType = $("#typeCustomer").val() === "pro" ? "pro" : "par";
        const form = this.formAddCustomer(initialType);

        const windowAdded = new Module_popup("Ajouter un client", form);
        windowAdded.width('width10');

        const $popup = $(windowAdded.popup);
        let isSubmitting = false;

        windowAdded.addFooterButtons([
            {
                label: 'Annuler',
                classes: ['btn', 'cancel'],
                onClick: () => {
                    windowAdded.remove();
                }
            },
            {
                label: 'Confirmer',
                classes: ['btn', 'success'],
                onClick: () => {
                    if (isSubmitting) return;
                    const $form = $popup.find("#customer-form");
                    isSubmitting = true;

                    self.formControleAddCustomers($form, (success) => {
                        isSubmitting = false;
                        if (success) {
                            windowAdded.remove();
                        }
                    });
                }
            }
        ]);

        windowAdded.show();

        if (initialType === 'pro') {
            this.bindSmartCompanySearch($popup);
        }

        $popup.find('.client_type_form').off("change").on("change", function () {
            const value = $(this).val();
            $popup.find(".content-form").html(self.getAddCustomerFieldsHtml(value));
            if (value === 'pro') {
                self.loadProTypesInto($popup.find('#Id_Business__customers_pro_type'));
                self.bindSmartCompanySearch($popup);
            }
        });
    }

    openEditCustomerModal(type, data) {
        const self = this;
        const form = this.formEditCustomer(type, data);
        const windowEdit = new Module_popup("Modifier", form);
        windowEdit.width('width10');

        const $popup = $(windowEdit.popup);
        let isSubmitting = false;

        windowEdit.addFooterButtons([
            {
                label: 'Annuler',
                classes: ['btn', 'cancel'],
                onClick: () => {
                    windowEdit.remove();
                }
            },
            {
                label: 'Confirmer',
                classes: ['btn', 'success'],
                onClick: () => {
                    if (isSubmitting) return;
                    const $form = $popup.find(".customer-formEdit");
                    isSubmitting = true;

                    self.formControleEditCustomers($form, (success) => {
                        isSubmitting = false;
                        if (success) {
                            windowEdit.remove();
                        }
                    });
                }
            }
        ]);

        windowEdit.show();

        if (type === "pro") {
            this.loadProTypesInto($popup.find('.Id_Business__customers_pro_type'), data['Id_Business__customers_pro_type']);
        }
    }

    loadProTypesInto($select, selectedId = null) {
        if (!$select || !$select.length) return;
        this.CustomerProTypeList((list) => {
            if (!Array.isArray(list)) return;
            let optionsHtml = "";
            list.forEach((organisationType) => {
                if (organisationType.name !== undefined) {
                    let selected = (selectedId != null && selectedId == organisationType.id) ? "selected" : "";
                    optionsHtml += `<option ${selected} value="${organisationType.id}">${this.escapeHtml(organisationType.name)}</option>`;
                }
            });
            $select.html(optionsHtml);
        });
    }

    getAddCustomerFieldsHtml(type) {
        if (type !== "pro") {
            return `
                <div class="mb-4">
                    <label for="firstname" class="block text-sm font-medium text-gray-700">Prénom *</label>
                    <input type="text" id="firstname" name="firstname" required class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="mb-4">
                    <label for="lastname" class="block text-sm font-medium text-gray-700">Nom *</label>
                    <input type="text" id="lastname" name="lastname" required class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="mb-4">
                    <label for="birthday" class="block text-sm font-medium text-gray-700">Date de naissance</label>
                    <input type="date" id="birthday" name="birthday" class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="mb-4">
                    <label for="mail" class="block text-sm font-medium text-gray-700">Email</label>
                    <input type="email" id="mail" name="mail" class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="mb-4">
                    <label for="phone" class="block text-sm font-medium text-gray-700">Téléphone</label>
                    <input type="tel" id="phone" name="phone" class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            `;
        }

        return `
            <div class="space-y-4">
                <div class="bg-blue-50 border border-blue-200 rounded-md p-3 space-y-2">
                    <label for="smartCompanyQuery" class="block text-xs font-semibold text-blue-900">
                        <i class="fa-solid fa-magnifying-glass mr-1"></i>Recherche rapide (SIRET, SIREN, n° TVA, nom ou adresse)
                    </label>
                    <div class="flex gap-2">
                        <input type="text" id="smartCompanyQuery"
                            class="flex-1 px-3 py-2 text-sm bg-white border border-blue-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                            placeholder="Ex : 828030742, FR32828030742, 100 avenue des Champs-Elysées, Dupont...">
                        <button type="button" id="btnSmartCompanySearch" class="btn primary text-sm whitespace-nowrap">
                            <i class="fa-solid fa-wand-magic-sparkles mr-1"></i>Rechercher
                        </button>
                    </div>
                    <div id="smartCompanyResultsWrapper" class="hidden space-y-2 pt-1">
                        <input type="text" id="smartCompanyLocalFilter"
                            class="w-full px-2.5 py-1.5 text-xs bg-white border border-gray-300 rounded focus:outline-none focus:ring-1 focus:ring-blue-400"
                            placeholder="Filtrer la liste par nom, ville, adresse ou SIREN...">
                        <div id="smartCompanyResultsList" class="max-h-52 overflow-y-auto divide-y divide-gray-200 bg-white border border-gray-200 rounded-md text-xs"></div>
                    </div>
                </div>

                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700">Nom de l'entreprise:</label>
                    <input type="text" id="name" name="name" class="w-full p-2.5 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Nom de l'entreprise">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="siren" class="block text-sm font-medium text-gray-700">Numéro SIREN:</label>
                        <input type="text" id="siren" name="siren" class="w-full p-2.5 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="9 chiffres">
                    </div>

                    <div>
                        <label for="siret" class="block text-sm font-medium text-gray-700">Numéro SIRET:</label>
                        <input type="text" id="siret" name="siret" class="w-full p-2.5 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="14 chiffres">
                    </div>

                    <div>
                        <label for="vat_number" class="block text-sm font-medium text-gray-700">Numéro de TVA:</label>
                        <input type="text" id="vat_number" name="vat_number" class="w-full p-2.5 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="FR...">
                    </div>
                </div>

                <div>
                    <label for="Id_Business__customers_pro_type" class="block text-sm font-medium text-gray-700">Type de client professionnel:</label>
                    <select id="Id_Business__customers_pro_type" name="Id_Business__customers_pro_type" class="w-full Id_Business__customers_pro_type p-2.5 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </select>
                </div>

                <label class="flex items-center gap-2 text-xs text-gray-700 cursor-pointer select-none">
                    <input type="checkbox" id="auto_sync_pro" name="auto_sync" value="1" checked class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                    <span>Synchroniser automatiquement après création (toutes les adresses, dirigeants, personnes morales et bilans)</span>
                </label>
            </div>
        `;
    }

    formAddCustomer(type) {
        const selectedPar = type !== "pro" ? "selected" : "";
        const selectedPro = type === "pro" ? "selected" : "";

        const formHtml = `
            <div>
                <form id="customer-form" class="customer-form">
                    <div class="mb-4">
                        <label for="client_type_form" class="block text-sm font-medium text-gray-700">Type de client:</label>
                        <select id="client_type_form" name="client_type_form" class="client_type_form w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option ${selectedPar} value="par">Client particulier</option>
                            <option ${selectedPro} value="pro">Client professionnel</option>
                        </select>
                    </div>
                    <div id="content-form" class="content-form">
                        ${this.getAddCustomerFieldsHtml(type)}
                    </div>
                </form>
            </div>
        `;

        if (type === "pro") {
            setTimeout(() => {
                this.loadProTypesInto($('.popup.show #Id_Business__customers_pro_type'));
            }, 0);
        }
        return formHtml;
    }

    formEditCustomer(type, data) {
        let customerId = type === "pro"
            ? (data['id_customer_pro'] || data['Id_Business__customers_pro'] || data['Id_Business__customers_type'] || '')
            : (data['Id_Business__customers_type'] || data['Id_Business__customers_private'] || data['Id_Business__customers'] || '');

        let rawBirthday = (data['birthday'] && data['birthday'] !== '0000-00-00') ? data['birthday'] : '';

        let formHtml = '<div class="">\
    <form id="customer-form" class="customer-formEdit">\
     <div id="content-form" class="content-form">\
        <input type="hidden" name="client_type_form" id="client_type_form" value="' + type + '">\
        <input type="hidden" name="id_customer" id="id_customer" value="' + customerId + '">\
        ';
        if (type != "pro") {
            formHtml += '\
                 <div class="mb-4">\
                    <label for="firstname" class="block text-sm font-medium text-gray-700">Prénom *</label>\
                    <input type="text" id="firstname" value="' + this.escapeHtml(data['firstname']) + '" name="firstname" required class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">\
                </div>\
                <div class="mb-4">\
                    <label for="lastname" class="block text-sm font-medium text-gray-700">Nom *</label>\
                    <input type="text" value="' + this.escapeHtml(data['lastname']) + '" id="lastname" name="lastname" required class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">\
                </div>\
                <div class="mb-4">\
                    <label for="birthday" class="block text-sm font-medium text-gray-700">Date de naissance</label>\
                    <input type="date" id="birthday" value="' + this.escapeHtml(rawBirthday) + '" name="birthday" class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">\
                </div>\
                <div class="mb-4">\
                    <label for="mail" class="block text-sm font-medium text-gray-700">Email</label>\
                    <input type="email" id="mail" value="' + this.escapeHtml(data['mail']) + '" name="mail" class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">\
                </div>\
                <div class="mb-4">\
                    <label for="phone" class="block text-sm font-medium text-gray-700">Téléphone</label>\
                    <input type="tel" id="phone" value="' + this.escapeHtml(data['phone']) + '" name="phone" class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">\
                </div>\
         ';
        } else {
            formHtml += `\
<div class="space-y-4">\
    <div>\
        <label for="name" class="block text-sm font-medium text-gray-700">Nom de l'entreprise:</label>\
        <input type="text" value="` + this.escapeHtml(data['pro_name']) + `" id="name" name="name" class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Nom de l'entreprise">\
    </div>\
    <div>\
        <label for="vat_number" class="block text-sm font-medium text-gray-700">Numéro de TVA:</label>\
        <input type="text" value="` + this.escapeHtml(data['vat_number']) + `" id="vat_number" name="vat_number" class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Numéro de TVA">\
    </div>\
    <div>\
        <label for="siret" class="block text-sm font-medium text-gray-700">Numéro SIRET:</label>\
        <input type="text" value="` + this.escapeHtml(data['siret']) + `" id="siret" name="siret" class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Numéro SIRET">\
    </div>\
    <div>\
        <label for="siren" class="block text-sm font-medium text-gray-700">Numéro SIREN:</label>\
        <input type="text" value="` + this.escapeHtml(data['siren']) + `" id="siren" name="siren" class="w-full p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Numéro SIREN">\
    </div>\
    <div>\
        <label for="Id_Business__customers_pro_type" class="block text-sm font-medium text-gray-700">Type de client professionnel:</label>\
        <select id="Id_Business__customers_pro_type" name="Id_Business__customers_pro_type" class="w-full Id_Business__customers_pro_type p-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">\
        </select>\
    </div>\
</div>\
         `;
        }

        formHtml += "</div>\
     </form>\
     </div>";

        return formHtml;
    }



    bindSmartCompanySearch() {
        const self = this;

        const runSearch = ($scope) => {
            const $query = $scope.find("#smartCompanyQuery");
            const $btn = $scope.find("#btnSmartCompanySearch");
            const q = ($query.val() || "").trim();
            if (!q) return;

            $btn.prop("disabled", true).html('<i class="fa-solid fa-spinner fa-spin mr-1"></i>Recherche...');
            $scope.find("#smartCompanyResultsWrapper").removeClass("hidden");
            $scope.find("#smartCompanyResultsList").html('<div class="p-3 text-center text-gray-500">Interrogation de l\'annuaire officiel...</div>');

            self.ajax.post("Business", "searchCompanyWeb", { query: q }, (error, response) => {
                $btn.prop("disabled", false).html('<i class="fa-solid fa-wand-magic-sparkles mr-1"></i>Rechercher');
                if (error || !response || !response.success) {
                    $scope.find("#smartCompanyResultsList").html('<div class="p-3 text-center text-red-500">Erreur lors de la recherche.</div>');
                    return;
                }
                self._smartSearchResults = Array.isArray(response.results) ? response.results : [];
                self.renderSmartCompanyResults(self._smartSearchResults, $scope);

                if (self._smartSearchResults.length === 1) {
                    self.applySmartCompanyToForm(self._smartSearchResults[0], $scope);
                }
            });
        };

        $(document).off("click.smartSearch", "#btnSmartCompanySearch").on("click.smartSearch", "#btnSmartCompanySearch", function (e) {
            e.preventDefault();
            const $scope = $(this).closest(".popup");
            runSearch($scope.length ? $scope : $(document));
        });

        $(document).off("keydown.smartSearch", "#smartCompanyQuery").on("keydown.smartSearch", "#smartCompanyQuery", function (e) {
            if (e.key === "Enter") {
                e.preventDefault();
                const $scope = $(this).closest(".popup");
                runSearch($scope.length ? $scope : $(document));
            }
        });

        $(document).off("input.smartSearch", "#smartCompanyLocalFilter").on("input.smartSearch", "#smartCompanyLocalFilter", function () {
            const $scope = $(this).closest(".popup");
            const term = ($(this).val() || "").trim().toLowerCase();
            const list = Array.isArray(self._smartSearchResults) ? self._smartSearchResults : [];
            if (!term) {
                self.renderSmartCompanyResults(list, $scope);
                return;
            }
            const filtered = list.filter((item) =>
                `${item.name} ${item.siren} ${item.siret} ${item.adresse} ${item.code_postal} ${item.ville}`
                    .toLowerCase()
                    .includes(term)
            );
            self.renderSmartCompanyResults(filtered, $scope);
        });
    }

    renderSmartCompanyResults(results, $scope) {
        const self = this;
        const $target = ($scope && $scope.length) ? $scope : $(".popup.show").last();
        const $list = $target.find("#smartCompanyResultsList");

        if (!results || results.length === 0) {
            $list.html('<div class="p-3 text-center text-gray-500">Aucune entreprise trouvée.</div>');
            return;
        }

        const html = results.map((item, idx) => {
            const statusBadge = item.etat_administratif === "C"
                ? '<span class="px-1.5 py-0.5 rounded bg-red-100 text-red-700 font-medium">Cessée</span>'
                : '<span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 font-medium">Active</span>';
            const erpBadge = item.in_erp
                ? '<span class="px-1.5 py-0.5 rounded bg-blue-100 text-blue-700 font-medium">Déjà dans l\'ERP</span>'
                : '';

            return `
                <div class="p-2.5 hover:bg-blue-50 cursor-pointer flex items-center justify-between gap-2 smart-company-option" data-idx="${idx}">
                    <div class="min-w-0">
                        <div class="font-semibold text-gray-800 truncate">${self.escapeHtml(item.name)}</div>
                        <div class="text-gray-500 truncate">
                            SIREN ${self.escapeHtml(item.siren)} • ${self.escapeHtml(item.adresse || "")} ${self.escapeHtml(item.code_postal || "")} ${self.escapeHtml(item.ville || "")}
                            ${item.nb_etablissements > 1 ? `• <span class="text-blue-600">${item.nb_etablissements} étab.</span>` : ""}
                        </div>
                    </div>
                    <div class="flex items-center gap-1 shrink-0">
                        ${statusBadge}
                        ${erpBadge}
                    </div>
                </div>`;
        }).join("");

        $list.html(html);
        $list.find(".smart-company-option").off("click").on("click", function () {
            const idx = parseInt($(this).attr("data-idx"), 10);
            const selected = results[idx];
            if (selected) {
                self.applySmartCompanyToForm(selected, $target);
                $list.find(".smart-company-option").removeClass("bg-blue-100");
                $(this).addClass("bg-blue-100");
            }
        });
    }

    applySmartCompanyToForm(item, $scope) {
        const $target = ($scope && $scope.length) ? $scope : $(".popup.show").last();
        const $form = $target.find("#customer-form");
        $form.find("#name").val(item.name || "");
        $form.find("#siren").val(item.siren || "");
        $form.find("#siret").val(item.siret || "");
        $form.find("#vat_number").val(item.vat_number || "");
        if (item.legal_type_id) {
            $form.find("#Id_Business__customers_pro_type").val(String(item.legal_type_id));
        }
    }









    formControleAddCustomers($form, doneCallback) {
        let isValid = true;
        let errorMessage = "Veuillez remplir les champs obligatoires.";

        if (!$form || !$form.length) {
            console.error("Formulaire introuvable !");
            if (doneCallback) doneCallback(false);
            return false;
        }

        const type = $form.find("#client_type_form").val();
        if (!type) {
            isValid = false;
        }

        if (type === "pro") {
            const $name  = $form.find("#name");
            const $siren = $form.find("#siren");
            const $siret = $form.find("#siret");
            const $vat   = $form.find("#vat_number");

            let sirenVal = ($siren.val() || "").replace(/\D/g, "");
            let siretVal = ($siret.val() || "").replace(/\D/g, "");
            let vatVal   = ($vat.val() || "").replace(/\s+/g, "").toUpperCase();

            if (!sirenVal && siretVal.length >= 9) {
                sirenVal = siretVal.substring(0, 9);
                $siren.val(sirenVal);
            }
            if (!sirenVal && /^FR[0-9A-Z]{2}(\d{9})$/.test(vatVal)) {
                sirenVal = vatVal.match(/^FR[0-9A-Z]{2}(\d{9})$/)[1];
                $siren.val(sirenVal);
            }
            if (!vatVal && sirenVal.length === 9) {
                const key = (12 + 3 * (parseInt(sirenVal, 10) % 97)) % 97;
                vatVal = `FR${String(key).padStart(2, "0")}${sirenVal}`;
                $vat.val(vatVal);
            }
            if (!siretVal && sirenVal.length === 9) {
                siretVal = sirenVal + "00000";
                $siret.val(siretVal);
            }
            if (!$name.val().trim() && sirenVal.length === 9) {
                $name.val(`Entreprise ${sirenVal}`);
            }

            if (!$name.val().trim() && !sirenVal && !siretVal && !vatVal) {
                isValid = false;
                errorMessage = "Renseignez au moins un SIREN, SIRET, n° TVA ou utilisez la recherche rapide.";
            }
        } else {
            const firstname = ($form.find("#firstname").val() || "").trim();
            const lastname  = ($form.find("#lastname").val() || "").trim();
            if (!firstname || !lastname) {
                isValid = false;
                errorMessage = "Le prénom et le nom sont obligatoires pour un client particulier.";
            }
        }

        if (!isValid) {
            new Module_popup_error("Validation échouée", errorMessage).show();
            if (doneCallback) doneCallback(false);
            return false;
        }

        let formDataToJson = {};
        $form.serializeArray().forEach(({ name, value }) => {
            formDataToJson[name] = value;
        });
        if (type === "pro") {
            formDataToJson["auto_sync"] = $form.find("#auto_sync_pro").is(":checked") ? "1" : "0";
        }

        this.CustomerSaveForm(JSON.stringify(formDataToJson), (response) => {
            if (!response || response.success === false) {
                new Module_popup_error("Erreur", (response && response.message) || "Impossible d'enregistrer le client.").show();
                if (doneCallback) doneCallback(false);
                return;
            }
            this.currentPage = 1;
            this.loadData($("#typeCustomer").val());
            if (doneCallback) doneCallback(true);
        });
        return true;
    }

    formControleEditCustomers($form, doneCallback) {
        let isValid = true;

        if (!$form || !$form.length) {
            console.error("Formulaire introuvable !");
            if (doneCallback) doneCallback(false);
            return false;
        }

        const type = $form.find("#client_type_form").val();
        if (!type) {
            isValid = false;
        }

        if (type === "pro") {
            ["#name", "#vat_number", "#siret", "#siren", ".Id_Business__customers_pro_type"].forEach(selector => {
                const $field = $form.find(selector);
                if (!$field.length || !Core_Form.validateNotEmpty($field)) {
                    isValid = false;
                }
            });
        } else {
            const firstname = ($form.find("#firstname").val() || "").trim();
            const lastname  = ($form.find("#lastname").val() || "").trim();
            if (!firstname || !lastname) {
                isValid = false;
            }
        }

        if (!isValid) {
            new Module_popup_error("Validation échouée", "Veuillez renseigner les champs obligatoires.").show();
            if (doneCallback) doneCallback(false);
            return false;
        }

        let formDataToJson = {};
        $form.serializeArray().forEach(({ name, value }) => {
            formDataToJson[name] = value;
        });

        this.CustomerEditForm(JSON.stringify(formDataToJson), (response) => {
            if (!response || response.success === false) {
                new Module_popup_error("Erreur", (response && response.message) || "Impossible de modifier le client.").show();
                if (doneCallback) doneCallback(false);
                return;
            }
            this.loadData($("#typeCustomer").val());
            if (doneCallback) doneCallback(true);
        });
        return true;
    }

    loadData(type) {
        if (type !== undefined) {
            $("#typeCustomer").val(type);
        }

        this.GetListClient((data) => {
            if (!data || !Array.isArray(data)) {
                console.error("Aucune donnée reçue ou erreur lors du chargement des clients.");
                $('.CustomerListTbody').html("<tr><td colspan='3'>Erreur de chargement</td></tr>");
                $('#customerPaginationInfo').text("");
                $('#customerPaginationControls').html("");
                return;
            }

            this.clientsList = data;
            this.renderClientTable();
        });
    }

    getFilteredClients() {
        const type = $("#typeCustomer").val() || "all";
        const query = this.searchQuery;

        return this.clientsList
            .map((client, originalIndex) => ({ client, originalIndex }))
            .filter(({ client }) => {
                const isPro = Boolean(client.pro_name);
                const isPar = !isPro && client.lastname !== undefined;

                if (type === "pro" && !isPro) return false;
                if (type === "par" && !isPar) return false;
                if (type === "all" && !isPro && !isPar) return false;

                if (query !== "") {
                    const searchable = isPro
                        ? `${client.pro_name || ""} ${client.siren || ""} ${client.siret || ""}`
                        : `${client.firstname || ""} ${client.lastname || ""} ${client.mail || ""} ${client.phone || ""}`;
                    if (!searchable.toLowerCase().includes(query)) {
                        return false;
                    }
                }

                return true;
            });
    }

    renderClientTable() {
        const filtered = this.getFilteredClients();
        const totalItems = filtered.length;
        const totalPages = Math.max(1, Math.ceil(totalItems / this.itemsPerPage));

        if (this.currentPage > totalPages) {
            this.currentPage = totalPages;
        }
        if (this.currentPage < 1) {
            this.currentPage = 1;
        }

        const startIdx = (this.currentPage - 1) * this.itemsPerPage;
        const endIdx = Math.min(startIdx + this.itemsPerPage, totalItems);
        const pageSlice = filtered.slice(startIdx, endIdx);

        if (totalItems === 0) {
            $('.CustomerListTbody').html(`
                <tr>
                    <td colspan="3" class="text-center text-gray-500 py-4">Aucun client trouvé.</td>
                </tr>
            `);
            $('#customerPaginationInfo').text("0 client");
            $('#customerPaginationControls').html("");
            return;
        }

        let finalContent = "";
        pageSlice.forEach(({ client, originalIndex }) => {
            const customerId = client.Id_Business__customers ?? client.id_customer ?? client.Id_Business__customers_type ?? 0;

            if (client.pro_name) {
                const proId = client.id_customer_pro ?? client.Id_Business__customers_pro ?? 0;
                finalContent += `<tr>
                    <td>${this.escapeHtml(client.pro_name)}</td>
                    <td>pro</td>
                    <td>
                        <button class="btn circle editCustomerClient" data-index="${originalIndex}" attr-type="pro" title="Modifier"><i class="fa-solid fa-user-pen black"></i></button>
                        <button class="btn circle viewDetailCustomersPro" attr-data_pro='${proId}' attr-data='${customerId}' attr-type="pro" title="Détails"><i class="fa-solid fa-magnifying-glass"></i></button>
                        <button class="btn circle deleteCustomerClient" attr-data="${customerId}" attr-name="${this.escapeHtml(client.pro_name)}" attr-type="pro" title="Supprimer le client"><i class="fa-solid fa-trash "></i></button>
                    </td>
                </tr>`;
            } else {
                const fullName = `${client.firstname || ''} ${client.lastname}`.trim();
                finalContent += `<tr>
                    <td>${this.escapeHtml(fullName)}</td>
                    <td>particulier</td>
                    <td>
                        <button class="btn circle editCustomerClient" data-index="${originalIndex}" attr-type="par" title="Modifier"><i class="fa-solid fa-user-pen black"></i></button>
                        <button class="btn circle viewDetailCustomersPrivate" attr-data="${customerId}" attr-type="par" title="Détails"><i class="fa-solid fa-magnifying-glass"></i></button>
                        <button class="btn circle viewRelatedCompanies" attr-data="${customerId}" attr-firstname="${this.escapeHtml(client.firstname || '')}" attr-lastname="${this.escapeHtml(client.lastname || '')}" attr-name="${this.escapeHtml(fullName)}" attr-type="par" title="Voir les entreprises liées"><i class="fa-solid fa-eye"></i></button>
                        <button class="btn circle deleteCustomerClient" attr-data="${customerId}" attr-name="${this.escapeHtml(fullName)}" attr-type="par" title="Supprimer le client"><i class="fa-solid fa-trash "></i></button>
                    </td>
                </tr>`;
            }
        });

        $('.CustomerListTbody').html(finalContent);
        this.renderPagination(totalItems, startIdx + 1, endIdx, totalPages);
    }

    renderPagination(totalItems, fromItem, toItem, totalPages) {
        const self = this;
        $('#customerPaginationInfo').text(`Affichage de ${fromItem} à ${toItem} sur ${totalItems} client${totalItems > 1 ? 's' : ''}`);

        const $controls = $('#customerPaginationControls');
        if (totalPages <= 1) {
            $controls.html("");
            return;
        }

        const pages = this.buildPaginationRange(this.currentPage, totalPages);
        let html = `
            <button type="button" class="px-2.5 py-1 rounded border border-gray-300 bg-white hover:bg-gray-100 disabled:opacity-40 customer-page-btn"
                data-page="${this.currentPage - 1}" ${this.currentPage === 1 ? 'disabled' : ''}>
                <i class="fa-solid fa-chevron-left text-xs"></i>
            </button>
        `;

        pages.forEach((p) => {
            if (p === '...') {
                html += `<span class="px-2 py-1 text-gray-400">...</span>`;
            } else {
                const activeClass = p === this.currentPage
                    ? 'bg-blue-600 text-white border-blue-600 font-semibold'
                    : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-100';
                html += `
                    <button type="button" class="px-3 py-1 rounded border ${activeClass} customer-page-btn" data-page="${p}">
                        ${p}
                    </button>
                `;
            }
        });

        html += `
            <button type="button" class="px-2.5 py-1 rounded border border-gray-300 bg-white hover:bg-gray-100 disabled:opacity-40 customer-page-btn"
                data-page="${this.currentPage + 1}" ${this.currentPage === totalPages ? 'disabled' : ''}>
                <i class="fa-solid fa-chevron-right text-xs"></i>
            </button>
        `;

        $controls.html(html);
        $controls.find('.customer-page-btn').off('click').on('click', function () {
            if ($(this).prop('disabled')) return;
            const targetPage = parseInt($(this).attr('data-page'), 10);
            if (!isNaN(targetPage) && targetPage >= 1 && targetPage <= totalPages) {
                self.currentPage = targetPage;
                self.renderClientTable();
            }
        });
    }

    buildPaginationRange(current, total) {
        if (total <= 7) {
            return Array.from({ length: total }, (_, i) => i + 1);
        }
        const range = [1];
        if (current > 3) range.push('...');
        const start = Math.max(2, current - 1);
        const end = Math.min(total - 1, current + 1);
        for (let i = start; i <= end; i++) {
            range.push(i);
        }
        if (current < total - 2) range.push('...');
        range.push(total);
        return range;
    }

    openRelatedCompaniesModal(idCustomer, customerName, firstname = "", lastname = "") {
        let self = this;
        const modalContainerId = `relatedCompaniesBody_${Date.now()}`;

        let loadingHtml = `
        <div id="${modalContainerId}" class="w-full">
            <div class="p-6 text-center text-gray-600">
                <i class="fa-solid fa-spinner fa-spin text-2xl text-royalblue-dark mb-2"></i>
                <p>Recherche des entreprises liées en cours...</p>
            </div>
        </div>
    `;

        let popup = new Module_popup(`Entreprises liées — ${this.escapeHtml(customerName)}`, loadingHtml);
        popup.width('width12');
        popup.addFooterButtons([
            {
                label: 'Fermer',
                classes: ['btn', 'cancel'],
                onClick: () => {
                    popup.remove();
                }
            }
        ]);
        popup.show();

        this.getRelatedCompanies(idCustomer, (response) => {
            let $content = $(`#${modalContainerId}`);

            if (!response || response.success === false) {
                let errMsg = (response && response.message) ? response.message : "Impossible de récupérer les entreprises liées.";
                $content.html(`<div class="p-4 text-center text-red-600 font-medium">${this.escapeHtml(errMsg)}</div>`);
                return;
            }

            let companies = Array.isArray(response.companies) ? response.companies : [];
            if (companies.length === 0) {
                $content.html(`
                <div class="p-6 text-center text-gray-500">
                    <i class="fa-solid fa-building-circle-xmark text-2xl mb-2"></i>
                    <p>Aucune entreprise liée trouvée pour ce client.</p>
                </div>
            `);
                return;
            }

            let rowsHtml = companies.map((comp) => {
                let badgeHtml = comp.in_erp
                    ? `<span class="px-2 py-1 text-xs font-semibold rounded bg-green-100 text-green-800">Dans l'ERP</span>`
                    : `<span class="px-2 py-1 text-xs font-semibold rounded bg-blue-100 text-blue-800">Annuaire officiel</span>`;

                let actionBtn = (comp.in_erp && comp.id_customer > 0)
                    ? `<button type="button" class="btn small circle openRelatedProDetail" attr-data="${comp.id_customer}" attr-data_pro="${comp.id_customer_pro}" title="Ouvrir la fiche entreprise">
                       <i class="fa-solid fa-magnifying-glass"></i>
                   </button>`
                    : (comp.siren
                        ? `<button type="button" class="btn small circle success importAndOpenRelatedPro" attr-siren="${self.escapeHtml(comp.siren)}" title="Ajouter à l'ERP et ouvrir la fiche">
                           <i class="fa-solid fa-plus"></i>
                       </button>`
                        : `<span class="text-xs text-gray-400">-</span>`);

                return `
                <tr>
                    <td class="font-medium">${this.escapeHtml(comp.name || '-')}</td>
                    <td>${this.escapeHtml(comp.siren || '-')}</td>
                    <td>${this.escapeHtml(comp.city || '-')}</td>
                    <td>${this.escapeHtml(comp.role || '-')}</td>
                    <td>${badgeHtml}</td>
                    <td class="text-center">${actionBtn}</td>
                </tr>
            `;
            }).join('');

            let tableHtml = `
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Entreprise</th>
                            <th>SIREN</th>
                            <th>Ville</th>
                            <th>Rôle / Lien</th>
                            <th>Source</th>
                            <th>Fiche</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${rowsHtml}
                    </tbody>
                </table>
            </div>
        `;

            $content.html(tableHtml);

            $content.find('.openRelatedProDetail').off('click').on('click', function () {
                let targetCustomerId = $(this).attr('attr-data');
                let targetProId = $(this).attr('attr-data_pro');
                popup.remove();
                let detailView = new Business_ClientDetail_pro(self.container, self.cookie, self.ajax, targetCustomerId, targetProId);
                Core_Display.initialize(detailView);
                Core_Display.display();
            });

            $content.find('.importAndOpenRelatedPro').off('click').on('click', function () {
                let $btn = $(this);
                let targetSiren = $btn.attr('attr-siren') || '';
                if (!targetSiren) return;
                $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i>');
                self.ajax.post("Business", "importCompanyBySiren", { siren: targetSiren }, (err, res) => {
                    if (err || !res || !res.success || !res.id_customer) {
                        $btn.prop('disabled', false).html('<i class="fa-solid fa-plus"></i>');
                        return;
                    }
                    popup.remove();
                    let detailView = new Business_ClientDetail_pro(self.container, self.cookie, self.ajax, res.id_customer, res.id_customer_pro);
                    Core_Display.initialize(detailView);
                    Core_Display.display();
                });
            });
        }, firstname, lastname);
    }

    escapeHtml(str) {
        if (str === null || str === undefined) return "";
        return String(str)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#39;");
    }

    deleteCustomer(idCustomer, callback) {
        this.ajax.post(
            "Business",
            "deleteCustomer",
            { id_customer: idCustomer },
            (error, data) => {
                if (error) {
                    console.error("Erreur lors de la suppression du client :", error);
                    callback(null);
                } else {
                    callback(data);
                }
            }
        );
    }

    getRelatedCompanies(idCustomer, callback, firstname = "", lastname = "") {
        this.ajax.post(
            "Business",
            "getRelatedCompaniesByCustomer",
            {
                id_customer: parseInt(idCustomer || 0, 10),
                targetSiren: "",
                targetFirstname: firstname || "",
                targetLastname: lastname || "",
                siren: "",
                firstname: firstname || "",
                lastname: lastname || ""
            },
            (error, data) => {
                if (error) {
                    console.error("Erreur lors de la récupération des entreprises liées :", error);
                    callback(null);
                } else {
                    callback(data);
                }
            }
        );
    }

    GetListClient(callback) {
        this.ajax.post(
            "Business",
            "CustomerList",
            {},
            (error, data) => {
                if (error) {
                    console.error("Erreur lors de la récupération des clients :", error);
                    callback(null);
                } else {
                    callback(data);
                }
            }
        );
    }

    CustomerProTypeList(callback) {
        this.ajax.get(
            'Business',
            'CustomerProTypeList',
            {},
            (error, data) => {
                if (error) {
                    console.error("Erreur lors de la récupération des types légaux d'entreprise :", error);
                    callback(null);
                } else {
                    callback(data);
                }
            }
        );
    }

    CustomerSaveForm(dataToSave, callback) {
        this.ajax.post('Business', 'CustomerSaveForm', {
                dataToSave: dataToSave
            },
            (error, data) => {
                if (error) {
                    console.error("Erreur lors de l'enregistrement du client :", error);
                    callback(null);
                } else {
                    callback(data);
                }
            });
    }

    CustomerEditForm(dataToSave, callback) {
        this.ajax.post('Business', 'CustomerEditForm', {
                dataToSave: dataToSave
            },
            (error, data) => {
                if (error) {
                    console.error("Erreur lors de la modification du client :", error);
                    callback(null);
                } else {
                    callback(data);
                }
            });
    }
}

export default Business_client;
window.Business_client = Business_client;