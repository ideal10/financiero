<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Liquidacion;

/**
 * De cuál renglón de una persona se restan los descuentos y la retención de un pago. Quien cambió
 * de cargo en el mes tiene dos renglones de sueldo: se restan una sola vez, del mayor.
 */
final class RenglonDescuento
{
    /** `novedad` de los renglones que agrega NovedadModel: los días de incapacidad y los de vacaciones. */
    private const int INCAPACIDAD = 1;

    /**
     * El que recibe los descuentos. Sin sueldo en la nómina, se restan de la incapacidad; de los
     * días de vacaciones nunca, porque ya se pagaron.
     *
     * @param  list<array<string, mixed>>  $renglones  de una persona: tipo, total y novedad
     * @return int|null  su posición; null si no tiene ese pago
     */
    public static function deDescuentos(array $renglones, string $tipo): ?int
    {
        return self::mayor($renglones, $tipo, null) ?? self::mayor($renglones, $tipo, self::INCAPACIDAD);
    }

    /**
     * El que recibe la retención en la fuente.
     *
     * @param  list<array<string, mixed>>  $renglones
     */
    public static function deRetencion(array $renglones, string $tipo): ?int
    {
        return self::mayor($renglones, $tipo, null);
    }

    /** @param  list<array<string, mixed>>  $renglones */
    private static function mayor(array $renglones, string $tipo, ?int $novedad): ?int
    {
        $elegido = null;
        foreach ($renglones as $indice => $renglon) {
            if ((string) $renglon['tipo'] === $tipo && ($renglon['novedad'] ?? null) === $novedad && ($elegido === null || (float) $renglon['total'] > (float) $renglones[$elegido]['total'])) {
                $elegido = $indice;
            }
        }

        return $elegido;
    }
}
