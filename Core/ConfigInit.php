<?php

class ConfigInit {
    private $db;
    
    public function __construct($dbConnection) {
        $this->db = $dbConnection;
    }

    public function init() {
        $this->setupModules();
        $this->createAdminUser();
        $this->populateGlobalTables();
    }

    private function setupModules() {
        $modules = glob('module/*', GLOB_ONLYDIR);
        
        foreach ($modules as $module) {
            $moduleName = basename($module);
            $sqlFile = "$module/bdd_$moduleName.sql";

            if (file_exists($sqlFile)) {
                $this->executeSqlFile($sqlFile);
            } else {
                error_log("SQL file not found for module: $moduleName");
            }

            // Ajouter la logique pour gérer les versions si nécessaire
        }
    }

    private function executeSqlFile($filePath) {
        $sql = file_get_contents($filePath);
        if ($this->db->exec($sql) === false) {
            error_log("Failed to execute SQL: " . implode(":", $this->db->errorInfo()));
        }
    }

    private function createAdminUser() {
        $username = 'root';
        $password = password_hash('root', PASSWORD_BCRYPT); // Hash du mot de passe
        $query = "INSERT INTO users (username, password, role) VALUES (:username, :password, 'admin')";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':password', $password);

        if ($stmt->execute() === false) {
            error_log("Failed to create admin user: " . implode(":", $stmt->errorInfo()));
        }
    }

    private function populateGlobalTables() {
        $modules = glob('module/*', GLOB_ONLYDIR);
        
        foreach ($modules as $module) {
            $moduleName = basename($module);
            // Remplissage de Core__module
            $this->insertIntoCoreModule($moduleName);
            // Remplissage de Core__pages
            $this->insertIntoCorePages($moduleName);
        }
    }

    private function insertIntoCoreModule($moduleName) {
        $query = "INSERT INTO Core__module (name) VALUES (:moduleName)";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':moduleName', $moduleName);
        
        if ($stmt->execute() === false) {
            error_log("Failed to insert module into Core__module: " . implode(":", $stmt->errorInfo()));
        }
    }

    private function insertIntoCorePages($moduleName) {
        $templateDir = "module/$moduleName/public/template";
        $jsFiles = glob("$templateDir/*.js");
        
        foreach ($jsFiles as $jsFile) {
            $pageName = basename($jsFile);
            $query = "INSERT INTO Core__pages (module, page) VALUES (:moduleName, :pageName)";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':moduleName', $moduleName);
            $stmt->bindParam(':pageName', $pageName);
            
            if ($stmt->execute() === false) {
                error_log("Failed to insert page into Core__pages: " . implode(":", $stmt->errorInfo()));
            }
        }
    }
}
