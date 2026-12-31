<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Aprobacion;

use App\Query;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\GestionHumana\Liquidacion\InvalidLiquidacion;
use Modules\Tesoreria\RetencionPago\CuentasConcepto;
use Modules\Tesoreria\RetencionPago\InvalidRetencionPago;
use Modules\Tesoreria\RetencionPago\Reparto;
use Modules\Tesoreria\RetencionPago\RetencionDefiniciones;
use Modules\Tesoreria\RetencionPago\RetencionParametrizacionCheck;
use mysqli;

/**
 * El comprobante que causa una liquidación (tipo 4), igual para aprobarla y para reflejarla. Por
 * cada pago, y en este orden:
 * - lo devengado: el gasto contra lo que queda por pagar al empleado;
 * - sus descuentos y retenciones, y lo que aporta: de lo que se le debe a lo que se le debe a la
 *   entidad que lo recibe;
 * - lo que aporta el empleador: el gasto contra lo que se le debe a la entidad.
 *
 * Un sueldo sin neto no lleva su línea, como siempre.
 */
final readonly class AsientoNomina
{
    /** Parámetro de nómina, columna de humnomina_det, detalle, quién lo recibe y si lo paga el empleado. */
    private const array APORTES = [
        ['pension_empleador', 'pensionemp', 'Aporte pensión empleador', 'tercero_afp', false],
        ['pension_empleado', 'pension', 'Aporte pensión empleado', 'tercero_afp', true],
        ['pension_empleado', 'fondosolid', 'Fondo de solidaridad', 'tercero_afp', true],
        ['salud_empleador', 'saludemp', 'Aporte salud empleador', 'tercero_eps', false],
        ['salud_empleado', 'salud', 'Aporte salud empleado', 'tercero_eps', true],
        ['cajacompensacion', 'cajacf', 'Aporte caja compensación', 'cajac_doc', false],
        ['arp', 'arp', 'Aporte ARL', 'tercero_arl', false],
        ['icbf', 'icbf', 'Aporte ICBF', 'icbf_doc', false],
        ['sena', 'sena', 'Aporte SENA', 'sena_doc', false],
        ['esap', 'esap', 'Aporte ESAP', 'esap_cod', false],
        ['iti', 'instecnicos', 'Aporte institutos técnicos', 'istec_doc', false],
    ];

    /** La letra del presupuesto del contrato: la del concepto contable y la columna de la variable. */
    private const array PRESUPUESTO = ['I' => ['IN', 'inversion'], 'G' => ['CP', 'gastoscomerc']];

    private const array FUNCIONAMIENTO = ['F', 'funcionamiento'];

    private const string SUELDO = '01';

    private const int APRENDIZ = 4;

    public function __construct(private mysqli $connection)
    {
    }

    /**
     * @param  string  $mes  el nombre, para el detalle de las líneas
     * @param  string  $fecha  Y-m-d, la del documento
     * @return list<LineaAsiento>
     *
     * @throws InvalidLiquidacion si a algo le falta la cuenta: la pantalla anterior lo dejaba por fuera sin avisar
     * @throws InvalidRetencionPago si una retención no se puede contabilizar
     */
    public function lineas(int $nomina, string $mes, string $fecha): array
    {
        $parametros = Query::select($this->connection, 'SELECT * FROM humparametrosliquida LIMIT 1')[0] ?? [];
        $entidad = Query::select($this->connection, 'SELECT nit, cajac_doc, icbf_doc, sena_doc, esap_cod, istec_doc FROM configbasica LIMIT 1')[0] ?? [];
        $variables = Query::select($this->connection, "SELECT codigo, funcionamiento, inversion, gastoscomerc FROM ccpethumvariables WHERE estado = 'S'");
        $parafiscales = Query::select($this->connection, "SELECT codigo, funcionamiento, inversion, gastoscomerc FROM humparafiscalesccpet_det WHERE estado = 'S' ORDER BY id_det");
        $descuentos = Query::select($this->connection, 'SELECT d.*, r.modo_pago FROM humnomina_det_desc d LEFT JOIN humretenempleados r ON r.id = d.id_descuento WHERE d.id_nom = ? ORDER BY d.id', [$nomina]);
        $cuentas = new CuentasNomina($this->connection);
        $asiento = $faltan = [];

        foreach (Query::select(
            $this->connection,
            'SELECT d.*, v.nombre AS variable, v.funcionamiento, v.inversion, v.gastoscomerc
               FROM humnomina_det d LEFT JOIN ccpethumvariables v ON v.codigo = d.tipopago WHERE d.id_nom = ? ORDER BY d.id',
            [$nomina],
        ) as $pago) {
            $empleado = (string) $pago['cedulanit'];
            $centro = (string) $pago['cc'];
            $sector = substr((string) $pago['indicador_producto'], 0, 2);
            $agregar = static function (string $debito, string $credito, string $terceroDebito, string $terceroCredito, float $valor, string $detalle) use (&$asiento, &$faltan, $empleado, $centro, $mes): void {
                if ($debito === '' || $credito === '') {
                    $faltan["$detalle, centro de costo $centro"] = true;

                    return;
                }
                foreach ([[$debito, $terceroDebito, $valor, 0.0], [$credito, $terceroCredito, 0.0, $valor]] as [$cuenta, $tercero, $alDebito, $alCredito]) {
                    $asiento[] = new LineaAsiento($empleado, ComprobanteLine::of($cuenta, $tercero, $centro, "$detalle mes de $mes", $alDebito, $alCredito));
                }
            };

            [$tipo, $concepto] = $this->concepto($pago, $variables, $parametros);
            if ((float) $pago['devendias'] > 0) {
                $gasto = $cuentas->gasto($concepto, $tipo, $centro, $tipo === self::FUNCIONAMIENTO[0] ? '' : $sector);
                if ($pago['tipopago'] !== self::SUELDO || (float) $pago['netopagar'] > 0) {
                    $agregar($gasto['cuenta'], $gasto['asociada'], $empleado, $empleado, (float) $pago['devendias'], (string) $pago['variable']);
                }
                if ((float) $pago['otrasdeduc'] != 0 || (float) $pago['retefte'] != 0) {
                    $porPagar = $cuentas->gasto($concepto, $tipo, $centro)['asociada'];
                    foreach ($descuentos as $descuento) {
                        if ((int) $descuento['contrato_id'] !== (int) $pago['idfuncionario'] || $descuento['tipo_pago'] !== $pago['tipopago'] || (float) $descuento['valor'] <= 0) {
                            continue;
                        }
                        foreach ($this->destinos($descuento, (string) ($entidad['nit'] ?? ''), $empleado, $centro, $fecha) as [$cuenta, $tercero, $valor]) {
                            $agregar($porPagar, $cuenta, $empleado, $tercero, $valor, (string) $descuento['descripcion']);
                        }
                    }
                }
            }

            // Lo que aporta el empleado sale de lo que se le debe por este pago.
            [$tipoAportes, $columnaAportes] = self::PRESUPUESTO[$pago['ptto_para']] ?? self::FUNCIONAMIENTO;
            $delPago = (string) $pago[(self::PRESUPUESTO[$pago['ptto_pago']] ?? self::FUNCIONAMIENTO)[1]];
            foreach (self::APORTES as [$parametro, $columna, $detalle, $recibe, $esDelEmpleado]) {
                $valor = (float) $pago[$columna];
                if ($valor <= 0) {
                    continue;
                }
                $aporte = self::conceptoDe($parafiscales, (string) ($parametros[$parametro] ?? ''), $columnaAportes);
                if ($esDelEmpleado) {
                    $agregar($cuentas->gasto($delPago, $tipoAportes, $centro)['asociada'], $cuentas->porPagar($aporte, $tipoAportes, $centro), $empleado, (string) $pago[$recibe], $valor, $detalle);

                    continue;
                }
                $documento = (string) ($pago[$recibe] ?? $entidad[$recibe] ?? '');
                if (! isset($pago[$recibe]) && in_array($documento, ['', '0'], true)) {
                    $documento = $empleado;
                }
                $gasto = $cuentas->gasto($aporte, $tipoAportes, $centro, $tipoAportes === self::FUNCIONAMIENTO[0] ? '' : $sector);
                $agregar($gasto['cuenta'], $gasto['asociada'], $documento, $documento, $valor, $detalle);
            }
        }
        if ($faltan !== []) {
            throw new InvalidLiquidacion('No tiene cuenta contable: '.implode('; ', array_slice(array_keys($faltan), 0, 5)).'. Corríjalo en Contabilidad (conceptos contables de nómina).');
        }

        return $asiento;
    }

    /**
     * El tipo y el concepto contable de lo devengado: el sueldo, por la variable de sueldo de los
     * parámetros; lo demás, por la suya.
     *
     * @param  array<string, mixed>  $pago
     * @param  list<array<string, mixed>>  $variables
     * @param  array<string, mixed>  $parametros
     * @return array{string, string}
     */
    private function concepto(array $pago, array $variables, array $parametros): array
    {
        if ($pago['tipopago'] !== self::SUELDO) {
            [$tipo, $columna] = self::PRESUPUESTO[$pago['ptto_pago']] ?? self::FUNCIONAMIENTO;

            return [$tipo, (string) $pago[$columna]];
        }
        $sueldo = (string) ($parametros[(int) $pago['tipo_contrato'] === self::APRENDIZ ? 'aprendiz_sena' : 'sueldo'] ?? '');

        return [
            (self::PRESUPUESTO[$pago['ptto_salario']] ?? self::FUNCIONAMIENTO)[0],
            self::conceptoDe($variables, $sueldo, (self::PRESUPUESTO[$pago['ptto_para']] ?? self::FUNCIONAMIENTO)[1]),
        ];
    }

    /**
     * El concepto contable de un parámetro. La inversión usa el de funcionamiento, como siempre: la
     * cuenta la separa el tipo del concepto.
     *
     * @param  list<array<string, mixed>>  $filas
     */
    private static function conceptoDe(array $filas, string $codigo, string $columna): string
    {
        $fila = array_find($filas, static fn (array $una): bool => (string) $una['codigo'] === $codigo);

        return (string) ($fila[$columna === 'inversion' ? 'funcionamiento' : $columna] ?? '');
    }

    /**
     * A qué cuenta y a quién va un descuento. Una retención se reparte entre las líneas de su
     * parametrización.
     *
     * @param  array<string, mixed>  $descuento
     * @return list<array{string, string, float}>
     *
     * @throws InvalidRetencionPago
     */
    private function destinos(array $descuento, string $nit, string $empleado, string $centro, string $fecha): array
    {
        $codigo = (string) $descuento['tipo_retencion'];
        $valor = (float) $descuento['valor'];
        if ($descuento['tipo_descuento'] === 'DE') {
            $destino = $descuento['modo_pago'] === 'CSF'
                ? Query::select($this->connection, "SELECT v.beneficiario, d.cuenta FROM humvariablesretenciones v JOIN humvariablesretenciones_det d ON d.codigo = v.codigo WHERE v.codigo = ? AND d.credito = 'S' ORDER BY d.fechainicial LIMIT 1", [$codigo])
                : Query::select($this->connection, 'SELECT ? AS beneficiario, cuentacontable AS cuenta FROM tesomediodepagossf WHERE id = ?', [$nit, $codigo]);

            return [[(string) ($destino[0]['cuenta'] ?? ''), (string) ($destino[0]['beneficiario'] ?? $empleado), $valor]];
        }

        $retencion = RetencionDefiniciones::forMysqli($this->connection)->byCode($codigo) ?? throw new InvalidRetencionPago("La retención $codigo de la nómina no existe.");
        RetencionParametrizacionCheck::forMysqli($this->connection)->assertUsable([$retencion], checksBudget: false);
        $destinos = [];
        foreach (Reparto::of($valor, $retencion->percentages(), 100.0) as $i => $parte) {
            if ($parte > 0) {
                $cuenta = CuentasConcepto::forMysqli($this->connection)->require($retencion, CuentasConcepto::INCOME, $retencion->lines[$i]->incomeConcept, $centro, $fecha, debit: false);
                $destinos[] = [$cuenta, in_array($nit, ['', '0'], true) ? $empleado : $nit, $parte];
            }
        }

        return $destinos;
    }
}
