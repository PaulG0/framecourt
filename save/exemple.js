// Initialisation d'un conteneur d'onglets
const tabContainer = new Module_Tab('mainTabs');

// Ajout de plusieurs onglets
tabContainer.addTab('firstTab', 'Accueil', '<p>Bienvenue sur la page d\'accueil !</p>');
tabContainer.addTab('secondTab', 'Profil', '<p>Voici vos informations de profil.</p>');
tabContainer.addTab('thirdTab', 'Paramètres', '<p>Gérez vos paramètres ici.</p>');

// Modification du titre d'un onglet
tabContainer.setTabTitle('secondTab', 'Mon Profil');

// Modification du contenu d'un onglet
tabContainer.setTabContent('thirdTab', '<p>Les paramètres avancés seront bientôt disponibles !</p>');

// Activation d'un onglet
tabContainer.activateTab('secondTab');

// Ajout d'un nouvel onglet plus tard
tabContainer.addTab('fourthTab', 'Contact', '<p>Vous pouvez nous contacter ici.</p>');

// Activation du nouvel onglet
tabContainer.activateTab('fourthTab');
