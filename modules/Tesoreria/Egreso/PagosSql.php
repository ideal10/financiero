<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

use InvalidArgumentException;

/**
 * Las expresiones SQL con que los reportes, los auxiliares y las pantallas leen
 * lo que pagó un egreso. Una obligación se puede pagar por partes: sumar
 * `tesoordenpago_det.valor` por cada egreso contaría la obligación completa
 * varias veces.
 *
 * Lo pagado de cada rubro está en `tesoegresos_det`. Un egreso sin filas allí
 * es anterior a los pagos parciales, o de Egresos multicuenta: pagó todo.
 *
 * Son subconsultas, así que sirven en cualquier consulta sin cambiar sus
 * tablas. Los parámetros son los alias que usa la consulta, nunca un dato de
 * la petición.
 */
final class PagosSql
{
    /**
     * Lo que un egreso pagó de un rubro, sin descontar las retenciones: va en
     * lugar de `TD.valor` donde se unen `tesoegresos` y `tesoordenpago_det`.
     */
    public static function rubro(string $payment, string $line): string
    {
        self::assertName($payment, $line);

        return "COALESCE((SELECT pago_det.valor_bruto FROM tesoegresos_det AS pago_det WHERE pago_det.id_egreso = {$payment}.id_egreso AND pago_det.id_orden_det = {$line}.id_det), {$line}.valor)";
    }

    /**
     * Lo que falta por pagar de una obligación (`tesoordenpago`, movimiento
     * 201), sin descontar las retenciones.
     *
     * @param  string  $until  Y-m-d: solo cuenta los egresos hasta esa fecha
     */
    public static function saldo(string $order, string $until = ''): string
    {
        self::assertName($order);

        return self::pending($order, $order.'.valorpagar', 'valortotal', $until);
    }

    /** Como saldo(), pero lo que falta por girarle al tercero. */
    public static function saldoNeto(string $order, string $until = ''): string
    {
        self::assertName($order);

        return self::pending($order, "({$order}.valorpagar - {$order}.valorretenciones)", 'valorpago', $until);
    }

    /**
     * El último egreso vigente de una obligación, para los reportes que solo
     * quieren saber de qué banco salió: unir todos repetiría la obligación.
     *
     * @param  string  $orderColumn  "tr.id_orden"
     */
    public static function ultimoEgreso(string $orderColumn): string
    {
        self::assertName(...explode('.', $orderColumn));

        return "(SELECT MAX(pago_ult.id_egreso) FROM tesoegresos AS pago_ult WHERE pago_ult.id_orden = {$orderColumn} AND pago_ult.tipo_mov = '201' AND pago_ult.estado = 'S')";
    }

    /**
     * Deja un solo egreso por obligación cuando se pagó por partes: el último
     * vigente. Va en los informes que unen las retenciones de la obligación
     * con sus egresos solo para mostrar el banco. Los egresos anteriores a los
     * pagos parciales entran como siempre.
     */
    public static function unoPorOrden(string $payment): string
    {
        self::assertName($payment);

        return "(NOT EXISTS (SELECT 1 FROM tesoegresos_det AS pago_det WHERE pago_det.id_egreso = {$payment}.id_egreso) OR {$payment}.id_egreso = ".self::ultimoEgreso($payment.'.id_orden').')';
    }

    /** Si una obligación tiene egresos con su detalle por rubro, vigentes o no. */
    public static function pagadaPorPartes(string $order): string
    {
        self::assertName($order);

        return "EXISTS (SELECT 1 FROM tesoegresos_det AS pago_det WHERE pago_det.id_orden = {$order}.id_orden)";
    }

    /** Lo que faltaba por pagar de un rubro con los egresos de un rango de fechas (Y-m-d). */
    public static function pendienteRubro(string $line, string $from, string $until): string
    {
        self::assertName($line);
        self::assertDate($from);
        self::assertDate($until);

        return "ROUND({$line}.valor - COALESCE((SELECT SUM(".self::rubro('pago_cab', $line).") FROM tesoegresos AS pago_cab WHERE pago_cab.id_orden = {$line}.id_orden"
            ." AND pago_cab.tipo_mov = '201' AND pago_cab.estado = 'S' AND pago_cab.fecha BETWEEN '{$from}' AND '{$until}'), 0), 2)";
    }

    private static function pending(string $order, string $value, string $column, string $until): string
    {
        if ($until !== '') {
            self::assertDate($until);
        }
        $date = $until === '' ? '' : " AND pago_cab.fecha <= '{$until}'";

        return "ROUND({$value} - COALESCE((SELECT SUM(CASE WHEN EXISTS (SELECT 1 FROM tesoegresos_det AS pago_det WHERE pago_det.id_egreso = pago_cab.id_egreso) THEN pago_cab.{$column} ELSE {$value} END)"
            ." FROM tesoegresos AS pago_cab WHERE pago_cab.id_orden = {$order}.id_orden AND pago_cab.tipo_mov = '201' AND pago_cab.estado NOT IN ('N', 'R'){$date}), 0), 2)";
    }

    private static function assertDate(string $date): void
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) !== 1) {
            throw new InvalidArgumentException('La fecha del saldo no es válida.');
        }
    }

    private static function assertName(string ...$names): void
    {
        foreach ($names as $name) {
            if (preg_match('/^\w+$/D', $name) !== 1) {
                throw new InvalidArgumentException("'{$name}' no es un alias de la consulta.");
            }
        }
    }
}
