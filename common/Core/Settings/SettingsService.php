<?php

namespace Core\Settings;

use Core\Settings\UpdaterManager;
use Core\Settings\ConfigManagerBackupsManager;
use Core\Settings\ConfigManagerBackup;
use Core\Lang;
use Core\Router\Router;
use Core\Auth\UsersManager;
use Utils\Show;
use Utils\Util;
use Core\Core;

/**
 * Provides core-level configuration utilities (updates, backups, warnings).
 */
defined('ROOT') or exit('Access denied!');

class SettingsService
{
    private string $settingsDir;
    private string $legacyDir;
    private string $cacheFile;
    private static bool $routesRegistered = false;
    private static bool $hooksRegistered = false;
    private static bool $installBadgeDisplayed = false;
    private static bool $updateBadgeDisplayed = false;
    private array $adminCss = [
        'templates/configmanager/admin.css',
    ];
    private array $adminJs = [
        'templates/configmanager/admin.js',
    ];
    private array $adminModules = [
        [
            'name' => 'configmanager',
            'label' => 'configmanager.name',
            'icon' => 'fa-solid fa-gear',
        ],
        [
            'name' => 'customizer',
            'label' => 'Personnaliser le thème',
            'icon' => 'fa-solid fa-palette',
        ],
        [
            'name' => 'storage',
            'label' => 'storage.name',
            'icon' => 'fa-solid fa-database',
        ],
        [
            'name' => 'backups',
            'label' => 'configmanager-backup-nav-title',
            'icon' => 'fa-solid fa-box-archive',
        ],
        [
            'name' => 'monitor',
            'label' => 'configmanager-monitor-nav-title',
            'icon' => 'fa-solid fa-chart-line',
        ],
        [
            'name' => 'workflows',
            'label' => 'configmanager-workflows-nav-title',
            'icon' => 'fa-solid fa-network-wired',
        ],
    ];

    public function __construct()
    {
        $this->settingsDir = DATA_CORE_SETTINGS;
        $this->legacyDir = DATA_PLUGIN . 'configmanager' . DS;
        $this->cacheFile = $this->settingsDir . 'cache.json';

        $this->bootstrapStorage();
        $this->registerHooks();
    }

    /**
     * Check whether install artifacts are still present on disk.
     */
    public function hasInstallArtifacts(): bool
    {
        $installFile = ROOT . 'install.php';
        $installCss = ROOT . 'install' . DS . 'install.css';
        return file_exists($installFile) || file_exists($installCss);
    }

    /**
     * Render a compact persistent topbar badge when install artifacts remain.
     */
    public function displayInstallBadge(): void
    {
        if (self::$installBadgeDisplayed || !$this->hasInstallArtifacts()) {
            return;
        }
        $user = UsersManager::getCurrentUser();
        if (!$user) {
            return;
        }
        $evaluator = \Core\Navigation\AccessPolicyEvaluator::getInstance();
        if (!$evaluator->isAdmin(new \Core\Navigation\ConditionContext($user))) {
            return;
        }
        self::$installBadgeDisplayed = true;

        $deleteUrl = Router::getInstance()->generate('configmanager-delete-install', ['token' => $user->token]);
        $label = Lang::get('configmanager-install-badge') ?: 'install.php non supprimé';
        $title = Lang::get('configmanager-install-badge-title') ?: "Le fichier install.php n'est pas supprimé — cliquez pour le supprimer";

        echo '<a class="adm-install-badge" href="' . htmlspecialchars($deleteUrl, ENT_QUOTES, 'UTF-8') . '" title="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '">'
            . '<i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>'
            . '<span>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>'
            . '</a>';
    }

    /**
     * Render a compact persistent topbar badge when a CMS update/patch is available.
     */
    public function displayUpdateBadge(): void
    {
        if (self::$updateBadgeDisplayed) {
            return;
        }
        $user = UsersManager::getCurrentUser();
        if (!$user) {
            return;
        }
        $evaluator = \Core\Navigation\AccessPolicyEvaluator::getInstance();
        if (!$evaluator->isAdmin(new \Core\Navigation\ConditionContext($user))) {
            return;
        }

        $cachedInfos = Util::readJsonFile($this->cacheFile);
        $nextVersion = $cachedInfos['nextVersion'] ?? false;
        if (!$nextVersion) {
            return;
        }
        self::$updateBadgeDisplayed = true;

        $isPatch = !empty($cachedInfos['isPatch']) || (bool) preg_match('/^[a-f0-9]{7,40}$/i', (string) $nextVersion);
        $updateUrl = Router::getInstance()->generate('configmanager-update', ['token' => $user->token]);

        if ($isPatch) {
            $shortCommit = substr((string) $nextVersion, 0, 7);
            $label = 'Correctif ' . $shortCommit;
            $title = 'Un correctif CMS est disponible (' . $shortCommit . '). Cliquez pour l\'appliquer.';
            echo '<a class="adm-install-badge adm-update-badge is-patch" href="' . htmlspecialchars($updateUrl, ENT_QUOTES, 'UTF-8') . '" title="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '">'
                . '<i class="fa-solid fa-shield-halved" aria-hidden="true"></i>'
                . '<span>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>'
                . '</a>';
        } else {
            $label = 'Màj v' . $nextVersion;
            $title = 'Une nouvelle version ' . $nextVersion . ' est disponible. Cliquez pour mettre à jour.';
            echo '<a class="adm-install-badge adm-update-badge is-update" href="' . htmlspecialchars($updateUrl, ENT_QUOTES, 'UTF-8') . '" title="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '">'
                . '<i class="fa-solid fa-cloud-arrow-down" aria-hidden="true"></i>'
                . '<span>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>'
                . '</a>';
        }
    }

    /**
     * Queue the install cleanup flash message once immediately after installation.
     */
    public function displayPostInstallWarningOnce(): void
    {
        if (empty($_SESSION['installOk'])) {
            return;
        }
        unset($_SESSION['installOk']);

        if (!$this->hasInstallArtifacts()) {
            return;
        }

        $user = UsersManager::getCurrentUser();
        $deleteUrl = Router::getInstance()->generate(
            'configmanager-delete-install',
            ['token' => $user ? $user->token : '']
        );

        Show::msg(
            '<span>' . Lang::get('configmanager-delete-install-msg') . '</span> '
            . '<a class="button msg-action-btn" href="' . htmlspecialchars($deleteUrl, ENT_QUOTES, 'UTF-8') . '">'
            . Lang::get('configmanager-delete-install') . '</a>',
            'warning'
        );
    }

    /**
     * Removes install.php if possible.
     */
    public function deleteInstallFile(): bool
    {
        $installFile = ROOT . 'install.php';
        $installCss = ROOT . 'install' . DS . 'install.css';
        $success = true;

        if (file_exists($installFile) && !@unlink($installFile)) {
            $success = false;
        }

        if (file_exists($installCss) && !@unlink($installCss)) {
            $success = false;
        }

        $installDir = ROOT . 'install';
        if (is_dir($installDir)) {
            $remaining = array_diff(scandir($installDir), ['.', '..']);
            if (empty($remaining)) {
                @rmdir($installDir);
            }
        }

        return $success;
    }

    /**
     * Checks for new versions using cache (every 5 minutes across all admin pages, 1 minute on configmanager).
     */
    public function checkNewVersion(): void
    {
        $cachedInfos = Util::readJsonFile($this->cacheFile);
        if (!is_array($cachedInfos)) {
            $cachedInfos = [];
        }
        $lastCheckUpdate = (int) ($cachedInfos['lastCheckUpdate'] ?? 0);
        $ttl = $this->isCurrentModule() ? 60 : 300;

        if ($lastCheckUpdate + $ttl < time()) {
            $nextVersion = $this->getNewVersion();
            $cachedInfos = Util::readJsonFile($this->cacheFile);
        } else {
            $nextVersion = $cachedInfos['nextVersion'] ?? false;
        }

        if ($nextVersion) {
            $lastNotified = $cachedInfos['lastNotifiedUpdate'] ?? null;
            if ($lastNotified !== (string) $nextVersion) {
                $this->displayNewVersion((string) $nextVersion);
                $this->notifyAdminsUpdate((string) $nextVersion);
                $cachedInfos['lastNotifiedUpdate'] = (string) $nextVersion;
                Util::writeJsonFile($this->cacheFile, $cachedInfos);
            }
        }
    }

    public function displayNewVersion(string $nextVersion): void
    {
        $updater = new UpdaterManager();
        $isPatch = (bool) preg_match('/^[a-f0-9]{7,40}$/i', $nextVersion);
        $token = UsersManager::getCurrentUser() ? UsersManager::getCurrentUser()->token : '';
        $updateUrl = Router::getInstance()->generate('configmanager-update', ['token' => $token]);

        if ($isPatch) {
            $shortCommit = substr($nextVersion, 0, 7);
            $msg = "<p><strong>[CORRECTIF / PATCH CMS DISPONIBLE]</strong> Un correctif de mise à jour pour le CMS est disponible (correctif <code>" . htmlspecialchars($shortCommit, ENT_QUOTES, 'UTF-8') . "</code>).</p>"
                . "<div style='text-align:center'><a class='button alert' href='" . htmlspecialchars($updateUrl, ENT_QUOTES, 'UTF-8') . "'>"
                . "<i class='fa-solid fa-shield-halved'></i> Appliquer le correctif</a></div>";
        } else {
            $msg = "<p>" . Lang::get('configmanager-update-msg', $nextVersion) . "</p>"
                . "<div style='text-align:center'><a class='button alert' href='" . htmlspecialchars($updateUrl, ENT_QUOTES, 'UTF-8') . "'>"
                . Lang::get('configmanager-update') . "</a></div>";
        }

        Show::msg($msg);
    }

    public function notifyAdminsUpdate(string $nextVersion): void
    {
        $pluginsManager = \Core\Plugin\PluginsManager::getInstance();
        $notifPlugin = $pluginsManager->getPlugin('notifications');
        if (!$notifPlugin || !$notifPlugin->getConfigVal('activate')) {
            return;
        }

        $notifManagerFile = PLUGINS . 'notifications/entities/NotificationManager.php';
        $notifEntityFile = PLUGINS . 'notifications/entities/Notification.php';
        if (!file_exists($notifManagerFile) || !file_exists($notifEntityFile)) {
            return;
        }

        try {
            require_once $notifEntityFile;
            require_once $notifManagerFile;

            if (!class_exists('\\Notifications\\Entities\\NotificationManager')) {
                return;
            }

            $manager = new \Notifications\Entities\NotificationManager();
            $isPatch = (bool) preg_match('/^[a-f0-9]{7,40}$/i', $nextVersion);
            $shortVersion = $isPatch ? substr($nextVersion, 0, 7) : $nextVersion;
            $title = $isPatch
                ? "Correctif CMS disponible (" . $shortVersion . ")"
                : "Nouvelle mise à jour CMS v" . $shortVersion;
            $message = $isPatch
                ? "Un correctif CMS est disponible. Cliquez pour l'appliquer."
                : "La version v" . $shortVersion . " est disponible pour votre CMS.";

            $users = UsersManager::getUsers();
            foreach ($users as $user) {
                $role = $user->role ?? ($user->attributes['role'] ?? '');
                if ($role === 'admin' || $role === 1 || $role === '1') {
                    $adminId = (int) ($user->id ?? ($user->attributes['id'] ?? 0));
                    if ($adminId > 0) {
                        $token = $user->token ?? '';
                        $link = Router::getInstance()->generate('configmanager-update', ['token' => $token]);
                        $manager->create(
                            $adminId,
                            'core_update',
                            'configmanager',
                            [
                                'title' => $title,
                                'message' => $message,
                                'url' => $link
                            ],
                            'core_update_' . $nextVersion
                        );
                    }
                }
            }
        } catch (\Throwable $e) {
            \Core\Core::getInstance()->getLogger()->error("SettingsService: notifyAdminsUpdate failed: " . $e->getMessage());
        }
    }

    public function getNewVersion()
    {
        $updaterManager = new UpdaterManager(true);
        $nextVersion = $updaterManager->getNextVersion();
        $cachedInfos = Util::readJsonFile($this->cacheFile);
        if (!is_array($cachedInfos)) {
            $cachedInfos = [];
        }
        $cachedInfos['lastVersion'] = $updaterManager->lastVersion;
        $cachedInfos['latestCommit'] = $updaterManager->latestCommit;
        $cachedInfos['nextVersion'] = $nextVersion;
        $cachedInfos['isPatch'] = (bool) preg_match('/^[a-f0-9]{7,40}$/i', (string) $nextVersion);
        $cachedInfos['lastCheckUpdate'] = time();
        Util::writeJsonFile($this->cacheFile, $cachedInfos);
        if ($nextVersion) {
            \Core\Core::getInstance()->getLogger()->info('Mise à jour trouvée : ' . $nextVersion . ($cachedInfos['isPatch'] ? ' (correctif/patch)' : ''));
        }
        return $nextVersion;
    }

    public function cacheFile(): string
    {
        return $this->cacheFile;
    }

    public function backupDirectory(): string
    {
        return $this->settingsDir;
    }

    /**
     * Create an automated pre-update safety snapshot.
     */
    public static function createAutoSnapshot(string $scope = 'core', string $context = 'pre-update'): ?string
    {
        @ini_set('max_execution_time', '180');
        @set_time_limit(180);

        $backupDir = DATA_CORE_SETTINGS;
        if (!is_dir($backupDir)) {
            @mkdir($backupDir, 0755, true);
        }

        $filename = $backupDir . 'backup-' . $context . '-' . date('Y-m-d-H-i-s') . '.zip';
        $ignore = [
            '/.*backup-.*\.zip/i',
            '/.*\.git.*/i',
            '/.*\.cache.*/i',
            '/data\/cache(\/.*)?$/i',
            '/.*\.sql(\.gz)?$/i',
            '/^backups(\/.*)?$/i',
        ];

        if ($scope === 'core') {
            $corePaths = ['admin', 'common', 'index.php'];
            if (is_file(ROOT . 'cli.php')) {
                $corePaths[] = 'cli.php';
            }
            $result = \Core\Storage\Zip::createZipFromPaths($corePaths, $filename, ROOT, $ignore);
            return $result ? $filename : null;
        }

        $targetFolder = ROOT;
        if ($scope === 'data') {
            $targetFolder = DATA;
        } elseif ($scope === 'code') {
            $ignore[] = '/^data\/.*/i';
        }

        $result = \Core\Storage\Zip::createZipFromFolder($targetFolder, $filename, $ignore);
        return $result ? $filename : null;
    }

    public function registerRoutes(Router $router): void
    {
        if (self::$routesRegistered) {
            return;
        }
        self::$routesRegistered = true;

        $router->map('GET', '/admin/configmanager[/?]', 'Core\Settings\Controllers\ConfigManagerAdminController#home', 'configmanager-admin');
        $router->map('POST', '/admin/configmanager/save', 'Core\Settings\Controllers\ConfigManagerAdminController#save', 'configmanager-admin-save');
        $router->map('GET', '/admin/configmanager/cacheclear/[a:token]', 'Core\Settings\Controllers\ConfigManagerAdminController#clearCache', 'configmanager-admin-cache-clear');
        $router->map('GET', '/admin/configmanager/update/[a:token]', 'Core\Settings\Controllers\ConfigManagerUpdateController#process', 'configmanager-update');
        $router->map('GET', '/admin/configmanager/update-manual/[a:token]', 'Core\Settings\Controllers\ConfigManagerUpdateController#processManual', 'configmanager-manual-update');
        $router->map('GET', '/admin/configmanager/check-update/[a:token]', 'Core\Settings\Controllers\ConfigManagerUpdateController#checkNow', 'configmanager-check-update');
        $router->map('GET|HEAD', '/admin/api/check-updates', 'Core\Settings\Controllers\ConfigManagerUpdateController#checkUpdatesAsync', 'configmanager-api-check-updates');
        $router->map('GET', '/admin/configmanager/delete-install/[a:token]', 'Core\Settings\Controllers\ConfigManagerAdminController#deleteInstall', 'configmanager-delete-install');
        $router->map('GET', '/admin/configmanager/backup[/?]', 'Core\Settings\Controllers\ConfigManagerBackupAdminController#home', 'configmanager-backup');
        $router->map('GET', '/admin/backups[/?]', 'Core\Settings\Controllers\ConfigManagerBackupAdminController#home', 'configmanager-backups-alias');
        $router->map('GET', '/admin/configmanager/create-backup/[a:token]?', 'Core\Settings\Controllers\ConfigManagerBackupAdminController#create', 'configmanager-create-backup');
        $router->map('GET', '/admin/configmanager/create-backup', 'Core\Settings\Controllers\ConfigManagerBackupAdminController#create', 'configmanager-create-backup-direct');
        $router->map('GET|POST', '/admin/configmanager/restore-backup/[a:token]', 'Core\Settings\Controllers\ConfigManagerBackupAdminController#restore', 'configmanager-restore-backup');
        $router->map('GET', '/admin/configmanager/dl-backup/[a:token]/[i:timestamp]', 'Core\Settings\Controllers\ConfigManagerBackupAdminController#download', 'configmanager-dl-backup');
        $router->map('POST', '/admin/configmanager/delete-backup', 'Core\Settings\Controllers\ConfigManagerBackupAdminController#delete', 'configmanager-delete-backup');
        $router->map('GET', '/admin/configmanager/report[/?]', 'Core\Settings\Controllers\ConfigManagerAdminController#report', 'configmanager-report');
        $router->map('POST', '/admin/configmanager/report/send', 'Core\Settings\Controllers\ConfigManagerAdminController#sendReport', 'configmanager-report-send');
        $router->map('GET', '/admin/configmanager/telemetry/force-sync/[a:token]', 'Core\Settings\Controllers\ConfigManagerAdminController#forceTelemetrySync', 'configmanager-telemetry-force-sync');

        // Storage Management
        $router->map('GET', '/admin/storage[/?]', 'Core\Storage\Controllers\StorageAdminController#home', 'storage-admin');
        $router->map('POST', '/admin/storage/save', 'Core\Storage\Controllers\StorageAdminController#save', 'storage-admin-save');
        $router->map('POST', '/admin/storage/save-db', 'Core\Storage\Controllers\StorageAdminController#saveDatabase', 'storage-admin-save-db');
        $router->map('POST', '/admin/storage/migrate', 'Core\Storage\Controllers\StorageAdminController#migrate', 'storage-admin-migrate');
        $router->map('POST', '/admin/storage/repair-data', 'Core\Storage\Controllers\StorageAdminController#repairData', 'storage-admin-repair');

        // Sovereign System Monitor & Telemetry
        $router->map('GET', '/admin/monitor[/?]', 'Core\Monitor\Controllers\SystemMonitorAdminController#home', 'monitor-admin');
        $router->map('POST', '/admin/monitor/reset', 'Core\Monitor\Controllers\SystemMonitorAdminController#reset', 'monitor-admin-reset');
        $router->map('GET', '/admin/api/monitor/metrics', 'Core\Monitor\Controllers\SystemMonitorAdminController#apiMetrics', 'monitor-admin-api');

        // Theme Customizer (No-Code Design Tokens)
        $router->map('GET', '/admin/customizer[/?]', 'Core\Appearance\Controllers\ThemeCustomizerAdminController#index', 'customizer-admin');
        $router->map('GET|POST', '/admin/customizer/save', 'Core\Appearance\Controllers\ThemeCustomizerAdminController#save', 'customizer-admin-save');
        $router->map('GET|POST', '/admin/customizer/reset', 'Core\Appearance\Controllers\ThemeCustomizerAdminController#reset', 'customizer-admin-reset');

        // Sovereign Workflow Automation Engine (No-Code)
        $router->map('GET', '/admin/workflows[/?]', 'Core\Workflow\Controllers\WorkflowAdminController#home', 'workflow-admin');
        $router->map('GET', '/admin/workflows/create[/?]', 'Core\Workflow\Controllers\WorkflowAdminController#edit', 'workflow-admin-create');
        $router->map('GET', '/admin/workflows/edit/[a:id]', 'Core\Workflow\Controllers\WorkflowAdminController#edit', 'workflow-admin-edit');
        $router->map('POST', '/admin/workflows/save', 'Core\Workflow\Controllers\WorkflowAdminController#save', 'workflow-admin-save');
        $router->map('POST', '/admin/workflows/delete/[a:id]', 'Core\Workflow\Controllers\WorkflowAdminController#delete', 'workflow-admin-delete');
        $router->map('POST', '/admin/workflows/toggle/[a:id]', 'Core\Workflow\Controllers\WorkflowAdminController#toggle', 'workflow-admin-toggle');
        $router->map('POST', '/admin/workflows/test[/?]', 'Core\Workflow\Controllers\WorkflowAdminController#test', 'workflow-admin-test');
        $router->map('POST', '/admin/workflows/clear-history', 'Core\Workflow\Controllers\WorkflowAdminController#clearHistory', 'workflow-admin-clear-history');
    }

    public function registerHooks(): void
    {
        if (self::$hooksRegistered) {
            return;
        }
        self::$hooksRegistered = true;

        $core = Core::getInstance();
        $core->addHook('adminTopbarBadges', function () {
            $this->displayInstallBadge();
            $this->displayUpdateBadge();
        });
        $core->addHook('adminHead', function () {
            $this->displayPostInstallWarningOnce();
        });
    }

    public function getAdminCssUrls(): array
    {
        if (!$this->isCurrentModule()) {
            return [];
        }
        return array_map(function ($path) {
            return Util::urlBuild('admin/' . ltrim($path, '/'));
        }, $this->adminCss);
    }

    public function getAdminJsUrls(): array
    {
        if (!$this->isCurrentModule()) {
            return [];
        }
        return array_map(function ($path) {
            return Util::urlBuild('admin/' . ltrim($path, '/'));
        }, $this->adminJs);
    }

    public function getAdminNavigationEntries(): array
    {
        $cachedInfos = Util::readJsonFile($this->cacheFile);
        $nextVersion = $cachedInfos['nextVersion'] ?? '';
        $isPatch = !empty($cachedInfos['isPatch']);
        $currentVersion = defined('VERSION') ? VERSION : '';
        
        $hasUpdate = false;
        if (!empty($nextVersion)) {
            if ($isPatch) {
                $updater = new UpdaterManager(false);
                $localCommit = $updater->getLocalCommit();
                $hasUpdate = ($localCommit === null || strtolower(substr($localCommit, 0, 7)) !== strtolower(substr((string) $nextVersion, 0, 7)));
            } else {
                $hasUpdate = version_compare((string) $nextVersion, $currentVersion, '>');
            }
        }

        $entries = [];
        foreach ($this->adminModules as $module) {
            $translated = Lang::get($module['label']);
            $entry = [
                'name' => $module['name'],
                'icon' => $module['icon'],
                'label' => ($translated !== '' && $translated !== $module['label']) ? $translated : $module['label'],
            ];
            if ($module['name'] === 'configmanager' && $hasUpdate) {
                $entry['hasUpdate'] = true;
                $entry['badge'] = $isPatch ? 'Patch' : ('v' . $nextVersion);
            }
            $entries[] = $entry;
        }
        return $entries;
    }

    public function isCoreAdminModule(string $name): bool
    {
        foreach ($this->adminModules as $module) {
            if ($module['name'] === $name) {
                return true;
            }
        }
        return false;
    }

    private function bootstrapStorage(): void
    {
        if (!is_dir($this->settingsDir)) {
            @mkdir($this->settingsDir, 0755, true);
        }

        // migrate cache
        if (!file_exists($this->cacheFile) && file_exists($this->legacyDir . 'cache.json')) {
            $payload = Util::readJsonFile($this->legacyDir . 'cache.json', true);
            Util::writeJsonFile($this->cacheFile, $payload);
        } elseif (!file_exists($this->cacheFile)) {
            Util::writeJsonFile($this->cacheFile, []);
        }

        // migrate backups
        if (is_dir($this->legacyDir)) {
            $files = scandir($this->legacyDir);
            foreach ($files as $file) {
                if (preg_match('/backup-.*\.zip/i', $file)) {
                    $source = $this->legacyDir . $file;
                    $dest = $this->settingsDir . $file;
                    if (!file_exists($dest)) {
                        @copy($source, $dest);
                    }
                }
            }
        }
    }

    protected function isCurrentModule(): bool
    {
        return Core::getInstance()->getPluginToCall() === 'configmanager';
    }
}


