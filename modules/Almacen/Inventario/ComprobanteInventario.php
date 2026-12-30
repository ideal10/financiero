<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario;

use App\Query;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use mysqli;

/**
 * El comprobante de un documento de inventario: por cada línea, la cuenta del
 * inventario contra la que escogió quien lo hizo. Va en la transacción de
 * InventarioRecorder.
 *
 * Toma el número que sigue en su tipo, que no es el del documento: Almacén ya
 * tenía comprobantes de esos tipos.
 */
final readonly class ComprobanteInventario
{
    private ComprobanteStore $store;

    public function __construct(private mysqli $connection, private WriteGuard $guard)
    {
        $this->store = new ComprobanteStore($connection);
    }

    /**
     * Revisa el periodo también cuando el documento no hace comprobante.
     *
     * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite
     */
    public function assertPeriodoAbierto(string $fecha): void
    {
        $this->guard->assertOpen([$fecha]);
    }

    /**
     * @param  list<array{linea: LineaBorrador, articulo: array<string, mixed>, costo: int}>  $lineas  costo en centavos
     * @return ComprobanteKey|null null si no hay nada que contabilizar
     *
     * @throws InvalidInventario
     */
    public function crear(DocumentoBorrador $documento, int $numero, string $bodega, array $lineas): ?ComprobanteKey
    {
        $tipo = $documento->tipo->comprobante();
        if ($tipo === null || $documento->control !== Control::Contable) {
            return null;
        }

        $tercero = $documento->tercero !== '' ? $documento->tercero : $this->nitEntidad();
        $asientos = [];
        foreach ($lineas as $indice => ['linea' => $linea, 'articulo' => $articulo, 'costo' => $costo]) {
            $this->assertContrapartida($linea, $indice + 1);
            if ($costo === 0) {
                continue;
            }
            $inventario = $this->cuentaInventario($articulo, $linea->centroCosto, $documento->fecha);
            [$debito, $credito] = $documento->tipo->isEntrada() ? [$inventario, $linea->cuenta] : [$linea->cuenta, $inventario];
            $valor = Decimales::texto($costo, Decimales::VALOR);
            $detalle = mb_substr("{$documento->tipo->label()} {$numero}: {$articulo['codigo']} {$articulo['nombre']}", 0, 400);
            foreach ([[$debito, $valor, '0'], [$credito, '0', $valor]] as [$cuenta, $debe, $haber]) {
                $asientos[] = new ComprobanteLine(
                    $cuenta,
                    $tercero,
                    $linea->centroCosto,
                    $detalle,
                    $debe,
                    $haber,
                    assetNumber: (float) $articulo['codigo'],
                    quantity: (float) Decimales::texto($linea->cantidad, Decimales::CANTIDAD),
                    warehouseLocation: $bodega,
                );
            }
        }

        return $asientos === [] ? null : $this->store->create($tipo, null, $documento->fecha, $documento->descripcion, $asientos, CabeceraTotals::DebitCredit, $this->guard)->key;
    }

    public function reversar(ComprobanteKey $original, string $fecha, string $motivo): ComprobanteKey
    {
        return $this->store->addReversal($original, $fecha, $motivo, CabeceraTotals::DebitCredit, $this->guard)->key;
    }

    /**
     * La cuenta del concepto contable del grupo que rige ese día: la del centro
     * de costo o, como en las salidas de antes, la de cualquiera si ese no
     * tiene.
     *
     * @param  array<string, mixed>  $articulo
     *
     * @throws InvalidInventario
     */
    private function cuentaInventario(array $articulo, string $centro, string $fecha): string
    {
        $filas = Query::select(
            $this->connection,
            "SELECT cuenta FROM conceptoscontables_det
              WHERE codigo = ? AND modulo = '5' AND tipo = 'AE' AND debito = 'S' AND estado = 'S' AND cuenta <> '' AND fechainicial <= ?
              ORDER BY cc = ? DESC, fechainicial DESC, id_det DESC LIMIT 1",
            [$articulo['concepto'], $fecha, $centro],
        );

        return (string) ($filas[0]['cuenta'] ?? throw new InvalidInventario("El grupo {$articulo['grupo']} no tiene cuenta de inventario para esa fecha. Revise su concepto contable en Parametrización."));
    }

    /**
     * @throws InvalidInventario
     */
    private function assertContrapartida(LineaBorrador $linea, int $numero): void
    {
        if (Query::select($this->connection, "SELECT 1 FROM centrocosto WHERE id_cc = ? AND estado = 'S'", [$linea->centroCosto]) === []) {
            throw new InvalidInventario("Línea {$numero}: escoja el centro de costo.");
        }
        if (Query::select($this->connection, "SELECT 1 FROM cuentasnicsp WHERE cuenta = ? AND tipo = 'Auxiliar' AND estado = 'S'", [$linea->cuenta]) === []) {
            throw new InvalidInventario("Línea {$numero}: escoja una cuenta auxiliar activa para la contrapartida.");
        }
    }

    private function nitEntidad(): string
    {
        return trim((string) (Query::select($this->connection, "SELECT nit FROM configbasica WHERE estado = 'S' LIMIT 1")[0]['nit'] ?? ''));
    }
}
