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
    const STATUS_CODES = [
        100 => 'Continue',
        101 => 'Switching Protocols',
        102 => 'Processing',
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
        300 => 'Multiple Choices',
        301 => 'Moved Permanently',
        302 => 'Found',
        303 => 'See Other',
        304 => 'Not Modified',
        305 => 'Use Proxy',
        306 => '(Unused)',
        307 => 'Temporary Redirect',
        308 => 'Permanent Redirect',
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
        418 => "I'm a teapot",
        421 => 'Misdirected Request',
        422 => 'Unprocessable Entity',
        423 => 'Locked',
        424 => 'Failed Dependency',
        425 => 'Too Early',
        426 => 'Upgrade Required',
        428 => 'Precondition Required',
        429 => 'Too Many Requests',
        431 => 'Request Header Fields Too Large',
        451 => 'Unavailable For Legal Reasons',
        500 => 'Internal Server Error',
        501 => 'Not Implemented',
        502 => 'Bad Gateway',
        503 => 'Service Unavailable',
        504 => 'Gateway Timeout',
        505 => 'HTTP Version Not Supported',
        506 => 'Variant Also Negotiates',
        507 => 'Insufficient Storage',
        508 => 'Loop Detected',
        510 => 'Not Extended',
        511 => 'Network Authentication Required',
    ];

    /**
     * @var array $data Données à inclure dans la réponse.
     */
    private Array $data;

    /**
     * @var int $code Code HTTP de la réponse.
     */
    private Int $code;

    /**
     * @var string $message Description du code HTTP.
     */
    private String $message;

    /**
     * Constructeur de la classe.
     * Initialise les données, le code et génère le message associé au code HTTP.
     * 
     * @param array $data Données à inclure dans la réponse.
     * @param int $code (optionnel) Le code HTTP, par défaut 200 (OK).
     */
    public function __construct(Array $data, Int $code = 200)
    {
        $this->data = $data;                     // Stocke les données fournies.
        $this->code = $code;                     // Stocke le code HTTP fourni.
        $this->message = $this->getDescription($code);  // Obtient la description du code HTTP.
    }

    /**
     * Récupère la description associée à un code HTTP.
     * Si le code n'est pas défini dans la constante STATUS_CODES, renvoie 'Unknown Status Code'.
     * 
     * @param int $code Le code HTTP pour lequel récupérer la description.
     * @return string La description du code HTTP ou 'Unknown Status Code'.
     */
    public function getDescription(Int $code)
    {
        return self::STATUS_CODES[$code] ?? 'Unknown Status Code';  // Renvoie la description ou 'Unknown'.
    }

    /**
     * Récupère le message (description) associé au code HTTP actuel.
     * 
     * @return string Le message correspondant au code HTTP.
     */
    public function getMessage()
    {
        return $this->message;  // Retourne la description du code HTTP.
    }

    /**
     * Récupère le code HTTP actuel de la réponse.
     * 
     * @return int Le code HTTP actuel.
     */
    public function getCode()
    {
        return $this->code;  // Retourne le code HTTP.
    }

    /**
     * Récupère les données associées à la réponse.
     * 
     * @return array Les données associées à la réponse.
     */
    public function getData()
    {
        return $this->data;  // Retourne les données de la réponse.
    }
}

?>
