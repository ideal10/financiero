<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos;

/**
 * What Crear and Editar save: the header of the code, its accounting lines
 * and, for a simple code, its sources.
 *
 * A simple code (S) has one line; a compound one (C) has one or more, whose
 * percentages add up to 100 at most. A code "posts to the budget" when it is
 * not of third parties (`is_tercero` 2) and affects the budget
 * (`is_cuenta` 2): only then do its lines keep an account, a classifier
 * account and a source, each line needs an account, and a simple code needs
 * at least one source (`tesoingresos_fuentes`).
 *
 * Rules the legacy form applied in the browser only, now also on the server:
 * a name, a concept on every line, a simple code's percentage between 0
 * and 100, a compound code's total of at most 100, the account and the
 * sources of a code that posts to the budget.
 */
final readonly class IngresoForm
{
    public const string SIMPLE = 'S';

    public const string COMPOUND = 'C';

    /** `tipoIngreso` values the form offers, with their labels. */
    public const array INCOME_TYPES = ['' => 'Otro', 'normal' => 'Normal', 'sgr' => 'SGR', 'sgp' => 'SGP', 'salud' => 'Salud ssf', 'educacion' => 'Educacion ssf'];

    /** The width of `tesoingresos.nombre`. */
    public const int NAME_LENGTH = 200;

    /**
     * @param  string  $destination  `terceros`: '', D, M or N
     * @param  string  $accounted  `gravado` ("Contabilizar liquidación"): S or N
     * @param  list<IngresoLinea>  $lines
     * @param  list<string>  $sources  the source codes of a simple code that posts to the budget
     */
    public function __construct(
        public string $name,
        public string $type,
        public bool $thirdParty,
        public string $destination,
        public string $incomeType,
        public string $accounted,
        public bool $affectsBudget,
        public string $price,
        public array $lines,
        public array $sources = [],
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  nombre, tipo (S or C), tercero (1 or 2), destino, tipo_ingreso,
     *                                       contabilizar (S or N), presupuesto (1 or 2), precio, lineas (JSON list
     *                                       of IngresoLinea::fromInput() inputs), fuentes (JSON list of codes)
     *
     * @throws InvalidIngreso naming the first field that fails
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';

        $name = $text('nombre');
        if ($name === '') {
            throw new InvalidIngreso('Escriba el nombre del ingreso.');
        }
        if (mb_strlen($name) > self::NAME_LENGTH) {
            throw new InvalidIngreso('El nombre del ingreso admite hasta 200 caracteres.');
        }
        $type = $text('tipo');
        if (! in_array($type, [self::SIMPLE, self::COMPOUND], true)) {
            throw new InvalidIngreso('Seleccione el tipo del ingreso.');
        }
        if (! in_array($text('tercero'), ['1', '2'], true)) {
            throw new InvalidIngreso('Indique si el ingreso es de terceros.');
        }
        $destination = $text('destino');
        if (! array_key_exists($destination, Ingreso::DESTINATIONS)) {
            throw new InvalidIngreso('Seleccione el destino del ingreso.');
        }
        $incomeType = $text('tipo_ingreso');
        if (! array_key_exists($incomeType, self::INCOME_TYPES)) {
            throw new InvalidIngreso('Seleccione el tipo de ingreso.');
        }
        $accounted = $text('contabilizar');
        if (! in_array($accounted, ['S', 'N'], true)) {
            throw new InvalidIngreso('Indique si se contabiliza la liquidación.');
        }
        if (! in_array($text('presupuesto'), ['1', '2'], true)) {
            throw new InvalidIngreso('Indique si el ingreso afecta presupuesto.');
        }
        $price = $text('precio') === '' ? '0' : str_replace(',', '', $text('precio'));
        if (! is_numeric($price) || (float) $price < 0) {
            throw new InvalidIngreso('El precio de venta debe ser un número mayor o igual a 0.');
        }

        $postedLines = json_decode($text('lineas') === '' ? '[]' : $text('lineas'), true);
        $postedSources = json_decode($text('fuentes') === '' ? '[]' : $text('fuentes'), true);

        return self::checked(new self(
            $name,
            $type,
            $text('tercero') === '1',
            $destination,
            $incomeType,
            $accounted,
            $text('presupuesto') === '2',
            $price,
            array_map(
                static fn (mixed $line): IngresoLinea => IngresoLinea::fromInput(is_array($line) ? $line : []),
                is_array($postedLines) ? array_values($postedLines) : [],
            ),
            array_values(array_unique(array_filter(
                array_map(static fn (mixed $source): string => is_scalar($source) ? trim((string) $source) : '', is_array($postedSources) ? $postedSources : []),
                static fn (string $source): bool => $source !== '',
            ))),
        ));
    }

    /**
     * Whether the lines keep an account, a classifier account and a source.
     */
    public function postsToBudget(): bool
    {
        return ! $this->thirdParty && $this->affectsBudget;
    }

    /**
     * The `is_tercero` value: 1 of third parties, 2 own.
     */
    public function thirdPartyValue(): int
    {
        return $this->thirdParty ? 1 : 2;
    }

    /**
     * The `is_cuenta` value: 2 affects the budget, 1 does not.
     */
    public function affectsBudgetValue(): int
    {
        return $this->affectsBudget ? 2 : 1;
    }

    /**
     * The form as the audit detail's header shows it.
     *
     * @return array<string, string>
     */
    public function auditHeader(): array
    {
        return [
            'Nombre' => $this->name,
            'Tipo' => $this->type === self::SIMPLE ? 'Simple' : 'Compuesto',
            'Terceros' => $this->thirdParty ? 'Si' : 'No',
            'Destino' => Ingreso::DESTINATIONS[$this->destination] ?? $this->destination,
            'Tipo ingreso' => self::INCOME_TYPES[$this->incomeType] ?? $this->incomeType,
            'Contabilizar liquidación' => $this->accounted === 'S' ? 'Si' : 'No',
            'Afecta presupuesto' => $this->affectsBudget ? 'Si' : 'No',
            'Precio venta' => self::priceLabel($this->price),
            'Fuentes' => implode(', ', $this->sources),
        ];
    }

    public static function priceLabel(string $price): string
    {
        return number_format((float) $price, 2, '.', ',');
    }

    /**
     * Drops what a code that does not post to the budget cannot keep and
     * checks the rules that depend on the type.
     */
    private static function checked(self $form): self
    {
        $lines = $form->lines;
        $sources = $form->sources;
        if (! $form->postsToBudget()) {
            $lines = array_map(static fn (IngresoLinea $line): IngresoLinea => $line->withoutBudget(), $lines);
        }
        if ($form->type === self::COMPOUND || ! $form->postsToBudget()) {
            $sources = [];
        }

        if ($lines === []) {
            throw new InvalidIngreso('Agregue al menos una línea de detalle.');
        }
        if ($form->type === self::SIMPLE) {
            if (count($lines) > 1) {
                throw new InvalidIngreso('Un ingreso simple tiene una sola línea de detalle.');
            }
            if ((float) $lines[0]->percentage > 100) {
                throw new InvalidIngreso('El porcentaje no puede ser mayor a 100.');
            }
            if ($form->postsToBudget() && $sources === []) {
                throw new InvalidIngreso('Agregue al menos una fuente.');
            }
        } else {
            $total = array_sum(array_map(static fn (IngresoLinea $line): float => (float) $line->percentage, $lines));
            if (round($total, 4) > 100) {
                throw new InvalidIngreso('La suma de porcentajes no debe ser mayor a 100.');
            }
        }
        if ($form->postsToBudget()) {
            foreach ($lines as $index => $line) {
                if ($line->budgetAccount === '') {
                    throw new InvalidIngreso($form->type === self::SIMPLE ? 'Elija la cuenta presupuestal.' : 'Línea '.($index + 1).': elija la cuenta presupuestal.');
                }
            }
        }

        return new self(
            $form->name,
            $form->type,
            $form->thirdParty,
            $form->destination,
            $form->incomeType,
            $form->accounted,
            $form->affectsBudget,
            $form->price,
            $lines,
            $sources,
        );
    }
}
