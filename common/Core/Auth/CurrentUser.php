<?php

namespace Core\Auth;

use Core\Core;
use Core\Auth\UsersManager;

/**
 * Singleton représentant l'utilisateur actuel avec son contexte métier (SaaS).
 * 
 * Centralise les états : 
 * - Authentification (id, role)
 * - Métier (propriétaire, abonné, revendications)
 * - Gamification (points)
 */
class CurrentUser
{
    private static ?CurrentUser $instance = null;
    private ?User $user = null;
    
    private const CONTEXT_HIERARCHY = [
        'guest',        // non connecté
        'member',       // connecté, aucun claim
        'contributor',  // connecté, a contribué (avis/favs) mais pas owner
        'owner',        // claim validé, pas d'abo
        'premium',      // claim + abonnement actif
    ];

    // Cache structuré pour les données et le contexte
    private array $data = [];

    private bool $initialized = false;

    private function __construct()
    {
        $this->user = UsersManager::getCurrentUser();
        $this->data = self::defaultData($this->user !== null);
    }

    /**
     * Structure de données par défaut du contexte utilisateur.
     */
    private static function defaultData(bool $isLogged = false): array
    {
        return [
            'flags' => [
                'is_logged' => $isLogged,
                'is_owner' => false,
                'is_manager' => false,
                'is_subscriber' => false,
                'is_pilot' => false,
                'has_contributions' => false,
            ],
            'capabilities' => [
                'messaging' => false,
                'favorites' => false,
                'notifications' => false,
            ],
            'addons' => [],
            'claims' => [],
            'owned_pois' => [],
            'managed_pois' => [],
            'approved_claims' => [],
            'subscription' => null,
            'points' => 0,
        ];
    }

    /**
     * Instance du singleton
     */
    public static function get(): CurrentUser
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function getInstance(): CurrentUser
    {
        return self::get();
    }

    /**
     * Phase d'initialisation explicite (appelée après le boot des plugins)
     */
    public function initialize(bool $force = false): void
    {
        if (!$force && $this->initialized) {
            return;
        }

        // Re-fetch user and reset context cleanly if forced (simulation mode / user switch)
        if ($force) {
            $this->user = UsersManager::getCurrentUser();
            $this->data = self::defaultData($this->user !== null);
            $this->initialized = false;
        }

        if (!$this->isLogged()) {
            $this->initialized = true;
            return;
        }

        $core = Core::getInstance();
        
        // Collecte des données via le hook de filtre
        $collected = $core->callHook('user:collect-context-data', $this->data);
        if (is_array($collected)) {
            $this->data = $collected;
        }
        
        // Calcul automatique des drapeaux et capacités
        $this->calculateContext();
        
        $this->initialized = true;
    }

    private function calculateContext(): void
    {
        // Flags métier de base (distinction propriétaire principal / gestionnaire)
        $hasOwned = !empty($this->data['owned_pois'])
            || !empty($this->data['approved_claims'])
            || !empty($this->data['claims']);
        $this->data['flags']['is_owner'] = $hasOwned;
        $this->data['flags']['is_manager'] = !empty($this->data['managed_pois']);
        $this->data['flags']['is_subscriber'] = ($this->data['subscription'] !== null);
        
        // Les capacités peuvent être déduites des flags ou surchargées par les plugins
        if ($this->isLogged()) {
            $this->data['capabilities']['favorites'] = true;
            // Un contributeur a des points ou des avis (placeholder)
            if (($this->data['points'] ?? 0) > 0) {
                $this->data['flags']['has_contributions'] = true;
            }
        }
    }

    // --- API d'accès aux données ---

    public function isLogged(): bool
    {
        return $this->data['flags']['is_logged'];
    }

    public function id(): string|int|null
    {
        return $this->user ? $this->user->getId() : null;
    }

    public function username(): string
    {
        return $this->user ? $this->user->username() : 'Visitor';
    }

    public function role(): string
    {
        return $this->user ? $this->user->getRole() : 'guest';
    }

    public function isAdmin(): bool
    {
        if (!$this->isLogged() || $this->user === null) {
            return false;
        }
        if ($this->user->isSuperAdmin() || $this->role() === 'admin' || $this->role() === 'ADM') {
            return true;
        }
        $evaluator = \Core\Navigation\AccessPolicyEvaluator::getInstance();
        $ctx = new \Core\Navigation\ConditionContext($this->user);
        return $evaluator->isAdmin($ctx);
    }

    /**
     * L'utilisateur est-il propriétaire (au moins une fiche approuvée ou gérée) ?
     */
    public function isOwner(): bool
    {
        return !empty($this->data['flags']['is_owner']);
    }

    /**
     * L'utilisateur est-il propriétaire principal (au moins une fiche ou la fiche ciblée) ?
     */
    public function isPrimaryOwner(?int $poiId = null): bool
    {
        $owned = $this->ownedPois();
        if ($poiId !== null) {
            return in_array($poiId, $owned, true);
        }
        return !empty($owned);
    }

    /**
     * L'utilisateur est-il gestionnaire secondaire (au moins une fiche ou la fiche ciblée) ?
     */
    public function isManager(?int $poiId = null): bool
    {
        $managed = $this->managedPois();
        if ($poiId !== null) {
            return in_array($poiId, $managed, true);
        }
        return !empty($managed);
    }

    /**
     * L'utilisateur peut-il gérer le POI ciblé (propriétaire principal, claim approuvé ou gestionnaire actif) ?
     */
    public function canManagePoi(int $poiId): bool
    {
        if ($this->isAdmin()) {
            return true;
        }
        return in_array($poiId, $this->ownedPois(), true)
            || in_array($poiId, $this->managedPois(), true)
            || in_array($poiId, $this->approvedClaims(), true)
            || in_array($poiId, $this->claims(), true);
    }

    /**
     * L'utilisateur a-t-il le statut Pro Pilote (programme pilote, distinct de l'abonnement payant) ?
     */
    public function isPilot(): bool
    {
        if ($this->user && method_exists($this->user, 'isProPilote') && $this->user->isProPilote()) {
            return true;
        }
        return !empty($this->data['flags']['is_pilot']);
    }

    /**
     * L'utilisateur possède-t-il un abonnement commercial actif (hors statut pilote) ?
     */
    public function isSubscriber(): bool
    {
        return !empty($this->data['flags']['is_subscriber']);
    }

    /**
     * L'utilisateur dispose-t-il de droits premium effectifs (abonnement actif ou statut pilote) ?
     */
    public function hasPremiumAccess(): bool
    {
        return $this->isSubscriber() || $this->isPilot();
    }

    /**
     * Alias sémantique pour l'UI
     */
    public function isPremium(): bool
    {
        return $this->hasPremiumAccess();
    }

    public function hasClaims(): bool
    {
        return !empty($this->data['claims'])
            || !empty($this->data['owned_pois'])
            || !empty($this->data['approved_claims']);
    }

    public function claims(): array
    {
        return $this->data['claims'] ?? [];
    }

    public function ownedPois(): array
    {
        return array_map('intval', $this->data['owned_pois'] ?? []);
    }

    public function managedPois(): array
    {
        return array_map('intval', $this->data['managed_pois'] ?? []);
    }

    public function approvedClaims(): array
    {
        return array_map('intval', $this->data['approved_claims'] ?? []);
    }

    public function capability(string $name): bool
    {
        return $this->data['capabilities'][$name] ?? false;
    }

    /**
     * Vérifie les permissions via AccessPolicyEvaluator
     */
    public function can_access(string $resource): bool
    {
        $evaluator = \Core\Navigation\AccessPolicyEvaluator::getInstance();
        $ctx = new \Core\Navigation\ConditionContext($this->user);
        return $evaluator->canAccess(new \Core\Navigation\GenericResource($resource), $ctx);
    }

    /**
     * Alias de can_access pour la compatibilité
     */
    public function canAccess(string $resource): bool
    {
        return $this->can_access($resource);
    }

    public function hasAddon(string $name): bool
    {
        return isset($this->data['addons'][$name]) && $this->data['addons'][$name] === true;
    }

    public function points(): int
    {
        return $this->data['points'];
    }

    /**
     * Déterministique : retourne le niveau le plus élevé pour le contexte UI/CSS.
     * Priorité : Premium > Owner > Contributor > Member > Guest
     */
    public function uiContext(): string
    {
        $prefix = 'user-ctx-';

        if (!$this->isLogged()) {
            return $prefix . 'guest';
        }

        if ($this->isPremium()) {
            return $prefix . 'premium';
        }

        if ($this->isOwner()) {
            return $prefix . 'owner';
        }

        if ($this->data['flags']['has_contributions'] ?? false) {
            return $prefix . 'contributor';
        }

        return $prefix . 'member';
    }

    /**
     * Accès magique aux données brutes si nécessaire
     */
    public function __get($name)
    {
        if ($name === 'attributes') {
            return $this->attributes();
        }
        return $this->data[$name] ?? null;
    }

    /**
     * Attributs du profil de l'utilisateur connecté (ex: theme_preference).
     * Tableau vide pour un visiteur ou si le modèle n'en expose pas.
     */
    public function attributes(): array
    {
        if (!$this->user) {
            return [];
        }
        $attrs = $this->user->attributes ?? [];
        return is_array($attrs) ? $attrs : [];
    }
}
