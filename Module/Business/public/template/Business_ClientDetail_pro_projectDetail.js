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
    let oldContainer = Core_Display.getContainer();
    myTabsProject.addTabClass(
      "product1",
      '<i class="fa-solid fa-tags"></i> Produits',
      new Business_ClientDetail_pro_projectDetail_Product( oldContainer, self.cookie, self.ajax, self.idProject, self.id_customer, self.id_customer_pro)
    );
    myTabsProject.addTabClass(
      "documents1",
      '<i class="fa-regular fa-file"></i> Documents', 
      new Business_ClientDetail_pro_projectDetail_Document( oldContainer, self.cookie, self.ajax, self.idProject, self.id_customer, self.id_customer_pro)
    );
    myTabsProject.addTabClass(
      "Solution1",
      '<i class="fa-solid fa-trophy"></i> Solutions', 
      new Business_ClientDetail_pro_projectDetail_Solution( oldContainer, self.cookie, self.ajax, self.idProject, self.id_customer, self.id_customer_pro)
    );
    myTabsProject.show();



    $("#btn-back-project").click(() => {
      let oldContainer = Core_Display.getContainer();
      let newbodyClass = new Business_ClientDetail_pro(oldContainer,self.cookie, self.ajax,self.id_customer,self.id_customer_pro);
    
      Core_Display.initialize(newbodyClass);
      Core_Display.display();
      //window.history.back(); // ou logique personnalisée
  });




/*
  var options = {
    chart: {
      type: 'line'
    },
    series: [{
      name: 'sales',
      data: [30,40,35,50,49,60,70,91,125]
    }],
    xaxis: {
      categories: [1991,1992,1993,1994,1995,1996,1997, 1998,1999]
    }
  }
  
  var chart = new ApexCharts(document.querySelector(".chart"), options);
  
  chart.render();
*/



  }

  loadData() {
    // Implémenter la méthode pour charger des données
    let self = this;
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
}

export default Business_ClientDetail_pro_projectDetail;
window.Business_ClientDetail_pro_projectDetail =
  Business_ClientDetail_pro_projectDetail;
