<?php

class Migrator{
    /**
     * @var Mysql
     */
    private $con;
    /**
     * @var string
     */
    private $migrationsPath;

    public function __construct(){
        $this->con = new Mysql();
        $rootPath = dirname(__DIR__, 2);
        $this->migrationsPath = $rootPath . DIRECTORY_SEPARATOR . 'Database' . DIRECTORY_SEPARATOR . 'Migraciones';

        if (!is_dir($this->migrationsPath)) {
            mkdir($this->migrationsPath, 0777, true);
        }

        $this->createMigrationsTable();
    }

    /**
     * Ejecuta todas las migraciones pendientes.
     *
     * @return array Lista de nombres de migraciones ejecutadas
     */
    public function migrate(){
        try {
            
            $files = $this->getMigrationFiles();
            $ran = $this->getRanMigrations();
            
    
            $pending = array_values(array_diff($files, $ran));
            if (empty($pending)) {
                return [];
            }
            
            $this->con->beginTransaction();
            $batch = $this->getNextBatchNumber();
            $executed = [];
            foreach ($pending as $migrationName) {
                $filePath = $this->migrationsPath . DIRECTORY_SEPARATOR . $migrationName;
                $migration = $this->loadMigration($filePath);
                $migration->up();
                $stmt = $this->con->insert("INSERT INTO migrations (migration, batch) VALUES (?,?)",[$migrationName,$batch]);
                $executed[] = $migrationName;
            }
            $this->con->commit();
        } catch (\Throwable $e) {
            if($this->con->inTransaction()){
                $this->con->rollBack();
            }
            throw $e;exit;
        }
        return $executed;
    }

    /**
     * Revierte la última tanda (batch) de migraciones ejecutadas.
     *
     * @return array Lista de migraciones revertidas
     */
    public function rollbackLastBatch(){
        try {
            
            $batch = $this->getLastBatchNumber();
            if ($batch === null) {
                return [];
            }
    
            $rows = $this->con->select_all("SELECT migration FROM migrations WHERE batch = ? ORDER BY id DESC",[$batch]);
    
            if (empty($rows)) {
                return [];
            }

            $this->con->beginTransaction();
            $rolledBack = [];
            foreach ($rows as $row) {
                $migrationName = $row['migration'];
                $filePath = $this->migrationsPath . DIRECTORY_SEPARATOR . $migrationName;
    
                if (!is_file($filePath)) {
                    // Si ya no existe el archivo, sólo borrar el registro.
                    $deleteStmt = $this->con->delete( 
                        "DELETE FROM migrations WHERE migration = ? AND batch =?",
                        [$migrationName,$batch]
                    );
                    continue;
                }
    
                $migration = $this->loadMigration($filePath);
                $migration->down();
                $deleteStmt = $this->con->delete(
                    "DELETE FROM migrations WHERE migration = ? AND batch =?",
                    [$migrationName,$batch]
                );
                $rolledBack[] = $migrationName;
            }

            $this->con->commit();
        } catch (Exception) {
           if($this->con->inTransaction()){
                $this->con->rollBack();
            }
        }
        return $rolledBack;
    }

    /**
     * Revierte todas las migraciones y luego las ejecuta de nuevo.
     *
     * @return array [ 'rolled_back' => [], 'migrated' => [] ]
     */
    public function refresh(){
        $rolledBack = [];
        while (true) {
            $batchRolled = $this->rollbackLastBatch();
            if (empty($batchRolled)) {
                break;
            }
            $rolledBack = array_merge($rolledBack, $batchRolled);
        }

        $migrated = $this->migrate();

        return [
            'rolled_back' => $rolledBack,
            'migrated' => $migrated,
        ];
    }

    /**
     * Devuelve el estado de todas las migraciones (archivo y si ya se ejecutó).
     *
     * @return array
     */
    public function status(){
    
        $files = $this->getMigrationFiles();
        $ran = $this->getRanMigrations();

        $status = [];
        foreach ($files as $file) {
            $status[] = [
                'migration' => $file,
                'ran' => in_array($file, $ran, true),
            ];
        }

        return $status;
    }

    private function createMigrationsTable(){
    
        $sql = "CREATE TABLE IF NOT EXISTS migrations (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            migration VARCHAR(255) NOT NULL UNIQUE,
            batch INT UNSIGNED NOT NULL
        ) ENGINE=InnoDB";
        // Usamos update para ejecutar la sentencia DDL sin intentar hacer fetch de resultados.
        $this->con->update($sql, []);
    }

    /**
     * @return string[] Lista de nombres de archivo de migraciones ya ejecutadas
     */
    private function getRanMigrations(){
        $this->ensureMigrationsTableExists();
        $rows = $this->con->select_all( "SELECT migration FROM migrations ORDER BY id ASC");

        return array_column($rows, 'migration');
    }

    /**
     * @return string[] Lista de nombres de archivo de migraciones existentes en disco
     */
    private function getMigrationFiles(){
        if (!is_dir($this->migrationsPath)) {
            return [];
        }

        $files = glob($this->migrationsPath . DIRECTORY_SEPARATOR . '*.php') ?: [];
        $files = array_map(basename(...), $files);
        sort($files);

        return $files;
    }

    /**
     * Migrations run from the login page, before its headers are sent: any
     * text a migration file prints (e.g. whitespace before `<?php`) is
     * discarded so it cannot break the response.
     */
    private function loadMigration($filePath){
        $con = $this->con;
        ob_start();
        try {
            /** @var Migration $migration */
            $migration = include $filePath;
        } finally {
            ob_end_clean();
        }

        if (!$migration instanceof Migration) {
            throw new RuntimeException(
                "La migración en el archivo {$filePath} debe devolver una instancia de Migration."
            );
        }

        return $migration;
    }

    /**
     * @return int
     */
    private function getNextBatchNumber(){
    
        $this->ensureMigrationsTableExists();

        $row = $this->con->select(
            "SELECT MAX(batch) AS max_batch FROM migrations"
        );
        return (int)($row['max_batch'] ?? 0) + 1;
    }

    /**
     * @return int|null
     */
    private function getLastBatchNumber(){
    
        $this->ensureMigrationsTableExists();

        $row = $this->con->select(
            "SELECT MAX(batch) AS max_batch FROM migrations"
        );

        if ($row['max_batch'] === null) {
            return null;
        }

        return (int)$row['max_batch'];
    }

    private function ensureMigrationsTableExists(){
    
        // Crea la tabla de migraciones en caso de que no exista.
        $this->createMigrationsTable();
    }
}

?>