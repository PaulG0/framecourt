export class Business_ClientDetail_pro_projectDetail_Solution {
    constructor(container, cookie, ajax, idProject, id_customer, id_customer_pro) {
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

    getHtml() {
        return `dqzdzqqzd
      `;
    }

    bindEvents() {
        const self = this;

    }

    // Chargement des dossiers + fichiers
    loadData() {
        const self = this;
       
    }

}

export default Business_ClientDetail_pro_projectDetail_Solution;
window.Business_ClientDetail_pro_projectDetail_Solution = Business_ClientDetail_pro_projectDetail_Solution;

