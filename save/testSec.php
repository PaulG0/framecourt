<script>document.addEventListener("contextmenu", function(e) {
    e.preventDefault(); // Empêche le menu contextuel par défaut

    // Créer un menu contextuel personnalisé
    let customMenu = document.createElement('div');
    customMenu.style.position = 'absolute';
    customMenu.style.left = `${e.pageX}px`;
    customMenu.style.top = `${e.pageY}px`;
    customMenu.style.backgroundColor = '#fff';
    customMenu.style.border = '1px solid #ccc';
    customMenu.style.padding = '10px';
    customMenu.style.boxShadow = '0 2px 10px rgba(0, 0, 0, 0.2)';
    customMenu.style.zIndex = '9999';
    customMenu.style.minWidth = '150px';
    
    // Ajouter les options personnalisées au menu
    const options = [
        { label: "Copier", action: () => document.execCommand('copy') },
        { label: "Coller", action: () => document.execCommand('paste') },
        { label: "Imprimer", action: () => window.print() },
        { label: "Copier l'adresse", action: () => {
            const tempInput = document.createElement('input');
            tempInput.value = window.location.href;
            document.body.appendChild(tempInput);
            tempInput.select();
            document.execCommand('copy');
            document.body.removeChild(tempInput);
        }},
        { label: "Ajouter aux favoris", action: () => {
            if (window.sidebar && window.sidebar.addPanel) { // Firefox <23
                window.sidebar.addPanel(document.title, window.location.href, '');
            } else if (window.external && ('AddFavorite' in window.external)) { // IE
                window.external.AddFavorite(window.location.href, document.title);
            } else { // Chrome, Opera 15+, Safari
                alert('Appuyez sur Ctrl + D pour ajouter cette page à vos favoris.');
            }
        }},
        { label: "Entrer en plein écran", action: () => {
            if (document.documentElement.requestFullscreen) {
                document.documentElement.requestFullscreen();
            } else if (document.documentElement.mozRequestFullScreen) { // Firefox
                document.documentElement.mozRequestFullScreen();
            } else if (document.documentElement.webkitRequestFullscreen) { // Chrome, Safari
                document.documentElement.webkitRequestFullscreen();
            } else if (document.documentElement.msRequestFullscreen) { // IE/Edge
                document.documentElement.msRequestFullscreen();
            }
        }}
    ];

    // Créer des éléments pour chaque option
    options.forEach(option => {
        let item = document.createElement('div');
        item.innerText = option.label;
        item.style.padding = '5px';
        item.style.cursor = 'pointer';
        item.addEventListener('click', function() {
            option.action(); // Exécuter l'action associée
            customMenu.remove(); // Fermer le menu après une action
        });
        customMenu.appendChild(item);
    });

    // Ajouter le menu contextuel personnalisé à la page
    document.body.appendChild(customMenu);

    // Fermer le menu contextuel personnalisé lorsqu'on clique en dehors
    document.addEventListener('click', function() {
        customMenu.remove();
    });

    // Fermer le menu si une touche est pressée
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            customMenu.remove();
        }
    });
});

                            </script>
