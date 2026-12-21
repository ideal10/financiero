<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComprobantesSinUtilizar;

use Modules\Contabilidad\TipoComprobanteCatalog;
use Illuminate\Database\Connection;

/**
 * Builds the Comprobantes sin utilizar report of the legacy screen
 * (`cont-compsinutilizar.php`): for each active voucher type by name, or for
 * the one chosen, the whole numbers from 1 to the type's highest number that
 * no voucher of the type has, whatever its status or date.
 *
 * The legacy screen asked the database once for each number; here the
 * numbers in use come in one query per type and the gaps are worked out
 * from them, with the same result. The type is compared with the vouchers'
 * type as a number and named after the first active type with its code, as
 * the legacy queries did. The quirks are kept (see
 * docs/es/contabilidad/comprobantes-sin-utilizar.md); each has its own test.
 */
final class ComprobantesSinUtilizarCalculator
{
    private readonly TipoComprobanteCatalog $catalog;

    public function __construct(private readonly Connection $db)
    {
        $this->catalog = new TipoComprobanteCatalog($db);
    }

    /**
     * @param  string  $voucherType  a `tipo_comprobante.codigo`; blank for every active type, by name
     * @return list<ComprobantesSinUtilizar>
     */
    public function calculate(string $voucherType = ''): array
    {
        $codes = $voucherType !== '' ? [$voucherType] : array_column($this->catalog->activeTypes(), 'code');

        return array_map(
            fn (string $code): ComprobantesSinUtilizar => new ComprobantesSinUtilizar($this->catalog->activeByCode($code)['name'], $this->gaps($code)),
            $codes,
        );
    }

    /**
     * The active voucher types for the filter, by name, as the legacy select
     * listed them.
     *
     * @return list<array{code: string, name: string}>
     */
    public function voucherTypes(): array
    {
        return $this->catalog->activeTypes();
    }

    /**
     * The whole numbers from 1 to the type's highest number (its whole part)
     * with no voucher: a number in use only counts when it is that whole
     * number, as the legacy `numerotipo='$i'` compared it.
     *
     * @return list<int>
     */
    private function gaps(string $code): array
    {
        $used = [];
        $highest = null;
        foreach ($this->db->table('comprobante_cab')->distinct()->select('numerotipo')->where('tipo_comp', $code)->get() as $row) {
            $number = (float) $row->numerotipo;
            $highest = $highest === null ? $number : max($highest, $number);
            if ($number >= 1 && floor($number) === $number) {
                $used[(int) $number] = true;
            }
        }

        $gaps = [];
        for ($number = 1; $highest !== null && $number <= $highest; $number++) {
            if (! isset($used[$number])) {
                $gaps[] = $number;
            }
        }

        return $gaps;
    }
}
