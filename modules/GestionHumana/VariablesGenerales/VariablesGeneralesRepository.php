<?php

declare(strict_types=1);

namespace Modules\GestionHumana\VariablesGenerales;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Tesoreria\Tercero\TerceroRecord;

/**
 * Lee las variables generales de nómina, una fila por vigencia.
 */
final readonly class VariablesGeneralesRepository
{
    public const string TABLA = 'admfiscales';

    public const int POR_PAGINA = 25;

    public function __construct(private Connection $db)
    {
    }

    /**
     * Una página de resultados, la vigencia más reciente primero.
     *
     * @param  string  $vigencia  el comienzo del año; vacío, todas
     * @param  int  $porPagina  0 para todas
     * @return array{filas: list<array<string, int|float>>, total: int, paginas: int, pagina: int}
     */
    public function buscar(string $vigencia = '', int $porPagina = self::POR_PAGINA, int $pagina = 1): array
    {
        $consulta = $this->db->table(self::TABLA)
            ->when($vigencia !== '', static fn (Builder $q): Builder => $q->where('vigencia', 'like', addcslashes($vigencia, '\\%_').'%'));

        $total = (clone $consulta)->count();
        $paginas = $porPagina === 0 ? 1 : max(1, (int) ceil($total / $porPagina));
        $pagina = max(1, min($pagina, $paginas));
        if ($porPagina > 0) {
            $consulta->forPage($pagina, $porPagina);
        }

        return [
            'filas' => $consulta->orderByDesc('vigencia')->get()->map(static function (object $fila): array {
                $variables = VariablesGenerales::fromRow($fila);

                return ['id' => (int) $fila->id, 'vigencia' => $variables->vigencia, ...$variables->valores, 'horas_mensuales' => $variables->horasMensuales];
            })->all(),
            'total' => $total,
            'paginas' => $paginas,
            'pagina' => $pagina,
        ];
    }

    public function encontrar(int $id): ?VariablesGenerales
    {
        $fila = $this->db->table(self::TABLA)->where('id', $id)->first();

        return $fila === null ? null : VariablesGenerales::fromRow($fila);
    }

    /**
     * Las que se usan para calcular la nómina de una vigencia.
     *
     * @throws SinVariablesGenerales si no se han creado: no se usan las de otro año
     */
    public function deVigencia(int $vigencia): VariablesGenerales
    {
        $fila = $this->db->table(self::TABLA)->where('vigencia', (string) $vigencia)->first();

        return $fila === null ? throw new SinVariablesGenerales($vigencia) : VariablesGenerales::fromRow($fila);
    }

    /**
     * El salario mínimo de cada vigencia, para lo que pasa de un año a otro.
     *
     * @return array<int, float>
     */
    public function salariosMinimos(): array
    {
        return $this->db->table(self::TABLA)->orderBy('vigencia')->get()->mapWithKeys(static function (object $fila): array {
            $variables = VariablesGenerales::fromRow($fila);

            return [$variables->vigencia => $variables->valores['salario']];
        })->all();
    }

    /**
     * Todas, de la más antigua a la más reciente, para pasar de una a otra.
     *
     * @return list<array{id: int, vigencia: int}>
     */
    public function vigencias(): array
    {
        return $this->db->table(self::TABLA)->orderBy('vigencia')->get(['id', 'vigencia'])
            ->map(static fn (object $fila): array => ['id' => (int) $fila->id, 'vigencia' => (int) $fila->vigencia])->all();
    }

    /**
     * Los ids de la vigencia anterior y la siguiente; 0 si no hay. De un id
     * que no existe, la anterior es la más reciente.
     *
     * @return array{anterior: int, siguiente: int}
     */
    public function vecinos(int $id): array
    {
        $ids = $this->db->table(self::TABLA)->orderBy('vigencia')->pluck('id')->map(intval(...))->all();
        $posicion = array_search($id, $ids, true);
        if ($posicion === false) {
            return ['anterior' => $ids === [] ? 0 : $ids[count($ids) - 1], 'siguiente' => 0];
        }

        return ['anterior' => $ids[$posicion - 1] ?? 0, 'siguiente' => $ids[$posicion + 1] ?? 0];
    }

    /**
     * El documento y el nombre de cada tercero; el nombre va vacío si no existe.
     *
     * @return array<string, array{code: string, name: string}>  por campo de VariablesGenerales::TERCEROS
     */
    public function terceros(VariablesGenerales $variables): array
    {
        $nombres = $this->db->table('terceros')
            ->whereIn('cedulanit', array_values($variables->terceros))
            ->get(['cedulanit', ...TerceroRecord::NAME_COLUMNS])
            ->mapWithKeys(static fn (object $fila): array => ['t'.$fila->cedulanit => TerceroRecord::name($fila)]);

        return array_map(static fn (string $documento): array => ['code' => $documento, 'name' => (string) ($nombres['t'.$documento] ?? '')], $variables->terceros);
    }
}
