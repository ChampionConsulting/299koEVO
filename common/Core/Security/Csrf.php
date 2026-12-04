<?php

namespace Core\Security;

/**
 * Minimal, framework-agnostic CSRF manager.
 *
 * Usage:
 * Csrf::start();
 * $token = Csrf::token();
 * Csrf::validate($providedToken) // boolean
 */
class Csrf
{
    private const SESSION_KEY = '_csrf_token';
    private const SESSION_TIME = '_csrf_time';
    public const DEFAULT_TTL = 7200; // 2 heures

    /**
     * Ensure session started, without coupling to any framework.
     */
    public static function start(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        if (!isset($_SESSION[self::SESSION_KEY])) {
            self::regenerate();
        }
    }

    /**
     * Check if current CSRF token has exceeded its TTL.
     */
    public static function isExpired(int $ttl = self::DEFAULT_TTL): bool
    {
        if ($ttl <= 0) {
            return false;
        }
        $issuedAt = $_SESSION[self::SESSION_TIME] ?? null;
        if (!is_int($issuedAt) && !is_numeric($issuedAt)) {
            return true;
        }
        return (time() - (int)$issuedAt) > $ttl;
    }

    /**
     * Get current token, generate one if missing or expired.
     */
    public static function token(int $ttl = self::DEFAULT_TTL): string
    {
        self::start();
        if (self::isExpired($ttl)) {
            self::regenerate();
        }
        return (string)($_SESSION[self::SESSION_KEY] ?? '');
    }

    /**
     * Regenerate token (rotate).
     */
    public static function regenerate(): void
    {
        $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        $_SESSION[self::SESSION_TIME] = time();
    }

    /**
     * Validate a provided token and enforce expiration.
     */
    public static function validate(?string $providedToken, bool $rotateOnSuccess = true, int $ttl = self::DEFAULT_TTL): bool
    {
        self::start();
        if (self::isExpired($ttl)) {
            self::regenerate();
            return false;
        }
        $valid = is_string($providedToken)
            && hash_equals($_SESSION[self::SESSION_KEY] ?? '', $providedToken);
        if ($valid && $rotateOnSuccess) {
            self::regenerate();
        }
        return $valid;
    }

    /**
     * Alias for validate(), allowing check() calls without rotating token by default.
     */
    public static function check(?string $providedToken, bool $rotateOnSuccess = false, int $ttl = self::DEFAULT_TTL): bool
    {
        return self::validate($providedToken, $rotateOnSuccess, $ttl);
    }

    public static function hiddenField(): string
    {
        $token = self::token();
        $safeToken = htmlspecialchars($token, ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="_csrf" value="' . $safeToken . '">';
    }
}

