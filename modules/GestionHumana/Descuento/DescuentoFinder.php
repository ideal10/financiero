<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Descuento;

use DateTimeImmutable;
use Illuminate\Database\Connection;
use Modules\Tesoreria\Tercero\TerceroRecord;

/**
 * Los descuentos para Descuentos > Buscar y su Excel. Son unos cientos por año: se leen
 * todos y los filtros se aplican aquí, porque lo pagado y los avisos salen de las cuotas.
 */
final readonly class DescuentoFinder
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array{descuentos: list<DescuentoEncontrado>, total: int, paginas: int, estados: array<string, array{count: int}>, avisos: array<string, int>}
     *     descuentos, los de la página; avisos, cuántos hay en total, sin importar los filtros
     */
    public function buscar(DescuentoSearch $search, DateTimeImmutable $hoy): array
    {
        $todos = $this->todos($hoy);
        $encontrados = array_filter($todos, $search->encuentra(...));
        $descuentos = array_values(array_filter($encontrados, $search->enEstado(...)));

        return [
            'descuentos' => $search->porPagina === null ? $descuentos : array_slice($descuentos, ($search->pagina - 1) * $search->porPagina, $search->porPagina),
            'total' => count($descuentos),
            'paginas' => $search->porPagina === null ? 1 : max(1, (int) ceil(count($descuentos) / $search->porPagina)),
            'estados' => array_map(static fn (int $cuantos): array => ['count' => $cuantos], array_count_values(array_column($encontrados, 'estado'))),
            'avisos' => $this->contar($todos),
        ];
    }

    /** @return array<string, int>  cuántos hay con cada AvisoDescuento */
    public function avisos(DateTimeImmutable $hoy): array
    {
        return $this->contar($this->todos($hoy));
    }

    /**
     * @param  list<DescuentoEncontrado>  $descuentos
     * @return array<string, int>
     */
    private function contar(array $descuentos): array
    {
        $avisos = [];
        foreach (AvisoDescuento::cases() as $aviso) {
            $avisos[$aviso->value] = count(array_filter($descuentos, static fn (DescuentoEncontrado $descuento): bool => $descuento->aviso() === $aviso));
        }

        return $avisos;
    }

    /** @return list<DescuentoEncontrado>  el más reciente primero */
    private function todos(DateTimeImmutable $hoy): array
    {
        $cuotas = (new CuotaRepository($this->db))->porDescuento();
        $variables = (new CatalogoDescuento($this->db))->nombres();
        $contratos = $this->db->table('hum_contratos')->get(['id', 'tercero', 'estado'])->keyBy('id');
        $terceros = $this->db->table('terceros')->whereIn('cedulanit', $contratos->pluck('tercero')->map(strval(...))->unique()->values())
            ->get(['cedulanit', ...TerceroRecord::NAME_COLUMNS])->keyBy('cedulanit');
        $mesActual = $hoy->format('Y-m');

        return array_values($this->db->table(DescuentoRecorder::TABLA)->where('estado', '<>', '')->orderByDesc('id')
            ->get(['id', 'fecha', 'idfuncionario', 'empleado', 'descripcion', 'modo_pago', 'id_retencion', 'deuda', 'estado'])
            ->map(static function (object $fila) use ($cuotas, $variables, $contratos, $terceros, $mesActual): DescuentoEncontrado {
                // La persona es la del contrato: en los traídos del sistema anterior, `empleado` puede ser otra.
                $contrato = $contratos[(int) $fila->idfuncionario] ?? null;
                $documento = (string) ($contrato->tercero ?? $fila->empleado);
                $variable = "{$fila->modo_pago}:{$fila->id_retencion}";

                return new DescuentoEncontrado(
                    (int) $fila->id,
                    (string) $fila->fecha,
                    (int) $fila->idfuncionario,
                    $documento,
                    isset($terceros[$documento]) ? TerceroRecord::name($terceros[$documento]) : '',
                    (string) $fila->descripcion,
                    $variable,
                    $variables[$variable] ?? (string) $fila->id_retencion,
                    (float) $fila->deuda,
                    (string) $fila->estado,
                    ($contrato->estado ?? '') === 'TERMINADO',
                    $cuotas[(int) $fila->id] ?? [],
                    $mesActual,
                );
            })->all());
    }
}
