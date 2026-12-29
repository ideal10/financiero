<?php

require_once __DIR__ . '/DbDialect.php';

class SchemaHelper
{
    /** @var PDO */
    private $pdo;
    /** @var DbDialect */
    private $dialect;

    public function __construct(PDO $pdo, DbDialect $dialect = null)
    {
        $this->pdo = $pdo;
        $this->dialect = $dialect ?: new DbDialect($pdo);
    }

    public function dialect(): DbDialect
    {
        return $this->dialect;
    }

    // =========================================================================
    // INSPECCIÓN DE ESQUEMA (PORTABLE)
    // =========================================================================

    public function tableExists(string $table): bool
    {
        switch ($this->dialect->driver()) {
            case 'sqlite':
                $st = $this->pdo->prepare("SELECT 1 FROM sqlite_master WHERE type IN ('table','view') AND name = ?");
                $st->execute([$table]);
                return (bool)$st->fetchColumn();
            case 'pgsql':
                $st = $this->pdo->prepare("SELECT 1 FROM information_schema.tables WHERE table_schema = current_schema() AND table_name = ?");
                $st->execute([$table]);
                return (bool)$st->fetchColumn();
            case 'sqlsrv':
                $st = $this->pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_NAME = ?");
                $st->execute([$table]);
                return (bool)$st->fetchColumn();
            default:
                $st = $this->pdo->prepare("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
                $st->execute([$table]);
                return (bool)$st->fetchColumn();
        }
    }

    public function columnExists(string $table, string $column): bool
    {
        if (!$this->tableExists($table)) {
            return false;
        }

        switch ($this->dialect->driver()) {
            case 'sqlite':
                $cols = $this->pdo->query('PRAGMA table_info(' . $this->dialect->quoteId($table) . ')')->fetchAll(PDO::FETCH_ASSOC);
                return in_array($column, array_column($cols, 'name'), true);
            case 'pgsql':
                $st = $this->pdo->prepare("SELECT 1 FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = ? AND column_name = ?");
                $st->execute([$table, $column]);
                return (bool)$st->fetchColumn();
            case 'sqlsrv':
                $st = $this->pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = ? AND COLUMN_NAME = ?");
                $st->execute([$table, $column]);
                return (bool)$st->fetchColumn();
            default:
                $st = $this->pdo->prepare("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
                $st->execute([$table, $column]);
                return (bool)$st->fetchColumn();
        }
    }

    public function indexExists(string $table, string $indexName): bool
    {
        if (!$this->tableExists($table)) {
            return false;
        }

        switch ($this->dialect->driver()) {
            case 'sqlite':
                $rows = $this->pdo->query('PRAGMA index_list(' . $this->dialect->quoteId($table) . ')')->fetchAll(PDO::FETCH_ASSOC);
                return in_array($indexName, array_column($rows, 'name'), true);
            case 'pgsql':
                $st = $this->pdo->prepare("SELECT 1 FROM pg_indexes WHERE schemaname = current_schema() AND tablename = ? AND indexname = ?");
                $st->execute([$table, $indexName]);
                return (bool)$st->fetchColumn();
            case 'sqlsrv':
                $st = $this->pdo->prepare("SELECT 1 FROM sys.indexes WHERE object_id = OBJECT_ID(?) AND name = ?");
                $st->execute([$table, $indexName]);
                return (bool)$st->fetchColumn();
            default:
                $st = $this->pdo->prepare("SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?");
                $st->execute([$table, $indexName]);
                return (bool)$st->fetchColumn();
        }
    }

    public function foreignKeyExists(string $table, string $constraintName): bool
    {
        if (!$this->tableExists($table)) {
            return false;
        }

        switch ($this->dialect->driver()) {
            case 'sqlite':
                return false; // SQLite no expone nombres de FK por PRAGMA estándar
            case 'pgsql':
                $st = $this->pdo->prepare("SELECT 1 FROM information_schema.table_constraints WHERE table_schema = current_schema() AND table_name = ? AND constraint_name = ? AND constraint_type = 'FOREIGN KEY'");
                $st->execute([$table, $constraintName]);
                return (bool)$st->fetchColumn();
            case 'sqlsrv':
                $st = $this->pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = 'FOREIGN KEY'");
                $st->execute([$table, $constraintName]);
                return (bool)$st->fetchColumn();
            default:
                $st = $this->pdo->prepare("SELECT 1 FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = 'FOREIGN KEY'");
                $st->execute([$table, $constraintName]);
                return (bool)$st->fetchColumn();
        }
    }

    /**
     * Retorna las tablas faltantes de una lista de dependencias.
     *
     * @param string[] $tables
     * @return string[]
     */
    public function missingTables(array $tables): array
    {
        $missing = [];
        foreach (array_unique($tables) as $t) {
            if (!$this->tableExists($t)) {
                $missing[] = $t;
            }
        }
        return $missing;
    }

    // =========================================================================
    // TABLAS (CREATE / DROP / RENAME)
    // =========================================================================

    /**
     * Crea una tabla de forma idempotente y portable entre motores.
     *
     * @param string $table
     * @param array  $columns  Mapa ['col' => 'SQL def'] o ['col' => ['type' => 'string', 'length' => 100, ...]]
     * @param array  $options  Opcional:
     *                         - primary: string|string[] (si no se usó ['type' => 'id'])
     *                         - uniques: array ['uq_name' => ['col1', ...]]
     *                         - indexes: array ['idx_name' => ['col1', ...]]
     *                         - foreignKeys: array [['name' => 'fk_x', 'columns' => ['a'], 'references' => 't2', 'on' => ['id'], 'onDelete' => 'RESTRICT', 'onUpdate' => 'RESTRICT']]
     *                         - engine: string (solo MySQL/MariaDB, defecto InnoDB)
     *                         - charset: string (solo MySQL/MariaDB, defecto utf8mb4)
     *                         - collation: string (solo MySQL/MariaDB, defecto utf8mb4_unicode_ci)
     */
    public function createTableIfNotExists(string $table, array $columns, array $options = []): void
    {
        if ($this->tableExists($table)) {
            return;
        }

        $defs = [];
        foreach ($columns as $colName => $spec) {
            $defs[] = $this->dialect->quoteId($colName) . ' ' . $this->compileColumnDefinition($spec);
        }

        if (!empty($options['primary'])) {
            $pkCols = is_array($options['primary']) ? $options['primary'] : [$options['primary']];
            $quotedPk = array_map([$this->dialect, 'quoteId'], $pkCols);
            $defs[] = 'PRIMARY KEY (' . implode(', ', $quotedPk) . ')';
        }

        if (!empty($options['foreignKeys']) && is_array($options['foreignKeys'])) {
            foreach ($options['foreignKeys'] as $fk) {
                $fkCols = array_map([$this->dialect, 'quoteId'], (array)$fk['columns']);
                $refCols = array_map([$this->dialect, 'quoteId'], (array)$fk['on']);
                $refTable = $this->dialect->quoteId($fk['references']);
                $onDelete = strtoupper($fk['onDelete'] ?? 'RESTRICT');
                $onUpdate = strtoupper($fk['onUpdate'] ?? 'RESTRICT');
                $constraintPrefix = !empty($fk['name'])
                    ? 'CONSTRAINT ' . $this->dialect->quoteId($fk['name']) . ' '
                    : '';
                $defs[] = "{$constraintPrefix}FOREIGN KEY (" . implode(', ', $fkCols) . ") REFERENCES {$refTable} (" . implode(', ', $refCols) . ") ON DELETE {$onDelete} ON UPDATE {$onUpdate}";
            }
        }

        $t = $this->dialect->quoteId($table);
        $suffix = '';
        if ($this->dialect->isMysqlFamily()) {
            $engine = $options['engine'] ?? 'InnoDB';
            $charset = $options['charset'] ?? 'utf8mb4';
            $collation = $options['collation'] ?? 'utf8mb4_unicode_ci';
            $suffix = " ENGINE={$engine} DEFAULT CHARSET={$charset} COLLATE={$collation}";
        }

        $sql = "CREATE TABLE {$t} (\n    " . implode(",\n    ", $defs) . "\n){$suffix}";
        $this->pdo->exec($sql);

        if (!empty($options['uniques']) && is_array($options['uniques'])) {
            foreach ($options['uniques'] as $idxName => $cols) {
                $this->addIndexIfNotExists($table, $idxName, (array)$cols, true);
            }
        }

        if (!empty($options['indexes']) && is_array($options['indexes'])) {
            foreach ($options['indexes'] as $idxName => $cols) {
                $this->addIndexIfNotExists($table, $idxName, (array)$cols, false);
            }
        }
    }

    public function dropTableIfExists(string $table): void
    {
        if (!$this->tableExists($table)) {
            return;
        }
        $t = $this->dialect->quoteId($table);
        $this->pdo->exec("DROP TABLE {$t}");
    }

    public function renameTable(string $from, string $to): void
    {
        if (!$this->tableExists($from) || $this->tableExists($to)) {
            return;
        }

        switch ($this->dialect->driver()) {
            case 'mysql':
                $this->pdo->exec('RENAME TABLE ' . $this->dialect->quoteId($from) . ' TO ' . $this->dialect->quoteId($to));
                break;
            case 'sqlsrv':
                $st = $this->pdo->prepare('EXEC sp_rename ?, ?');
                $st->execute([$from, $to]);
                break;
            default: // pgsql, sqlite
                $this->pdo->exec('ALTER TABLE ' . $this->dialect->quoteId($from) . ' RENAME TO ' . $this->dialect->quoteId($to));
        }
    }

    // =========================================================================
    // COLUMNAS (ADD / CHANGE / MODIFY / RENAME / DROP)
    // =========================================================================

    /**
     * Agrega una columna de forma idempotente y portable entre motores.
     *
     * @param string       $table
     * @param string       $column
     * @param string|array $definition   Definición SQL o arreglo portable ['type' => ...]
     * @param string|null  $afterColumn  Solo aplica en MySQL/MariaDB
     */
    public function addColumnIfNotExists(string $table, string $column, $definition, string $afterColumn = null): void
    {
        if (!$this->tableExists($table) || $this->columnExists($table, $column)) {
            return;
        }

        $t = $this->dialect->quoteId($table);
        $c = $this->dialect->quoteId($column);
        $defSql = $this->compileColumnDefinition($definition);
        $afterSql = '';

        if ($afterColumn !== null && $this->dialect->isMysqlFamily() && $this->columnExists($table, $afterColumn)) {
            $afterSql = ' AFTER ' . $this->dialect->quoteId($afterColumn);
        }

        $sql = $this->dialect->driver() === 'sqlsrv'
            ? "ALTER TABLE {$t} ADD {$c} {$defSql}"
            : "ALTER TABLE {$t} ADD COLUMN {$c} {$defSql}{$afterSql}";

        $this->pdo->exec($sql);
    }

    /**
     * Reemplazo portable e idempotente de `ALTER TABLE ... CHANGE old_col new_col <def>`.
     * Permite renombrar y/o cambiar tipo, longitud, nulabilidad o valor por defecto.
     *
     * Recomendación multi-motor: pasar $definition como arreglo portable, p.ej.:
     *   ['type' => 'string', 'length' => 100, 'nullable' => false, 'default' => '']
     *
     * @param string       $table
     * @param string       $oldColumn
     * @param string       $newColumn
     * @param string|array $definition
     */
    public function changeColumn(string $table, string $oldColumn, string $newColumn, $definition): void
    {
        if (!$this->tableExists($table)) {
            return;
        }

        $oldExists = $this->columnExists($table, $oldColumn);
        $newExists = $this->columnExists($table, $newColumn);

        // Si ya fue renombrada previamente, operar sobre $newColumn (idempotencia).
        if (!$oldExists && $oldColumn !== $newColumn && $newExists) {
            $oldColumn = $newColumn;
            $oldExists = true;
        }
        if (!$oldExists) {
            return;
        }

        $t = $this->dialect->quoteId($table);
        $oldQ = $this->dialect->quoteId($oldColumn);
        $newQ = $this->dialect->quoteId($newColumn);
        $driver = $this->dialect->driver();

        if ($driver === 'mysql') {
            $defSql = $this->compileColumnDefinition($definition);
            $this->pdo->exec("ALTER TABLE {$t} CHANGE COLUMN {$oldQ} {$newQ} {$defSql}");
            return;
        }

        // En PostgreSQL, SQL Server y SQLite primero se renombra (si aplica) y luego se ajusta el tipo.
        if ($oldColumn !== $newColumn && !$newExists) {
            if ($driver === 'sqlsrv') {
                $st = $this->pdo->prepare("EXEC sp_rename ?, ?, 'COLUMN'");
                $st->execute(["{$table}.{$oldColumn}", $newColumn]);
            } else {
                $this->pdo->exec("ALTER TABLE {$t} RENAME COLUMN {$oldQ} TO {$newQ}");
            }
        }

        if ($driver === 'pgsql') {
            $this->alterColumnPostgres($table, $newColumn, $definition);
            return;
        }

        if ($driver === 'sqlsrv') {
            $this->alterColumnSqlServer($table, $newColumn, $definition);
            return;
        }

        // SQLite no soporta ALTER COLUMN para cambiar tipo/nulabilidad en caliente (solo RENAME COLUMN).
        if ($driver === 'sqlite' && $oldColumn === $newColumn) {
            throw new RuntimeException(
                "SQLite no soporta modificar el tipo de la columna '{$table}.{$newColumn}' en caliente; requiere recrear la tabla."
            );
        }
    }

    /**
     * Atajo portable de `MODIFY COLUMN` / `CHANGE col col <def>` cuando no se cambia el nombre.
     *
     * @param string       $table
     * @param string       $column
     * @param string|array $definition
     */
    public function modifyColumn(string $table, string $column, $definition): void
    {
        $this->changeColumn($table, $column, $column, $definition);
    }

    /**
     * Renombra una columna de forma idempotente.
     * En MySQL < 8.0 / MariaDB < 10.5.2 requiere pasar $mysqlDefinition.
     *
     * @param string            $table
     * @param string            $oldColumn
     * @param string            $newColumn
     * @param string|array|null $mysqlDefinition
     */
    public function renameColumn(string $table, string $oldColumn, string $newColumn, $mysqlDefinition = null): void
    {
        if ($oldColumn === $newColumn || !$this->columnExists($table, $oldColumn) || $this->columnExists($table, $newColumn)) {
            return;
        }

        $t = $this->dialect->quoteId($table);
        $oldQ = $this->dialect->quoteId($oldColumn);
        $newQ = $this->dialect->quoteId($newColumn);

        if ($this->dialect->driver() === 'sqlsrv') {
            $st = $this->pdo->prepare("EXEC sp_rename ?, ?, 'COLUMN'");
            $st->execute(["{$table}.{$oldColumn}", $newColumn]);
            return;
        }

        if ($this->dialect->isMysqlFamily() && $mysqlDefinition !== null) {
            $defSql = $this->compileColumnDefinition($mysqlDefinition);
            $this->pdo->exec("ALTER TABLE {$t} CHANGE COLUMN {$oldQ} {$newQ} {$defSql}");
            return;
        }

        $this->pdo->exec("ALTER TABLE {$t} RENAME COLUMN {$oldQ} TO {$newQ}");
    }

    public function dropColumnIfExists(string $table, string $column): void
    {
        if (!$this->columnExists($table, $column)) {
            return;
        }

        $t = $this->dialect->quoteId($table);
        $c = $this->dialect->quoteId($column);
        $this->pdo->exec("ALTER TABLE {$t} DROP COLUMN {$c}");
    }

    // =========================================================================
    // ÍNDICES Y LLAVES FORÁNEAS
    // =========================================================================

    /**
     * @param string   $table
     * @param string   $indexName
     * @param string[] $columns
     * @param bool     $unique
     */
    public function addIndexIfNotExists(string $table, string $indexName, array $columns, bool $unique = false): void
    {
        if (!$this->tableExists($table) || $this->indexExists($table, $indexName) || empty($columns)) {
            return;
        }

        $t = $this->dialect->quoteId($table);
        $idx = $this->dialect->quoteId($indexName);
        $cols = implode(', ', array_map([$this->dialect, 'quoteId'], $columns));
        $keyword = $unique ? 'UNIQUE INDEX' : 'INDEX';

        $this->pdo->exec("CREATE {$keyword} {$idx} ON {$t} ({$cols})");
    }

    public function dropIndexIfExists(string $table, string $indexName): void
    {
        if (!$this->indexExists($table, $indexName)) {
            return;
        }

        $t = $this->dialect->quoteId($table);
        $idx = $this->dialect->quoteId($indexName);

        if ($this->dialect->isMysqlFamily() || $this->dialect->driver() === 'sqlsrv') {
            $this->pdo->exec("DROP INDEX {$idx} ON {$t}");
        } else {
            $this->pdo->exec("DROP INDEX IF EXISTS {$idx}");
        }
    }

    /**
     * @param string   $table
     * @param string   $constraintName
     * @param string[] $columns
     * @param string   $refTable
     * @param string[] $refColumns
     * @param string   $onDelete
     * @param string   $onUpdate
     */
    public function addForeignKeyIfNotExists(
        string $table,
        string $constraintName,
        array $columns,
        string $refTable,
        array $refColumns,
        string $onDelete = 'RESTRICT',
        string $onUpdate = 'RESTRICT'
    ): void {
        if ($this->dialect->driver() === 'sqlite') {
            return; // SQLite solo define FKs al crear la tabla
        }
        if (!$this->tableExists($table) || !$this->tableExists($refTable) || $this->foreignKeyExists($table, $constraintName)) {
            return;
        }

        $t = $this->dialect->quoteId($table);
        $cName = $this->dialect->quoteId($constraintName);
        $refT = $this->dialect->quoteId($refTable);
        $cols = implode(', ', array_map([$this->dialect, 'quoteId'], $columns));
        $refs = implode(', ', array_map([$this->dialect, 'quoteId'], $refColumns));
        $onDelete = strtoupper($onDelete);
        $onUpdate = strtoupper($onUpdate);

        $this->pdo->exec(
            "ALTER TABLE {$t} ADD CONSTRAINT {$cName} FOREIGN KEY ({$cols}) REFERENCES {$refT} ({$refs}) ON DELETE {$onDelete} ON UPDATE {$onUpdate}"
        );
    }

    public function dropForeignKeyIfExists(string $table, string $constraintName): void
    {
        if ($this->dialect->driver() === 'sqlite' || !$this->foreignKeyExists($table, $constraintName)) {
            return;
        }

        $t = $this->dialect->quoteId($table);
        $cName = $this->dialect->quoteId($constraintName);

        if ($this->dialect->isMysqlFamily()) {
            $this->pdo->exec("ALTER TABLE {$t} DROP FOREIGN KEY {$cName}");
        } else {
            $this->pdo->exec("ALTER TABLE {$t} DROP CONSTRAINT {$cName}");
        }
    }

    // =========================================================================
    // VISTAS Y COLLATIONS
    // =========================================================================

    /**
     * Crea o reemplaza una vista de forma portable.
     * En MySQL/MariaDB usa SQL SECURITY INVOKER para evitar errores de DEFINER (1446 / 1227).
     */
    public function createOrReplaceView(string $viewName, string $selectSql): void
    {
        $v = $this->dialect->quoteId($viewName);
        switch ($this->dialect->driver()) {
            case 'mysql':
                $this->pdo->exec("CREATE OR REPLACE SQL SECURITY INVOKER VIEW {$v} AS {$selectSql}");
                break;
            case 'sqlsrv':
                $this->pdo->exec("CREATE OR ALTER VIEW {$v} AS {$selectSql}");
                break;
            case 'sqlite':
                $this->pdo->exec("DROP VIEW IF EXISTS {$v}");
                $this->pdo->exec("CREATE VIEW {$v} AS {$selectSql}");
                break;
            default:
                $this->pdo->exec("CREATE OR REPLACE VIEW {$v} AS {$selectSql}");
        }
    }

    public function dropViewIfExists(string $viewName): void
    {
        $v = $this->dialect->quoteId($viewName);
        $this->pdo->exec("DROP VIEW IF EXISTS {$v}");
    }

    /**
     * Normaliza collation únicamente en MySQL/MariaDB cuando la tabla existe y tiene una collation distinta.
     */
    public function convertTableCollationIfNeeded(string $table, string $charset, string $collation): void
    {
        if (!$this->dialect->isMysqlFamily()) {
            return;
        }

        $st = $this->pdo->prepare(
            "SELECT TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?"
        );
        $st->execute([$table]);
        $current = $st->fetchColumn();

        if ($current === false || $current === $collation) {
            return;
        }

        $t = $this->dialect->quoteId($table);
        $this->pdo->exec("ALTER TABLE {$t} CONVERT TO CHARACTER SET {$charset} COLLATE {$collation}");
    }

    // =========================================================================
    // COMPILACIÓN PORTABLE DE TIPOS DE COLUMNA
    // =========================================================================

    /**
     * Convierte una especificación de columna (string SQL o array portable) al DDL del motor activo.
     *
     * @param string|array $spec
     * @return string
     */
    public function compileColumnDefinition($spec): string
    {
        if (is_string($spec)) {
            return trim($spec);
        }

        $driver = $this->dialect->driver();
        $type = strtolower((string)($spec['type'] ?? 'string'));

        // Atajos para llave primaria autoincremental portable
        if ($type === 'id' || $type === 'bigid') {
            $isBig = ($type === 'bigid');
            switch ($driver) {
                case 'pgsql':
                    return $isBig ? 'BIGSERIAL PRIMARY KEY' : 'SERIAL PRIMARY KEY';
                case 'sqlite':
                    return 'INTEGER PRIMARY KEY AUTOINCREMENT';
                case 'sqlsrv':
                    return ($isBig ? 'BIGINT' : 'INT') . ' IDENTITY(1,1) PRIMARY KEY';
                default:
                    return ($isBig ? 'BIGINT' : 'INT') . ' UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
            }
        }

        $sqlType = $this->compileSqlType($spec);
        $parts = [$sqlType];

        if ($this->dialect->isMysqlFamily() && !empty($spec['unsigned'])) {
            $parts[] = 'UNSIGNED';
        }
        if ($this->dialect->isMysqlFamily() && !empty($spec['charset'])) {
            $parts[] = 'CHARACTER SET ' . $spec['charset'];
        }
        if ($this->dialect->isMysqlFamily() && !empty($spec['collation'])) {
            $parts[] = 'COLLATE ' . $spec['collation'];
        }

        $nullable = !empty($spec['nullable']);
        $parts[] = $nullable ? 'NULL' : 'NOT NULL';

        if (array_key_exists('default', $spec)) {
            $parts[] = 'DEFAULT ' . $this->formatDefaultValue($spec['default']);
        }

        if ($this->dialect->isMysqlFamily() && !empty($spec['onUpdateCurrentTimestamp'])) {
            $parts[] = 'ON UPDATE CURRENT_TIMESTAMP';
        }

        if (!empty($spec['autoIncrement'])) {
            if ($driver === 'mysql') {
                $parts[] = 'AUTO_INCREMENT';
            } elseif ($driver === 'sqlsrv') {
                $parts[] = 'IDENTITY(1,1)';
            }
        }

        return implode(' ', $parts);
    }

    private function compileSqlType(array $spec): string
    {
        $driver = $this->dialect->driver();
        $type = strtolower((string)($spec['type'] ?? 'string'));

        switch ($type) {
            case 'int':
            case 'integer':
                return 'INT';
            case 'bigint':
                return 'BIGINT';
            case 'smallint':
                return 'SMALLINT';
            case 'tinyint':
                return $driver === 'mysql' ? 'TINYINT' : 'SMALLINT';
            case 'string':
            case 'varchar':
                $len = (int)($spec['length'] ?? 255);
                return ($driver === 'sqlsrv' ? 'NVARCHAR' : 'VARCHAR') . "({$len})";
            case 'char':
                $len = (int)($spec['length'] ?? 1);
                return "CHAR({$len})";
            case 'text':
                return $driver === 'sqlsrv' ? 'NVARCHAR(MAX)' : 'TEXT';
            case 'decimal':
                $p = (int)($spec['precision'] ?? 18);
                $s = (int)($spec['scale'] ?? 2);
                return "DECIMAL({$p},{$s})";
            case 'double':
            case 'float':
                if ($driver === 'mysql') {
                    return 'DOUBLE';
                }
                if ($driver === 'sqlite') {
                    return 'REAL';
                }
                if ($driver === 'sqlsrv') {
                    return 'FLOAT';
                }
                return 'DOUBLE PRECISION';
            case 'bool':
            case 'boolean':
                if ($driver === 'mysql') {
                    return 'TINYINT(1)';
                }
                if ($driver === 'sqlsrv') {
                    return 'BIT';
                }
                if ($driver === 'sqlite') {
                    return 'INTEGER';
                }
                return 'BOOLEAN';
            case 'date':
                return 'DATE';
            case 'datetime':
            case 'timestamp':
                if ($driver === 'pgsql') {
                    return 'TIMESTAMP';
                }
                if ($driver === 'sqlsrv') {
                    return 'DATETIME2';
                }
                return 'DATETIME';
            case 'enum':
                $values = (array)($spec['values'] ?? []);
                if ($driver === 'mysql' && !empty($values)) {
                    $quoted = array_map(function ($v) {
                        return "'" . str_replace("'", "''", (string)$v) . "'";
                    }, $values);
                    return 'ENUM(' . implode(',', $quoted) . ')';
                }
                $maxLen = 1;
                foreach ($values as $v) {
                    $maxLen = max($maxLen, strlen((string)$v));
                }
                return ($driver === 'sqlsrv' ? 'NVARCHAR' : 'VARCHAR') . "({$maxLen})";
            default:
                return strtoupper($type);
        }
    }

    private function formatDefaultValue($value): string
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_bool($value)) {
            if ($this->dialect->driver() === 'pgsql') {
                return $value ? 'TRUE' : 'FALSE';
            }
            return $value ? '1' : '0';
        }
        if (is_int($value) || is_float($value)) {
            return (string)$value;
        }
        $str = (string)$value;
        if (strtoupper($str) === 'CURRENT_TIMESTAMP') {
            return 'CURRENT_TIMESTAMP';
        }
        return "'" . str_replace("'", "''", $str) . "'";
    }

    private function alterColumnPostgres(string $table, string $column, $definition): void
    {
        $t = $this->dialect->quoteId($table);
        $c = $this->dialect->quoteId($column);

        if (is_string($definition)) {
            $this->pdo->exec("ALTER TABLE {$t} ALTER COLUMN {$c} TYPE {$definition}");
            return;
        }

        $sqlType = $this->compileSqlType($definition);
        $this->pdo->exec("ALTER TABLE {$t} ALTER COLUMN {$c} TYPE {$sqlType} USING {$c}::{$sqlType}");

        if (array_key_exists('nullable', $definition)) {
            $nullClause = !empty($definition['nullable']) ? 'DROP NOT NULL' : 'SET NOT NULL';
            $this->pdo->exec("ALTER TABLE {$t} ALTER COLUMN {$c} {$nullClause}");
        }

        if (array_key_exists('default', $definition)) {
            if ($definition['default'] === null) {
                $this->pdo->exec("ALTER TABLE {$t} ALTER COLUMN {$c} DROP DEFAULT");
            } else {
                $def = $this->formatDefaultValue($definition['default']);
                $this->pdo->exec("ALTER TABLE {$t} ALTER COLUMN {$c} SET DEFAULT {$def}");
            }
        }
    }

    private function alterColumnSqlServer(string $table, string $column, $definition): void
    {
        $t = $this->dialect->quoteId($table);
        $c = $this->dialect->quoteId($column);

        if (is_string($definition)) {
            $this->pdo->exec("ALTER TABLE {$t} ALTER COLUMN {$c} {$definition}");
            return;
        }

        $sqlType = $this->compileSqlType($definition);
        $nullSql = !empty($definition['nullable']) ? 'NULL' : 'NOT NULL';
        $this->pdo->exec("ALTER TABLE {$t} ALTER COLUMN {$c} {$sqlType} {$nullSql}");
    }
}
