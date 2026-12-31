<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Aprobacion;

use Illuminate\Database\Connection;
use Modules\GestionHumana\Liquidacion\InvalidLiquidacion;
use Modules\Presupuesto\EjecucionGastosDependencia\MesesEjecucion;
use Modules\Tesoreria\RetencionPago\InvalidRetencionPago;
use Modules\Tesoreria\Tercero\TerceroRecord;
use mysqli;

/** Lo que quedaría al aprobar una liquidación, sin guardar nada, y lo que lo impide. */
final readonly class PropuestaAprobacion
{
    public function __construct(private Connection $db, private mysqli $connection)
    {
    }

    /**
     * @return array{solicitud: int, total_solicitud: float, cdp: int, total_cdp: float, total_rp: float, impedimento: string|null, rps: list<array{id: int, tercero: string, nombre: string, valor: float}>, contabilidad: list<array{cuenta: string, nombre: string, debito: float, credito: float}>}
     *
     * @throws InvalidLiquidacion si ya no se puede aprobar
     */
    public function de(int $nomina, string $fecha): array
    {
        $liquidacion = (new AprobacionRepository($this->db))->porAprobar($nomina) ?? throw new InvalidLiquidacion(LiquidacionPorAprobar::NO_DISPONIBLE, 'liquidacion');
        $impedimento = $liquidacion->impedimento($fecha);
        $asiento = [];
        try {
            $asiento = LineaAsiento::de((new AsientoNomina($this->connection))->lineas($nomina, MesesEjecucion::NOMBRES[$liquidacion->mes], $fecha));
        } catch (InvalidLiquidacion | InvalidRetencionPago $e) {
            $impedimento ??= $e->getMessage();
        }
        $nombres = $this->db->table('terceros')->whereIn('cedulanit', array_column($liquidacion->rps, 'tercero'))->selectRaw('cedulanit, '.TerceroRecord::nameSql().' as nombre')->pluck('nombre', 'cedulanit');

        return [
            'solicitud' => $liquidacion->solicitud,
            'total_solicitud' => $liquidacion->totalSolicitud,
            'cdp' => $liquidacion->cdp,
            'total_cdp' => $liquidacion->totalCdp,
            'total_rp' => $liquidacion->totalRp,
            'impedimento' => $impedimento,
            'rps' => array_map(static fn (array $rp): array => ['id' => $rp['rp'], 'tercero' => $rp['tercero'], 'nombre' => (string) ($nombres[$rp['tercero']] ?? ''), 'valor' => $rp['valor']], $liquidacion->rps),
            'contabilidad' => (new AfectacionContable($this->db))->porCuenta(array_map(static fn ($linea): array => ['cuenta' => $linea->account, 'debito' => (float) $linea->debit, 'credito' => (float) $linea->credit], $asiento)),
        ];
    }
}
