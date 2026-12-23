<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos;

use Modules\Tesoreria\Parametrizacion\Anomalia;

/**
 * What is wrong with the parametrization of one income code, in the words
 * shown to the staff. An error makes the income post incompletely (a missing
 * accounting entry, budget row or percentage); a warning is a doubt that does
 * not change what is posted.
 */
final readonly class IngresoDiagnostico
{
    /**
     * @param  list<string>  $errors
     * @param  list<string>  $warnings
     * @param  array<string, string>  $types  el tipo de cada mensaje, para agruparlos en Buscar
     */
    public function __construct(
        public string $code,
        public string $name,
        public array $errors = [],
        public array $warnings = [],
        private array $types = [],
    ) {
    }

    /**
     * @return list<Anomalia>
     */
    public function anomalias(): array
    {
        return Anomalia::lista($this->errors, $this->warnings, $this->types);
    }

    public function isBlocking(): bool
    {
        return $this->errors !== [];
    }

    public function isClean(): bool
    {
        return $this->errors === [] && $this->warnings === [];
    }

    /**
     * Errors first, then warnings.
     *
     * @return list<string>
     */
    public function messages(): array
    {
        return [...$this->errors, ...$this->warnings];
    }

    /**
     * The refusal a process shows when it cannot post the income, naming
     * where it is fixed.
     */
    public function refusal(): string
    {
        return sprintf(
            'El ingreso %s está mal parametrizado y no se puede contabilizar completo: %s Corríjalo en Tesorería › Ingresos › Recaudo Impuestos.',
            trim($this->code.' - '.$this->name, ' -'),
            implode(' ', $this->errors),
        );
    }
}
