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

## [v0.4.3] — Précédente release
- Hook lien d'authentification en pied de page, badge de performance et améliorations diverses du Core.
