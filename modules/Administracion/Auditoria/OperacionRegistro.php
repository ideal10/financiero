<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

use App\Audit\AuditAction;

/**
 * Una acción registrada, con su detalle y la pantalla desde la que se hizo:
 * lo que hace falta para saber de qué registro es (HistorialRegistro).
 */
final readonly class OperacionRegistro
{
    public ?AuditAction $action;

    /** La función sin mayúsculas ni tildes: con los años se guardó de varias formas. */
    public string $function;

    public function __construct(
        public RegistroAuditoria $record,
        public DetalleAuditoria $detail,
        public int $moduleId,
        public int $optionId,
    ) {
        $this->action = AuditAction::tryFrom($record->action);
        $this->function = AuditoriaRepository::folded($record->function);
    }

    /** Dos operaciones con el mismo consecutivo son del mismo tipo de documento si coinciden el módulo, la opción y la función. */
    public function isSameKindAs(self $other): bool
    {
        return [$this->moduleId, $this->optionId, $this->function] === [$other->moduleId, $other->optionId, $other->function];
    }

    /** Si dejó guardado cómo quedó el documento, que es el "antes" de la siguiente. */
    public function isSnapshot(): bool
    {
        return in_array($this->action, [AuditAction::Create, AuditAction::Edit], true)
            && $this->detail->header !== []
            && ! ComparacionCambios::isRecordedIn($this->detail);
    }
}
