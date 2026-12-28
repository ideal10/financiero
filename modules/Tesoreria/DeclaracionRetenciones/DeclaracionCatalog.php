<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DeclaracionRetenciones;

use App\Query;
use Modules\Tesoreria\PagoTerceros\PagoTercerosCatalog;
use Modules\Tesoreria\RetencionPago\RetencionDefinicionLinea;
use mysqli;

/**
 * Lo que se puede declarar y qué parte de cada documento le toca a cada
 * concepto.
 */
final class DeclaracionCatalog
{
    private readonly PagoTercerosCatalog $payments;

    public function __construct(private readonly mysqli $connection)
    {
        $this->payments = new PagoTercerosCatalog($connection);
    }

    /**
     * Las retenciones y los ingresos activos, con el destino que muestra Pago
     * de recaudo a terceros, y los descuentos de la nómina.
     *
     * @return list<ConceptoDeclarado>
     */
    public function concepts(): array
    {
        $concepts = array_map(static fn (array $row): ConceptoDeclarado => new ConceptoDeclarado(
            $row['kind'],
            $row['movement'],
            $row['code'],
            trim($row['name']),
            $row['destinations'] !== [] ? $row['destinations'] : array_values(array_filter([$row['scope']])),
        ), $this->payments->concepts());

        $discounts = [];
        // Un descuento sin situación de fondos con el código de una variable no se distingue de ella: cuenta una vez.
        foreach (Query::select($this->connection, "SELECT codigo, nombre, beneficiario FROM humvariablesretenciones WHERE estado = 'S'
            UNION ALL SELECT id, nombre, tercero FROM tesomediodepagossf WHERE estado = 'S'") as $row) {
            $code = (string) $row['codigo'];
            $discounts["_{$code}"] ??= new ConceptoDeclarado(ConceptoDeclarado::DISCOUNT, $code, $code, trim((string) $row['nombre']), [ConceptoDeclarado::PAYROLL], (string) $row['beneficiario']);
        }

        return [...$concepts, ...array_values($discounts)];
    }

    /** Si las retenciones se causan en la obligación y no al girar. */
    public function causesInOrder(): bool
    {
        return $this->payments->causesInOrder();
    }

    /** El id de la retención que descuenta la nómina; '' si no hay. */
    public function payrollWithholding(): string
    {
        return $this->payments->payrollWithholding();
    }

    /**
     * Qué parte del valor de una retención se declara. Una simple va completa;
     * de una compuesta, sus líneas con concepto de ingreso que sean del destino.
     *
     * @param  string  $destination  '' todos
     * @return float  de 0 a 1
     */
    public function withholdingShare(ConceptoDeclarado $concept, string $destination): float
    {
        $definition = $this->payments->withholding($concept->movement);
        if ($definition === null || $definition->type !== 'C') {
            return 1.0;
        }
        $lines = array_filter($definition->lines, static fn (RetencionDefinicionLinea $line): bool => $line->incomeConcept !== ''
            && ($destination === '' || count($concept->destinations) < 2 || $line->destination === $destination));

        return min(1.0, array_sum(array_column($lines, 'percentage')) / 100);
    }

    /**
     * Qué parte de cada ingreso se declara: la de sus conceptos contables con
     * una cuenta de balance o de ingresos (clases 1 a 4) en esa fecha.
     *
     * @param  list<string>  $codes
     * @param  string  $date  Y-m-d
     * @return array<array-key, float>  código => de 0 a 1; el que falta no tiene cuenta
     */
    public function incomeShares(array $codes, string $date): array
    {
        if ($codes === []) {
            return [];
        }

        return array_map(static fn (mixed $percentage): float => (float) $percentage / 100, array_column(Query::select(
            $this->connection,
            'SELECT d.codigo, SUM(d.porcentaje) AS porcentaje FROM tesoingresos_det d
              WHERE d.codigo IN ('.self::marks($codes).') AND d.vigencia = (SELECT MAX(u.vigencia) FROM tesoingresos_det u WHERE u.codigo = d.codigo)
                AND EXISTS (SELECT 1 FROM conceptoscontables_det c WHERE c.codigo = d.concepto AND c.modulo = \'4\' AND c.tipo = \'C\' AND c.fechainicial <= ? AND LEFT(c.cuenta, 1) IN (\'1\', \'2\', \'3\', \'4\'))
              GROUP BY d.codigo',
            [...$codes, $date],
        ), 'porcentaje', 'codigo'));
    }

    /**
     * @param  array<array-key, mixed>  $values
     */
    public static function marks(array $values): string
    {
        return implode(', ', array_fill(0, count($values), '?'));
    }
}
