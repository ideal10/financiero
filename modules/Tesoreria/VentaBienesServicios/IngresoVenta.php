<?php

declare(strict_types=1);

namespace Modules\Tesoreria\VentaBienesServicios;

use Modules\Tesoreria\Parametrizacion\Anomalia;

/**
 * Un ingreso de venta de bienes y servicios (`tesoingresos_ventas`) como lo
 * lista Buscar, con lo que está mal en su parametrización.
 */
final readonly class IngresoVenta
{
    /** Etiquetas de `tipoIngreso`; cualquier otro valor es Normal, como en la página legacy. */
    private const array INCOME_TYPES = ['salud' => 'Salud', 'sgr' => 'SGR', 'sgp' => 'SGP', 'educacion' => 'Educación'];

    /**
     * @param  string  $concept  "código - nombre" del concepto contable, o solo el código si no existe
     * @param  list<string>  $sources  los códigos de sus fuentes activas
     * @param  list<Anomalia>  $anomalias
     */
    public function __construct(
        public string $code,
        public string $name,
        public bool $isActive,
        public string $incomeType,
        public string $concept,
        public string $account,
        public array $sources = [],
        public array $anomalias = [],
    ) {
    }

    /**
     * @param  object  $row  fila de `tesoingresos_ventas` (codigo, nombre, estado, tipoIngreso)
     * @param  object|null  $line  su línea (concepto, cuentapres), o null si no tiene
     * @param  string|null  $conceptName  el nombre del concepto de la línea, o null si no existe
     * @param  list<string>  $sources
     * @param  list<Anomalia>  $anomalias
     */
    public static function fromRow(object $row, ?object $line, ?string $conceptName, array $sources, array $anomalias): self
    {
        $concept = (string) ($line->concepto ?? '');

        return new self(
            (string) $row->codigo,
            (string) $row->nombre,
            (string) $row->estado === 'S',
            self::INCOME_TYPES[(string) $row->tipoIngreso] ?? 'Normal',
            $conceptName === null ? ($concept === IngresoVentaForm::NONE ? '' : $concept) : $concept.' - '.$conceptName,
            (string) ($line->cuentapres ?? ''),
            $sources,
            $anomalias,
        );
    }

    /**
     * @return array{code: string, name: string, active: bool, income_type: string, concept: string, account: string, sources: list<string>, anomalies: list<array{type: string, message: string, error: bool}>}
     */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'active' => $this->isActive,
            'income_type' => $this->incomeType,
            'concept' => $this->concept,
            'account' => $this->account,
            'sources' => $this->sources,
            'anomalies' => array_map(static fn (Anomalia $anomalia): array => $anomalia->toArray(), $this->anomalias),
        ];
    }
}
