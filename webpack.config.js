const path = require('path');
const glob = require('glob');

module.exports = {
    entry: glob.sync('./Script/**/*.js', { absolute: true }), // Inclut tous les fichiers .js dans ./public/template/ et ses sous-dossiers
    output: {
        filename: 'bundle.js', // Nom du fichier de sortie
        path: path.resolve(__dirname, 'dist') // Répertoire de sortie
    },
    mode: 'development', // Utilisez 'production' pour une version optimisée
    module: {
        rules: [
            {
                test: /\.js$/,
                exclude: /node_modules/,
                use: {
                    loader: 'babel-loader',
                    options: {
                        presets: ['@babel/preset-env']
                    }
                }
            }
        ]
    },
    resolve: {
        modules: [path.resolve(__dirname, 'node_modules')],
        extensions: ['.js']
    },
    devtool: 'source-map' // Pour faciliter le débogage en développement
};
