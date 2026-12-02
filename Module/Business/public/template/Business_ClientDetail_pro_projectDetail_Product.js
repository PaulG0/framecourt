/* Use Strict */

export class Business_ClientDetail_pro_projectDetail_Product {
    constructor(
        container,
        cookie,
        ajax,
        idProject,
        id_customer,
        id_customer_pro
    ) {
        this.container = container;
        this.cookie = cookie;
        this.ajax = ajax;
        this.idProject = idProject;
        this.id_customer = id_customer;
        this.id_customer_pro = id_customer_pro;
        this.productsList = [];
    }

    initialize() {
        this.html = this.getHtml();
        this.container.html(this.html);
        this.loadData();
        this.bindEvents();
    }

    // Génération HTML principale
    getHtml() {
        return `<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6 text-sm text-gray-700">
    <div class="bg-blue-50 p-4 rounded-lg shadow">
        <div class="font-semibold text-gray-600">Nombre de produits</div>
        <div id="summary-product-count" class="text-lg font-bold text-blue-700">...</div>
    </div>
    <div class="bg-green-50 p-4 rounded-lg shadow">
        <div class="font-semibold text-gray-600">Total HT (€)</div>
        <div id="summary-total-ht" class="text-lg font-bold text-green-700">...</div>
    </div>
    <div class="bg-yellow-50 p-4 rounded-lg shadow">
        <div class="font-semibold text-gray-600">TVA (€)</div>
        <div id="summary-total-tva" class="text-lg font-bold text-yellow-700">...</div>
    </div>
    <div class="bg-purple-50 p-4 rounded-lg shadow">
        <div class="font-semibold text-gray-600">Total TTC (€)</div>
        <div id="summary-total-ttc" class="text-lg font-bold text-purple-700">...</div>
    </div>
</div>

<div class="flex justify-between items-center mb-4">
    <button class="btn circle" id="AddProductToProject">
        <i class="fa-solid fa-plus"></i> Ajouter un produit
    </button>
</div>

<table class="table table-auto w-full border-collapse border border-gray-300 shadow-lg">
    <thead class="bg-gray-100 text-gray-700 text-sm uppercase">
        <tr>
            <th class="p-3 border border-gray-300 text-left">Produit</th>
            <th class="p-3 border border-gray-300 text-center">Quantité</th>
            <th class="p-3 border border-gray-300 text-right">Prix HT (€)</th>
            <th class="p-3 border border-gray-300 text-right">TVA (%)</th>
            <th class="p-3 border border-gray-300 text-right">Prix TTC (€)</th>
            <th class="p-3 border border-gray-300 text-right">Total TTC (€)</th>
            <th class="p-3 border border-gray-300 text-center">Actions</th>
        </tr>
    </thead>
    <tbody id="table-product-project-body">
        <!-- Lignes dynamiques -->
    </tbody>
</table>`;
    }

    // Association des événements et affichage des tabs
    bindEvents() {
        let self = this;

        this.container.off("click", "#AddProductToProject").on("click", "#AddProductToProject", () => {
            self.formAddProductTier(function (form) {
                let windowAdded = new Module_popup("Ajouter un produit", form);
                windowAdded.width("width10");

                windowAdded.addFooterButtons([
                    {
                        label: "Annuler",
                        classes: ["btn", "cancel"],
                        onClick: () => {
                            windowAdded.remove();
                        },
                    },
                    {
                        label: "Confirmer",
                        classes: ["btn", "success"],
                        onClick: () => {
                            let $form = $(".form-add-product-tier");
                            let result = self.validFormProductTier($form, () => {
                                self.loadData();
                            });
                            if (result !== false) {
                                windowAdded.remove();
                            }
                        },
                    },
                ]);

                windowAdded.show();
            });
        });

        // Consultation des détails d'un produit (icône œil)
        this.container.off("click", ".view-product-project").on("click", ".view-product-project", (e) => {
            const idx = parseInt($(e.currentTarget).attr("data-index"), 10);
            const prod = Array.isArray(self.productsList) ? self.productsList[idx] : null;
            if (!prod) return;

            const priceHT = parseFloat(prod.price) || 0;
            const quantity = parseInt(prod.quantity, 10) || 0;
            const tva = parseFloat(prod.vat_value || 0);
            const priceTTC = priceHT * (1 + tva / 100);
            const totalHT = priceHT * quantity;
            const totalTTC = priceTTC * quantity;
            const totalTVA = totalTTC - totalHT;

            const detailHtml = `
        <div class="space-y-3 text-sm text-gray-700">
          <div class="flex items-center justify-between border-b pb-2">
            <span class="font-semibold text-gray-800 text-base">${self.escapeHtml(prod.product_tier_name || "-")}</span>
            <span class="px-2 py-0.5 text-xs rounded bg-blue-100 text-blue-800 font-semibold">Qté : ${quantity}</span>
          </div>
          ${prod.constructor_name ? `<p><strong>Constructeur :</strong> ${self.escapeHtml(prod.constructor_name)}</p>` : ""}
          ${prod.type_name ? `<p><strong>Type :</strong> ${self.escapeHtml(prod.type_name)}</p>` : ""}
          ${prod.property_name ? `<p><strong>Type de propriété :</strong> ${self.escapeHtml(prod.property_name)}</p>` : ""}
          ${prod.date_construction ? `<p><strong>Date de construction :</strong> ${self.escapeHtml(prod.date_construction)}</p>` : ""}
          <div class="border-t pt-2 grid grid-cols-2 gap-2">
            <p><strong>Prix unitaire HT :</strong> ${Standard_money.format(priceHT)}</p>
            <p><strong>TVA :</strong> ${tva.toFixed(2)}%</p>
            <p><strong>Prix unitaire TTC :</strong> ${Standard_money.format(priceTTC)}</p>
            <p><strong>Total HT :</strong> ${Standard_money.format(totalHT)}</p>
            <p><strong>Total TVA :</strong> ${Standard_money.format(totalTVA)}</p>
            <p class="font-semibold text-purple-700"><strong>Total TTC :</strong> ${Standard_money.format(totalTTC)}</p>
          </div>
        </div>
      `;

            const popup = new Module_popup("Détails du produit", detailHtml);
            popup.width("width8");
            popup.addFooterButtons([
                {
                    label: "Fermer",
                    classes: ["btn", "cancel"],
                    onClick: () => popup.remove(),
                },
            ]);
            popup.show();
        });

        this.container.off("click", ".delete-product-project").on(
            "click",
            ".delete-product-project",
            (e) => {
                let id_produit = $(e.currentTarget).attr("data-product");

                let windowsremove = new Module_popup_warning(
                    "Retirer le produit",
                    "<p>Êtes-vous sûr de vouloir retirer ce produit du projet ? Cette action est irréversible.</p>"
                );
                windowsremove.width("width8");

                windowsremove.addFooterButtons([
                    {
                        label: "Annuler",
                        classes: ["btn", "cancel"],
                        onClick: () => {
                            windowsremove.remove();
                        },
                    },
                    {
                        label: "Confirmer",
                        classes: ["btn", "success"],
                        onClick: () => {
                            self.removeProductProjectSend(
                                self.idProject,
                                id_produit,
                                () => {
                                    self.loadData();
                                    windowsremove.remove();
                                }
                            );
                        },
                    },
                ]);

                windowsremove.show();
            }
        );
    }

    loadData() {
        this.contentTableProduct();
    }

    contentTableProduct() {
        let self = this;
        this.getProductListByProject(self.idProject, function (data) {
            let tbody = $("#table-product-project-body");
            tbody.empty();

            if (!data || !Array.isArray(data) || data.length === 0) {
                self.productsList = [];
                tbody.append(`
          <tr class="bg-white">
            <td colspan="7" class="p-4 text-center text-gray-500">Aucun produit associé à ce projet.</td>
          </tr>
        `);
                $("#summary-product-count").text("0");
                $("#summary-total-ht").text(Standard_money.format(0));
                $("#summary-total-tva").text(Standard_money.format(0));
                $("#summary-total-ttc").text(Standard_money.format(0));
                return;
            }

            self.productsList = data;

            let totalHT = 0;
            let totalTTC = 0;
            let totalTVA = 0;
            let totalCount = 0;

            data.forEach((prod, index) => {
                let priceHT = parseFloat(prod.price) || 0;
                let quantity = parseInt(prod.quantity, 10) || 0;
                let tva = parseFloat(prod.vat_value || 0);
                let priceTTC = priceHT * (1 + tva / 100);
                let totalLine = priceTTC * quantity;
                let totalLineHT = priceHT * quantity;
                let totalLineTVA = totalLine - totalLineHT;

                totalHT += totalLineHT;
                totalTVA += totalLineTVA;
                totalTTC += totalLine;
                totalCount += quantity;

                tbody.append(`
          <tr class="bg-white hover:bg-gray-50 text-sm">
            <td class="p-3 border border-gray-300">${self.escapeHtml(prod.product_tier_name || "-")}</td>
            <td class="p-3 border border-gray-300 text-center">${quantity}</td>
            <td class="p-3 border border-gray-300 text-right">${Standard_money.format(priceHT)}</td>
            <td class="p-3 border border-gray-300 text-right">${tva.toFixed(2)}%</td>
            <td class="p-3 border border-gray-300 text-right">${Standard_money.format(priceTTC)}</td>
            <td class="p-3 border border-gray-300 text-right font-semibold">${Standard_money.format(totalLine)}</td>
            <td class="p-3 border border-gray-300 text-center whitespace-nowrap">
              <div class="inline-flex items-center justify-center gap-1">
                <button type="button" class="btn small circle view-product-project" data-index="${index}" title="Voir les détails du produit">
                  <i class="fa-solid fa-eye"></i>
                </button>
                <button type="button" class="btn btn-danger small circle delete-product-project" data-product="${prod.Id_Business__product_tier}" title="Retirer le produit">
                  <i class="fa-solid fa-trash"></i>
                </button>
              </div>
            </td>
          </tr>
        `);
            });

            // Mise à jour des résumés
            $("#summary-product-count").text(totalCount);
            $("#summary-total-ht").text(Standard_money.format(totalHT));
            $("#summary-total-tva").text(Standard_money.format(totalTVA));
            $("#summary-total-ttc").text(Standard_money.format(totalTTC));
        });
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

    formAddProductTier(callback) {
        let content = `
      <form id="form-add-product-tier" class="space-y-4 form-add-product-tier">
        <div>
          <label class="block text-sm font-medium text-gray-700">Nom du produit tier</label>
          <input type="text" name="name" class="name product_tier_name w-full mt-1 px-3 py-2 border border-gray-300 rounded-md shadow-sm" required>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">Prix HT</label>
          <input type="number" step="0.01" name="price" class="price product_tier_price w-full mt-1 px-3 py-2 border border-gray-300 rounded-md shadow-sm" required>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">Date de construction</label>
          <input type="date" name="date_construction" class="date_construction product_tier_date w-full mt-1 px-3 py-2 border border-gray-300 rounded-md shadow-sm">
        </div>
    `;

        this.getDataAddProductProject(function (data) {
            content += `
        <div>
          <label class="block text-sm font-medium text-gray-700">TVA</label>
          <select name="Id_Business__vat" class="Id_Business__vat product_tier_vat w-full mt-1 px-3 py-2 border border-gray-300 rounded-md shadow-sm" required>
            <option value="">Sélectionner</option>
      `;

            (data?.VAT || []).forEach(VAT => {
                content += `<option value="${VAT.Id_Business__vat}">${VAT.name}</option>`;
            });

            content += `
          </select>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">Constructeur</label>
          <select name="Id_Business__constructor" class="Id_Business__constructor product_tier_constructor w-full mt-1 px-3 py-2 border border-gray-300 rounded-md shadow-sm">
            <option value="1">Sélectionner</option>
      `;

            (data?.constructor || []).forEach(constructor => {
                content += `<option value="${constructor.Id_Business__constructor}">${constructor.name} - ${constructor.country}</option>`;
            });

            content += `
          </select>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">Type de propriété</label>
          <select name="Id_Business__type_property" class="Id_Business__type_property product_tier_type_property w-full mt-1 px-3 py-2 border border-gray-300 rounded-md shadow-sm">
            <option value="1">Sélectionner</option>
      `;

            (data?.property || []).forEach(property => {
                content += `<option value="${property.Id_Business_type_property}">${property.name}</option>`;
            });

            content += `
          </select>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">Type</label>
          <select name="Id_Business__type" class="Id_Business__type product_tier_type w-full mt-1 px-3 py-2 border border-gray-300 rounded-md shadow-sm" required>
            <option value="1">Sélectionner</option>
      `;

            (data?.type || []).forEach(type => {
                content += `<option value="${type.Id_Business__type}">${type.name}</option>`;
            });

            content += `
          </select>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">Quantité</label>
          <input type="number" name="quantity" class="quantity product_tier_quantity w-full mt-1 px-3 py-2 border border-gray-300 rounded-md shadow-sm" required>
        </div>
      </form>
      `;

            if (typeof callback === "function") {
                callback(content);
            }
        });
    }

    validFormProductTier(formData, onSuccess) {
        let self = this;
        let isValid = true;
        let errorMessages = [];

        let name = formData.find(".product_tier_name").val();
        let price = formData.find(".product_tier_price").val();
        let vat = formData.find(".product_tier_vat").val();
        let type = formData.find(".product_tier_type").val();
        let quantity = formData.find(".product_tier_quantity").val();

        if (!name || name.length < 2) {
            isValid = false;
            errorMessages.push(
                "Le nom est requis et doit contenir au moins 2 caractères."
            );
        }

        if (!price || isNaN(price) || parseFloat(price) <= 0) {
            isValid = false;
            errorMessages.push("Le prix doit être un nombre valide supérieur à 0.");
        }

        if (!vat) {
            isValid = false;
            errorMessages.push("La TVA est obligatoire.");
        }

        if (!type) {
            isValid = false;
            errorMessages.push("Le type est obligatoire.");
        }

        if (!quantity || isNaN(quantity) || parseInt(quantity, 10) <= 0) {
            isValid = false;
            errorMessages.push(
                "La quantité est obligatoire et doit être supérieure à 0."
            );
        }

        if (!isValid) {
            let errorPopup = new Module_popup_error(
                "Validation échouée",
                errorMessages.join("<br>")
            );
            errorPopup.show();
            return false;
        }

        let formDataToJson = {};
        formData.serializeArray().forEach(({ name, value }) => {
            formDataToJson[name] = value;
        });

        formDataToJson["Id_Business__project"] = this.idProject;

        self.createProductTierAndLinkToProject(
            JSON.stringify(formDataToJson),
            function (data) {
                if (data && data.success) {
                    if (typeof onSuccess === "function") {
                        onSuccess();
                    }
                } else {
                    new Module_popup_error("Erreur", "Erreur lors de la création du produit tier.").show();
                }
            }
        );

        return true;
    }

    removeProductProjectSend(idProject, id_produit, callback) {
        this.ajax.post(
            "Business",
            "removeProductProjectSend",
            { idProject: idProject, id_produit: id_produit },
            (error, data) => {
                if (error) {
                    console.error(
                        "Erreur lors de la suppression du produit :",
                        error
                    );
                    callback(null);
                } else {
                    callback(data);
                }
            }
        );
    }

    getDataAddProductProject(callback) {
        this.ajax.get(
            "Business",
            "getDataAddProductProject",
            {},
            (error, data) => {
                if (error) {
                    console.error(
                        "Erreur lors de la récupération des informations :",
                        error
                    );
                    callback(null);
                } else {
                    callback(data);
                }
            }
        );
    }

    getProductListByProject(id_project, callback) {
        this.ajax.post(
            "Business",
            "getProductListByProject",
            { id_project: id_project },
            (error, data) => {
                if (error) {
                    console.error("Erreur lors de la récupération des produits :", error);
                    callback(null);
                } else {
                    callback(data);
                }
            }
        );
    }

    createProductTierAndLinkToProject(productData, callback) {
        this.ajax.post(
            "Business",
            "createProductTierAndLinkToProject",
            { productData: productData },
            (error, data) => {
                if (error) {
                    console.error("Erreur lors de la création du produit :", error);
                    callback(null);
                } else {
                    callback(data);
                }
            }
        );
    }
}

export default Business_ClientDetail_pro_projectDetail_Product;
window.Business_ClientDetail_pro_projectDetail_Product = Business_ClientDetail_pro_projectDetail_Product;
