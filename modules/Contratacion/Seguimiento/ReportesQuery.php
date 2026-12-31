<?php

declare(strict_types=1);

namespace Modules\Contratacion\Seguimiento;

use App\Spreadsheet\ListingSpreadsheet;
use Illuminate\Database\Connection;

/** Arma los reportes del seguimiento con los contratos que admiten los filtros. */
final readonly class ReportesQuery
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  array<string, array<string, string>>  $nombres  los de los filtros, por lista y código
     */
    public function reporte(TipoReporte $tipo, ContratosSearch $filtros, string $corte, array $nombres = []): ReporteSeguimiento
    {
        $contratos = (new ContratosQuery($this->db))->todos($corte);
        // Las novedades se buscan por su propia fecha, no por la del contrato.
        $porNovedad = $tipo === TipoReporte::Novedades;
        $contratos = $filtros->deSituacion(($porNovedad ? $filtros->sinFechas() : $filtros)->filtrar($contratos));
        [$columnas, $filas] = match ($tipo) {
            TipoReporte::Contratos => self::contratos($contratos),
            TipoReporte::Vencimientos => self::vencimientos($contratos),
            TipoReporte::Liquidar => self::liquidar($contratos, $corte),
            TipoReporte::Supervisores => self::supervisores($contratos),
            TipoReporte::Contratistas => self::contratistas($contratos),
            TipoReporte::Plan => self::plan($contratos, (new AportesAlPlanQuery($this->db))->de($contratos, $corte)),
            TipoReporte::Novedades => self::novedades($contratos, $filtros->desde, $filtros->hasta),
            TipoReporte::Polizas => self::polizas($contratos, $corte),
        };

        return new ReporteSeguimiento($tipo, $filtros->descripcion($nombres), $columnas, $filas);
    }

    /**
     * @param  list<ContratoSeguido>  $contratos
     */
    private static function contratos(array $contratos): array
    {
        return [[
            ...self::columnasContrato(),
            self::columna('tipo', 'Tipo', 24),
            self::columna('supervisor', 'Supervisor', 28),
            self::columna('inicio', 'Inicio', 12, ListingSpreadsheet::DATE),
            self::columna('terminacion', 'Terminación', 12, ListingSpreadsheet::DATE),
            self::columna('situacion', 'Situación', 16),
            self::columna('alertas', 'Alertas', 30),
            self::columna('total', 'Valor total', 18, ListingSpreadsheet::AMOUNT),
            self::columna('obligacion', 'Ejecutado', 18, ListingSpreadsheet::AMOUNT),
            self::columna('pago', 'Pagado', 18, ListingSpreadsheet::AMOUNT),
        ], array_map(static fn (ContratoSeguido $seguido): array => self::fila($seguido) + [
            'tipo' => $seguido->contrato->tipo(),
            'inicio' => $seguido->inicio(),
            'alertas' => implode(', ', $seguido->toRow()['alertas']),
            'pago' => $seguido->contrato->pago(),
        ], $contratos)];
    }

    /**
     * @param  list<ContratoSeguido>  $contratos
     */
    private static function vencimientos(array $contratos): array
    {
        $activos = array_filter($contratos, static fn (ContratoSeguido $seguido): bool => $seguido->situacion()->estaActivo());

        return [[
            ...self::columnasContrato(),
            self::columna('supervisor', 'Supervisor', 30),
            self::columna('inicio', 'Inicio', 12, ListingSpreadsheet::DATE),
            self::columna('terminacion', 'Terminación', 12, ListingSpreadsheet::DATE),
            self::columna('dias', 'Días que faltan', 11, ListingSpreadsheet::NUMBER),
            self::columna('situacion', 'Situación', 16),
            self::columna('avance', 'Avance físico (%)', 11, ListingSpreadsheet::CODE),
            self::columna('total', 'Valor total', 18, ListingSpreadsheet::AMOUNT),
            self::columna('obligacion', 'Ejecutado', 18, ListingSpreadsheet::AMOUNT),
        ], self::ordenar(array_map(static fn (ContratoSeguido $seguido): array => self::fila($seguido) + [
            'inicio' => $seguido->inicio(),
            'dias' => $seguido->diasRestantes(),
            'avance' => $seguido->novedades->avance() === null ? 'Sin informe' : str_replace('.', ',', (string) $seguido->novedades->avance()),
        ], array_values($activos)), 'terminacion')];
    }

    /**
     * Los que ya terminaron y no tienen liquidación registrada. Los actos no se liquidan.
     *
     * @param  list<ContratoSeguido>  $contratos
     */
    private static function liquidar(array $contratos, string $corte): array
    {
        $terminados = array_filter($contratos, static fn (ContratoSeguido $seguido): bool => $seguido->contrato->principal->esContrato() && in_array($seguido->situacion(), [SituacionContrato::ConSaldo, SituacionContrato::Terminado], true));

        return [[
            ...self::columnasContrato(),
            self::columna('tipo', 'Tipo', 26),
            self::columna('terminacion', 'Terminación', 12, ListingSpreadsheet::DATE),
            self::columna('dias', 'Días desde que terminó', 12, ListingSpreadsheet::NUMBER),
            self::columna('plazo', 'Plazo para liquidar', 22),
            self::columna('total', 'Valor total', 18, ListingSpreadsheet::AMOUNT),
            self::columna('obligacion', 'Ejecutado', 18, ListingSpreadsheet::AMOUNT),
            self::columna('saldo', 'Saldo por liberar', 18, ListingSpreadsheet::AMOUNT),
        ], self::ordenar(array_map(static fn (ContratoSeguido $seguido): array => self::fila($seguido) + [
            'tipo' => $seguido->contrato->tipo(),
            'dias' => Fecha::dias($seguido->terminacion(), $corte),
            'plazo' => PlazoLiquidacion::en($corte, $seguido->terminacion(), $seguido->contrato->principal->tipo)->value,
        ], array_values($terminados)), 'terminacion')];
    }

    /**
     * @param  list<ContratoSeguido>  $contratos
     */
    private static function supervisores(array $contratos): array
    {
        return [[
            self::columna('nombre', 'Supervisor', 40),
            self::columna('documento', 'Documento', 16, ListingSpreadsheet::CODE),
            self::columna('contratos', 'Contratos', 11, ListingSpreadsheet::NUMBER),
            self::columna('activos', 'Sin terminar', 11, ListingSpreadsheet::NUMBER),
            self::columna('por_vencer', 'Por vencer', 11, ListingSpreadsheet::NUMBER),
            self::columna('suspendidos', 'Suspendidos', 12, ListingSpreadsheet::NUMBER),
            self::columna('sin_informe', 'Sin terminar y sin informe', 14, ListingSpreadsheet::NUMBER),
            ...self::columnasCifras(),
        ], self::agrupar(
            $contratos,
            static fn (ContratoSeguido $seguido): array => [$seguido->contrato->supervisor()->supervisor, $seguido->contrato->supervisor()->nombreSupervisor ?: 'Sin supervisor'],
        )];
    }

    /**
     * @param  list<ContratoSeguido>  $contratos
     */
    private static function contratistas(array $contratos): array
    {
        return [[
            self::columna('nombre', 'Contratista', 44),
            self::columna('documento', 'Documento', 16, ListingSpreadsheet::CODE),
            self::columna('contratos', 'Contratos', 11, ListingSpreadsheet::NUMBER),
            self::columna('activos', 'Sin terminar', 11, ListingSpreadsheet::NUMBER),
            ...self::columnasCifras(),
        ], self::agrupar(
            $contratos,
            static fn (ContratoSeguido $seguido): array => [$seguido->contrato->principal->documento, $seguido->contrato->principal->contratista],
        )];
    }

    /**
     * Una fila por contrato, proyecto e indicador. Los que no llevan proyecto no salen.
     *
     * @param  list<ContratoSeguido>  $contratos
     * @param  array<int, list<AporteAlPlan>>  $aportes
     */
    private static function plan(array $contratos, array $aportes): array
    {
        $filas = [];
        foreach ($contratos as $seguido) {
            foreach ($aportes[$seguido->contrato->principal->id] ?? [] as $aporte) {
                $filas[] = self::fila($seguido) + [
                    'sector' => $aporte->sector,
                    'proyecto' => trim("{$aporte->bpin} - {$aporte->proyecto}", ' -'),
                    'indicador' => trim("{$aporte->indicador} - {$aporte->nombreIndicador}", ' -'),
                    'metas' => implode('; ', array_map(static fn (array $meta): string => trim("{$meta['codigo']} {$meta['nombre']}"), $aporte->metas)) ?: 'Sin meta en el banco',
                    'compromiso' => $aporte->compromiso,
                    'obligado' => $aporte->obligacion,
                    'pago' => $aporte->pago,
                ];
            }
        }

        return [[
            self::columna('sector', 'Sector', 26),
            self::columna('proyecto', 'Proyecto', 44),
            self::columna('indicador', 'Indicador', 36),
            self::columna('metas', 'Metas', 36),
            self::columna('numero', 'Contrato', 13, ListingSpreadsheet::CODE),
            self::columna('contratista', 'Contratista', 32),
            self::columna('compromiso', 'Comprometido', 18, ListingSpreadsheet::AMOUNT),
            self::columna('obligado', 'Ejecutado', 18, ListingSpreadsheet::AMOUNT),
            self::columna('pago', 'Pagado', 18, ListingSpreadsheet::AMOUNT),
        ], self::ordenar($filas, 'sector', 'proyecto', 'indicador', 'numero')];
    }

    /**
     * @param  list<ContratoSeguido>  $contratos
     */
    private static function novedades(array $contratos, string $desde, string $hasta): array
    {
        $filas = [];
        foreach ($contratos as $seguido) {
            foreach ($seguido->novedades->vigentes as $novedad) {
                if (($desde === '' || $novedad->fecha >= $desde) && ($hasta === '' || $novedad->fecha <= $hasta)) {
                    $filas[] = self::fila($seguido) + ['fecha' => $novedad->fecha, 'novedad' => $novedad->tipo->nombre(), 'detalle' => $novedad->resumen(), 'usuario' => $novedad->creadoPor];
                }
            }
        }

        return [[
            self::columna('fecha', 'Fecha', 12, ListingSpreadsheet::DATE),
            self::columna('novedad', 'Novedad', 22),
            self::columna('numero', 'Contrato', 13, ListingSpreadsheet::CODE),
            self::columna('contratista', 'Contratista', 34),
            self::columna('detalle', 'Detalle', 60),
            self::columna('usuario', 'Registrada por', 26),
        ], self::ordenar($filas, 'fecha')];
    }

    /**
     * @param  list<ContratoSeguido>  $contratos
     */
    private static function polizas(array $contratos, string $corte): array
    {
        $filas = [];
        foreach ($contratos as $seguido) {
            foreach ($seguido->novedades->polizas() as $poliza) {
                $dias = (int) Fecha::dias($corte, $poliza->hasta);
                $filas[] = self::fila($seguido) + [
                    'poliza' => $poliza->numero,
                    'aseguradora' => $poliza->parte,
                    'expedida' => $poliza->fecha,
                    'vence' => $poliza->hasta,
                    'estado' => $dias < 0 ? 'Vencida' : ($dias <= ContratoSeguido::DIAS_POLIZA ? 'Por vencer' : 'Vigente'),
                    'asegurado' => $poliza->valor ?? 0.0,
                ];
            }
        }

        return [[
            self::columna('numero', 'Contrato', 13, ListingSpreadsheet::CODE),
            self::columna('contratista', 'Contratista', 34),
            self::columna('situacion', 'Situación del contrato', 18),
            self::columna('poliza', 'Póliza', 18, ListingSpreadsheet::CODE),
            self::columna('aseguradora', 'Aseguradora', 30),
            self::columna('expedida', 'Expedida', 12, ListingSpreadsheet::DATE),
            self::columna('vence', 'Vence', 12, ListingSpreadsheet::DATE),
            self::columna('estado', 'Estado', 13),
            self::columna('asegurado', 'Valor asegurado', 18, ListingSpreadsheet::AMOUNT),
        ], self::ordenar($filas, 'vence')];
    }

    /**
     * @param  list<ContratoSeguido>  $contratos
     * @param  callable(ContratoSeguido): array{string, string}  $de  documento y nombre
     * @return list<array<string, string|int|float>>  del mayor valor al menor
     */
    private static function agrupar(array $contratos, callable $de): array
    {
        $filas = [];
        foreach ($contratos as $seguido) {
            [$documento, $nombre] = $de($seguido);
            $fila = $filas[" {$documento}"] ?? ['id' => $documento, 'documento' => $documento, 'nombre' => $nombre, 'contratos' => 0, 'activos' => 0, 'por_vencer' => 0, 'suspendidos' => 0, 'sin_informe' => 0, 'total' => 0.0, 'compromiso' => 0.0, 'obligacion' => 0.0, 'pago' => 0.0];
            $situacion = $seguido->situacion();
            $fila['contratos']++;
            $fila['activos'] += (int) $situacion->estaActivo();
            $fila['por_vencer'] += (int) ($situacion === SituacionContrato::PorVencer);
            $fila['suspendidos'] += (int) ($situacion === SituacionContrato::Suspendido);
            $fila['sin_informe'] += (int) ($situacion->estaActivo() && $seguido->novedades->avance() === null);
            foreach (['total', 'compromiso', 'obligacion', 'pago'] as $cifra) {
                $fila[$cifra] = round($fila[$cifra] + $seguido->contrato->cifras()[$cifra], 2);
            }
            $filas[" {$documento}"] = $fila;
        }
        usort($filas, static fn (array $una, array $otra): int => [$otra['total'], $una['nombre']] <=> [$una['total'], $otra['nombre']]);

        return $filas;
    }

    /**
     * Lo de su contrato que usan las filas de casi todos.
     *
     * @return array<string, string|int|float>
     */
    private static function fila(ContratoSeguido $seguido): array
    {
        $contrato = $seguido->contrato;

        return [
            'id' => $contrato->principal->id,
            'numero' => $contrato->numero(),
            'contratista' => $contrato->principal->contratista,
            'objeto' => $contrato->principal->objeto,
            'supervisor' => $contrato->supervisor()->nombreSupervisor,
            'terminacion' => $seguido->terminacion(),
            'situacion' => $seguido->situacion()->nombre(),
            'total' => $contrato->valorTotal(),
            'obligacion' => $contrato->obligacion(),
            'saldo' => $contrato->saldo(),
        ];
    }

    /**
     * @return list<array{key: string, titulo: string, tipo: string, ancho: int}>
     */
    private static function columnasContrato(): array
    {
        return [self::columna('numero', 'Contrato', 13, ListingSpreadsheet::CODE), self::columna('contratista', 'Contratista', 34), self::columna('objeto', 'Objeto', 54)];
    }

    /**
     * @return list<array{key: string, titulo: string, tipo: string, ancho: int}>
     */
    private static function columnasCifras(): array
    {
        return [
            self::columna('total', 'Valor total', 19, ListingSpreadsheet::AMOUNT),
            self::columna('compromiso', 'Comprometido', 19, ListingSpreadsheet::AMOUNT),
            self::columna('obligacion', 'Ejecutado', 19, ListingSpreadsheet::AMOUNT),
            self::columna('pago', 'Pagado', 19, ListingSpreadsheet::AMOUNT),
        ];
    }

    /**
     * @return array{key: string, titulo: string, tipo: string, ancho: int}
     */
    private static function columna(string $key, string $titulo, int $ancho, string $tipo = ListingSpreadsheet::TEXT): array
    {
        return ['key' => $key, 'titulo' => $titulo, 'tipo' => $tipo, 'ancho' => $ancho];
    }

    /**
     * @param  list<array<string, string|int|float|null>>  $filas
     * @return list<array<string, string|int|float|null>>
     */
    private static function ordenar(array $filas, string ...$por): array
    {
        $llave = static fn (array $fila): array => array_map(static fn (string $campo): string|int|float|null => $fila[$campo], $por);
        usort($filas, static fn (array $una, array $otra): int => $llave($una) <=> $llave($otra));

        return $filas;
    }
}
