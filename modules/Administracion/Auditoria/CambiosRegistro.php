<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

use App\Audit\AuditAction;

/**
 * Decide si de un registro se puede mostrar el antes y el después y, si no,
 * por qué. Nunca completa lo que no quedó guardado.
 */
final readonly class CambiosRegistro
{
    /**
     * @param  ComparacionCambios|null  $comparison  null si no se puede comparar
     * @param  OperacionRegistro|null  $previous  la operación con que se comparó; null si el registro ya traía los cambios
     * @param  string  $reason  por qué no se puede; '' si se puede o si la acción no cambia un registro que ya existía
     */
    private function __construct(
        public ?ComparacionCambios $comparison,
        public ?OperacionRegistro $previous = null,
        public string $reason = '',
    ) {
    }

    /**
     * @param  OperacionRegistro|null  $previous  la operación inmediatamente anterior del mismo registro
     */
    public static function of(OperacionRegistro $operation, ?OperacionRegistro $previous): self
    {
        $action = $operation->action;
        $detail = $operation->detail;
        if (in_array($action, [null, AuditAction::Create, AuditAction::Export], true)) {
            return new self(null);
        }
        if (ComparacionCambios::isRecordedIn($detail)) {
            $comparison = ComparacionCambios::recorded($detail);

            return new self($comparison, reason: $comparison === null ? 'los cambios guardados no se pueden separar con certeza.' : '');
        }
        if ($action === AuditAction::Reflect) {
            return new self(null, reason: 'reflejar vuelve a hacer el comprobante contable y no guardó cambios en el documento.');
        }
        if ($action !== AuditAction::Edit) {
            return new self(null, reason: 'solo se guardaron los datos del documento, no el estado que tenía antes ni el que tomó.');
        }

        $function = FuncionConFoto::of($operation->function);
        if ($function === null) {
            return new self(null, reason: 'esta función no guarda la información necesaria.');
        }
        if ($previous === null) {
            return new self(null, reason: 'no hay una operación anterior de este registro en Auditoría.');
        }
        if (! $previous->isSnapshot()) {
            return new self(null, reason: 'la operación anterior de este registro no guardó cómo quedaron sus datos.');
        }
        $comparison = ComparacionCambios::between($previous->detail, $detail, $function);

        return $comparison === null
            ? new self(null, reason: 'la operación anterior con este consecutivo es de otro documento.')
            : new self($comparison, $previous);
    }

    /**
     * @return array{comparacion: array<string, mixed>|null, anterior: array{accion: string, fecha: string}|null, motivo: string}
     */
    public function toArray(): array
    {
        return [
            'comparacion' => $this->comparison?->toArray(),
            'anterior' => $this->previous === null ? null : ['accion' => RegistroAuditoria::actionLabel($this->previous->record->action), 'fecha' => $this->previous->record->dateTime()],
            'motivo' => $this->reason === '' ? '' : "La comparación no está disponible: {$this->reason}",
        ];
    }
}
