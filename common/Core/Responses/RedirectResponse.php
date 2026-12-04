<?php

namespace Core\Responses;

defined('ROOT') or exit('Access denied!');

/**
 * Standard HTTP Redirect Response for 299koEVO.
 * Eliminates direct header('location:...') and die() calls across controllers.
 */
class RedirectResponse extends Response
{
    protected string $url;
    protected int $statusCode;

    public function __construct(string $url, int $statusCode = 302)
    {
        parent::__construct();
        $this->url = $url;
        $this->statusCode = $statusCode;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function output(): string
    {
        if (!headers_sent()) {
            http_response_code($this->statusCode);
            header('Location: ' . $this->url);
        }
        return '';
    }
}

