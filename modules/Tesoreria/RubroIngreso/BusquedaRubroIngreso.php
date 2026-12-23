<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RubroIngreso;

use Illuminate\Database\Connection;
use Modules\Presupuesto\Modificaciones\BusquedaRubroQuery;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Presupuesto\Modificaciones\FiltrosRubro;
use Modules\Presupuesto\Modificaciones\SeccionRed;

/**
 * El buscador de rubros de ingresos con que Recaudo Impuestos, Venta de
 * bienes y servicios y Retenciones Pagos escogen la cuenta presupuestal, la
 * fuente y la sección. Es el mismo de la modificación a la programación
 * presupuestal (BusquedaRubroQuery, clase ingreso): los rubros con
 * presupuesto inicial o modificaciones en la vigencia, con su saldo, pero
 * siempre en la base propia.
 */
final readonly class BusquedaRubroIngreso
{
    public const int POR_PAGINA = 25;

    private BusquedaRubroQuery $query;

    public function __construct(Connection $db, string $vigencia)
    {
        $this->query = new BusquedaRubroQuery(new SeccionRed('', '', static fn (): Connection => $db), new CatalogoRubros($db), $vigencia);
    }

    /**
     * Lee texto (parte del código, del nombre o de la fuente), los
     * filtros de FiltrosRubro::fromInput(), page y con_filtros (1: devuelve también las opciones de los filtros).
     *
     * @param  array<string, mixed>  $input
     * @return array{data: list<array<string, mixed>>, total: int, paginas: int, filtros: array<string, mixed>|null}
     */
    public function buscar(array $input): array
    {
        $texto = static fn (string $clave, int $largo): string => mb_substr(is_scalar($input[$clave] ?? null) ? trim((string) $input[$clave]) : '', 0, $largo);
        $resultado = $this->query->buscar(
            BusquedaRubroQuery::INGRESO,
            $texto('texto', 100),
            '',
            '',
            (int) $texto('page', 6),
            self::POR_PAGINA,
            FiltrosRubro::fromInput(array_filter($input, is_scalar(...))),
        );

        return [
            'data' => $resultado['filas'],
            'total' => $resultado['total'],
            'paginas' => $resultado['paginas'],
            'filtros' => $texto('con_filtros', 1) === '1' ? $this->query->opcionesFiltro(BusquedaRubroQuery::INGRESO) : null,
        ];
    }
}
