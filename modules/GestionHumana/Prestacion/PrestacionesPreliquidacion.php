<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Prestacion;

use DateTimeImmutable;
use Illuminate\Database\Connection;
use Modules\GestionHumana\Contrato\RetiroRepository;
use Modules\GestionHumana\Contrato\TipoVinculacion;
use Modules\GestionHumana\NivelSalarial\NivelSalarialRepository;
use Modules\GestionHumana\Vacacion\Vacacion;
use Modules\GestionHumana\VariablesGenerales\SinVariablesGenerales;
use Modules\GestionHumana\VariablesGenerales\VariablesGenerales;
use Modules\GestionHumana\VariablesGenerales\VariablesGeneralesRepository;

/**
 * Calcula las prestaciones de una preliquidación y revisa las que se van a guardar: un
 * valor distinto del calculado necesita un motivo.
 */
final readonly class PrestacionesPreliquidacion
{
    /** Lo que cabe en la columna. */
    private const int MAXIMO_MOTIVO = 250;

    public function __construct(private Connection $db)
    {
    }

    /**
     * Si la base ya tiene las columnas del cálculo. Las agrega una migración que corre al
     * abrir la página de ingreso: a quien ya había entrado le faltan.
     */
    public function actualizada(): bool
    {
        $esquema = $this->db->getSchemaBuilder();

        return $esquema->hasColumn('hum_novedadespagos', 'motivo') && $esquema->hasColumn(VariablesGeneralesRepository::TABLA, 'dias_recreacion') && $esquema->hasColumn('hum_vacaciones', 'modalidad') && $esquema->hasColumn('hum_contratos', 'tipo_vinculacion') && (new RetiroRepository($this->db))->actualizada();
    }

    /**
     * Lo que se debe a cada contrato sin terminar y a los que se retiraron con fecha.
     *
     * @param  int  $id  la preliquidación que se calcula, para no contar sus propios pagos; 0 si es nueva
     * @return array<string, array<int, ResultadoPrestacion>>  por Prestacion::value y contrato
     *
     * @throws SinVariablesGenerales si el año no las tiene
     */
    public function calcular(int $anio, int $mes, int $id = 0): array
    {
        $periodo = new Mes($anio, $mes);
        $variables = $this->variables($anio);
        $resultados = [];
        foreach ($this->contratos($periodo, $id) as $codigo => $contrato) {
            if ($contrato->retiro !== null && $periodo->desde(Mes::de($contrato->retiro)) >= 0) {
                foreach (Prestacion::cases() as $prestacion) {
                    $resultados[$prestacion->value][$codigo] = CalculadoraRetiro::calcular($prestacion, $contrato, $contrato->retiro, $variables);
                }

                continue;
            }
            $resultados[Prestacion::BonificacionServicios->value][$codigo] = CalculadoraBonificacion::calcular($contrato, $periodo, $variables);
            $resultados[Prestacion::PrimaServicios->value][$codigo] = CalculadoraPrimaServicios::calcular($contrato, $periodo, $variables[$anio]);
            $resultados[Prestacion::PrimaNavidad->value][$codigo] = CalculadoraPrimaNavidad::calcular($contrato, $periodo, $variables[$anio]);
            foreach ([Prestacion::Cesantias, Prestacion::InteresesCesantias] as $prestacion) {
                $resultados[$prestacion->value][$codigo] = CalculadoraCesantias::calcular($prestacion, $contrato, $periodo, $variables);
            }
            foreach (Prestacion::deVacaciones() as $prestacion) {
                $resultados[$prestacion->value][$codigo] = CalculadoraVacaciones::calcular($prestacion, $contrato, $periodo, $variables[$anio]);
            }
        }

        return $resultados;
    }

    /**
     * Pone en cada pago lo que calculó el servidor (valor_calculado, calculo) y el motivo si es
     * otro valor. Un pago guardado que no cambió conserva los suyos: lo que vino después
     * no obliga a explicarlo.
     *
     * @param  list<array<string, mixed>>  $variables  lo que envía la pantalla: codigo y detalle
     * @return list<array<string, mixed>>
     *
     * @throws InvalidPrestacion si falta un motivo
     * @throws SinVariablesGenerales
     */
    public function revisar(array $variables, int $anio, int $mes, int $id = 0): array
    {
        $calculos = $this->calcular($anio, $mes, $id);
        $guardados = $this->guardados($anio, $mes, $id);
        foreach ($variables as &$variable) {
            foreach ($variable['detalle'] as &$pago) {
                $calculo = $calculos[$variable['codigo']][(int) $pago['codigo']] ?? null;
                $valor = (float) ($pago['valor_otros'] ?? 0);
                $motivo = trim((string) ($pago['motivo'] ?? ''));
                $guardado = $guardados[$variable['codigo'].'|'.(int) $pago['codigo']] ?? null;
                if ($calculo !== null && $guardado !== null && abs($guardado->valord - $valor) < 1 && $motivo === (string) $guardado->motivo) {
                    [$pago['valor_calculado'], $pago['calculo'], $pago['motivo']] = [$guardado->valor_calculado, $guardado->calculo, $motivo];

                    continue;
                }
                $cambio = $calculo?->valor !== null && abs($calculo->valor - $valor) >= 1;
                if ($cambio && ($motivo === '' || mb_strlen($motivo) > self::MAXIMO_MOTIVO)) {
                    throw new InvalidPrestacion("{$pago['nombre']}: el valor calculado es ".Pesos::escribir($calculo->valor).'. Escriba por qué se paga otro, en '.self::MAXIMO_MOTIVO.' letras como máximo.');
                }
                [$pago['valor_calculado'], $pago['calculo'], $pago['motivo']] = [$calculo?->valor, $calculo?->valor === null ? '' : $calculo->cuenta, $cambio ? $motivo : ''];
            }
            unset($pago);
        }
        unset($variable);

        return $variables;
    }

    /**
     * Los pagos de esa preliquidación, si sigue siendo del mismo mes.
     *
     * @return array<string, object>  por variable|contrato
     */
    private function guardados(int $anio, int $mes, int $id): array
    {
        if ($id === 0) {
            return [];
        }

        return $this->db->table('hum_novedadespagos AS p')->join('hum_novedadespagos_cab AS c', 'c.id', '=', 'p.codigo')
            ->where('c.id', $id)->where('c.vigencia', (string) $anio)->where('c.mes', (string) $mes)
            ->whereIn('p.tipo', array_column(Prestacion::cases(), 'value'))
            ->get(['p.tipo', 'p.idfun', 'p.valord', 'p.valor_calculado', 'p.calculo', 'p.motivo'])
            ->keyBy(static fn (object $fila): string => $fila->tipo.'|'.(int) $fila->idfun)->all();
    }

    /**
     * Las del año y, si existen, las del anterior: en enero se paga lo que se cumplió en diciembre.
     *
     * @return array<int, VariablesGenerales>
     */
    private function variables(int $anio): array
    {
        $repository = new VariablesGeneralesRepository($this->db);
        $variables = [$anio => $repository->deVigencia($anio)];
        try {
            $variables[$anio - 1] = $repository->deVigencia($anio - 1);
        } catch (SinVariablesGenerales) {
            // La calculadora dice que faltan, si las necesita.
        }

        return $variables;
    }

    /**
     * Los contratos sin terminar y los que se retiraron con fecha, con el cargo de la última
     * renovación si se renovaron. El ingreso es el del contrato inicial: una renovación no
     * interrumpe el año.
     *
     * @return array<int, ContratoPrestacion>
     */
    private function contratos(Mes $periodo, int $id): array
    {
        $anio = $periodo->anio;
        $retiros = (new RetiroRepository($this->db))->pagables($anio, $periodo->mes);
        // El modelo agrega un renglón en cada guardado: vale el último.
        $cesantias = $this->db->table('hum_contratos_seguridad')->orderBy('id')->pluck('cesantias', 'contrato_id');
        $cargos = $this->db->table('hum_contratos_renovacion AS r')->join('hum_contratos_novedades AS n', 'n.id', '=', 'r.novedad_id')
            ->orderBy('n.id')->orderBy('r.fecha_inicial')->pluck('r.cargo_id', 'n.contrato_id');
        $salarios = $this->db->table('planaccargos AS c')->join(NivelSalarialRepository::TABLA.' AS s', 's.id_nivel', '=', 'c.clasificacion')
            ->select('c.codcargo')->selectRaw(NivelSalarialRepository::valorSql($anio).' AS actual, '.NivelSalarialRepository::valorSql($anio - 1).' AS anterior')
            ->get()->keyBy('codcargo');
        $pagos = $this->pagos($anio, $id);
        $vacaciones = $this->vacaciones($anio);

        $contratos = [];
        foreach ($this->db->table('hum_contratos')->where('estado', '!=', 'TERMINADO')->orWhereIn('id', array_keys($retiros))->get(['id', 'fecha_inicial', 'cargo_id', 'estado', 'tipo_vinculacion']) as $fila) {
            $cargo = $fila->estado === 'ACTIVO' ? $fila->cargo_id : $cargos[$fila->id] ?? $fila->cargo_id;
            $contratos[(int) $fila->id] = new ContratoPrestacion(
                TipoVinculacion::tryFrom((string) $fila->tipo_vinculacion) ?? TipoVinculacion::PorDefinir,
                new DateTimeImmutable(substr((string) $fila->fecha_inicial, 0, 10)),
                [$anio => (float) ($salarios[$cargo]->actual ?? 0), $anio - 1 => (float) ($salarios[$cargo]->anterior ?? 0)],
                $pagos[(int) $fila->id] ?? [],
                $vacaciones[(int) $fila->id] ?? [],
                isset($retiros[$fila->id]) ? new DateTimeImmutable($retiros[$fila->id]) : null,
                ($cesantias[$fila->id] ?? '') === 'M',
            );
        }

        return $contratos;
    }

    /**
     * Las vacaciones activas que se pueden pagar ese año, con las del anterior para saber si
     * disfrutó las del último año, y las que empiezan en el mes siguiente.
     *
     * @return array<int, list<Vacacion>>  por contrato
     */
    private function vacaciones(int $anio): array
    {
        $vacaciones = [];
        $filas = $this->db->table('hum_vacaciones')->where('estado', 'S')->whereBetween('fecha_ini', [($anio - 1).'-01-01', ($anio + 1).'-01-31'])
            ->orderBy('fecha_ini')->orderBy('num_vaca')->get(['cod_fun', 'fecha_ini', 'fecha_fin', 'modalidad']);
        foreach ($filas as $fila) {
            $vacaciones[(int) $fila->cod_fun][] = Vacacion::fromRow($fila);
        }

        return $vacaciones;
    }

    /**
     * Los pagos de los tres últimos años que entran en alguna cuenta, solo de preliquidaciones activas.
     *
     * @return array<int, list<PagoAnterior>>  por contrato
     */
    private function pagos(int $anio, int $id): array
    {
        $pagos = [];
        $filas = $this->db->table('hum_novedadespagos AS p')->join('hum_novedadespagos_cab AS c', 'c.id', '=', 'p.codigo')
            ->where('c.estado', '!=', 'N')->where('c.id', '!=', $id)->where('c.vigencia', '>=', (string) ($anio - 2))
            ->whereIn('p.tipo', [ContratoPrestacion::GASTOS_REPRESENTACION, ...array_column(Prestacion::cases(), 'value')])
            ->orderBy('c.vigencia')->orderByRaw('CAST(c.mes AS UNSIGNED)')->orderBy('c.id')
            ->get(['c.id', 'c.vigencia', 'c.mes', 'p.tipo', 'p.idfun', 'p.valord']);
        foreach ($filas as $fila) {
            $pagos[(int) $fila->idfun][] = new PagoAnterior((int) $fila->id, (string) $fila->tipo, new Mes((int) $fila->vigencia, (int) $fila->mes), (float) $fila->valord);
        }

        $horas = $this->db->table('hum_novedadextras AS h')->join('hum_novedadespagos_cab AS c', 'c.id', '=', 'h.cab_id')
            ->where('c.estado', '!=', 'N')->where('c.id', '!=', $id)->where('c.vigencia', '>=', (string) ($anio - 2))
            ->get(['c.id', 'c.vigencia', 'c.mes', 'h.contrato_id', 'h.total']);
        foreach ($horas as $fila) {
            $pagos[(int) $fila->contrato_id][] = new PagoAnterior((int) $fila->id, ContratoPrestacion::HORAS, new Mes((int) $fila->vigencia, (int) $fila->mes), (float) $fila->total);
        }

        return $pagos;
    }
}
