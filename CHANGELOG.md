# Changelog — 299koEVO

## [v0.5.0] — 2026-12-04

### 🎨 Architecture CSS Universelle (µCSS 1.4.9) & Mode Sombre
- **Socle `--mu-*` unifié dans le Core** : intégration de `mucss.min.css` dans `@layer evo-framework`, suppression des feuilles mortes (`evo-core.css`, `ui-tokens.css`), et génération d'une couche de repli centralisée dans `ThemeCustomizer` pour garantir la disponibilité de tous les tokens `--mu-*` sans écraser les thèmes.
- **Personnalisation & Studio Admin** : amélioration du `ThemeCustomizer` et du studio plein écran HomeBuilder (`customizer-studio.js`, gestion des blocs via `BlockManager`).
- **Alignement complet des thèmes** (`Declic`, `CyberDark`, `AmbientGeek` + variantes, `DesktopOS`, `Ebene`, `Ignis`, `Vegetal`, `FerieNoel`, `SocialX`, `AdcomDigitale`, `MinimalCore`, `default`) :
  - Raccordement cohérent des variables `--mu-*` en modes Clair et Sombre.
  - Encapsulation des règles `@media (prefers-color-scheme: dark)` via `:where(...)` afin de respecter les bascules explicites et les réglages du Customizer.
  - Élimination complète des déclarations `!important` dans les feuilles de style des thèmes.
- **Alignement des plugins** (`homebuilder`, `lightstats`, `annonces`, `sondage`, `LiveChat`, `ProRdv`, `meteo`, etc.) sur les design tokens `--mu-*` et le mode sombre, et correction d'un échappement JS dans `galerie`.

### 🔒 Sécurité & Contrôle d'accès
- **Durcissement ACL & CSRF dans le Core** (`AccessPolicyEvaluator`, `Csrf`, `UsersManager`, contrôleurs d'administration et gestion des sessions/profils).
- **Durcissement des routes publiques et uploads** : protection stricte des accès propriétaires/gestionnaires, révocation immédiate des droits et validation HTTP/JSON cohérente.

### 🧩 Architecture Modulaire & Blocs
- Standardisation des blocs HomeBuilder (`AbstractBlockProvider`, `BlockProviderInterface`, `BlockRegistry`) sur l'ensemble des plugins Core et publics (`blog`, `annonces`, `ecommerce`, `faq`, `guestbook`, `meteo`, `newsletter`, `sondage`, `contact`).
- Enrichissement du `PublicResponse`, `RedirectResponse` et des templates système unifiés (`common/templates/public/`).

---

## [v0.4.5] — 2026-12-09

### ⚡ Performances & Cache applicatif (APCu / OPcache)
- **Cache du manifeste des thèmes (`Core.php`)** : mise en cache de `THEMES` et des `infos.json` dans `data/cache/core_themes.cache.php` (compatible OPcache, invalidation automatique sur `mtime`).
- **Cache du manifeste des plugins (`PluginsManager.php`, `Plugin.php`)** : mise en cache des métadonnées de tous les plugins dans `data/cache/core_plugins.cache.php` (supprime ~240 lectures JSON/disque par requête, invalidation automatique sur `mtime` / `savePluginConfig()` / `installPlugin()`).
- **Cache inter-requêtes des tables JSON (`JsonStorage.php`)** : cache **APCu** (ou `.cache.php` ≤ 512 Ko) avec invalidation immédiate sur `mtime` et `saveAll()`.
- **Cache inter-requêtes des lectures JSON directes (`Util::readJsonFile()`)** : cache **APCu** / `.cache.php` validé sur `mtime` et invalidé dans `writeJsonFile()` / `clearJsonCache()`.
- **Cache SQL versionné par table (`SqlStorage.php`)** : mise en cache des requêtes `find()`, `findAll()` et `count()` (APCu ou `.cache.php`, TTL 120 s) avec invalidation instantanée par numéro de version de table lors de `save()`, `delete()` et `commit()`.

#### 📊 Benchmarks mesurés (Avant → Après)
> **Conditions de mesure :** le benchmark **Local** a été mesuré en PHP CLI **sans OPcache ni APCu** (démontrant le gain du fallback `.cache.php` seul). Les benchmarks HTTPS (`299ko.flexcb.fr` et `vivre-bourges.fr`) ont été mesurés sur **PHP 8.4 FPM avec OPcache et APCu actifs**. Sur une machine où OPcache n'est pas encore activé, son activation apporte un gain supplémentaire sur le bytecode PHP.

| Environnement | OPcache / APCu | Mesure | Avant | Après | Gain |
| :--- | :---: | :--- | :---: | :---: | :---: |
| **Local (CLI)** | Non / Non | Boot PHP (`58` plugins, `16` thèmes) | `2653.97 ms` | **`65.35 ms`** | **~40× plus rapide** |
| **Local (FPM)** | Oui / Non | Accueil `/` HTTPS (warmup → à chaud) | `1.101 s` | **`0.111 s`** | **~10× plus rapide** |
| **`299ko.flexcb.fr`** | Oui / Oui | Accueil `/` HTTPS | `0.081 s` | **`0.065 s`** | **-20 %** |
| **`299ko.flexcb.fr`** | Oui / Oui | `/blog` HTTPS | `0.166 s` | **`0.069 s`** | **2,4× plus rapide** |
| **`vivre-bourges.fr`** | Oui / Oui | Recherche dynamique `/recherche?q=test` | `1.281 s` – `1.311 s` | **`0.483 s`** | **2,7× plus rapide (-63 %)** |
| **`vivre-bourges.fr`** | Oui / Oui | Accueil `/` HTTPS | `0.535 s` – `0.557 s` | **`0.390 s`** | **-27 %** |

> **Stacks matérielles des benchmarks (à titre indicatif) :**
> - **Local :** Intel Core i5-3210M (4 threads @ 2.50 GHz, ~2012) · 8 Go RAM · SSD SATA · Nginx + PHP 8.4.23 (CLI : sans OPcache ni APCu ; FPM : OPcache sans APCu)
> - **Prod (`299ko.flexcb.fr` & `vivre-bourges.fr`) :** AMD FX-8350 (8 cœurs, ~2012) · 19 Go RAM · SSD SATA · Nginx + PHP 8.4.27 FPM (OPcache + APCu)

### 🐛 Corrections
- **Liste des groupes (`GroupsAdminController::countUsersInGroup`)** : comptabilisation correcte des utilisateurs affectés à un groupe via `group_id` ou `role` (ID et slug).

---

## [v0.4.4] — 2026-12-08

### 🔒 Sécurité & Contrôle d'accès (ACL)
- **Attribution des groupes personnalisés (`GroupsAdminController`, `UsersAdminManagementController`, `AuthService`, `User`)** : génération d'IDs entiers séquentiels pour les nouveaux groupes et suppression du cast `(int)` sur `resolveGroupId()` / `getDefaultGroupId()`, empêchant qu'un groupe personnalisé dont l'ID hexadécimal commence par `1` n'attribue les droits Administrateur.
- **Édition des droits d'un groupe (`admin/templates/users/groupsedit.tpl`)** : correction de l'affichage des permissions cochées (remplacement de `{% SET ... = false %}` évalué comme vrai en PHP par une vérification `in_array()` stricte), permettant de décocher « Tous les droits » et de modifier les permissions sans réinitialisation visuelle.

### 🐛 Corrections & UX
- **Page de connexion (`UsersLoginController`, `common/template/users/login.tpl`)** : masquage du lien « Pas encore de compte ? » lorsque les inscriptions publiques sont désactivées (évite une erreur 404).

---

## [v0.4.3] — Précédente release
- Hook lien d'authentification en pied de page, badge de performance et améliorations diverses du Core.
