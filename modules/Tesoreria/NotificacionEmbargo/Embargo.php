<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotificacionEmbargo;

use App\Audit\AuditDetail;

/**
 * Un embargo registrado (`teso_notificacion_embargo`). Los de antes de la
 * migración 137 no tienen quién lo ordena, sus números ni su valor.
 */
final readonly class Embargo
{
    public const string TABLE = 'teso_notificacion_embargo';

    public const string ACTIVE = 'S';

    public const string LIFTED = 'N';

    /** `estado` => cómo se muestra. Uno levantado ya no avisa al pagar. */
    public const array STATUSES = [self::ACTIVE => 'Activo', self::LIFTED => 'Levantado'];

    /**
     * @param  string  $file  el nombre del PDF; '' si no tiene
     * @param  string  $user  documento de quien lo registró
     * @param  string  $statusReason  por qué se levantó o se reactivó
     * @param  string  $statusDate  Y-m-d H:i:s, o ''
     */
    private function __construct(
        public int $number,
        public string $thirdParty,
        public string $date,
        public string $entity,
        public string $office,
        public string $process,
        public float $limit,
        public string $concept,
        public string $file,
        public string $status,
        public string $user,
        public string $statusReason,
        public string $statusDate,
    ) {
    }

    /**
     * @param  object|array<string, mixed>  $row
     */
    public static function fromRow(object|array $row): self
    {
        // Entre que se publica y se inicia sesión, la tabla aún no tiene las columnas nuevas.
        $row = (array) $row + ['entidad' => '', 'oficio' => '', 'proceso' => '', 'limite' => 0, 'usuario' => '', 'causa_estado' => ''];

        return new self(
            (int) $row['id'],
            (string) $row['cedula'],
            (string) $row['fecha'],
            (string) $row['entidad'],
            (string) $row['oficio'],
            (string) $row['proceso'],
            (float) $row['limite'],
            (string) $row['concepto'],
            (string) $row['ruta'],
            (string) $row['estado'],
            (string) $row['usuario'],
            (string) $row['causa_estado'],
            (string) ($row['fecha_estado'] ?? ''),
        );
    }

    public function isActive(): bool
    {
        return $this->status === self::ACTIVE;
    }

    /**
     * Cambia si alguien guarda otra cosa: la pantalla la devuelve al guardar.
     */
    public function version(): string
    {
        return sha1(serialize(get_object_vars($this)));
    }

    /**
     * El aviso que ve quien le va a obligar o a pagar al tercero.
     */
    public function notice(): string
    {
        return 'Embargo activo del tercero, notificado el '.implode('/', array_reverse(explode('-', $this->date)))
            .($this->entity === '' ? '' : " por {$this->entity}")
            .($this->office === '' ? '' : ", oficio {$this->office}")
            .($this->limit > 0 ? ', hasta $'.AuditDetail::amount($this->limit) : '')
            .": {$this->concept}";
    }

    /**
     * @return array{number: int, third_party: string, date: string, entity: string, office: string, process: string, limit: float, concept: string, has_file: bool, status: string, status_label: string, status_reason: string, status_date: string, version: string}
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'third_party' => $this->thirdParty,
            'date' => $this->date,
            'entity' => $this->entity,
            'office' => $this->office,
            'process' => $this->process,
            'limit' => $this->limit,
            'concept' => $this->concept,
            'has_file' => $this->file !== '',
            'status' => $this->status,
            'status_label' => self::STATUSES[$this->status] ?? $this->status,
            'status_reason' => $this->statusReason,
            'status_date' => $this->statusDate,
            'version' => $this->version(),
        ];
    }
}
