/** @type {import('tailwindcss').Config} */
module.exports = {
  darkMode: 'class', // Utilise la classe `dark` pour basculer entre les thèmes
  content: [
    './*.html', // Ajoutez le chemin correct pour les fichiers HTML
    './*.php',
    './public/**/*.html',
    './public/style/**/*.scss',  // Ajoutez ce chemin pour vos fichiers SCSS
    './public/template/**/*.js',
    './node_modules/flowbite/**/*.js', // Ajoutez ce chemin pour Flowbite
    './Module/**/public/template/*.js'
  ],
  theme: {
    extend: {
      colors: {
        // Couleurs Royal
        royalblue: {
          DEFAULT: '#4169E1', // Bleu royal standard
          light: '#6A91E8',   // Bleu royal clair
          dark: '#1A3F94',    // Bleu royal foncé
        },
        royalpurple: {
          DEFAULT: '#7851A9', // Violet royal standard
          light: '#A072D6',   // Violet royal clair
          dark: '#512A6F',    // Violet royal foncé
        },
        royalred: {
          DEFAULT: '#9B1C31', // Rouge royal standard
          light: '#C34356',   // Rouge royal clair
          dark: '#6B0E20',    // Rouge royal foncé
        },
        royalgreen: {
          DEFAULT: '#136207', // Vert royal standard
          light: '#3F8C35',   // Vert royal clair
          dark: '#0A3C03',    // Vert royal foncé
        },
        royalgold: {
          DEFAULT: '#FFD700', // Or royal standard
          light: '#FFE34B',   // Or royal clair
          dark: '#C5A600',    // Or royal foncé
        },

        // Couleurs Vert anglais
        englishgreen: {
          DEFAULT: '#1B4D3E', // Vert anglais standard
          light: '#3D8065',   // Vert anglais clair
          dark: '#0F2D26',    // Vert anglais foncé
        },
        forestgreen: {
          DEFAULT: '#228B22', // Vert forêt standard
          light: '#4CAE4C',   // Vert forêt clair
          dark: '#145A14',    // Vert forêt foncé
        },
        mossgreen: {
          DEFAULT: '#8A9A5B', // Vert mousse standard
          light: '#A6B478',   // Vert mousse clair
          dark: '#676F3F',    // Vert mousse foncé
        },
        olivegreen: {
          DEFAULT: '#556B2F', // Vert olive standard
          light: '#748C44',   // Vert olive clair
          dark: '#394A1D',    // Vert olive foncé
        },
        emeraldgreen: {
          DEFAULT: '#50C878', // Vert émeraude standard
          light: '#75D897',   // Vert émeraude clair
          dark: '#37A25A',    // Vert émeraude foncé
        },
      },
    },
  },
  plugins: [
    require('flowbite/plugin')
  ],
  // La propriété `purge` est remplacée par `content` dans les versions récentes de Tailwind CSS
  purge: false,
  parser: 'postcss-scss'
}
