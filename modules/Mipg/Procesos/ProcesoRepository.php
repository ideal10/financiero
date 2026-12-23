<?php

declare(strict_types=1);

namespace Modules\Mipg\Procesos;

use App\Query;
use mysqli;

/**
 * The processes of the entity (`calprocesos`) as AMS reads them
 * (api/quality-processes.php), and whether AMS already owns them.
 */
final readonly class ProcesoRepository
{
    public function __construct(private mysqli $connection)
    {
    }

    /**
     * Every process, the inactive ones and the inputs and outputs of the map too.
     *
     * @return list<array{id: int, name: string, classification: string, prefix: string, is_active: bool, ams_id: string|null}>
     */
    public function all(): array
    {
        return array_map(
            static fn (array $row): array => [
                'id' => (int) $row['id'],
                'name' => (string) $row['nombre'],
                'classification' => (string) $row['clasificacion'],
                'prefix' => (string) $row['prefijo'],
                'is_active' => (string) $row['estado'] === 'S',
                'ams_id' => $row['ams_id'] === null ? null : (string) $row['ams_id'],
            ],
            Query::select($this->connection, 'SELECT id, nombre, clasificacion, prefijo, estado, ams_id FROM calprocesos ORDER BY id'),
        );
    }

    /**
     * The quality documents whose process is not in the catalog. They are
     * only reported: nothing says which process they were of.
     *
     * @return list<array{process: string, documents: int}>
     */
    public function orphanDocuments(): array
    {
        return array_map(
            static fn (array $row): array => ['process' => (string) $row['proceso'], 'documents' => (int) $row['documentos']],
            Query::select(
                $this->connection,
                'SELECT g.proceso, COUNT(*) AS documentos FROM calgestiondoc g
                 WHERE NOT EXISTS (SELECT 1 FROM calprocesos p WHERE p.id = g.proceso)
                 GROUP BY g.proceso ORDER BY CAST(g.proceso AS UNSIGNED), g.proceso',
            ),
        );
    }

    /**
     * Whether AMS owns the processes, so the screens of this application no
     * longer write them. False too while the migration that adds the column
     * has not run (it does on the next login).
     */
    public function isHandedOver(): bool
    {
        return Query::select($this->connection, "SHOW COLUMNS FROM calprocesos LIKE 'ams_id'") !== []
            && Query::select($this->connection, 'SELECT 1 FROM calprocesos WHERE ams_id IS NOT NULL LIMIT 1') !== [];
    }
}
