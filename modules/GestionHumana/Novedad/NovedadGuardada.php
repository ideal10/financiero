<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Novedad;

/** Unas vacaciones o una incapacidad como están en la base. */
final readonly class NovedadGuardada
{
    /**
     * @param  string  $desde  Y-m-d, como $hasta y $fecha, la de registro
     * @param  array<string, string>  $textos  por su columna, los de ClaseNovedad::textos()
     * @param  list<LineaNovedad>  $lineas  en orden
     */
    public function __construct(
        public ClaseNovedad $clase,
        public int $id,
        public string $fecha,
        public int $contrato,
        public string $documento,
        public string $desde,
        public string $hasta,
        public string $tipo,
        public array $textos,
        public bool $salud,
        public bool $riesgos,
        public bool $parafiscales,
        public float $salario,
        public string $estado,
        public array $lineas,
    ) {
    }

    /** @param  iterable<object>  $detalle  sus filas de la tabla de detalle */
    public static function fromRow(ClaseNovedad $clase, object $fila, iterable $detalle): self
    {
        $lineas = [];
        foreach ($detalle as $mes) {
            $lineas[] = new LineaNovedad((int) $mes->vigencia, (int) $mes->mes, (float) ($mes->porcentaje ?? 100), (int) $mes->{$clase->columnaDias()}, (float) $mes->valor_dia);
        }
        // Las de dos años se guardaban con enero antes que diciembre.
        usort($lineas, static fn (LineaNovedad $una, LineaNovedad $otra): int => $una->periodo() <=> $otra->periodo());

        return new self(
            $clase,
            (int) $fila->{$clase->llave()},
            (string) $fila->fecha,
            (int) $fila->cod_fun,
            (string) $fila->doc_funcionario,
            (string) $fila->fecha_ini,
            (string) $fila->fecha_fin,
            (string) $fila->{$clase->columnaTipo()},
            array_map(static fn (string $columna): string => (string) $fila->{$columna}, array_combine(array_keys($clase->textos()), array_keys($clase->textos()))),
            $fila->paga_ibc === 'S',
            $fila->paga_arl === 'S',
            $fila->paga_para === 'S',
            (float) $fila->salario,
            (string) $fila->estado,
            $lineas,
        );
    }

    /**
     * Los meses que ya están en una nómina con estos días.
     *
     * @param  array<string, MesDescontado>  $meses  los del contrato
     * @return array<string, MesDescontado>
     */
    public function tomados(array $meses): array
    {
        return $this->estado === 'S' ? array_filter($meses, fn (MesDescontado $mes, string $periodo): bool => $mes->tomado() && array_any($this->lineas, static fn (LineaNovedad $linea): bool => $linea->periodo() === $periodo && $linea->dias > 0), ARRAY_FILTER_USE_BOTH) : [];
    }
}
