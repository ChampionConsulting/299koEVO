<?php

namespace Core\Navigation;

/**
 * Cache dédié aux décisions de politiques d'accès.
 * Optimisé pour la performance avec un TTL court et l'invalidation par version.
 */
class PolicyCache
{
    private static ?PolicyCache $instance = null;
    private array $inMemoryCache = [];
    private string $cacheDir;
    private int $defaultTtl = 300; // 5 minutes par défaut

    private function __construct()
    {
        $this->cacheDir = DATA . 'cache' . DS . 'policies' . DS;
        if (!is_dir($this->cacheDir)) {
            @mkdir($this->cacheDir, 0755, true);
        }
    }

    public static function getInstance(): PolicyCache
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Récupère une décision du cache.
     */
    public function get(string $key): ?bool
    {
        // 1. Cache en mémoire (Request lifetime)
        if (array_key_exists($key, $this->inMemoryCache)) {
            return $this->inMemoryCache[$key];
        }

        // 2. Cache sur disque (Persistent)
        $file = $this->cacheDir . md5($key) . '.cache';
        if (is_file($file)) {
            $raw = @file_get_contents($file);
            $data = is_string($raw) ? json_decode($raw, true) : null;
            if (
                is_array($data)
                && array_key_exists('value', $data)
                && is_bool($data['value'])
                && isset($data['expiry'])
                && is_int($data['expiry'])
                && $data['expiry'] >= time()
            ) {
                $this->inMemoryCache[$key] = $data['value'];
                return $data['value'];
            }
            @unlink($file); // Expiré ou corrompu
        }

        return null;
    }

    /**
     * Sauvegarde une décision dans le cache.
     */
    public function set(string $key, bool $value, ?int $ttl = null): void
    {
        $ttl = $ttl ?? $this->defaultTtl;
        $this->inMemoryCache[$key] = $value;

        $file = $this->cacheDir . md5($key) . '.cache';
        $data = [
            'value' => $value,
            'expiry' => time() + $ttl,
            'created_at' => time()
        ];
        $tmpFile = $file . '.' . uniqid('', true) . '.tmp';
        if (@file_put_contents($tmpFile, json_encode($data), LOCK_EX) !== false) {
            @rename($tmpFile, $file);
        } else {
            @unlink($tmpFile);
        }
    }

    /**
     * Invalide tout le cache (ex: changement de version globale).
     */
    public function flush(): void
    {
        $this->inMemoryCache = [];
        $files = glob($this->cacheDir . '*.cache');
        foreach ($files as $file) {
            @unlink($file);
        }
    }

    /**
     * Invalide une entrée spécifique.
     */
    public function invalidate(string $key): void
    {
        unset($this->inMemoryCache[$key]);
        $file = $this->cacheDir . md5($key) . '.cache';
        if (file_exists($file)) {
            @unlink($file);
        }
    }
}
