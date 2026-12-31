<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

use App\Identity\User;
use DateTimeImmutable;
use Modules\Administracion\NombreModulo;

/**
 * Una acción registrada en `auditoria`: quién hizo qué, desde dónde y cuándo.
 * El rol es el que el usuario tiene hoy, o el que tenía al eliminarlo; el del
 * día de la acción no se guarda.
 */
final readonly class RegistroAuditoria
{
    /**
     * @param  string  $action  '' cuando quien la registró envió una que la columna no admite ("Editar estado")
     * @param  string  $recordedAt  Y-m-d H:i:s
     */
    public function __construct(
        public int $id,
        public string $module,
        public string $option,
        public string $function,
        public string $action,
        public string $userName,
        public string $roleName,
        public string $reference,
        public string $recordedAt,
        public string $ipAddress,
        public bool $hasDetail,
    ) {
    }

    /**
     * @param  object  $row  una fila de AuditoriaRepository
     */
    public static function fromRow(object $row, ?User $user): self
    {
        return new self(
            id: (int) $row->id,
            module: NombreModulo::shown((string) $row->modulo),
            option: (string) $row->opcion,
            function: (string) $row->nombre_funcion,
            action: (string) $row->accion,
            userName: $user->displayName ?? '',
            roleName: $user->roleName ?? '',
            reference: (string) $row->consecutivo,
            recordedAt: (string) $row->fecha,
            ipAddress: (string) $row->ip,
            hasDetail: (bool) $row->con_detalle,
        );
    }

    /** "crear" => "Crear"; una acción vacía es "Sin clasificar". */
    public static function actionLabel(string $action): string
    {
        return $action === '' ? 'Sin clasificar' : ucfirst($action);
    }

    /** La hora como la muestra el reporte: 03:42PM. */
    public function time(): string
    {
        return (new DateTimeImmutable($this->recordedAt))->format('h:iA');
    }

    /** La fecha y la hora como las muestra el reporte: 18/12/2026 03:42PM. */
    public function dateTime(): string
    {
        return (new DateTimeImmutable($this->recordedAt))->format('d/m/Y ').$this->time();
    }

    /**
     * @return array{id: int, modulo: string, opcion: string, funcion: string, accion: string, usuario: string, rol: string, consecutivo: string, fecha: string, ip: string, con_detalle: bool}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'modulo' => $this->module,
            'opcion' => $this->option,
            'funcion' => $this->function,
            'accion' => self::actionLabel($this->action),
            'usuario' => $this->userName,
            'rol' => $this->roleName,
            'consecutivo' => $this->reference,
            'fecha' => $this->dateTime(),
            'ip' => $this->ipAddress,
            'con_detalle' => $this->hasDetail,
        ];
    }
}
