<?php

namespace Core;

use Exception;

/**
 * Class EnvManager
 * Gère l'écriture, la modification et la suppression de variables d'environnement dans un fichier .env.
 */
class EnvManager
{
    private $envPath;
    private $envData;

    /**
     * Constructeur de la classe EnvManager.
     *
     * @param string $path Chemin vers le fichier .env.
     */
    public function __construct($path)
    {
        $this->envPath = $path;
        $this->loadEnv();
    }

    /**
     * Charge les variables d'environnement à partir du fichier .env.
     *
     * @throws Exception En cas d'erreur lors de la lecture du fichier .env.
     */
    private function loadEnv()
    {
        if (!file_exists($this->envPath)) {
            throw new Exception('Le fichier .env est introuvable.');
        }

        $lines = file($this->envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $this->envData = [];

        foreach ($lines as $line) {
            $line = trim($line);

            // Ignorer les commentaires et les lignes vides
            if ($line === '' || strpos($line, '#') === 0) {
                continue;
            }

            // Vérifier que la ligne contient un signe égal
            if (strpos($line, '=') === false) {
                throw new Exception("Ligne de fichier .env mal formatée : $line");
            }

            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);

            // Validation de la clé et de la valeur
            if (!$this->isValidName($name)) {
                throw new Exception("Nom de variable d'environnement invalide : $name");
            }

            $this->envData[$name] = $value;
            $existing = getenv($name);
            if ($existing !== false) {
                $_ENV[$name] = $existing;
                $_SERVER[$name] = $existing;
            } elseif (array_key_exists($name, $_SERVER)) {
                $_ENV[$name] = $_SERVER[$name];
                putenv(sprintf('%s=%s', $name, $_SERVER[$name]));
            } elseif (array_key_exists($name, $_ENV)) {
                $_SERVER[$name] = $_ENV[$name];
                putenv(sprintf('%s=%s', $name, $_ENV[$name]));
            } else {
                putenv(sprintf('%s=%s', $name, $value));
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
            }
        }
    }

    /**
     * Écrit une nouvelle variable d'environnement dans le fichier .env.
     *
     * @param string $name Nom de la variable.
     * @param string $value Valeur de la variable.
     * @throws Exception En cas de nom de variable invalide.
     */
    public function set($name, $value)
    {
        if (!$this->isValidName($name)) {
            throw new Exception("Nom de variable d'environnement invalide : $name");
        }

        $this->envData[$name] = $value;
        $this->writeEnvFile();
    }

    /**
     * Modifie la valeur d'une variable d'environnement existante dans le fichier .env.
     *
     * @param string $name Nom de la variable.
     * @param string $value Nouvelle valeur de la variable.
     * @throws Exception En cas de nom de variable invalide.
     */
    public function update($name, $value)
    {
        if (!$this->isValidName($name)) {
            throw new Exception("Nom de variable d'environnement invalide : $name");
        }

        if (array_key_exists($name, $this->envData)) {
            $this->envData[$name] = $value;
            $this->writeEnvFile();
        }
    }

    /**
     * Supprime une variable d'environnement du fichier .env.
     *
     * @param string $name Nom de la variable à supprimer.
     * @throws Exception En cas de nom de variable invalide.
     */
    public function delete($name)
    {
        if (!$this->isValidName($name)) {
            throw new Exception("Nom de variable d'environnement invalide : $name");
        }

        if (array_key_exists($name, $this->envData)) {
            unset($this->envData[$name]);
            $this->writeEnvFile();
        }
    }

    /**
     * Écrit les données d'environnement actuelles dans le fichier .env.
     *
     * @throws Exception En cas d'échec de l'écriture du fichier .env.
     */
    private function writeEnvFile()
    {
        $envContents = '';
        foreach ($this->envData as $name => $value) {
            $envContents .= "$name=$value\n";
        }

        if (file_put_contents($this->envPath, $envContents) === false) {
            throw new Exception("Impossible d'écrire dans le fichier .env.");
        }
    }

    /**
     * Valide le nom d'une variable d'environnement.
     *
     * @param string $name Nom de la variable.
     * @return bool True si le nom est valide, False sinon.
     */
    private function isValidName($name)
    {
        return preg_match('/^[A-Z_][A-Z0-9_]*$/', $name);
    }
}
