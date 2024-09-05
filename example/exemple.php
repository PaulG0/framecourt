<?php
/*
*exemple mail connection
*/
// Exemple d'utilisation
try {
    // Connexion IMAP
    $mailbox = new Mailbox('user@example.com', 'password');
    $mailbox->connectIMAP('imap.example.com');
    
    $emails = $mailbox->getEmails();
    foreach ($emails as $email) {
        echo "From: {$email->from}\n";
        echo "Subject: {$email->subject}\n";
        echo "Date: {$email->date}\n\n";
    }

    // Connexion POP3
    $mailbox->connectPOP3('pop3.example.com');
    
    // Connexion SMTP
    $mailbox->connectSMTP('smtp.example.com');
    
    $mailbox->disconnect();
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage();
}

/**
 * exemple globalCore
 */

 // Exemple d'utilisation
$globalCore = new GlobalCore();
$globalCore->includeAllFilesExceptCurrent(__DIR__);
$performance = $globalCore->analyzePerformance(function() {
    // Votre code ici
});
$memoryUsage = $globalCore->analyzeMemoryUsage();

// Optimisation de l'autoload
$globalCore->optimizeAutoload(BASE_DIR);
