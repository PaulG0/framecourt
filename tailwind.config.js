/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    '*.html',
    'public/**/*.html',
    'public/template/header/*.js',
    'public/template/body/*.js',
    'public/template/footer/*.js',
  ],
  theme: {
    extend: {},
  },
  plugins: [
  ],
  purge: false,
}