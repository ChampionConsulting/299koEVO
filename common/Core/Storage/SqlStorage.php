<?php

namespace Core\Storage;

use Core\Interfaces\StorageInterface;
use Core\Interfaces\SqlDriverInterface;
use Core\Interfaces\SqlDialectInterface;

/**
 * Implémentation SQL du stockage.
 * Délègue l'exécution au SqlDriver et la syntaxe au SqlDialect.
 */
class SqlStorage implements StorageInterface
{
    private SqlDriverInterface $driver;
    private SqlDialectInterface $dialect;
    private string $table;
    private string $primaryKey;
    private array $mapping;
    private bool $inTransaction = false;

    public function __construct(SqlDriverInterface $driver, string $table, string $primaryKey = 'id', array $mapping = [])
    {
        $this->driver = $driver;
        $this->table = $table;
        $this->primaryKey = $primaryKey;
        $this->mapping = $mapping;

        // Résolution du dialecte via le driver
        $this->dialect = DialectResolver::resolve($driver->getDriverName());
    }

    public function beginTransaction(): bool
    {
        $ok = $this->driver->beginTransaction();
        if ($ok) {
            $this->inTransaction = true;
        }
        return $ok;
    }

    public function commit(): bool
    {
        $ok = $this->driver->commit();
        $this->inTransaction = false;
        $this->bumpTableVersion();
        return $ok;
    }

    public function rollBack(): bool
    {
        $ok = $this->driver->rollBack();
        $this->inTransaction = false;
        return $ok;
    }

    public function ensureTable(string $table, string $pk, array $schema, array $indexes = []): bool
    {
        // 1. Vérifier si la table existe
        $sql = $this->dialect->tableExists($table);
        $exists = $this->driver->query($sql);
        
        if (empty($exists)) {
            // Créer la table
            if (method_exists($this->dialect, 'getCreateTableSql')) {
                $sql = $this->dialect->getCreateTableSql($table, $pk, $schema, $indexes);
                return $this->driver->execute($sql);
            }
            return false;
        }

        // 2. Vérifier les colonnes manquantes (migration)
        $tableColumns = $this->getTableColumns();
        $missing = [];
        foreach ($schema as $col => $type) {
            $mappedCol = $this->map($col);
            if (!in_array($mappedCol, $tableColumns)) {
                $missing[$mappedCol] = $type;
            }
        }

        if (!empty($missing) && method_exists($this->dialect, 'getAlterTableSql')) {
            foreach ($missing as $col => $type) {
                $sql = $this->dialect->getAlterTableSql($table, $col, $type);
                $this->driver->execute($sql);
            }
            $this->columnsCache = null;
        }

        // 3. Vérifier les index
        if (!empty($indexes) && method_exists($this->dialect, 'getIndexSql')) {
            foreach ($indexes as $col) {
                try {
                    $sql = $this->dialect->getIndexSql($table, $this->map($col));
                    $this->driver->execute($sql);
                } catch (\Exception $e) {
                    // L'index existe déjà probablement, on ignore silencieusement ou on log
                    EmergencyLogger::log("SQL_INDEX_EXISTS: table=$table column=$col");
                }
            }
        }

        return true;
    }

    protected function map(string $key): string
    {
        return $this->mapping[$key] ?? $key;
    }

    private function q(string $identifier): string
    {
        $quote = $this->dialect->getName() === 'pgsql' ? '"' : '`';
        $clean = trim($identifier, "\"` \t\n\r\0\x0B");
        return $quote . str_replace($quote, $quote . $quote, $clean) . $quote;
    }

    private function normalizeValue(mixed $value): mixed
    {
        if (is_bool($value)) {
            return $value ? 1 : 0;
        }
        if (is_array($value) || is_object($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }
        return $value;
    }

    private function ensureColumnsForData(array $data): void
    {
        if (!method_exists($this->dialect, 'getAlterTableSql')) {
            return;
        }
        $tableColumns = $this->getTableColumns();
        if (empty($tableColumns)) {
            return;
        }
        $pkCol = $this->map($this->primaryKey);
        $added = false;
        foreach ($data as $key => $value) {
            if ($key === $this->primaryKey || !is_string($key) || $key === '') {
                continue;
            }
            $col = $this->map($key);
            if ($col === $pkCol || in_array($col, $tableColumns, true)) {
                continue;
            }
            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $col)) {
                continue;
            }
            $inferred = 'text';
            if (is_bool($value) || is_int($value)) {
                $inferred = 'int';
            } elseif (is_float($value)) {
                $inferred = 'float';
            }
            try {
                $this->driver->execute($this->dialect->getAlterTableSql($this->table, $col, $inferred));
                $tableColumns[] = $col;
                $added = true;
            } catch (\Throwable $e) {
                EmergencyLogger::log("SQL_AUTO_ALTER_ERROR: table={$this->table} col=$col error=" . $e->getMessage());
            }
        }
        if ($added) {
            $this->columnsCache = null;
        }
    }

    public function find(string $id): ?array
    {
        $cacheKey = 'find:' . $id;
        $cached = $this->sqlCacheGet($cacheKey);
        if ($cached !== null) {
            return $cached === false ? null : $cached;
        }
        $pk = $this->map($this->primaryKey);
        $sql = "SELECT * FROM {$this->q($this->table)} WHERE {$this->q($pk)} = :id LIMIT 1";
        $results = $this->driver->query($sql, [':id' => $id]);
        $row = $results[0] ?? null;
        $this->sqlCacheSet($cacheKey, $row ?? false);
        return $row;
    }

    public function findAll(array $criteria = []): array
    {
        // Integration Mode Test Admin
        $testMode = \Core\Auth\AdminTestMode::getInstance();
        if ($testMode->isActive()) {
            $countCacheKey = 'count:' . md5(serialize($criteria));
        $cachedCount = $this->sqlCacheGet($countCacheKey);
        if (is_int($cachedCount)) {
            return $cachedCount;
        }

        $conditions = $criteria['conditions'] ?? $criteria;
            // Transmettre la structure originelle des conditions
            $volatile = $testMode->simulateSelect($this->table, $conditions);
            if ($volatile !== null) {
                EmergencyLogger::log("SQL_VOLATILE_RESULT: table={$this->table} count=" . count($volatile));
                return $volatile;
            }
        }

        $sqlCacheKey = 'findAll:' . md5(serialize($criteria));
        $cachedRows = $this->sqlCacheGet($sqlCacheKey);
        if (is_array($cachedRows)) {
            return $cachedRows;
        }

        // Extract meta-criteria if wrapped, else use raw as conditions
        $countCacheKey = 'count:' . md5(serialize($criteria));
        $cachedCount = $this->sqlCacheGet($countCacheKey);
        if (is_int($cachedCount)) {
            return $cachedCount;
        }

        $conditions = $criteria['conditions'] ?? $criteria;
        $order = $criteria['order'] ?? [];
        $limit = $criteria['limit'] ?? null;
        $offset = $criteria['offset'] ?? null;
        $selectCols = $criteria['select'] ?? ['*'];

        $cols = implode(', ', array_map(fn($c) => $c === '*' ? '*' : $this->q($this->map((string) $c)), $selectCols));

        $where = [];
        $params = [];
        $idx = 0;

        foreach ($conditions as $k => $condition) {
            if (is_array($condition) && isset($condition['column'], $condition['operator']) && array_key_exists('value', $condition)) {
                $col = $this->q($this->map($condition['column']));
                $op = $condition['operator'];
                $opUpper = strtoupper(trim((string) $op));
                $val = $condition['value'];

                if ($opUpper === 'IS NULL' || ($opUpper === '=' && $val === null)) {
                    $where[] = "$col IS NULL";
                } elseif ($opUpper === 'IS NOT NULL' || (($opUpper === '!=' || $opUpper === '<>') && $val === null)) {
                    $where[] = "$col IS NOT NULL";
                } elseif ($opUpper === 'IN' && is_array($val)) {
                    if (empty($val)) {
                        $where[] = "1 = 0";
                    } else {
                        $inParams = [];
                        foreach (array_values($val) as $kVal => $vVal) {
                            $pName = ":p{$idx}_{$kVal}";
                            $inParams[] = $pName;
                            $params[$pName] = $vVal;
                        }
                        $where[] = "$col IN (" . implode(', ', $inParams) . ")";
                        $idx++;
                    }
                } else {
                    $paramName = ":p$idx";
                    $where[] = "$col $op $paramName";
                    $params[$paramName] = $val;
                    $idx++;
                }
            } else {
                // Fallback legacy behavior (associative array)
                if (is_numeric($k) && !is_array($condition))
                    continue;
                $key = $this->q(is_numeric($k) ? (string) $k : $this->map((string) $k));
                $val = $condition;

                if (is_array($val))
                    continue; // Skip unexpected nesting

                $where[] = "$key = :k$idx";
                $params[":k$idx"] = $val;
                $idx++;
            }
        }

        $whereClause = !empty($where) ? " WHERE " . implode(" AND ", $where) : "";

        $orderBy = "";
        if (!empty($order)) {
            $parts = array_map(function ($o) {
                $dir = strtoupper((string) ($o['direction'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
                return $this->q($this->map((string) $o['key'])) . " $dir";
            }, $order);
            $orderBy = " ORDER BY " . implode(", ", $parts);
        }

        $limitClause = "";
        if ($limit !== null) {
            $limitClause = $this->dialect->limit((int) $limit, (int) ($offset ?? 0));
        }

        $sql = "SELECT {$cols} FROM {$this->q($this->table)}{$whereClause}{$orderBy}{$limitClause}";

        $results = $this->driver->query($sql, $params);
        EmergencyLogger::log("SQL_RESULT: table={$this->table} count=" . count($results));
        $this->sqlCacheSet($sqlCacheKey, $results);

        return $results;
    }

    public function save(string $id, array $data): bool
    {
        // Integration Mode Test Admin
        $testMode = \Core\Auth\AdminTestMode::getInstance();
        if ($testMode->isActive()) {
            $testMode->addVolatileRow($this->table, $data);
            $testMode->recordSqlWrite("Simulated SAVE for {$this->table}", $data);
            return true;
        }

        $exists = ($id !== '') ? $this->find($id) : null;
        $this->ensureColumnsForData($data);
        $tableColumns = $this->getTableColumns();

        if ($exists) {
            $sets = [];
            $params = [];
            $pk = $this->map($this->primaryKey);
            $pIdx = 0;

            foreach ($data as $key => $value) {
                if ($key === $this->primaryKey)
                    continue;

                $col = $this->map($key);

                // On n'enregistre que si la colonne existe en DB
                if (in_array($col, $tableColumns, true)) {
                    $p = ":p_" . ($pIdx++);
                    $sets[] = "{$this->q($col)} = $p";
                    $params[$p] = $this->normalizeValue($value);
                }
            }

            if (empty($sets)) {
                return true;
            }

            $sql = "UPDATE {$this->q($this->table)} SET " . implode(", ", $sets) . " WHERE {$this->q($pk)} = :where_id";
            $params[':where_id'] = $id;

            $ok = $this->driver->execute($sql, $params);
            if ($ok) {
                $this->bumpTableVersion();
            }
            return $ok;
        } else {
            $data[$this->primaryKey] = $data[$this->primaryKey] ?? $id;
            $fields = [];
            $placeholders = [];
            $params = [];
            $pIdx = 0;

            foreach ($data as $k => $v) {
                $col = ($k === $this->primaryKey) ? $this->map($this->primaryKey) : $this->map((string) $k);

                // Skip PK if empty to allow AUTO_INCREMENT
                if ($k === $this->primaryKey && ($v === '' || $v === null)) {
                    continue;
                }

                if (in_array($col, $tableColumns, true)) {
                    $p = ":i_" . ($pIdx++);
                    $fields[] = $this->q($col);
                    $placeholders[] = $p;
                    $params[$p] = $this->normalizeValue($v);
                }
            }

            if (empty($fields))
                return true;

            $sql = "INSERT INTO {$this->q($this->table)} (" . implode(", ", $fields) . ") VALUES (" . implode(", ", $placeholders) . ")";

            EmergencyLogger::log("SQL_SAVE_INSERT: table={$this->table} id=$id");
            $ok = $this->driver->execute($sql, $params);
            if ($ok) {
                $this->bumpTableVersion();
            }
            return $ok;
        }
    }

    private ?array $columnsCache = null;
    private function getTableColumns(): array
    {
        if ($this->columnsCache !== null)
            return $this->columnsCache;

        try {
            $sql = $this->dialect->getColumnsSql($this->table);
            $results = $this->driver->query($sql);
            
            // Normalize column names based on driver
            $this->columnsCache = array_map(function($c) {
                // MySQL: Field, SQLite: name, PgSQL: Field (via alias)
                return $c['Field'] ?? $c['field'] ?? $c['name'] ?? '';
            }, $results);
            
            $this->columnsCache = array_filter($this->columnsCache);
        } catch (\Exception $e) {
            EmergencyLogger::log("SQL_COLUMNS_ERROR: table={$this->table} error=" . $e->getMessage());
            $this->columnsCache = [];
        }
        return $this->columnsCache;
    }

    public function delete(string $id): bool
    {
        $pk = $this->map($this->primaryKey);
        $sql = "DELETE FROM {$this->q($this->table)} WHERE {$this->q($pk)} = :id";
        $ok = $this->driver->execute($sql, [':id' => $id]);
        if ($ok) {
            $this->bumpTableVersion();
        }
        return $ok;
    }

    /**
     * Compte les enregistrements sans les charger en mémoire (SELECT COUNT(*)).
     * Utilisé par JsonActiveRecord::count() pour les models SQL.
     */
    public function count(array $criteria = []): int
    {
        // Test mode : simuler via les lignes volatiles
        $testMode = \Core\Auth\AdminTestMode::getInstance();
        if ($testMode->isActive()) {
            $countCacheKey = 'count:' . md5(serialize($criteria));
        $cachedCount = $this->sqlCacheGet($countCacheKey);
        if (is_int($cachedCount)) {
            return $cachedCount;
        }

        $conditions = $criteria['conditions'] ?? $criteria;
            $volatile = $testMode->simulateSelect($this->table, $conditions);
            if ($volatile !== null) {
                return count($volatile);
            }
        }

        $countCacheKey = 'count:' . md5(serialize($criteria));
        $cachedCount = $this->sqlCacheGet($countCacheKey);
        if (is_int($cachedCount)) {
            return $cachedCount;
        }

        $conditions = $criteria['conditions'] ?? $criteria;
        $where = [];
        $params = [];
        $idx = 0;

        foreach ($conditions as $k => $condition) {
            if (is_array($condition) && isset($condition['column'], $condition['operator']) && array_key_exists('value', $condition)) {
                $col = $this->q($this->map($condition['column']));
                $op  = $condition['operator'];
                $opUpper = strtoupper(trim((string) $op));
                $val = $condition['value'];
                if ($opUpper === 'IS NULL' || ($opUpper === '=' && $val === null)) {
                    $where[] = "$col IS NULL";
                } elseif ($opUpper === 'IS NOT NULL' || (($opUpper === '!=' || $opUpper === '<>') && $val === null)) {
                    $where[] = "$col IS NOT NULL";
                } elseif ($opUpper === 'IN' && is_array($val)) {
                    if (empty($val)) {
                        $where[] = "1 = 0";
                    } else {
                        $inParams = [];
                        foreach (array_values($val) as $kVal => $vVal) {
                            $pName = ":p{$idx}_{$kVal}";
                            $inParams[] = $pName;
                            $params[$pName] = $vVal;
                        }
                        $where[] = "$col IN (" . implode(', ', $inParams) . ")";
                        $idx++;
                    }
                } else {
                    $paramName = ":p$idx";
                    $where[] = "$col $op $paramName";
                    $params[$paramName] = $val;
                    $idx++;
                }
            }
        }

        $whereClause = !empty($where) ? " WHERE " . implode(" AND ", $where) : "";
        $sql = "SELECT COUNT(*) as cnt FROM {$this->q($this->table)}{$whereClause}";
        $results = $this->driver->query($sql, $params);
        $cnt = (int)($results[0]['cnt'] ?? 0);
        $this->sqlCacheSet($countCacheKey, $cnt);
        return $cnt;
    }

    private function getTableVersion(): string
    {
        $safeTable = preg_replace('/[^a-zA-Z0-9_-]/', '_', $this->table);
        if (function_exists('apcu_enabled') && apcu_enabled()) {
            $ver = apcu_fetch('299ko_sqlver_' . $safeTable, $hit);
            if ($hit) {
                return (string) $ver;
            }
            apcu_store('299ko_sqlver_' . $safeTable, '1', 86400);
            return '1';
        }
        if (defined('CACHE')) {
            $verFile = CACHE . 'sql_versions/' . $safeTable . '.ver';
            if (is_file($verFile)) {
                return trim((string) @file_get_contents($verFile)) ?: '1';
            }
            return '1';
        }
        return '1';
    }

    private function bumpTableVersion(): void
    {
        $safeTable = preg_replace('/[^a-zA-Z0-9_-]/', '_', $this->table);
        if (function_exists('apcu_enabled') && apcu_enabled()) {
            $ver = (string) ((int) $this->getTableVersion() + 1);
            @apcu_store('299ko_sqlver_' . $safeTable, $ver, 86400);
            return;
        }
        if (defined('CACHE')) {
            $dir = CACHE . 'sql_versions';
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $ver = (string) ((int) $this->getTableVersion() + 1);
            @file_put_contents($dir . '/' . $safeTable . '.ver', $ver, LOCK_EX);
        }
    }

    private function sqlCacheGet(string $subKey): mixed
    {
        if ($this->inTransaction) {
            return null;
        }
        $testMode = \Core\Auth\AdminTestMode::getInstance();
        if ($testMode->isActive()) {
            return null;
        }
        $safeTable = preg_replace('/[^a-zA-Z0-9_-]/', '_', $this->table);
        $ver = $this->getTableVersion();
        $fullKey = '299ko_sql_' . $safeTable . '_v' . $ver . '_' . md5($subKey);

        if (function_exists('apcu_enabled') && apcu_enabled()) {
            $val = apcu_fetch($fullKey, $hit);
            return $hit ? $val : null;
        }
        if (defined('CACHE')) {
            $file = CACHE . 'sql_cache/' . $fullKey . '.cache.php';
            if (is_file($file)) {
                $cached = @include $file;
                if (is_array($cached) && ($cached['exp'] ?? 0) >= time() && array_key_exists('val', $cached)) {
                    return $cached['val'];
                }
                @unlink($file);
            }
        }
        return null;
    }

    private function sqlCacheSet(string $subKey, mixed $value): void
    {
        if ($this->inTransaction) {
            return;
        }
        $testMode = \Core\Auth\AdminTestMode::getInstance();
        if ($testMode->isActive()) {
            return;
        }
        $safeTable = preg_replace('/[^a-zA-Z0-9_-]/', '_', $this->table);
        $ver = $this->getTableVersion();
        $fullKey = '299ko_sql_' . $safeTable . '_v' . $ver . '_' . md5($subKey);

        if (function_exists('apcu_enabled') && apcu_enabled()) {
            @apcu_store($fullKey, $value, 120);
            return;
        }
        if (defined('CACHE')) {
            $dir = CACHE . 'sql_cache';
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $payload = "<?php\nreturn " . var_export(['exp' => time() + 120, 'val' => $value], true) . ";\n";
            if (strlen($payload) <= 524288) {
                @file_put_contents($dir . '/' . $fullKey . '.cache.php', $payload, LOCK_EX);
            }
        }
    }
}

