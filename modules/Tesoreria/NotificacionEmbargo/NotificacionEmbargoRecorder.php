<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotificacionEmbargo;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Audit\AuditSnapshot;
use App\Query;
use mysqli;
use Throwable;

/**
 * Registra, cambia, levanta y reactiva los embargos de los terceros
 * (`teso_notificacion_embargo`), cada acción con su auditoría.
 */
final class NotificacionEmbargoRecorder
{
    public const string AUDIT_FUNCTION = 'Notificación de embargo';

    public const string FILE_REQUIRED = 'Adjunte el PDF del oficio.';

    public const string STALE = 'Alguien más cambió esta notificación mientras usted la tenía abierta. Vuelva a abrirla para ver cómo quedó.';

    public const string NOT_ACTIVE = 'El embargo está levantado: reactívelo para poder cambiarlo.';

    public const string UNCHANGED = 'No hay cambios para guardar.';

    public const int REASON_LENGTH = 400;

    private const array AUDITED = [
        'cedula' => 'Tercero',
        'fecha' => 'Fecha de notificación',
        'entidad' => 'Lo ordena',
        'oficio' => 'Oficio',
        'proceso' => 'Proceso',
        'limite' => 'Valor',
        'concepto' => 'Observación',
        'ruta' => 'PDF',
    ];

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @param  string|null  $file  el nombre que dio ArchivoEmbargo::store()
     * @param  string  $userDocument  quien lo registra
     * @return int el número de la notificación
     *
     * @throws InvalidNotificacionEmbargo
     */
    public function create(DatosEmbargo $data, ?string $file, string $userDocument, AuditContext $audit): int
    {
        if ($file === null) {
            throw new InvalidNotificacionEmbargo(self::FILE_REQUIRED);
        }

        return $this->atomically(function () use ($data, $file, $userDocument, $audit): int {
            $this->assertCanRecord($data, 0);
            $row = $data->toRow() + ['ruta' => $file, 'estado' => Embargo::ACTIVE, 'usuario' => $userDocument];
            Query::execute($this->connection, 'INSERT INTO '.Embargo::TABLE.' ('.implode(', ', array_keys($row)).') VALUES ('.implode(', ', array_fill(0, count($row), '?')).')', array_values($row));
            $number = (int) $this->connection->insert_id;
            $this->audit($audit, AuditAction::Create, $number, new AuditDetail(self::audited($this->locked($number))));

            return $number;
        });
    }

    /**
     * @param  string|null  $file  el PDF nuevo; null conserva el que tiene
     * @param  string  $version  la de Embargo::version() que vio quien edita
     *
     * @throws InvalidNotificacionEmbargo
     */
    public function update(int $number, DatosEmbargo $data, ?string $file, string $version, AuditContext $audit): void
    {
        $this->atomically(function () use ($number, $data, $file, $version, $audit): void {
            $before = $this->current($number, $version);
            if ($before['estado'] !== Embargo::ACTIVE) {
                throw new InvalidNotificacionEmbargo(self::NOT_ACTIVE);
            }
            $this->assertCanRecord($data, $number);
            $row = $data->toRow() + ($file === null ? [] : ['ruta' => $file]);
            Query::execute($this->connection, 'UPDATE '.Embargo::TABLE.' SET '.implode(' = ?, ', array_keys($row)).' = ? WHERE id = ?', [...array_values($row), $number]);

            $after = $this->locked($number);
            if ($after === $before) {
                throw new InvalidNotificacionEmbargo(self::UNCHANGED);
            }
            $this->audit($audit, AuditAction::Edit, $number, AuditDetail::changes([], self::audited($before), self::audited($after)));
        });
    }

    /**
     * Levanta un embargo activo, o reactiva uno levantado: desde ahí deja de
     * avisar, o vuelve a avisar, al obligar y al pagar.
     *
     * @throws InvalidNotificacionEmbargo
     */
    public function changeStatus(int $number, string $reason, string $version, AuditContext $audit): Embargo
    {
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > self::REASON_LENGTH) {
            throw new InvalidNotificacionEmbargo('Escriba la causa, de hasta '.self::REASON_LENGTH.' caracteres.');
        }

        return $this->atomically(function () use ($number, $reason, $version, $audit): Embargo {
            $before = $this->current($number, $version);
            $status = $before['estado'] === Embargo::ACTIVE ? Embargo::LIFTED : Embargo::ACTIVE;
            if ($status === Embargo::ACTIVE) {
                $this->assertNotRepeated((string) $before['cedula'], (string) $before['entidad'], (string) $before['oficio'], $number);
            }
            Query::execute($this->connection, 'UPDATE '.Embargo::TABLE.' SET estado = ?, causa_estado = ?, fecha_estado = ? WHERE id = ?', [$status, $reason, $audit->recordedAt, $number]);
            $this->audit($audit, $status === Embargo::LIFTED ? AuditAction::Annul : AuditAction::Edit, $number, new AuditDetail([
                'Tercero' => (string) $before['cedula'],
                'Lo ordena' => (string) $before['entidad'],
                'Oficio' => (string) $before['oficio'],
                'Estado' => (Embargo::STATUSES[$before['estado']] ?? $before['estado']).' → '.Embargo::STATUSES[$status],
                'Causa' => $reason,
            ]));

            return Embargo::fromRow($this->locked($number));
        });
    }

    /**
     * @throws InvalidNotificacionEmbargo
     */
    private function assertCanRecord(DatosEmbargo $data, int $number): void
    {
        // Bloquea al tercero: dos personas no registran a la vez el mismo oficio.
        if (Query::select($this->connection, 'SELECT cedulanit FROM terceros WHERE cedulanit = ? FOR UPDATE', [$data->thirdParty]) === []) {
            throw new InvalidNotificacionEmbargo("El tercero {$data->thirdParty} no existe.");
        }
        $this->assertNotRepeated($data->thirdParty, $data->entity, $data->office, $number);
    }

    /**
     * @throws InvalidNotificacionEmbargo si otro embargo activo del tercero es del mismo oficio
     */
    private function assertNotRepeated(string $thirdParty, string $entity, string $office, int $number): void
    {
        if ($office === '') {
            return;
        }
        $repeated = Query::select(
            $this->connection,
            'SELECT id FROM '.Embargo::TABLE.' WHERE cedula = ? AND entidad = ? AND oficio = ? AND estado = ? AND id <> ? LIMIT 1',
            [$thirdParty, $entity, $office, Embargo::ACTIVE, $number],
        );
        if ($repeated !== []) {
            throw new InvalidNotificacionEmbargo("La notificación {$repeated[0]['id']} ya registra ese oficio para este tercero.");
        }
    }

    /**
     * La fila, bloqueada, si sigue como la vio quien la va a cambiar.
     *
     * @return array<string, mixed>
     *
     * @throws InvalidNotificacionEmbargo
     */
    private function current(int $number, string $version): array
    {
        $row = $this->locked($number);
        if ($row === []) {
            throw new InvalidNotificacionEmbargo("La notificación {$number} no existe.");
        }
        if (Embargo::fromRow($row)->version() !== $version) {
            throw new InvalidNotificacionEmbargo(self::STALE);
        }

        return $row;
    }

    /**
     * @return array<string, mixed>  vacía si no existe
     */
    private function locked(int $number): array
    {
        return Query::select($this->connection, 'SELECT * FROM '.Embargo::TABLE.' WHERE id = ? FOR UPDATE', [$number])[0] ?? [];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, string>
     */
    private static function audited(array $row): array
    {
        return AuditSnapshot::fields(['ruta' => ArchivoEmbargo::displayName((string) $row['ruta']), 'limite' => (float) $row['limite']] + $row, self::AUDITED);
    }

    private function audit(AuditContext $context, AuditAction $action, int $number, AuditDetail $detail): void
    {
        (new AuditLog($this->connection))->record(new AuditEntry($context, $action, self::AUDIT_FUNCTION, (string) $number, $detail));
    }

    /**
     * @template T
     *
     * @param  callable(): T  $write
     * @return T
     */
    private function atomically(callable $write): mixed
    {
        $this->connection->begin_transaction();
        try {
            $result = $write();
            $this->connection->commit();

            return $result;
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }
}
