<?php
namespace Standard;

/**
 * Classe Standard_statusCode
 * 
 * Cette classe fournit une liste de codes de statut HTTP avec leurs descriptions, 
 * et permet de gérer les réponses standard avec des codes et des messages adaptés.
 */
class Standard_statusCode
{
    /**
     * Liste des codes de statut HTTP et leurs descriptions.
     * Chaque clé représente un code HTTP et la valeur associée est la description textuelle.
     */
    public const STATUS_CODES = [
        // 1xx Informational
        100 => 'Continue',
        101 => 'Switching Protocols',
        102 => 'Processing',
        103 => 'Early Hints',

        // 2xx Success
        200 => 'OK',
        201 => 'Created',
        202 => 'Accepted',
        203 => 'Non-Authoritative Information',
        204 => 'No Content',
        205 => 'Reset Content',
        206 => 'Partial Content',
        207 => 'Multi-Status',
        208 => 'Already Reported',
        226 => 'IM Used',

        // 3xx Redirection
        300 => 'Multiple Choices',
        301 => 'Moved Permanently',
        302 => 'Found',
        303 => 'See Other',
        304 => 'Not Modified',
        305 => 'Use Proxy',
        306 => 'Switch Proxy',
        307 => 'Temporary Redirect',
        308 => 'Permanent Redirect',

        // 4xx Client Errors
        400 => 'Bad Request',
        401 => 'Unauthorized',
        402 => 'Payment Required',
        403 => 'Forbidden',
        404 => 'Not Found',
        405 => 'Method Not Allowed',
        406 => 'Not Acceptable',
        407 => 'Proxy Authentication Required',
        408 => 'Request Timeout',
        409 => 'Conflict',
        410 => 'Gone',
        411 => 'Length Required',
        412 => 'Precondition Failed',
        413 => 'Payload Too Large',
        414 => 'URI Too Long',
        415 => 'Unsupported Media Type',
        416 => 'Range Not Satisfiable',
        417 => 'Expectation Failed',
        418 => "I'm a teapot", // RFC 2324 / RFC 7168
        419 => 'Page Expired', // Laravel
        420 => 'Enhance Your Calm / Method Failure', // Twitter / Spring
        421 => 'Misdirected Request',
        422 => 'Unprocessable Entity',
        423 => 'Locked',
        424 => 'Failed Dependency',
        425 => 'Too Early',
        426 => 'Upgrade Required',
        428 => 'Precondition Required',
        429 => 'Too Many Requests',
        430 => 'Request Header Fields Too Large', // Shopify
        431 => 'Request Header Fields Too Large',
        440 => 'Login Time-out', // IIS
        444 => 'No Response', // Nginx
        449 => 'Retry With', // IIS
        450 => 'Blocked by Windows Parental Controls', // Microsoft
        451 => 'Unavailable For Legal Reasons',
        460 => 'Client Closed Connection Prematurely', // AWS ALB
        463 => 'X-Forwarded-For Header Limit Exceeded', // AWS ALB
        494 => 'Request Header Too Large', // Nginx
        495 => 'SSL Certificate Error', // Nginx
        496 => 'SSL Certificate Required', // Nginx
        497 => 'HTTP Request Sent to HTTPS Port', // Nginx
        498 => 'Invalid Token', // Esri
        499 => 'Client Closed Request / Token Required', // Nginx / Esri

        // 5xx Server Errors
        500 => 'Internal Server Error',
        501 => 'Not Implemented',
        502 => 'Bad Gateway',
        503 => 'Service Unavailable',
        504 => 'Gateway Timeout',
        505 => 'HTTP Version Not Supported',
        506 => 'Variant Also Negotiates',
        507 => 'Insufficient Storage',
        508 => 'Loop Detected',
        509 => 'Bandwidth Limit Exceeded', // Apache / cPanel
        510 => 'Not Extended',
        511 => 'Network Authentication Required',
        520 => 'Web Server Returned an Unknown Error', // Cloudflare
        521 => 'Web Server Is Down', // Cloudflare
        522 => 'Connection Timed Out', // Cloudflare
        523 => 'Origin Is Unreachable', // Cloudflare
        524 => 'A Timeout Occurred', // Cloudflare
        525 => 'SSL Handshake Failed', // Cloudflare
        526 => 'Invalid SSL Certificate', // Cloudflare
        527 => 'Railgun Error', // Cloudflare
        529 => 'Site is Overloaded', // Qualys
        530 => 'Site Frozen', // Pantheon
        541 => 'Application Response Error', // AWS
        561 => 'Unauthorized', // AWS ELB
        598 => 'Network Read Timeout Error', // Informational
        599 => 'Network Connect Timeout Error', // Informational

        // 6xx Pop-Culture & Cinema Easter Eggs
        600 => 'Unparseable Response Headers',
        601 => 'Ah Ah Ah! You Didn\'t Say The Magic Word', // Jurassic Park
        602 => 'I Am Your Father',                          // Star Wars
        603 => 'Houston, We Have A Problem',               // Apollo 13
        604 => 'May The Force Be With You',                 // Star Wars
        605 => 'To Infinity And Beyond',                    // Toy Story
        606 => 'There Is No Spoon',                         // The Matrix
        607 => 'You Shall Not Pass',                        // Le Seigneur des Anneaux
        608 => 'I\'ll Be Back',                             // Terminator
        609 => 'Great Scott! 1.21 Gigawatts Required',      // Retour vers le Futur
        610 => 'First Rule: You Do Not Talk About It',      // Fight Club
        611 => 'Say Hello To My Little Friend',             // Scarface
        612 => 'Elementary, My Dear Watson',                // Sherlock Holmes
        613 => 'Why So Serious?',                           // The Dark Knight
        614 => 'You Talking To Me?',                        // Taxi Driver
        615 => 'Winter Is Coming',                          // Game of Thrones
        616 => 'Beam Me Up, Scotty',                        // Star Trek
        617 => 'Red Pill Or Blue Pill?',                    // The Matrix
        618 => 'I\'m Sorry Dave, I\'m Afraid I Can\'t Do That', // 2001: L'Odyssée de l'espace
        619 => 'Hasta La Vista, Baby',                      // Terminator 2
        620 => 'There\'s No Place Like Home',               // Le Magicien d'Oz
        621 => 'It\'s A Trap!',                             // Star Wars: Le Retour du Jedi
        622 => 'E.T. Phone Home',                           // E.T.
        623 => 'Keep Your Friends Close, Enemies Closer',   // Le Parrain 2
        624 => 'Live Long And Prosper',                     // Star Trek
        625 => 'Wanna Play A Game?',                        // Saw
        626 => 'Clever Girl',                               // Jurassic Park
        627 => 'Execute Order 66',                          // Star Wars
        628 => 'Here\'s Johnny!',                           // Shining
        629 => 'Matrix Has You',                            // The Matrix
        630 => 'Forty-Two Is The Answer',                   // H2G2: Le Guide du voyageur galactique
        666 => 'Devil\'s Error / Evil Response',           // The Omen / Pop-culture
        699 => 'Server On Fire',                            // Humor

        // 7xx Developer & Humor Conventions
        701 => 'Meh',
        702 => 'Emacs',
        703 => 'Explosion',
        719 => 'I Am Not A Robot',
        720 => 'Unpossible',
        784 => 'Should Have Used Haskell',

        // 9xx Emergency & Critical Alerts
        911 => 'Emergency System Failure',                  // Urgent / Critical Error
        912 => 'Database Meltdown Imminent',
        999 => 'Critical System Breach Detected',           // Security Emergency
    ];

    private array $data;
    private int $code;
    private string $message;

    public function __construct(int $code = 200, array $data = [])
    {
        $this->data = $data;
        $this->code = $code;
        $this->message = $this->getDescription($code);
    }

    public function getDescription(int $code): string
    {
        return self::STATUS_CODES[$code] ?? 'Unknown Status Code';
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function getCode(): int
    {
        return $this->code;
    }

    public function getData(): array
    {
        return $this->data;
    }

    /**
     * Convertit l'objet en JSON pour une réponse HTTP.
     *
     * @return string La réponse JSON.
     */
    public function toJson(): string
    {
        return json_encode([
            'code' => $this->code,
            'message' => $this->message,
            'data' => $this->data
        ]);
    }
}
?>