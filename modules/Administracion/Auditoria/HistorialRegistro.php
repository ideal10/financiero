<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

use App\Audit\AuditAction;
use DateTimeImmutable;
use Modules\Administracion\Vigencia\VigenciasUsuarios;

/**
 * Las operaciones de un mismo registro, de la primera a la última.
 *
 * El consecutivo no basta: se repite entre pantallas y, en varias, volvió a
 * empezar. Por eso el historial va de una creación hasta antes de la siguiente
 * del mismo módulo, opción, función y consecutivo, más las que reflejan o
 * reversan ese documento (FuncionRelacionada). Lo que no se puede asegurar no
 * entra: se nombra aparte.
 */
final readonly class HistorialRegistro
{
    /**
     * @param  list<OperacionRegistro>  $operations  en orden
     * @param  list<CambiosRegistro>  $changes  lo que cambió en cada una, en el mismo orden
     * @param  list<OperacionRegistro>  $unconfirmed  con el mismo consecutivo, sin prueba de que sean de este registro
     * @param  list<string>  $notices  por qué puede estar incompleto
     */
    private function __construct(
        public array $operations,
        public array $changes,
        public array $unconfirmed,
        public array $notices,
    ) {
    }

    /**
     * @param  OperacionRegistro  $current  la que se está consultando
     * @param  list<OperacionRegistro>  $candidates  las del mismo consecutivo, con ella, en orden (AuditoriaRepository::sameReference())
     */
    public static function of(OperacionRegistro $current, array $candidates): self
    {
        $document = self::documentOf($current, $candidates);
        $position = self::position($current, $candidates);
        $start = null;
        $end = null;
        foreach ($candidates as $i => $operation) {
            if ($operation->action !== AuditAction::Create || ! $operation->isSameKindAs($document)) {
                continue;
            }
            if ($i <= $position) {
                $start = $i;
            } else {
                $end ??= $i;
            }
        }

        $operations = [];
        $unconfirmed = [];
        foreach ($candidates as $i => $operation) {
            if (($start !== null && $i < $start) || ($end !== null && $i >= $end)) {
                continue;
            }
            if (self::belongs($operation, $document)) {
                $operations[] = $operation;
            } elseif (self::mayBelong($operation, $document, $candidates, $start !== null)) {
                $unconfirmed[] = $operation;
            }
        }

        return new self(
            $operations,
            self::changesOf($operations),
            $unconfirmed,
            self::noticesFor($document, $candidates, $start, $end),
        );
    }

    /**
     * @return array{eventos: list<array<string, mixed>>, sin_confirmar: list<array<string, mixed>>, avisos: list<string>}
     */
    public function toArray(): array
    {
        return [
            'eventos' => array_map(
                static fn (OperacionRegistro $operation, CambiosRegistro $changes): array => [
                    ...$operation->record->toArray(),
                    'detalle' => $operation->detail->toArray(),
                    'cambios' => $changes->toArray(),
                ],
                $this->operations,
                $this->changes,
            ),
            'sin_confirmar' => array_map(static fn (OperacionRegistro $operation): array => $operation->record->toArray(), $this->unconfirmed),
            'avisos' => $this->notices,
        ];
    }

    /**
     * La operación que dice cuál es el documento: ella misma o, si refleja o
     * reversa el de otra pantalla, la última de ese documento hasta entonces.
     *
     * @param  list<OperacionRegistro>  $candidates
     */
    private static function documentOf(OperacionRegistro $current, array $candidates): OperacionRegistro
    {
        $functions = FuncionRelacionada::documentsOf($current);
        $before = array_slice($candidates, 0, self::position($current, $candidates));

        return array_find(
            array_reverse($before),
            static fn (OperacionRegistro $operation): bool => in_array($operation->function, $functions, true),
        ) ?? $current;
    }

    /**
     * @param  list<OperacionRegistro>  $candidates
     */
    private static function position(OperacionRegistro $current, array $candidates): int
    {
        return (int) array_find_key($candidates, static fn (OperacionRegistro $operation): bool => $operation->record->id === $current->record->id);
    }

    private static function belongs(OperacionRegistro $operation, OperacionRegistro $document): bool
    {
        return $operation->isSameKindAs($document) || in_array($document->function, FuncionRelacionada::documentsOf($operation), true);
    }

    /**
     * La misma función en otra opción o módulo, o una anulación, eliminación o
     * reversión hecha desde la misma opción a nombre de otra función ("Pago
     * terceros"). Una función que creó su propio documento con ese número habla
     * de ese, no de este.
     *
     * @param  list<OperacionRegistro>  $candidates
     */
    private static function mayBelong(OperacionRegistro $operation, OperacionRegistro $document, array $candidates, bool $created): bool
    {
        if ($operation->function === $document->function) {
            return ! $created || $operation->action !== AuditAction::Create;
        }

        return in_array($operation->action, [AuditAction::Annul, AuditAction::Delete, AuditAction::Reverse], true)
            && ! array_any($candidates, static fn (OperacionRegistro $other): bool => $other->action === AuditAction::Create && $other->isSameKindAs($operation));
    }

    /**
     * Cada una se compara con la inmediatamente anterior del mismo documento;
     * un reflejo no lo cambia, así que no cuenta.
     *
     * @param  list<OperacionRegistro>  $operations
     * @return list<CambiosRegistro>
     */
    private static function changesOf(array $operations): array
    {
        $changes = [];
        foreach ($operations as $i => $operation) {
            $previous = array_find(array_reverse(array_slice($operations, 0, $i)), $operation->isSameKindAs(...));
            $changes[] = CambiosRegistro::of($operation, $previous);
        }

        return $changes;
    }

    /**
     * @param  list<OperacionRegistro>  $candidates
     * @return list<string>
     */
    private static function noticesFor(OperacionRegistro $document, array $candidates, ?int $start, ?int $end): array
    {
        $reference = $document->record->reference;
        if (! self::identifies($reference)) {
            return ['Esta operación no guardó el consecutivo de su registro, así que no se pueden encontrar las demás del mismo registro.'];
        }
        $notices = [];
        if ($start === null) {
            $notices[] = 'La creación de este registro no está en Auditoría: el historial puede estar incompleto.';
        } else {
            $earlier = array_find(
                array_reverse(array_slice($candidates, 0, $start)),
                static fn (OperacionRegistro $operation): bool => $operation->action === AuditAction::Create && $operation->isSameKindAs($document),
            );
            if ($earlier !== null) {
                $notices[] = "El consecutivo {$reference} ya se había usado en otra creación, el ".self::day($earlier).'. Se muestra lo ocurrido desde la última, y Auditoría no permite saber si algo fue del registro anterior.';
            }
        }
        if ($end !== null) {
            $notices[] = "El consecutivo {$reference} se volvió a usar en otra creación, el ".self::day($candidates[$end]).': lo que sigue a esa fecha no se incluye.';
        }

        return $notices;
    }

    /** Si lo que se guardó dice de qué registro es: algunas pantallas dejaron ahí un cero, un texto o hasta una consulta. */
    public static function identifies(string $reference): bool
    {
        return $reference === VigenciasUsuarios::GENERAL_REFERENCE
            || ($reference !== '0' && preg_match('/^\S*\d\S*$/', $reference) === 1);
    }

    private static function day(OperacionRegistro $operation): string
    {
        return (new DateTimeImmutable($operation->record->recordedAt))->format('d/m/Y');
    }
}
