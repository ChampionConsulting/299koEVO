<?php

namespace Core\Extensions;

use Core\Core;
use Core\Plugin\PluginsManager;
use ZipArchive;

defined('ROOT') or exit('Access denied!');

/**
 * PluginInspector - Inspecteur statique de sécurité, de structure et de conformité des extensions 299ko.
 * 
 * Analyse en profondeur les plugins et thèmes (répertoires ou archives ZIP) :
 * - Validité des métadonnées (infos.json, slug, dépendances, compatibilité core)
 * - Analyse statique de sécurité du code PHP (fonctions proscrites, eval, exec, traversal)
 * - Conformité CSRF des formulaires et contrôleurs
 * - Détection des hooks enregistrés et consommés
 * - Calcul d'un score de santé et rapport détaillé
 * 
 * @package 299Ko EVO
 */
class PluginInspector
{
    public const SEVERITY_CRITICAL = 'critical';
    public const SEVERITY_WARNING  = 'warning';
    public const SEVERITY_INFO     = 'info';

    public const STATUS_PASSED    = 'passed';
    public const STATUS_WARNING   = 'warning';
    public const STATUS_DANGEROUS = 'dangerous';

    /**
     * Fonctions PHP hautement dangereuses proscrites dans les extensions
     */
    protected static array $proscribedFunctions = [  
	'exec'          => 'Execution of arbitrary system commands', 
	'shell_exec'    => 'Execution of arbitrary shell commands',
	'system'        => 'Direct execution of system commands',   
	'passthru'      => 'Direct passing of commands to standard output', 
	'proc_open'     => 'Opening of arbitrary system processes',       
	'popen'         => 'Opening of streams to external processes',   
	'pcntl_exec'    => 'Execution of a system binary via pcntl',     
	'eval'          => 'Dynamic evaluation of arbitrary PHP code',   
	'create_function' => 'Dynamic creation of deprecated and vulnerable functions',
    ];

    /**
     * Fichiers ou motifs sensibles interdits d'accès direct
     */
    protected static array $forbiddenPatterns = [  
	'/\.env\b/i' => 'Attempting to read the environment file .env',
	'/data\/core\/key\.php/i' => 'Attempting to access the main encryption key key.php',  
	'/\.git\b/i' => 'Attempting to access the version control repository .git',
    ];

    /**
     * Inspecte un plugin installé par son slug
     */
    public function inspectInstalled(string $slug, string $type = 'plugin'): array
    {
        $baseDir = ($type === 'theme') ? THEMES : PLUGINS;
        $targetDir = rtrim($baseDir, '/\\') . DIRECTORY_SEPARATOR . $slug;

        if (!is_dir($targetDir)) {
            return $this->buildFailureReport($slug, "The folder for the extension '{$slug}' does not exist in {$baseDir}.");
        }

        return $this->inspectDirectory($targetDir, $type, $slug);
    }

    /**
     * Inspecte tous les plugins installés et renvoie un rapport synthétique
     */
    public function inspectAllInstalled(string $type = 'plugin'): array
    {
        $baseDir = ($type === 'theme') ? THEMES : PLUGINS;
        $reports = [];
        $summary = [
            'total'     => 0,
            'passed'    => 0,
            'warning'   => 0,
            'dangerous' => 0,
            'average_score' => 0,
        ];

        $totalScore = 0;
        $items = @scandir($baseDir) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..' || str_starts_with($item, '.')) {
                continue;
            }
            $itemPath = $baseDir . $item;
            if (is_dir($itemPath)) {
                $report = $this->inspectDirectory($itemPath, $type, $item);
                $reports[$item] = $report;
                $summary['total']++;
                $summary[$report['status']]++;
                $totalScore += $report['score'];
            }
        }

        if ($summary['total'] > 0) {
            $summary['average_score'] = round($totalScore / $summary['total'], 1);
        }

        return [
            'summary' => $summary,
            'reports' => $reports,
        ];
    }

    /**
     * Inspecte une archive ZIP avant son extraction
     */
    public function inspectZip(string $zipPath, string $type = 'plugin'): array
    {
        if (!is_file($zipPath) || !is_readable($zipPath)) {
            return $this->buildFailureReport(basename($zipPath), "The ZIP file cannot be found or is unreadable.");
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            return $this->buildFailureReport(basename($zipPath), "Unable to open the ZIP archive(fichier corrompu).");
        }

        // Création d'un dossier temporaire isolé
        $tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . '299ko_inspect_' . bin2hex(random_bytes(8));
        @mkdir($tmpDir, 0755, true);

        try {
            $zip->extractTo($tmpDir);
            $zip->close();

            // Détecter la racine du plugin dans le ZIP (parfois encapsulé dans un sous-dossier)
            $targetDir = $tmpDir;
            $subItems = array_values(array_diff(@scandir($tmpDir) ?: [], ['.', '..']));
            if (count($subItems) === 1 && is_dir($tmpDir . DIRECTORY_SEPARATOR . $subItems[0])) {
                $targetDir = $tmpDir . DIRECTORY_SEPARATOR . $subItems[0];
            }

            $detectedSlug = basename($targetDir);
            $report = $this->inspectDirectory($targetDir, $type, $detectedSlug);
            $report['source'] = 'zip';
            $report['zip_name'] = basename($zipPath);

            return $report;
        } finally {
            $this->recursiveDelete($tmpDir);
        }
    }

    /**
     * Inspecte un dossier d'extension
     */
    public function inspectDirectory(string $dir, string $type = 'plugin', ?string $expectedSlug = null): array
    {
        $dir = rtrim($dir, '/\\');
        $slug = $expectedSlug ?: basename($dir);

        $report = [
            'slug'          => $slug,
            'type'          => $type,
            'path'          => $dir,
            'status'        => self::STATUS_PASSED,
            'score'         => 100,
            'analyzed_at'   => time(),
            'metadata'      => [],
            'files_stats'   => [
            'total_files' => 0,
            'php_files'   => 0,
            'tpl_files'   => 0,
            'css_files'   => 0,
            'js_files'    => 0,
            'total_lines' => 0,
            'size_bytes'  => 0,
            'size_formatted' => '0 B',
            ],
            'issues'        => [
                self::SEVERITY_CRITICAL => [],
                self::SEVERITY_WARNING  => [],
                self::SEVERITY_INFO     => [],
            ],
            'hooks'         => [
            'registered' => [],
            'called'     => [],
            ],
            'security'      => [
            'csrf_compliant' => true,
            'clean_syntax'   => true,
            'safe_functions' => true,
            ],
        ];

        // 1. Analyse des métadonnées (infos.json)
        $this->analyzeMetadata($dir, $slug, $type, $report);

        // 2. Scan récursif des fichiers et du code source
        $this->scanDirectoryFiles($dir, $report);

        // 3. Calcul du score et de l'état global
        $critCount = count($report['issues'][self::SEVERITY_CRITICAL]);
        $warnCount = count($report['issues'][self::SEVERITY_WARNING]);
        $infoCount = count($report['issues'][self::SEVERITY_INFO]);

        $score = 100 - ($critCount * 35) - ($warnCount * 10) - ($infoCount * 1);
        $report['score'] = max(0, min(100, $score));

        if ($critCount > 0) {
            $report['status'] = self::STATUS_DANGEROUS;
        } elseif ($warnCount > 0 || $report['score'] < 80) {
            $report['status'] = self::STATUS_WARNING;
        } else {
            $report['status'] = self::STATUS_PASSED;
        }

        $report['files_stats']['size_formatted'] = $this->formatBytes($report['files_stats']['size_bytes']);
        $report['hooks']['registered'] = array_values(array_unique($report['hooks']['registered']));
        $report['hooks']['called'] = array_values(array_unique($report['hooks']['called']));

        return $report;
    }

    /**
     * Analyse la structure et infos.json
     */
    protected function analyzeMetadata(string $dir, string $slug, string $type, array &$report): void
    {
        $infosPath = $dir . DIRECTORY_SEPARATOR . 'infos.json';
        if (!file_exists($infosPath)) {
            $infosPath = $dir . DIRECTORY_SEPARATOR . 'param' . DIRECTORY_SEPARATOR . 'infos.json';
        }

        if (!file_exists($infosPath)) {
            $this->addIssue($report, self::SEVERITY_CRITICAL, 'Metadata file infos.json is missing.');
            return;
        }

        $content = @file_get_contents($infosPath);
        $json = json_decode($content, true);
        if (!is_array($json)) {
            $this->addIssue($report, self::SEVERITY_CRITICAL, 'The infos.json file contains invalid or malformed JSON.');
            return;
        }

        $report['metadata'] = $json;

        // Validation des champs requis
        $requiredFields = ['name', 'version', 'description'];
        foreach ($requiredFields as $field) {
            if (empty($json[$field])) {
                $this->addIssue($report, self::SEVERITY_WARNING, "Required field '{$field}' is missing or empty in infos.json.");
            }
        }
        if (empty($json['author']) && empty($json['authorEmail']) && empty($json['authorWebsite'])) {
            $this->addIssue($report, self::SEVERITY_WARNING, "Author identification field ('author' or 'authorEmail') missing in infos.json.");
        }

        // Vérification de la correspondance du slug ou du nom
        $declaredSlug = !empty($json['slug']) ? trim($json['slug']) : trim($json['name'] ?? '');
        if (!empty($declaredSlug) && strtolower($declaredSlug) !== strtolower($slug)) {
            $this->addIssue($report, self::SEVERITY_WARNING, "Identifier discrepancy: the folder is called '{$slug}' while infos.json declares '{$declaredSlug}'.");
        }

        // Vérification de la version (format semver)
        if (!empty($json['version'])) {
            if (!preg_match('/^\d+\.\d+(\.\d+)?([a-zA-Z0-9_\-\.]+)?$/', (string)$json['version'])) {
                $this->addIssue($report, self::SEVERITY_WARNING, "The version format '{$json['version']}' does not comply with the semantic standard.");
            }
        }

        // Compatibilité Core
        $coreVersion = defined('VERSION') ? VERSION : '0.3.5';
        if (!empty($json['minCoreVersion'])) {
            if (version_compare($coreVersion, $json['minCoreVersion'], '<')) {
                $this->addIssue($report, self::SEVERITY_WARNING, "This extension requires the Core v{$json['minCoreVersion']} minimum (actuel : v{$coreVersion}).");
            }
        }
        if (!empty($json['maxCoreVersion'])) {
            if (version_compare($coreVersion, $json['maxCoreVersion'], '>')) {
                $this->addIssue($report, self::SEVERITY_WARNING, "This extension declares maximum compatibility up to the Core v{$json['maxCoreVersion']} (actuel : v{$coreVersion}).");
            }
        }

        // Vérification de la classe principale (pour plugins)
        if ($type === 'plugin') {
            $mainClassFile = $dir . DIRECTORY_SEPARATOR . $slug . '.php';
            if (!file_exists($mainClassFile)) {
                // Recherche insensible à la casse
                $foundClass = false;
                foreach (scandir($dir) ?: [] as $file) {
                    if (strcasecmp($file, $slug . '.php') === 0) {
                        $foundClass = true;
                        if ($file !== $slug . '.php') {
                            $this->addIssue($report, self::SEVERITY_WARNING, "Inconsistent case: the main file is called '{$file}' instead of '{$slug}.php'.");
                        }
                        break;
                    }
                }
                if (!$foundClass) {
                    $this->addIssue($report, self::SEVERITY_CRITICAL, "Fichier PHP principal du plugin '{$slug}.php' introuvable.");
                }
            }
        } elseif ($type === 'theme') {
            if (!file_exists($dir . DIRECTORY_SEPARATOR . 'layout.tpl')) {
                $this->addIssue($report, self::SEVERITY_CRITICAL, "Main template file 'layout.tpl' not found for this theme.");
            }
            if (!file_exists($dir . DIRECTORY_SEPARATOR . 'styles.css')) {
                $this->addIssue($report, self::SEVERITY_WARNING, "Main stylesheet 'styles.css' not found for this theme.");
            }
        }
    }

    /**
     * Parcours et analyse tous les fichiers du module
     */
    protected function scanDirectoryFiles(string $dir, array &$report): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS | \FilesystemIterator::FOLLOW_SYMLINKS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        $hasForm = false;
        $hasCsrfToken = false;

        foreach ($iterator as $fileInfo) {
            if ($fileInfo->isDir()) {
                continue;
            }

            $filePath = $fileInfo->getPathname();
            $relativePath = ltrim(substr($filePath, strlen($dir)), '/\\');
            $ext = strtolower($fileInfo->getExtension());
            $size = $fileInfo->getSize();

            $report['files_stats']['total_files']++;
            $report['files_stats']['size_bytes'] += $size;

            if ($ext === 'php') {
                $report['files_stats']['php_files']++;
                $this->analyzePhpFile($filePath, $relativePath, $report);
            } elseif ($ext === 'tpl' || $ext === 'html') {
                $report['files_stats']['tpl_files']++;
                $this->analyzeTemplateFile($filePath, $relativePath, $report, $hasForm, $hasCsrfToken);
            } elseif ($ext === 'css') {
                $report['files_stats']['css_files']++;
            } elseif ($ext === 'js') {
                $report['files_stats']['js_files']++;
            }

            // Compter les lignes de code pour les fichiers texte
            if (in_array($ext, ['php', 'tpl', 'html', 'css', 'js', 'json', 'sql', 'md'], true) && $size < 2000000) {
                $lines = @file($filePath);
                if (is_array($lines)) {
                    $report['files_stats']['total_lines'] += count($lines);
                }
            }
        }

        // Vérification de cohérence CSRF globale
        if ($hasForm && !$hasCsrfToken) {
            $report['security']['csrf_compliant'] = false;
            $this->addIssue($report, self::SEVERITY_WARNING, "POST forms were detected with no apparent sign of CSRF protection (tokenField manquant).");
        }
    }

    /**
     * Analyse statique approfondie d'un fichier PHP
     */
    protected function analyzePhpFile(string $filePath, string $relativePath, array &$report): void
    {
        $content = @file_get_contents($filePath);
        if ($content === false) {
            return;
        }

        // 1. Validation de la syntaxe PHP via token_get_all
        try {
            $tokens = @token_get_all($content, TOKEN_PARSE);
        } catch (\ParseError $e) {
            $report['security']['clean_syntax'] = false;
            $this->addIssue($report, self::SEVERITY_CRITICAL, "PHP syntax error in {$relativePath} on line {$e->getLine()}: {$e->getMessage()}");
            return;
        }

        // 2. Scan AST / Tokens pour fonctions proscrites
        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            $token = $tokens[$i];

            // Détection de 'eval' (qui est T_EVAL)
            if (is_array($token) && $token[0] === T_EVAL) {
                $line = $token[2];
                $report['security']['safe_functions'] = false;
                $this->addIssue($report, self::SEVERITY_CRITICAL, "Prohibited critical function 'eval()' detected in {$relativePath} on line {$line}.");
            }

            // Détection des appels de fonction T_STRING
            if (is_array($token) && $token[0] === T_STRING) {
                $funcName = strtolower($token[1]);
                $line = $token[2];

                // Vérifier si le token précédent n'est pas -> ou :: ou function
                $prevIndex = $this->getPreviousMeaningfulTokenIndex($tokens, $i);
                $isMethodCallOrDef = false;
                if ($prevIndex !== null && is_array($tokens[$prevIndex])) {
                    $prevType = $tokens[$prevIndex][0];
                    if ($prevType === T_OBJECT_OPERATOR || $prevType === T_NULLSAFE_OBJECT_OPERATOR || $prevType === T_PAAMAYIM_NEKUDOTAYIM || $prevType === T_FUNCTION) {
                        $isMethodCallOrDef = true;
                    }
                }

                // Vérifier si le token suivant est une parenthèse ouvrante '('
                $nextIndex = $this->getNextMeaningfulTokenIndex($tokens, $i);
                $isCall = ($nextIndex !== null && $tokens[$nextIndex] === '(');

                if ($isCall) {
                    if (!$isMethodCallOrDef && isset(self::$proscribedFunctions[$funcName])) {
                        $desc = self::$proscribedFunctions[$funcName];
                        $report['security']['safe_functions'] = false;
                        $this->addIssue($report, self::SEVERITY_CRITICAL, "Prohibited function '{$funcName}()' detected in {$relativePath} on line {$line} ({$desc}).");
                    }

                    // Détection des hooks enregistrés : $core->addHook(...) ou addHook(...)
                    if ($funcName === 'addhook') {
                        $hookName = $this->extractFirstStringArgument($tokens, $nextIndex);
                        if ($hookName !== null) {
                            $report['hooks']['registered'][] = $hookName;
                        }
                    }

                    // Détection des hooks appelés : $core->callHook(...) ou callHook(...)
                    if ($funcName === 'callhook') {
                        $hookName = $this->extractFirstStringArgument($tokens, $nextIndex);
                        if ($hookName !== null) {
                            $report['hooks']['called'][] = $hookName;
                        }
                    }
                }
            }
        }

        // 3. Détection de motifs suspects (Regex)
        foreach (self::$forbiddenPatterns as $pattern => $msg) {
            if (preg_match($pattern, $content)) {
                $this->addIssue($report, self::SEVERITY_WARNING, "{$msg} dans {$relativePath}.");
            }
        }

        // Traversée de répertoires suspecte dans des includes
        if (preg_match('/(?:include|require)(?:_once)?\s*[\(\s][^\;]*\.\.[\/\\\\]/i', $content)) {
            $this->addIssue($report, self::SEVERITY_WARNING, "Suspicious use of '../' in an include/require directive in {$relativePath}.");
        }
    }

    /**
     * Analyse statique d'un fichier Template (.tpl)
     */
    protected function analyzeTemplateFile(string $filePath, string $relativePath, array &$report, bool &$hasForm, bool &$hasCsrfToken): void
    {
        $content = @file_get_contents($filePath);
        if ($content === false) {
            return;
        }

        // Détection de formulaire POST
        if (preg_match('/<form\b[^>]*\bmethod=[\'"]post[\'"]/i', $content)) {
            $hasForm = true;
            if (str_contains($content, 'tokenField') || str_contains($content, 'csrf_token') || str_contains($content, 'token')) {
                $hasCsrfToken = true;
            } else {
                $this->addIssue($report, self::SEVERITY_WARNING, "POST form without a visible tokenField in the template {$relativePath}.");
            }
        }

        // Détection des hooks insérés dans les templates : {% HOOK.xxx %}
        if (preg_match_all('/\{%\s*HOOK\.([a-zA-Z0-9_\-:]+)/i', $content, $matches)) {
            foreach ($matches[1] as $hook) {
                $report['hooks']['called'][] = $hook;
            }
        }
    }

    /**
     * Extrait le premier argument chaîne d'un appel de fonction
     */
    protected function extractFirstStringArgument(array $tokens, int $openParenIndex): ?string
    {
        $count = count($tokens);
        for ($i = $openParenIndex + 1; $i < $count; $i++) {
            $tok = $tokens[$i];
            if ($tok === ')' || $tok === ';') {
                break;
            }
            if (is_array($tok) && $tok[0] === T_CONSTANT_ENCAPSED_STRING) {
                return trim($tok[1], "'\"");
            }
        }
        return null;
    }

    protected function getPreviousMeaningfulTokenIndex(array $tokens, int $currentIndex): ?int
    {
        for ($i = $currentIndex - 1; $i >= 0; $i--) {
            if (is_array($tokens[$i])) {
                if ($tokens[$i][0] === T_WHITESPACE || $tokens[$i][0] === T_COMMENT || $tokens[$i][0] === T_DOC_COMMENT) {
                    continue;
                }
            }
            return $i;
        }
        return null;
    }

    protected function getNextMeaningfulTokenIndex(array $tokens, int $currentIndex): ?int
    {
        $count = count($tokens);
        for ($i = $currentIndex + 1; $i < $count; $i++) {
            if (is_array($tokens[$i])) {
                if ($tokens[$i][0] === T_WHITESPACE || $tokens[$i][0] === T_COMMENT || $tokens[$i][0] === T_DOC_COMMENT) {
                    continue;
                }
            }
            return $i;
        }
        return null;
    }

    protected function addIssue(array &$report, string $severity, string $message): void
    {
        $report['issues'][$severity][] = $message;
    }

    protected function buildFailureReport(string $slug, string $error): array
    {
        return [
            'slug'        => $slug,
            'type'        => 'unknown',
            'status'      => self::STATUS_DANGEROUS,
            'score'       => 0,
            'analyzed_at' => time(),
            'error'       => $error,
            'issues'      => [
                self::SEVERITY_CRITICAL => [$error],
                self::SEVERITY_WARNING  => [],
                self::SEVERITY_INFO     => [],
            ],
            'metadata'    => [],
            'files_stats' => ['total_files' => 0, 'size_formatted' => '0 B'],
            'hooks'       => ['registered' => [], 'called' => []],
            'security'    => ['csrf_compliant' => false, 'clean_syntax' => false, 'safe_functions' => false],
        ];
    }

    protected function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));
        return round($bytes, $precision) . ' ' . $units[$pow];
    }

    protected function recursiveDelete(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $files = array_diff(scandir($dir) ?: [], ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . DIRECTORY_SEPARATOR . $file;
            is_dir($path) ? $this->recursiveDelete($path) : @unlink($path);
        }
        @rmdir($dir);
    }
}

