<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

use Illuminate\Database\Connection;

/** Lo que ha pasado con un contrato: sus cargos, renovaciones y retiros, y qué se puede deshacer. */
final readonly class HistorialContrato
{
    private CargoRepository $cargos;

    private ContratoRepository $contratos;

    public function __construct(private Connection $db)
    {
        $this->cargos = new CargoRepository($db);
        $this->contratos = new ContratoRepository($db);
    }

    /**
     * @return array{
     *     cargos: list<array{id: int, cargo: string, motivo: string, desde: string|null, hasta: string|null, acto: string, acto_fecha: string|null}>,
     *     novedades: list<array{id: int, nombre: string, detalle: string, desde: string|null, hasta: string|null, registrada: string|null, es_retiro: bool}>,
     *     titular: string|null,
     *     ultima: array{nombre: string, detalle: string, bloqueo: string}|null
     * }  titular, el cargo al que vuelve quien está encargado; ultima, la que se puede deshacer
     */
    public function leer(int $id): array
    {
        $contrato = $this->db->table('hum_contratos')->where('id', $id)->first(['tipo', 'tipo_vinculacion', 'fecha_inicial', 'fecha_final', 'fecha_creacion', 'estado']) ?? throw new InvalidContrato('El contrato no existe.');
        $retiro = $contrato->estado === 'TERMINADO' ? (new RetiroRepository($this->db))->fecha($id) : null;
        $ultima = $this->ultima($id);

        return [
            'cargos' => $this->cargos->delContrato($id)->map(static fn (object $cargo): array => [
                'id' => (int) $cargo->id,
                'cargo' => trim((string) $cargo->cargo),
                'motivo' => MotivoCargo::from($cargo->motivo)->nombre().match ($cargo->paga_diferencia ?? null) {
                    'S' => ', con la diferencia salarial',
                    'N' => ', sin la diferencia salarial',
                    default => '',
                },
                'desde' => ContratoRepository::fecha($cargo->desde),
                'hasta' => ContratoRepository::fecha($cargo->hasta) ?? $retiro,
                'acto' => (string) $cargo->acto_numero,
                'acto_fecha' => ContratoRepository::fecha($cargo->acto_fecha),
            ])->all(),
            'novedades' => $this->novedades($id, $contrato),
            'titular' => $this->cargos->titular($id)?->cargo,
            'ultima' => $ultima === null ? null : ['nombre' => $ultima['nombre'], 'detalle' => $ultima['detalle'], 'bloqueo' => $ultima['bloqueo']],
        ];
    }

    /**
     * El último cambio de cargo, renovación o retiro: el único que se puede deshacer.
     *
     * @return array{esCargo: bool, id: int, nombre: string, detalle: string, bloqueo: string}|null
     *     bloqueo, por qué no se puede; vacío si se puede
     */
    public function ultima(int $contrato): ?array
    {
        $novedad = $this->db->table(RetiroRepository::TABLA.' AS n')->leftJoin('hum_contratos_motivos AS m', 'm.id', '=', 'n.motivo_id')->where('n.contrato_id', $contrato)->orderByDesc('n.id')->first(['n.*', 'm.motivo']);
        $cargo = $this->cargos->actual($contrato);
        // Un cambio de cargo guarda la novedad que había: si sigue siendo la última, el cambio vino después.
        if ($cargo !== null && MotivoCargo::from($cargo->motivo)->esCambio() && (int) $cargo->novedad_id >= (int) ($novedad->id ?? 0)) {
            $anterior = $this->cargos->delContrato($contrato)->slice(-2, 1)->first();

            return [
                'esCargo' => true,
                'id' => (int) $cargo->id,
                'nombre' => MotivoCargo::from($cargo->motivo)->nombre(),
                'detalle' => trim((string) $anterior->cargo).' → '.trim((string) $cargo->cargo),
                'bloqueo' => $this->nomina($contrato, $cargo->linea_nomina, (string) $cargo->creado) ?: $this->repetido($contrato, (int) $anterior->cargo_id),
            ];
        }
        if ($novedad === null) {
            return null;
        }
        $esRetiro = (int) $novedad->tipo === RetiroRepository::RETIRO;

        return [
            'esCargo' => false,
            'id' => (int) $novedad->id,
            'nombre' => $esRetiro ? 'Retiro' : 'Renovación',
            'detalle' => $esRetiro ? (string) $novedad->motivo : 'Vuelven las condiciones que tenía antes.',
            'bloqueo' => $this->nomina($contrato, $novedad->linea_nomina, (string) $novedad->fecha) ?: ($esRetiro ? $this->repetido($contrato, (int) $cargo?->cargo_id) : ''),
        ];
    }

    /** El último renglón de preliquidación que hay: se guarda con cada novedad, para saber si después la usó una nómina. */
    public function lineaNomina(): int
    {
        return (int) $this->db->table('hum_novedadespagos')->max('id');
    }

    /**
     * Cada vez que cambia una preliquidación sus renglones son nuevos: los del contrato que van
     * después de la novedad ya se liquidaron con ella. El número de la preliquidación no sirve
     * para esto, porque una anterior a la novedad se puede volver a guardar. De las novedades
     * anteriores a este dato se mira la fecha.
     */
    private function nomina(int $contrato, mixed $linea, string $registrada): string
    {
        $fila = $this->db->table('hum_novedadespagos AS d')->join('hum_novedadespagos_cab AS c', 'c.id', '=', 'd.codigo')->where('d.idfun', $contrato)->where('c.estado', '<>', 'N')
            ->when($linea === null, static fn ($q) => $q->where('c.fecha_nueva', '>=', substr($registrada, 0, 10)), static fn ($q) => $q->where('d.id', '>', (int) $linea))
            ->orderByDesc('c.id')->first(['c.id', 'c.mes', 'c.vigencia']);

        return $fila === null ? '' : sprintf('Ya la usó la preliquidación %d, de %02d/%s.', $fila->id, $fila->mes, $fila->vigencia);
    }

    /** Al deshacer no pueden quedar dos contratos vigentes de la misma persona en un cargo. */
    private function repetido(int $contrato, int $cargo): string
    {
        $abierto = $this->contratos->abierto((string) $this->db->table('hum_contratos')->where('id', $contrato)->value('tercero'), $cargo, $contrato);

        return $abierto === null ? '' : "La persona ya tiene el contrato $abierto en ese cargo.";
    }

    /** @return list<array<string, mixed>>  desde las condiciones iniciales */
    private function novedades(int $id, object $contrato): array
    {
        $vinculacion = TipoVinculacion::tryFrom((string) $contrato->tipo_vinculacion) ?? TipoVinculacion::PorDefinir;
        $condiciones = static function (object $fila) use ($vinculacion): array {
            $tipo = $vinculacion->contrato((int) $fila->tipo);

            return [
                'detalle' => $tipo === TipoContrato::NoAplica ? '' : $tipo->nombre(),
                'desde' => ContratoRepository::fecha($fila->fecha_inicial),
                'hasta' => $tipo === TipoContrato::Indefinido ? null : ContratoRepository::fecha($fila->fecha_final),
            ];
        };
        $renovaciones = $this->db->table('hum_contratos_renovacion')->orderBy('id')->get(['novedad_id', 'tipo', 'fecha_inicial', 'fecha_final'])->keyBy('novedad_id');
        $filas = [['id' => 0, 'nombre' => 'Contrato inicial', ...$condiciones($contrato), 'registrada' => ContratoRepository::fecha($contrato->fecha_creacion), 'es_retiro' => false]];
        foreach ($this->db->table(RetiroRepository::TABLA.' AS n')->leftJoin('hum_contratos_motivos AS m', 'm.id', '=', 'n.motivo_id')->where('n.contrato_id', $id)->orderBy('n.id')->get(['n.*', 'm.motivo']) as $novedad) {
            $esRetiro = (int) $novedad->tipo === RetiroRepository::RETIRO;
            $filas[] = [
                'id' => (int) $novedad->id,
                'nombre' => $esRetiro ? 'Retiro' : 'Renovación',
                ...($esRetiro || ! isset($renovaciones[$novedad->id]) ? ['detalle' => (string) $novedad->motivo, 'desde' => null, 'hasta' => ContratoRepository::fecha($novedad->fecha_retiro)] : $condiciones($renovaciones[$novedad->id])),
                'registrada' => ContratoRepository::fecha($novedad->fecha),
                'es_retiro' => $esRetiro,
            ];
        }

        return $filas;
    }
}
