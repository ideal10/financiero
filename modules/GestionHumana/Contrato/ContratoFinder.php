<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

use DateTimeImmutable;
use Illuminate\Database\Connection;
use Illuminate\Support\Collection;
use Modules\GestionHumana\NivelSalarial\NivelSalarialRepository;
use Modules\Tesoreria\Tercero\TerceroRecord;

/**
 * Los contratos para Contratos laborales > Buscar y su Excel. Una entidad tiene unas
 * decenas: se leen todos y los filtros se aplican aquí, porque el tipo de contrato, la
 * terminación y los avisos dependen de la vinculación y de la última renovación.
 */
final readonly class ContratoFinder
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array{contratos: list<ContratoEncontrado>, total: int, paginas: int, estados: array<string, array{count: int}>, avisos: array<string, int>, cargos: list<array{codigo: int, nombre: string}>}
     *     contratos, los de la página; avisos, cuántos hay en total, y cargos, los de todos los contratos, sin importar los filtros
     */
    public function buscar(ContratoSearch $search, DateTimeImmutable $hoy): array
    {
        $todos = $this->todos($hoy);
        $encontrados = array_filter($todos, $search->encuentra(...));
        $contratos = array_values(array_filter($encontrados, $search->enEstado(...)));
        $avisos = [];
        foreach (AvisoContrato::cases() as $aviso) {
            $avisos[$aviso->value] = count(array_filter($todos, static fn (ContratoEncontrado $contrato): bool => $contrato->tieneAviso($aviso)));
        }
        $cargos = array_column($todos, 'cargo', 'cargoId');
        asort($cargos);

        return [
            'contratos' => $search->porPagina === null ? $contratos : array_slice($contratos, ($search->pagina - 1) * $search->porPagina, $search->porPagina),
            'total' => count($contratos),
            'paginas' => $search->porPagina === null ? 1 : max(1, (int) ceil(count($contratos) / $search->porPagina)),
            'estados' => array_map(static fn (int $cuantos): array => ['count' => $cuantos], array_count_values(array_column($encontrados, 'estado'))),
            'avisos' => $avisos,
            'cargos' => array_map(static fn (int $codigo, string $nombre): array => ['codigo' => $codigo, 'nombre' => $nombre], array_keys($cargos), $cargos),
        ];
    }

    /**
     * @return list<ContratoEncontrado>  el más reciente primero
     */
    private function todos(DateTimeImmutable $hoy): array
    {
        $contratos = $this->db->table('hum_contratos')->orderByDesc('id')->get(['id', 'tercero', 'tipo', 'tipo_vinculacion', 'periodo', 'fecha_inicial', 'fecha_final', 'cargo_id', 'estado']);
        $renovaciones = $this->db->table('hum_contratos_renovacion AS r')->join('hum_contratos_novedades AS n', 'n.id', '=', 'r.novedad_id')
            ->orderBy('n.id')->orderBy('r.id')->get(['n.contrato_id', 'r.tipo', 'r.periodo', 'r.fecha_final', 'r.cargo_id'])->keyBy('contrato_id');
        $retiros = (new RetiroRepository($this->db))->fechas();
        $cargos = $this->db->table('planaccargos')->select(['codcargo', 'nombrecargo'])->selectRaw(NivelSalarialRepository::valorSql((int) $hoy->format('Y'), 'planaccargos.clasificacion').' AS salario')->get()->keyBy('codcargo');
        $periodos = $this->db->table('humperiodos')->pluck('nombre', 'id_periodo');
        $terceros = $this->terceros($contratos->pluck('tercero'));

        return array_values($contratos->map(static function (object $fila) use ($renovaciones, $retiros, $cargos, $periodos, $terceros, $hoy): ContratoEncontrado {
            // Un terminado pudo no renovarse nunca: vale el contrato inicial.
            $vigente = $fila->estado === 'ACTIVO' ? $fila : $renovaciones[$fila->id] ?? $fila;
            $vinculacion = TipoVinculacion::tryFrom((string) $fila->tipo_vinculacion) ?? TipoVinculacion::PorDefinir;
            $contrato = $vinculacion->contrato((int) $vigente->tipo);
            $cargo = $cargos[$vigente->cargo_id] ?? null;

            return new ContratoEncontrado(
                (int) $fila->id,
                (string) $fila->tercero,
                isset($terceros[$fila->tercero]) ? TerceroRecord::name($terceros[$fila->tercero]) : '',
                (int) $vigente->cargo_id,
                trim((string) ($cargo->nombrecargo ?? '')),
                $vinculacion,
                $contrato,
                self::fecha($fila->fecha_inicial),
                // Lo que quedó escrito en uno indefinido no cuenta.
                $contrato === TipoContrato::Indefinido ? null : self::fecha($vigente->fecha_final),
                $fila->estado === 'TERMINADO' ? $retiros[$fila->id] ?? null : null,
                (float) ($cargo->salario ?? 0),
                (string) ($periodos[$vigente->periodo] ?? ''),
                (string) $fila->estado,
                $hoy,
            );
        })->all());
    }

    /**
     * @param  Collection<int, mixed>  $documentos
     * @return Collection<array-key, object>  por documento
     */
    private function terceros(Collection $documentos): Collection
    {
        return $this->db->table('terceros')->whereIn('cedulanit', $documentos->unique()->map(strval(...))->values())->get(['cedulanit', ...TerceroRecord::NAME_COLUMNS])->keyBy('cedulanit');
    }

    /** El modelo guarda "0000-00-00 00:00:00" si no hay fecha. */
    private static function fecha(mixed $valor): ?string
    {
        $fecha = substr((string) $valor, 0, 10);

        return $fecha === '' || str_starts_with($fecha, '0000') ? null : $fecha;
    }
}
