<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

use mysqli;

/**
 * Las páginas antiguas que reflejan un egreso en contabilidad
 * (`cont-girarcheques-reflejar.php`, …ccpet y la de multicuenta) rehacen su
 * comprobante con el valor completo de la obligación. Con un pago parcial
 * contabilizarían lo que no se pagó: antes de reflejar preguntan aquí.
 */
final class EgresoParcial
{
    public const string NO_SE_REFLEJA = 'Este egreso pagó solo una parte de la obligación y esta página contabilizaría el valor completo: su comprobante ya lo guardó la pantalla de Egresos.';

    public static function is(mysqli $con, int $payment): bool
    {
        $statement = $con->prepare("SELECT 1 FROM tesoegresos AS e INNER JOIN tesoordenpago_det AS d ON d.id_orden = e.id_orden AND d.tipo_mov = '201'
            INNER JOIN tesoegresos_det AS p ON p.id_egreso = e.id_egreso AND p.id_orden_det = d.id_det
            WHERE e.id_egreso = ? AND e.tipo_mov = '201' AND ABS(p.valor_bruto - d.valor) >= 0.01 LIMIT 1");
        $statement->bind_param('i', $payment);
        $statement->execute();

        return $statement->get_result()->num_rows > 0;
    }
}
