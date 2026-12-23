<?php

declare(strict_types=1);

namespace Modules\Mipg\Procesos;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditSnapshot;
use App\Query;
use Modules\Mipg\EscrituraParametro;
use Modules\Mipg\InvalidParametroMipg;
use mysqli;

/**
 * Writes the processes (`calprocesos`) for AMS, their owner once they are
 * handed over; this table stays as the copy Documentos de Calidad and the
 * process map read. The ids do not change: `calgestiondoc.proceso` keeps them.
 */
final readonly class ProcesoRecorder
{
    /** `calgestiondoc.proceso` has three characters. */
    private const int MAX_ID = 999;

    private EscrituraParametro $writer;

    public function __construct(private mysqli $connection)
    {
        $this->writer = new EscrituraParametro($connection, 'calprocesos', 'id', 'Procesos (AMS)', 'El proceso');
    }

    /**
     * Gives the processes to AMS: each one gets the id it has there. AMS sends
     * them as it copied them, and nothing is handed over unless they are all
     * there and equal. Repeating it changes nothing.
     *
     * @param  list<array<string, mixed>>  $processes  `id` and the keys of ProcesoRepository::all()
     * @return int how many were handed over now
     *
     * @throws InvalidParametroMipg
     * @throws ProcesoConflict
     */
    public function handOver(array $processes, AuditContext $audit): int
    {
        return $this->writer->transaction(function () use ($processes, $audit): int {
            Query::select($this->connection, 'SELECT id FROM calprocesos FOR UPDATE');
            $sent = [];
            foreach ($processes as $process) {
                $amsId = is_string($process['ams_id'] ?? null) ? $process['ams_id'] : '';
                ProcesoForm::assertAmsId($amsId);
                $sent[(int) ($process['id'] ?? 0)] = $process;
            }

            $stored = (new ProcesoRepository($this->connection))->all();
            if (count($stored) !== count($processes) || count($sent) !== count($processes)) {
                throw new ProcesoConflict('Los procesos cambiaron en Ideal 10 mientras se traían. Vuelve a traerlos.');
            }

            $handedOver = [];
            foreach ($stored as $process) {
                $copy = $sent[$process['id']] ?? [];
                $isEqual = array_all(['name', 'classification', 'prefix', 'is_active'], static fn (string $key): bool => ($copy[$key] ?? null) === $process[$key]);
                if (! $isEqual || ($process['ams_id'] !== null && $process['ams_id'] !== $copy['ams_id'])) {
                    throw new ProcesoConflict("El proceso {$process['id']} no es igual en Ideal 10. Vuelve a traerlos.");
                }
                if ($process['ams_id'] === null) {
                    Query::execute($this->connection, 'UPDATE calprocesos SET ams_id = ? WHERE id = ?', [$copy['ams_id'], $process['id']]);
                    $handedOver[] = [(string) $process['id'], $process['name'], $process['prefix']];
                }
            }

            if ($handedOver !== []) {
                $this->writer->audit($audit, AuditAction::Edit, '', new AuditDetail(
                    ['Cambio' => 'Los procesos se administran en AMS', 'Procesos entregados' => (string) count($handedOver)],
                    ['Código', 'Nombre', 'Prefijo'],
                    $handedOver,
                ));
            }

            return count($handedOver);
        });
    }

    /**
     * Creates the process of an AMS id, or updates it. Repeating it changes nothing.
     *
     * @return array{id: int, created: bool}
     *
     * @throws InvalidParametroMipg
     * @throws ProcesoConflict
     */
    public function save(ProcesoForm $form, AuditContext $audit): array
    {
        return $this->writer->transaction(function () use ($form, $audit): array {
            // Every row, so two new processes do not take the same id.
            Query::select($this->connection, 'SELECT id FROM calprocesos FOR UPDATE');
            if ($this->writer->one('SELECT id FROM calprocesos WHERE ams_id IS NULL LIMIT 1') !== null) {
                throw new ProcesoConflict('Primero hay que traer los procesos de Ideal 10 a AMS.');
            }

            $current = $this->writer->one('SELECT * FROM calprocesos WHERE ams_id = ?', [$form->amsId]);
            // A longer prefix stays only if the process already had it.
            if (mb_strlen($form->prefix) > ProcesoForm::PREFIX_LENGTH && $form->prefix !== ($current['prefijo'] ?? '')) {
                throw new InvalidParametroMipg('El prefijo no puede tener más de '.ProcesoForm::PREFIX_LENGTH.' caracteres.');
            }
            $repeated = $this->writer->one('SELECT nombre FROM calprocesos WHERE prefijo = ? AND ams_id <> ? LIMIT 1', [$form->prefix, $form->amsId]);
            if ($repeated !== null) {
                throw new ProcesoConflict("El prefijo {$form->prefix} ya es del proceso {$repeated['nombre']}.");
            }

            $values = [$form->name, $form->classification, $form->prefix, EscrituraParametro::status($form->isActive)];
            if ($current === null) {
                $id = $this->nextId();
                Query::execute($this->connection, 'INSERT INTO calprocesos (id, nombre, clasificacion, prefijo, estado, ams_id) VALUES (?, ?, ?, ?, ?, ?)', [$id, ...$values, $form->amsId]);
                $this->writer->audit($audit, AuditAction::Create, (string) $id, new AuditDetail(['Código' => (string) $id, ...$this->fields($id)]));

                return ['id' => $id, 'created' => true];
            }

            $id = (int) $current['id'];
            $before = $this->fields($id);
            Query::execute($this->connection, 'UPDATE calprocesos SET nombre = ?, clasificacion = ?, prefijo = ?, estado = ? WHERE id = ?', [...$values, $id]);
            $after = $this->fields($id);
            if ($after !== $before) {
                $this->writer->audit($audit, AuditAction::Edit, (string) $id, AuditDetail::changes(['Código' => (string) $id], $before, $after));
            }

            return ['id' => $id, 'created' => false];
        });
    }

    /**
     * Who saves from AMS, for the audit report: that user, under the Procesos
     * option. With 0, nobody known here, the entry is kept but the report
     * leaves it out.
     */
    public static function auditContext(mysqli $connection, int $userId, string $ipAddress, string $now): AuditContext
    {
        $option = Query::select($connection, "SELECT id_opcion, modulo FROM opciones WHERE llave = 'opciones.legacy.454' LIMIT 1")[0] ?? [];

        return new AuditContext((int) ($option['modulo'] ?? 0), (int) ($option['id_opcion'] ?? 0), $userId, $ipAddress, $now);
    }

    /**
     * After every process and every document: some documents are of processes
     * that no longer exist, and a new one must not receive them.
     *
     * @throws InvalidParametroMipg
     */
    private function nextId(): int
    {
        $last = $this->writer->one(
            'SELECT GREATEST(
                (SELECT COALESCE(MAX(id), 0) FROM calprocesos),
                (SELECT COALESCE(MAX(CAST(proceso AS UNSIGNED)), 0) FROM calgestiondoc)
             ) AS ultimo',
        );
        $id = (int) ($last['ultimo'] ?? 0) + 1;
        if ($id > self::MAX_ID) {
            throw new InvalidParametroMipg('No se pueden crear más procesos: Documentos de Calidad solo admite códigos hasta '.self::MAX_ID.'.');
        }

        return $id;
    }

    /**
     * What the audit shows of the process, label => value.
     *
     * @return array<string, string>
     */
    private function fields(int $id): array
    {
        $row = $this->writer->locked((string) $id);
        $row['clase'] = $this->writer->one("SELECT descripcion_valor FROM dominios WHERE nombre_dominio = 'PROCESOS_CALIDAD' AND valor_final = ? LIMIT 1", [(string) $row['clasificacion']])['descripcion_valor'] ?? $row['clasificacion'];
        $row['estado'] = EscrituraParametro::statusLabel((string) $row['estado']);

        return AuditSnapshot::fields($row, ['nombre' => 'Nombre', 'clase' => 'Clasificación', 'prefijo' => 'Prefijo', 'estado' => 'Estado']);
    }
}
