/* Use Strict */

export class Business_ClientDetail_pro_projectDetail {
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
  }
  initialize() {
    this.html = this.getHtml();
    this.container.html(this.html);
    this.loadData();
    this.bindEvents();
  }

  // Génération HTML principale
  getHtml() {
    return `<div class="bg-white margin shadow rounded-lg p-6 space-y-6">
    <!-- En-tête du projet avec bouton retour -->
    <div class="flex flex-col space-y-4">
        <!-- Bouton Retour -->
        <div>
            <button id="btn-back-project" class="inline-flex items-center px-4 py-2 bg-gray-200 text-gray-700 rounded hover:bg-gray-300 transition text-sm">
                <i class="fa-solid fa-arrow-left mr-2"></i> Retour
            </button>
        </div>

        <!-- Détails du projet -->
        <div>
            <h2 class="text-xl font-bold text-gray-800">Détails du projet</h2>
            <div class="grid grid-cols-2 md:grid-cols-3 gap-4 text-sm text-gray-700 mt-4">
                <div>
                    <span class="block font-medium">Nom</span>
                    <span class="project-name">-</span>
                </div>
                <div>
                    <span class="block font-medium">Statut</span>
                    <span class="project-status inline-block px-3 py-1 text-sm text-white rounded-full ">-</span>
                </div>
                <div>
                    <span class="block font-medium">Client</span>
                    <span class="project-customer">-</span>
                </div>
                <div>
                    <span class="block font-medium">Projet de référence</span>
                    <span class="project-reference">-</span>
                </div>
                <div>
                    <span class="block font-medium">Date de création</span>
                    <span class="project-date">-</span>
                </div>
                <div>
                    <span class="block font-medium">Estimation totale</span>
                    <span class="project-estimate">-</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Conteneur des onglets -->
<div class="bg-white margin shadow rounded-lg p-6 space-y-6">
    <!-- Titre de la section des onglets -->
    <h2 class="text-xl font-bold text-gray-800 mb-4">Informations liées au projet</h2>

    <!-- Tabs -->
    <div class="tab-projectDetail bg-gray-50 rounded-lg shadow-inner">
        <!-- Module_Tab s'injectera ici -->
    </div>
</div>

`;
  }

  // Association des événements et affichage des tabs
  bindEvents() {
    let self = this;

    let myTabsProject = new Module_Tab_Style01($(".tab-projectDetail"));

    myTabsProject.addTab(
      "product1",
      '<i class="fa-solid fa-tags"></i> Produits',
      self.tablelistProjectProducts()
    );
    myTabsProject.addTab(
      "documents11",
      '<i class="fa-regular fa-file"></i> Documents',
      "<p>Liste des documents liés au projet.</p>"
    );
    myTabsProject.show();



    $("#btn-back-project").click(() => {
      let oldContainer = Core_Display.getContainer();
      let newbodyClass = new Business_ClientDetail_pro(oldContainer,self.cookie, self.ajax,self.id_customer,self.id_customer_pro);
    
      Core_Display.initialize(newbodyClass);
      Core_Display.display();
      //window.history.back(); // ou logique personnalisée
  });
  
    $("#AddProductToProject").click((e) => {
        self.formAddProductTier(function (form) {
          let windowAdded = new Module_popup("Ajouter un produit ", form);
          windowAdded.width("width10");
      
          // Ajouter des boutons au footer
          windowAdded.addFooterButtons([
            {
              label: "Annuler",
              classes: ["btn", "cancel"],
              onClick: () => {
                windowAdded.remove(); // Fermer la popup
              },
            },
            {
              label: "Confirmer",
              classes: ["btn", "success"],
              onClick: () => {
                let form = $(".form-add-product-tier");
                let result = self.validFormProductTier(form);
                if (result !== false) {
                  self.loadData();
                  windowAdded.remove(); // Fermer la popup
                }
              },
            },
          ]);
      
          windowAdded.show();
        });
      });
      

    $("#table-product-project-body").on(
      "click",
      ".delete-product-project",
      (e) => {
        let id_produit = $(e.currentTarget).attr("data-product");

        let windowsremove = new Module_popup_warning(
          "Retirer le produit",
          "<p>Êtes-vous sûr de vouloir retirer ce projet du projet l'entreprise ? Cette action est irréversible.</p>"
        );
        windowsremove.width("width8");

        // Ajouter des boutons au footer
        windowsremove.addFooterButtons([
          {
            label: "Annuler",
            classes: ["btn", "cancel"],
            onClick: () => {
              windowsremove.remove(); // Fermer la popup
            },
          },
          {
            label: "Confirmer",
            classes: ["btn", "success"],
            onClick: () => {
              self.removeProductProjectSend(
                self.idProject,
                id_produit,
                (data) => {}
              );
              self.loadData();
              windowsremove.remove(); // Fermer la popup
            },
          },
        ]);

        windowsremove.show();
      }
    );
  }

  loadData() {
    // Implémenter la méthode pour charger des données
    let self = this;


    this.contentTableProduct();

    this.getDataInfoProjectDetail(self.idProject, function (data) {
      
  $(".project-name").text(data.project_name);
      $(".project-status").text(self.getStatusLabel(data.status));
      let colorStatus = self.getStatusColor(data.status);
      $(".project-status").removeClass("bg-blue-500 bg-yellow-500 bg-red-500 bg-gray-500");
  $(".project-status").addClass("inline-block px-3 py-1 text-sm text-white rounded-full " + colorStatus);
  $(".project-customer").text(data.customer_name);
  $(".project-reference").text(data.parent_project_name ?? "-");
  $(".project-date").text(data.date_creation);
  $(".project-estimate").text(Standard_money.format(data.estimate_total));
  });
  }

  tablelistProjectProducts() {
    let self = this;
    let tableHtml = `
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6 text-sm text-gray-700">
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
            <input type="text" class="mt-1 px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500" id="searchProjectProduct" placeholder="Rechercher un produit...">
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
        </table>
    `;

    $(".tableProjectProductList").html(tableHtml);

    this.contentTableProduct();
    return tableHtml;
  }
  contentTableProduct() {
    let self = this;
    this.getProductListByProject(self.idProject, function (data) {
      let tbody = $("#table-product-project-body");
      tbody.empty();

      let totalHT = 0;
      let totalTTC = 0;
      let totalTVA = 0;
      let totalCount = 0;
      data.forEach((prod) => {
        let priceHT = parseFloat(prod.price);
        let quantity = parseInt(prod.quantity);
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
                    <td class="p-3 border border-gray-300">${
                      prod.product_tier_name
                    }</td>
                    <td class="p-3 border border-gray-300 text-center">${quantity}</td>
                    <td class="p-3 border border-gray-300 text-right">${Standard_money.format(priceHT)}</td>
                    <td class="p-3 border border-gray-300 text-right">${tva.toFixed(
                      2
                    )}%</td>
                    <td class="p-3 border border-gray-300 text-right">${Standard_money.format(priceTTC)}</td>
                    <td class="p-3 border border-gray-300 text-right font-semibold">${Standard_money.format(totalLine)}</td>
                    <td class="p-3 border border-gray-300 text-center">
                        <button class="btn btn-danger delete-product-project" data-product="${
                          prod.Id_Business__product_tier
                        }">
                            <i class="fa-solid fa-trash"></i>
                        </button>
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
  /*
formAddProduct() {
    return `
        <form id="form-add-product" class="space-y-4 form-add-product">
            <div>
                <label class="block text-sm font-medium text-gray-700">Nom du produit</label>
                <input type="text" name="name" class=" product_name w-full mt-1 px-3 py-2 border border-gray-300 rounded-md shadow-sm" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Référence</label>
                <input type="text" name="reference" class="product_reference w-full mt-1 px-3 py-2 border border-gray-300 rounded-md shadow-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Prix HT</label>
                <input type="number" step="0.01" name="price_ht" class="product_price_ht w-full mt-1 px-3 py-2 border border-gray-300 rounded-md shadow-sm" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Quantité</label>
                <input type="number" name="quantity" class="product_quantity w-full mt-1 px-3 py-2 border border-gray-300 rounded-md shadow-sm" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Type de quantité</label>
                <select name="Id_Business__product_type_quantity" class="product_type_quantity w-full mt-1 px-3 py-2 border border-gray-300 rounded-md shadow-sm" required>
                    <option value="">Sélectionner</option>
                    <option value="1">Unité</option>
                    <option value="2">Pack</option>
                    <!-- À adapter dynamiquement -->
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">TVA</label>
                <select name="Id_Business__vat" class="Id_Business__vat w-full mt-1 px-3 py-2 border border-gray-300 rounded-md shadow-sm">
                    <option value="">Sélectionner</option>
                    <option value="1">20%</option>
                    <option value="2">10%</option>
                    <!-- À adapter dynamiquement -->
                </select>
            </div>
        </form>
    `;
}

validFormProduct(formData) {
    let self = this;
    let isValid = true;
    let errorMessages = [];

    // Récupération des champs
    let product_name = formData.find(".product_name").val()
    let product_reference = formData.find(".product_reference").val()
    let product_price_ht = formData.find(".product_price_ht").val()
    let product_quantity = formData.find(".product_quantity").val()
    let product_type_quantity = formData.find(".product_type_quantity").val()
    let Id_Business__vat =  formData.find(".Id_Business__vat").val()
    // Validation
    if (!product_name || product_name.length < 2) {
        isValid = false;
        errorMessages.push("Le nom du produit est requis et doit contenir au moins 2 caractères.");
    }

    if (!product_reference) {
        isValid = false;
        errorMessages.push("La référence est obligatoire.");
    }

    if (!product_price_ht || isNaN(product_price_ht) || parseFloat(product_price_ht) <= 0) {
        isValid = false;
        errorMessages.push("Le prix HT doit être un nombre valide supérieur à 0.");
    }

    if (!product_quantity || isNaN(product_quantity) || parseInt(product_quantity) < 1) {
        isValid = false;
        errorMessages.push("La quantité doit être un entier supérieur à 0.");
    }

    if (!product_type_quantity) {
        isValid = false;
        errorMessages.push("Le type de quantité est obligatoire.");
    }

    // Si invalide => afficher les erreurs
    if (!isValid) {
        let errorPopup = new Module_popup_error(
            "Validation échouée",
            errorMessages.join("<br>")
        );
        errorPopup.show();
        console.warn("Validation échouée:", errorMessages);
        return false;
    }

    // Données à envoyer
    let formDataToJson = {};
    formData.serializeArray().forEach(({ name, value }) => {
        formDataToJson[name] = value;
    });

    // Ajouter le lien projet
    formDataToJson["Id_Business__project"] = this.idProject;
    self.createProductAndLinkToProject(JSON.stringify(formDataToJson),function (data) {});

    return true;
}
*/

formAddProductTier(callback) {
    let self = this;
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

        data["VAT"].forEach(VAT => {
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

        data["constructor"].forEach(constructor => {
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

        data["property"].forEach(property => {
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

        data["type"].forEach(type => {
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

        // 🔁 Appel du callback AVEC le HTML généré
        if (typeof callback === "function") {
            callback(content);
        }
    });
}


  validFormProductTier(formData) {
    let self = this;
    let isValid = true;
    let errorMessages = [];

    let name = formData.find(".product_tier_name").val();
    let price = formData.find(".product_tier_price").val();
    let date_construction = formData.find(".product_tier_date").val();
    let vat = formData.find(".product_tier_vat").val();
    let constructor = formData.find(".product_tier_constructor").val();
    let type_property = formData.find(".product_tier_type_property").val();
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

    if (!quantity || isNaN(quantity) || parseInt(quantity) <= 0) {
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
        } else {
          alert("Erreur lors de la création du produit tier.");
        }
      }
    );

    return true;
  }

  // Utilitaire : couleur selon statut
  getStatusColor(status) {
  
    switch (status) {
      case "1":
        return "bg-englishgreen-light";
      case "2":
        return "bg-yellow-500";
      case "3":
        return "bg-red-500";
      default:
        return "bg-gray-500";
    }
  }

  // Utilitaire : label statut
  getStatusLabel(status) {
    switch (status) {
      case  "1":
        return "Actif";
      case "2":
        return "Suspendu";
      case  "3":
        return "Supprimé";
      default:
        return "Inconnu";
    }
  }

  getDataInfoProjectDetail(idProject,callback){
    this.ajax.post(
      "Business",
      "getDataInfoProjectDetail",
      { idProject: idProject }, // Passer null ou omettre complètement l'argument
      (error, data) => {
        if (error) {
          console.error(
            "Erreur lors de la récupération des informations d'entreprise :",
            error
          );
          callback(null); // Passe `null` comme donnée en cas d'erreur
        } else {
          callback(data); // Passe les données en cas de succès
        }
      }
    );
  }
  removeProductProjectSend(idProject, id_produit, callback) {
    this.ajax.post(
      "Business",
      "removeProductProjectSend",
      { idProject: idProject, id_produit: id_produit }, // Passer null ou omettre complètement l'argument
      (error, data) => {
        if (error) {
          console.error(
            "Erreur lors de la récupération des informations d'entreprise :",
            error
          );
          callback(null); // Passe `null` comme donnée en cas d'erreur
        } else {
          callback(data); // Passe les données en cas de succès
        }
      }
    );
  }

  getDataAddProductProject(callback) {
    this.ajax.get(
      "Business",
      "getDataAddProductProject",
      {}, // Passer null ou omettre complètement l'argument
      (error, data) => {
        if (error) {
          console.error(
            "Erreur lors de la récupération des informations :",
            error
          );
          callback(null); // Passe `null` comme donnée en cas d'erreur
        } else {
          callback(data); // Passe les données en cas de succès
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
          console.error("Erreur lors de la création du produit :", error);
          callback(null);
        } else {
          callback(data);
        }
      }
    );
  }
  /*
  createProductAndLinkToProject(productData, callback) {
    this.ajax.post(
        "Business",
        "createProductAndLinkToProject",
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
*/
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

export default Business_ClientDetail_pro_projectDetail;
window.Business_ClientDetail_pro_projectDetail =
  Business_ClientDetail_pro_projectDetail;
