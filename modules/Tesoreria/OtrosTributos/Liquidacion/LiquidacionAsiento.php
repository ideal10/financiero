<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos\Liquidacion;

use App\LegacyText;
use Modules\Contabilidad\Comprobante\ComprobanteLine;

/**
 * Las líneas del comprobante tipo 2 de una liquidación de otros tributos,
 * como las escribía OtrosRecaudosModel::insertOtrosCobros(): por cada línea de
 * la parametrización de cada ingreso, un débito y un crédito a las cuentas de
 * su concepto, con su porcentaje del valor redondeado a centavos, en el centro
 * de costo de la sección de esa línea.
 *
 * Se conserva a propósito: se contabiliza aunque el ingreso diga que no
 * ("Contabilizar liquidación" en No), y el detalle va sin tildes ni comas.
 *
 * Cambia a propósito: si un concepto no tiene una de las dos cuentas se
 * rechaza, en vez de escribir una línea sin cuenta; y un ingreso con varias
 * vigencias solo contabiliza la última.
 */
final readonly class LiquidacionAsiento
{
    public function __construct(private LiquidacionCatalog $catalog)
    {
    }

    /**
     * @param  list<LiquidacionLine>  $lines
     * @return list<ComprobanteLine>
     *
     * @throws InvalidLiquidacion si un ingreso no tiene líneas o su concepto no tiene las dos cuentas
     */
    public function lines(string $thirdParty, array $lines): array
    {
        $entries = [];
        foreach ($lines as $line) {
            $incomeLines = $this->catalog->incomeLines($line->income);
            if ($incomeLines === []) {
                throw new InvalidLiquidacion("El ingreso {$line->income} no tiene líneas de contabilización.");
            }
            $detail = LegacyText::withoutAccents("Otros recaudos al concepto con codigo {$line->income} y descripcion {$line->incomeName}");
            foreach ($incomeLines as $incomeLine) {
                $costCenter = $this->catalog->costCenterOf((string) $incomeLine['seccion']);
                $concept = (string) $incomeLine['concepto'];
                $accounts = $this->catalog->conceptAccounts($concept, $costCenter);
                foreach (['debit' => 'débito', 'credit' => 'crédito'] as $side => $name) {
                    if ($accounts[$side] === '') {
                        throw new InvalidLiquidacion("El concepto {$concept} del ingreso {$line->income} no tiene cuenta {$name} en el centro de costo {$costCenter}. Corríjalo en la programación contable de Tesorería.");
                    }
                }
                $amount = round((float) $line->value * ((float) $incomeLine['porcentaje'] / 100), 2);
                $entries[] = ComprobanteLine::of($accounts['debit'], $thirdParty, $costCenter, $detail, $amount, 0.0);
                $entries[] = ComprobanteLine::of($accounts['credit'], $thirdParty, $costCenter, $detail, 0.0, $amount);
            }
        }

        return $entries;
    }
}
