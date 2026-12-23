<?php

declare(strict_types=1);

namespace Modules\Tesoreria\VentaBienesServicios;

/**
 * Un ingreso de venta como está guardado: sus datos, su precio activo, su
 * línea y sus fuentes activas. Los nombres de los códigos los agrega
 * IngresoVentaCatalog::describe().
 */
final readonly class IngresoVentaDetalle
{
    /** Las etiquetas de la auditoría, en el orden en que se muestran. */
    public const array AUDIT_LABELS = ['Nombre', 'Precio venta', 'Concepto IVA', 'Contabiliza liquidación', 'Concepto contable', 'Cuenta presupuestal', 'Cuenta clasificadora', 'Fuentes', 'Tipo', 'Tipo ingreso', 'Destino'];

    /**
     * @param  string  $type  `tipo`: S simple, C compuesto
     * @param  string  $vatConcept  '' si no tiene (guardado vacío o `-1`)
     * @param  int  $lineCount  líneas guardadas en su última vigencia
     * @param  list<string>  $sources
     */
    public function __construct(
        public string $code,
        public string $name,
        public string $status,
        public string $type,
        public string $incomeType,
        public string $destination,
        public string $price,
        public string $vatConcept,
        public string $accounted,
        public string $concept,
        public string $budgetAccount,
        public string $classifierAccount,
        public int $lineCount,
        public array $sources,
    ) {
    }

    /**
     * @param  object  $row  fila de `tesoingresos_ventas`
     * @param  object|null  $line  su línea (concepto, cuentapres, cuenta_clasificadora)
     * @param  list<string>  $sources
     */
    public static function fromRow(object $row, ?object $line, int $lineCount, mixed $price, array $sources): self
    {
        $clean = static fn (mixed $code): string => (string) $code === IngresoVentaForm::NONE ? '' : (string) $code;

        return new self(
            (string) $row->codigo,
            (string) $row->nombre,
            (string) $row->estado,
            (string) $row->tipo,
            (string) $row->tipoIngreso,
            (string) $row->terceros,
            is_numeric($price) ? (string) $price : '0',
            $clean($row->concepto_iva),
            (string) $row->gravado,
            $clean($line->concepto ?? ''),
            (string) ($line->cuentapres ?? ''),
            (string) ($line->cuenta_clasificadora ?? ''),
            $lineCount,
            $sources,
        );
    }

    /**
     * El ingreso como queda al guardar el formulario: simple, normal y sin
     * destino, los únicos valores que escribía la página legacy.
     *
     * @param  string  $status  el que tenía (S si es nuevo)
     */
    public static function fromForm(string $code, IngresoVentaForm $form, string $status = 'S'): self
    {
        return new self($code, $form->name, $status, 'S', 'normal', '', $form->price, $form->vatConcept, $form->accounted, $form->concept, $form->budgetAccount, $form->classifierAccount, 1, $form->sources);
    }

    /**
     * @return array<string, string>  etiqueta => valor
     */
    public function auditHeader(): array
    {
        return array_combine(self::AUDIT_LABELS, [
            $this->name,
            number_format((float) $this->price, 2, '.', ','),
            $this->vatConcept,
            $this->accounted === 'S' ? 'Si' : 'No',
            $this->concept,
            $this->budgetAccount,
            $this->classifierAccount,
            implode(', ', $this->sources),
            $this->type === 'S' ? 'Simple' : 'Compuesto',
            $this->incomeType,
            $this->destination,
        ]);
    }
}
