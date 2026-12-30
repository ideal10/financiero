<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

use App\Audit\AuditAction;

/**
 * Las funciones que reflejan o reversan el documento de otra pantalla y
 * guardan el número de ese documento. Cada relación se comprobó en el código
 * que la escribe (OrigenIngreso, PagoTercerosRecorder, ReversionRecorder,
 * cont-recaudos-reflejar.php): una nueva se agrega solo después de revisarla.
 *
 * "Reflejar recibo de caja" no está: los números que Auditoría guardó de los
 * recibos no son siempre los del recibo.
 */
final class FuncionRelacionada
{
    /** @var array<string, list<string>> la función que actúa => las del documento, sin mayúsculas ni tildes */
    private const array DOCUMENTS = [
        'liquidacion de ingresos' => ['liquidacion ingresos internos'],
        'liquidacion transferencia' => ['liquidacion recaudo transferencia'],
        'comprobante de ingresos' => ['recaudo ingresos internos'],
        'comprobante de transferencia' => ['recaudo transferencia', 'recaudo transferencias'],
        'reflejar liquidacion otros tributos' => ['liquidacion otros tributos'],
        'reflejar pago recaudo terceros' => ['pago recaudo terceros'],
        'reversion liquidacion ingresos internos' => ['liquidacion ingresos internos'],
        'reversion liquidacion otros tributos' => ['liquidacion otros tributos'],
        'reversion liquidacion recaudo transferencia' => ['liquidacion recaudo transferencia'],
    ];

    /**
     * De qué funciones es el documento sobre el que actuó la operación.
     *
     * Las reversiones anteriores no guardaron el número de la liquidación, sino
     * otro: solo valen las que lo dicen en su detalle.
     *
     * @return list<string> vacía si actúa sobre su propio documento, o no se puede asegurar
     */
    public static function documentsOf(OperacionRegistro $operation): array
    {
        if ($operation->action === AuditAction::Reverse && ! in_array(['Liquidación', $operation->record->reference], $operation->detail->header, true)) {
            return [];
        }

        return self::DOCUMENTS[$operation->function] ?? [];
    }

    /**
     * La función, las de su documento y las que actúan sobre él: donde puede
     * haber operaciones del mismo registro.
     *
     * @return list<string>
     */
    public static function familyOf(string $function): array
    {
        $function = AuditoriaRepository::folded($function);
        $documents = self::DOCUMENTS[$function] ?? [$function];
        $acting = array_keys(array_filter(self::DOCUMENTS, static fn (array $of): bool => array_intersect($of, $documents) !== []));

        return array_values(array_unique([$function, ...$documents, ...$acting]));
    }
}
