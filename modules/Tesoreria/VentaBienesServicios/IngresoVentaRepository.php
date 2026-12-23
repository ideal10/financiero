<?php

declare(strict_types=1);

namespace Modules\Tesoreria\VentaBienesServicios;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Tesoreria\OtrosTributos\IngresoRepository;
use Modules\Tesoreria\Parametrizacion\FiltroListado;

/**
 * Lee los ingresos de venta de bienes y servicios para Buscar y Editar.
 *
 * Se mantiene de teso-buscaingresosVentas.php: solo los de `estado` no vacío
 * y el orden del código como texto.
 *
 * La línea de un ingreso es la primera (por `id_det`) de su última
 * `vigencia`. La página legacy buscaba la de la vigencia del usuario, pero
 * Crear y Editar guardan la vigencia vacía, así que las columnas Presupuesto
 * y Concepto salían en blanco.
 */
final readonly class IngresoVentaRepository
{
    public function __construct(private Connection $db, private IngresoVentaCatalog $catalog)
    {
    }

    /**
     * @return list<IngresoVenta>
     */
    public function search(FiltroListado $filter = new FiltroListado()): array
    {
        $rows = $this->db->table('tesoingresos_ventas')->select('codigo', 'nombre', 'estado', 'tipoIngreso')->where('estado', '<>', '')->orderBy('codigo')->get()->all();

        $lines = [];
        foreach ($this->lineQuery()->get()->all() as $line) {
            $lines[IngresoRepository::key((string) $line->codigo)] ??= $line;
        }
        $sources = [];
        foreach ($this->db->table('tesoingresos_ventas_fuentes')->select('codigo', 'fuente')->where('estado', 'S')->orderBy('id')->get()->all() as $source) {
            $sources[IngresoRepository::key((string) $source->codigo)][(string) $source->fuente] = (string) $source->fuente;
        }
        $names = $this->catalog->shared->conceptNames();
        $keys = static fn (array $codes): array => array_fill_keys(array_map(static fn (mixed $code): string => IngresoRepository::key((string) $code), $codes), true);
        $withAccount = $keys($this->db->table('conceptoscontables_det')->where('estado', 'S')->where('modulo', '4')->where('tipo', 'C')->where('tipocuenta', 'N')->where('cuenta', '<>', '')->distinct()->pluck('codigo')->all());
        $enabled = $this->catalog->shared->enabledAccounts(array_values(array_map(static fn (object $line): string => (string) $line->cuentapres, $lines)));

        $incomes = [];
        foreach ($rows as $row) {
            $key = IngresoRepository::key((string) $row->codigo);
            $line = $lines[$key] ?? null;
            $concept = IngresoRepository::key((string) ($line->concepto ?? ''));
            $account = (string) ($line->cuentapres ?? '');
            $anomalias = IngresoVentaParametrizacion::diagnose(
                $line,
                isset($names[$concept]),
                isset($withAccount[$concept]),
                isset($enabled[IngresoRepository::key($account)]),
                $this->catalog->shared->classifierOf($account) !== null,
                isset($sources[$key]),
            );
            $income = IngresoVenta::fromRow($row, $line, $names[$concept] ?? null, array_values($sources[$key] ?? []), $anomalias);
            if ($filter->matches($income->code, $income->name, $income->isActive, $income->anomalias)) {
                $incomes[] = $income;
            }
        }

        return $incomes;
    }

    public function find(string $code): ?IngresoVentaDetalle
    {
        $row = $code === '' ? null : $this->db->table('tesoingresos_ventas')->where('codigo', $code)->first();
        if ($row === null) {
            return null;
        }
        $lines = $this->lineQuery()->where('d.codigo', $code)->get()->all();
        $price = $this->db->table('tesoingresos_ventas_precios')->where('ingreso', $code)->where('estado', 'S')->orderByDesc('precio')->orderByDesc('fecha')->value('precio');
        $sources = $this->db->table('tesoingresos_ventas_fuentes')->where('codigo', $code)->where('estado', 'S')->orderBy('id')->pluck('fuente')->all();

        return IngresoVentaDetalle::fromRow($row, $lines[0] ?? null, count($lines), $price, array_values(array_unique(array_map('strval', $sources))));
    }

    /**
     * El código que tomará Crear (el mayor numérico más uno, con cero a la
     * izquierda hasta dos cifras); se calcula otra vez al guardar.
     *
     * @throws InvalidIngresoVenta cuando no cabe en las cuatro letras de la columna
     */
    public function nextCode(): string
    {
        $code = str_pad((string) ((int) $this->db->table('tesoingresos_ventas')->whereRaw("codigo NOT REGEXP '^[a-z]'")->selectRaw('MAX(CAST(codigo AS INT)) AS ultimo')->value('ultimo') + 1), 2, '0', STR_PAD_LEFT);
        if (strlen($code) > 4) {
            throw new InvalidIngresoVenta('No quedan códigos de ingreso disponibles.');
        }

        return $code;
    }

    /**
     * El código anterior y el siguiente, en el orden de Buscar.
     *
     * @return array{previous: string|null, next: string|null}
     */
    public function neighbors(string $code): array
    {
        $query = fn (): Builder => $this->db->table('tesoingresos_ventas');
        $previous = $query()->where('codigo', '<', $code)->max('codigo');
        $next = $query()->where('codigo', '>', $code)->min('codigo');

        return ['previous' => $previous === null ? null : (string) $previous, 'next' => $next === null ? null : (string) $next];
    }

    /**
     * Las líneas de la última vigencia de cada ingreso.
     */
    private function lineQuery(): Builder
    {
        return $this->db->table('tesoingresos_ventas_det as d')
            ->select('d.codigo', 'd.concepto', 'd.cuentapres', 'd.cuenta_clasificadora')
            ->whereRaw('d.vigencia = (SELECT MAX(m.vigencia) FROM tesoingresos_ventas_det m WHERE m.codigo = d.codigo)')
            ->orderBy('d.id_det');
    }
}
