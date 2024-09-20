const fs = require('fs');
const path = require('path');
const packageJson = require('./package.json');

// Chemin du fichier d'entrée généré
const entryFilePath = path.resolve(__dirname, 'entry.js');

// Liste des dépendances
const dependencies = Object.keys(packageJson.dependencies || {});

// Contenu du fichier d'entrée
let entryContent = '';
dependencies.forEach(dep => {
  entryContent += `import '${dep}';\n`;
});

// Écrire le fichier d'entrée
fs.writeFileSync(entryFilePath, entryContent);

console.log(`Fichier d'entrée généré à : ${entryFilePath}`);
