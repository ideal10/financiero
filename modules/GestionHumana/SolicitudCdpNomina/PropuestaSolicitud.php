<?php

declare(strict_types=1);

namespace Modules\GestionHumana\SolicitudCdpNomina;

use Illuminate\Database\Connection;
use Modules\Presupuesto\Cdp\CdpBasicoCatalog;
use Modules\Presupuesto\Cdp\LineaNominaCdp;
use Modules\Presupuesto\Cdp\LineasNominaQuery;
use Modules\Presupuesto\Cdp\SaldoRubroQuery;

/**
 * Lo que se le pide a Presupuesto por una liquidación, por cuenta. Son las mismas líneas con que
 * después se hace el CDP: sumadas de otra forma, el CDP podía no aceptar la solicitud.
 */
final readonly class PropuestaSolicitud
{
    private LineasNominaQuery $nomina;

    private CdpBasicoCatalog $cuentas;

    public function __construct(Connection $db)
    {
        $this->cuentas = new CdpBasicoCatalog($db);
        $this->nomina = new LineasNominaQuery($db, $this->cuentas, new SaldoRubroQuery($db));
    }

    /**
     * @return array{lineas: list<array{codigo: string, nombre: string, valor: float}>, total: float, problemas: list<string>}
     *     problemas, lo que no se puede certificar y por qué: con alguno no se puede hacer la solicitud
     */
    public function de(int $liquidacion): array
    {
        $valores = $problemas = [];
        foreach ($this->nomina->lines($liquidacion) as $linea) {
            if ($linea->problem !== '') {
                $problemas[] = self::problema($linea);
            }
            $valores[$linea->account] = round(($valores[$linea->account] ?? 0.0) + $linea->value, 2);
        }
        ksort($valores, SORT_STRING);

        return [
            'lineas' => array_map(fn (int|string $codigo, float $valor): array => ['codigo' => (string) $codigo, 'nombre' => $this->nombre((string) $codigo), 'valor' => $valor], array_keys($valores), $valores),
            'total' => round(array_sum($valores), 2),
            'problemas' => array_values(array_unique($problemas)),
        ];
    }

    /** El de la cuenta en el catálogo de gastos vigente. */
    public function nombre(string $codigo): string
    {
        return $codigo === '' ? '' : (string) ($this->cuentas->findAccount($codigo)['name'] ?? '');
    }

    private static function problema(LineaNominaCdp $linea): string
    {
        return "{$linea->employeeName}, {$linea->paymentName}: {$linea->problem}";
    }
}
