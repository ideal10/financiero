<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Aprobacion;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use DateTimeImmutable;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\GestionHumana\Liquidacion\InvalidLiquidacion;
use Modules\Presupuesto\EjecucionGastosDependencia\MesesEjecucion;
use Modules\Tesoreria\RetencionPago\InvalidRetencionPago;
use Modules\Tesoreria\Tercero\TerceroRecord;
use mysqli;
use Throwable;

/**
 * Aprueba una liquidación, y anula o refleja una aprobación: el documento, el estado de la liquidación, el
 * comprobante tipo 4 y la auditoría se guardan juntos o no se guarda nada.
 *
 * El pago de empleados queda con una aprobación por persona, cada una con su RP; la planilla, con
 * una sola, a nombre del tercero de su RP.
 */
final readonly class AprobacionRecorder
{
    public const int COMPROBANTE = 4;

    public const string FUNCION = 'Aprobar nomina';

    private const array LINEAS = ['Cuenta', 'Detalle', 'Débito', 'Crédito'];

    public function __construct(private mysqli $connection)
    {
    }

    /**
     * @return non-empty-list<int> los números
     *
     * @throws InvalidLiquidacion
     * @throws InvalidComprobanteWrite si la fecha está cerrada para el usuario
     * @throws InvalidRetencionPago
     */
    public function aprobar(LiquidacionPorAprobar $liquidacion, string $fecha, WriteGuard $guard, AuditContext $auditoria): array
    {
        $dia = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        if ($dia === false || $dia->format('Y-m-d') !== $fecha) {
            throw new InvalidLiquidacion('Escriba la fecha de la aprobación.', 'fecha');
        }
        $impedimento = $liquidacion->impedimento($fecha);
        if ($impedimento !== null) {
            throw new InvalidLiquidacion($impedimento, $fecha < $liquidacion->fechaRp ? 'fecha' : 'liquidacion');
        }
        $guard->assertOpen([$fecha]);

        return $this->atomically(function () use ($liquidacion, $fecha, $guard, $auditoria): array {
            // Dos usuarios no la aprueban a la vez.
            if ((Query::select($this->connection, 'SELECT estado FROM humnomina WHERE id_nom = ? FOR UPDATE', [$liquidacion->nomina])[0]['estado'] ?? '') !== 'S') {
                throw new InvalidLiquidacion(LiquidacionPorAprobar::NO_DISPONIBLE, 'liquidacion');
            }
            $mes = MesesEjecucion::NOMBRES[$liquidacion->mes];
            $asiento = (new AsientoNomina($this->connection))->lineas($liquidacion->nomina, $mes, $fecha);
            if ($asiento === []) {
                throw new InvalidLiquidacion("La liquidación {$liquidacion->nomina} no tiene valores para aprobar.", 'liquidacion');
            }
            $esPlanilla = $liquidacion->tipo === LiquidacionPorAprobar::PLANILLA;
            // Como siempre, mayor que el de toda liquidación y toda aprobación.
            $numero = (int) Query::select($this->connection, 'SELECT GREATEST((SELECT COALESCE(MAX(id_nom), 0) FROM humnomina), COALESCE(MAX(id_aprob), 0)) AS ultimo FROM humnomina_aprobado FOR UPDATE')[0]['ultimo'];

            $numeros = [];
            foreach ($esPlanilla ? [null] : array_values(array_unique(array_column($asiento, 'empleado'))) as $empleado) {
                $numeros[] = ++$numero;
                $rp = $liquidacion->rpDe($empleado);
                $tercero = $rp['tercero'] ?? (string) $empleado;
                $nombre = $this->nombre($tercero);
                if ($rp === null) {
                    throw new InvalidLiquidacion("No hay RP para $tercero-$nombre. Hágalo en Presupuesto y vuelva a aprobar.", 'liquidacion');
                }
                $descripcion = $liquidacion->descripcion.($esPlanilla ? '' : " $tercero-$nombre");
                Query::execute(
                    $this->connection,
                    "INSERT INTO humnomina_aprobado (id_aprob, id_nom, fecha, estado, tipo_mov, id_cdp, tercero, ntercero, persoaprobo, vigencia, id_solicitud, descripcion, id_rp) VALUES (?, ?, ?, 'S', ?, ?, ?, '', '', ?, ?, ?, ?)",
                    [$numero, $liquidacion->nomina, $fecha, AprobacionReader::MOVIMIENTO, $liquidacion->cdp, $tercero, (string) $liquidacion->vigencia, $liquidacion->solicitud, $descripcion, $rp['rp']],
                );
                $lineas = LineaAsiento::de($asiento, $empleado);
                (new ComprobanteStore($this->connection))->create(self::COMPROBANTE, $numero, $fecha, self::concepto($numero, $mes, $esPlanilla ? '' : "$tercero-$nombre"), $lineas, CabeceraTotals::Zero, $guard);
                $this->auditar($auditoria, AuditAction::Create, $numero, new AuditDetail([
                    'Liquidación' => "{$liquidacion->nomina} - {$liquidacion->descripcion}",
                    'Fecha' => $fecha,
                    'Tercero' => "$tercero - $nombre",
                    'Solicitud' => (string) $liquidacion->solicitud,
                    'CDP' => (string) $liquidacion->cdp,
                    'RP' => (string) $rp['rp'],
                    'Valor' => AuditDetail::amount($rp['valor']),
                ], self::LINEAS, self::filas($lineas)));
            }
            Query::execute($this->connection, "UPDATE humnomina SET estado = 'P' WHERE id_nom = ?", [$liquidacion->nomina]);

            return $numeros;
        });
    }

    /**
     * La liquidación vuelve a quedar por aprobar cuando se anulen todas las suyas.
     *
     * @throws InvalidLiquidacion
     * @throws InvalidComprobanteWrite si la fecha está cerrada para el usuario
     */
    public function anular(int $numero, WriteGuard $guard, AuditContext $auditoria): void
    {
        $this->atomically(function () use ($numero, $guard, $auditoria): void {
            $fila = Query::select($this->connection, 'SELECT id_nom, fecha, tercero, estado FROM humnomina_aprobado WHERE id_aprob = ? AND tipo_mov = ? FOR UPDATE', [$numero, AprobacionReader::MOVIMIENTO])[0]
                ?? throw new InvalidLiquidacion("La aprobación $numero no existe.");
            if ($fila['estado'] !== 'S') {
                throw new InvalidLiquidacion("La aprobación $numero ya está anulada.");
            }
            $egreso = Query::select($this->connection, "SELECT id_egreso FROM tesoegresosnomina WHERE id_orden = ? AND estado = 'S' LIMIT 1", [$numero])[0]['id_egreso'] ?? null;
            if ($egreso !== null) {
                throw new InvalidLiquidacion("La aprobación $numero ya tiene el egreso $egreso. Anúlelo primero en Tesorería.");
            }
            $guard->assertOpen([(string) $fila['fecha']]);

            $comprobantes = new ComprobanteStore($this->connection);
            $llave = new ComprobanteKey(self::COMPROBANTE, $numero);
            if ($comprobantes->reader()->activeHeaderExists($llave)) {
                $comprobantes->annul($llave, $guard);
            }
            Query::execute($this->connection, "UPDATE humnomina_aprobado SET estado = 'N' WHERE id_aprob = ? AND tipo_mov = ?", [$numero, AprobacionReader::MOVIMIENTO]);
            Query::execute($this->connection, "UPDATE humnomina SET estado = 'S' WHERE id_nom = ?", [$fila['id_nom']]);
            $this->auditar($auditoria, AuditAction::Annul, $numero, AuditDetail::changes(
                ['Liquidación' => (string) $fila['id_nom'], 'Tercero' => $fila['tercero'].' - '.$this->nombre((string) $fila['tercero'])],
                ['Estado' => 'Activa'],
                ['Estado' => 'Anulada'],
            ));
        });
    }

    /**
     * Vuelve a escribir el comprobante de una aprobación con las cuentas de hoy (Contabilidad >
     * Reflejar documentos). El de una anulada queda anulado.
     *
     * @throws InvalidLiquidacion
     * @throws InvalidComprobanteWrite si la fecha está cerrada para el usuario
     * @throws InvalidRetencionPago
     */
    public function reflejar(int $numero, WriteGuard $guard, AuditContext $auditoria): void
    {
        $this->atomically(function () use ($numero, $guard, $auditoria): void {
            $fila = Query::select(
                $this->connection,
                'SELECT a.id_nom, a.fecha, a.tercero, a.estado, n.mes, n.tipo FROM humnomina_aprobado a JOIN humnomina n ON n.id_nom = a.id_nom WHERE a.id_aprob = ? AND a.tipo_mov = ? FOR UPDATE',
                [$numero, AprobacionReader::MOVIMIENTO],
            )[0] ?? throw new InvalidLiquidacion("La aprobación $numero no existe.");
            $tercero = (string) $fila['tercero'];
            $esPlanilla = (int) $fila['tipo'] === LiquidacionPorAprobar::PLANILLA;
            $mes = MesesEjecucion::NOMBRES[(int) $fila['mes']];
            $lineas = LineaAsiento::de((new AsientoNomina($this->connection))->lineas((int) $fila['id_nom'], $mes, (string) $fila['fecha']), $esPlanilla ? null : $tercero);
            $comprobantes = new ComprobanteStore($this->connection);
            $llave = new ComprobanteKey(self::COMPROBANTE, $numero);
            $comprobantes->rewrite($llave, (string) $fila['fecha'], self::concepto($numero, $mes, $esPlanilla ? '' : $tercero.'-'.$this->nombre($tercero)), $lineas, CabeceraTotals::Zero, $guard);
            if ($fila['estado'] !== 'S') {
                $comprobantes->annul($llave, $guard);
            }
            $this->auditar($auditoria, AuditAction::Reflect, $numero, new AuditDetail(['Liquidación' => (string) $fila['id_nom'], 'Fecha' => (string) $fila['fecha']], self::LINEAS, self::filas($lineas)));
        });
    }

    private static function concepto(int $numero, string $mes, string $tercero): string
    {
        return "CAUSACION $numero MES $mes".($tercero === '' ? '' : ", $tercero");
    }

    /**
     * @param  list<ComprobanteLine>  $lineas
     * @return list<list<string>>
     */
    private static function filas(array $lineas): array
    {
        return array_map(static fn (ComprobanteLine $linea): array => [$linea->account, $linea->detail, AuditDetail::amount((float) $linea->debit), AuditDetail::amount((float) $linea->credit)], $lineas);
    }

    private function nombre(string $documento): string
    {
        return TerceroRecord::name(Query::select($this->connection, 'SELECT '.implode(', ', TerceroRecord::NAME_COLUMNS).' FROM terceros WHERE cedulanit = ? LIMIT 1', [$documento])[0] ?? []);
    }

    private function auditar(AuditContext $auditoria, AuditAction $accion, int $numero, AuditDetail $detalle): void
    {
        (new AuditLog($this->connection))->record(new AuditEntry($auditoria, $accion, self::FUNCION, (string) $numero, $detalle));
    }

    /**
     * @template T
     *
     * @param  callable(): T  $accion
     * @return T
     */
    private function atomically(callable $accion): mixed
    {
        $this->connection->begin_transaction();
        try {
            $resultado = $accion();
            $this->connection->commit();

            return $resultado;
        } catch (Throwable $e) {
            $this->connection->rollback();
            throw $e;
        }
    }
}
