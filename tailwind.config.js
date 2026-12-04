/** @type {import('tailwindcss').Config} */
module.exports = {
  darkMode: 'class',
  content: [
    './*.html',
    './*.php',
    './public/**/*.html',
    './public/style/**/*.scss',
    './public/template/**/*.js',
    './node_modules/flowbite/**/*.js',
    './Module/**/public/template/*.js'
  ],
  theme: {
    extend: {
      colors: {
        royalblue: {
          DEFAULT: '#4169E1',
          light: '#6A91E8',
          dark: '#1A3F94',
        },
        royalpurple: {
          DEFAULT: '#7851A9',
          light: '#A072D6',
          dark: '#512A6F',
        },
        royalred: {
          DEFAULT: '#9B1C31',
          light: '#C34356',
          dark: '#6B0E20',
        },
        royalgreen: {
          DEFAULT: '#136207',
          light: '#3F8C35',
          dark: '#0A3C03',
        },
        royalgold: {
          DEFAULT: '#FFD700',
          light: '#FFE34B',
          dark: '#C5A600',
        },
        englishgreen: {
          DEFAULT: '#1B4D3E',
          light: '#3D8065',
          dark: '#0F2D26',
        },
        forestgreen: {
          DEFAULT: '#228B22',
          light: '#4CAE4C',
          dark: '#145A14',
        },
        mossgreen: {
          DEFAULT: '#8A9A5B',
          light: '#A6B478',
          dark: '#676F3F',
        },
        olivegreen: {
          DEFAULT: '#556B2F',
          light: '#748C44',
          dark: '#394A1D',
        },
        emeraldgreen: {
          DEFAULT: '#50C878',
          light: '#75D897',
          dark: '#37A25A',
        }
      }
    }
  },
  plugins: [
    require('flowbite/plugin')
  ]
};