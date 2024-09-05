<?php
namespace Core;


use Exception; // Assurez-vous d'inclure Exception si vous l'utilisez


class Mailbox
{
    private $mailbox;
    private $username;
    private $password;
    private $connection;




    

    public function __construct($username, $password)
    {
        $this->username = $username;
        $this->password = $password;
    }

    public function connectIMAP($host, $port = 993, $ssl = true)
    
    {
        $protocol = $ssl ? 'imap/ssl' : 'imap';
        $this->mailbox = sprintf("{%s:%d/%s}INBOX", $host, $port, $protocol);
        return $this->connect();
    }

    public function connectPOP3($host, $port = 995, $ssl = true)
    {
        $protocol = $ssl ? 'pop3/ssl' : 'pop3';
        $this->mailbox = sprintf("{%s:%d/%s}INBOX", $host, $port, $protocol);
        return $this->connect();
    }

    public function connectSMTP($host, $port = 465, $ssl = true)
    {
        $protocol = $ssl ? 'smtp/ssl' : 'smtp';
        $this->mailbox = sprintf("{%s:%d/%s}", $host, $port, $protocol);
        return $this->connect();
    }

    private function connect()
    {
        $this->connection = imap_open($this->mailbox, $this->username, $this->password);
        if (!$this->connection) {
            throw new Exception('Cannot connect to mailbox: ' . imap_last_error());
        }
        return $this->connection;
    }

    public function getEmails($folder = 'INBOX')
    {
        $emails = imap_search($this->connection, 'ALL', SE_UID, $folder);
        $result = [];
        if ($emails) {
            foreach ($emails as $emailUID) {
                $overview = imap_fetch_overview($this->connection, $emailUID, FT_UID);
                $result[] = $overview[0];
            }
        }
        return $result;
    }

    public function getEmailBody($emailUID)
    {
        $body = imap_fetchbody($this->connection, $emailUID, 1, FT_UID);
        if (!$body) {
            throw new Exception('Cannot fetch email body: ' . imap_last_error());
        }
        return $body;
    }

    public function deleteEmail($emailUID)
    {
        if (!imap_delete($this->connection, $emailUID, FT_UID)) {
            throw new Exception('Cannot delete email: ' . imap_last_error());
        }
        imap_expunge($this->connection);
    }

    public function moveEmail($emailUID, $folder)
    {
        if (!imap_mail_move($this->connection, $emailUID, $folder, CP_UID)) {
            throw new Exception('Cannot move email: ' . imap_last_error());
        }
        imap_expunge($this->connection);
    }

    public function sendEmail($to, $subject, $message, $headers = '')
    {
        if (!mail($to, $subject, $message, $headers)) {
            throw new Exception('Cannot send email.');
        }
    }

    public function disconnect()
    {
        imap_close($this->connection);
    }
}