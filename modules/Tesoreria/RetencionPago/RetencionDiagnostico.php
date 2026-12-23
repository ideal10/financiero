<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RetencionPago;

use Modules\Tesoreria\Parametrizacion\Anomalia;

/**
 * Lo que está mal en la parametrización de una retención, con las palabras que
 * ve el funcionario. Un error hace que se contabilice incompleta o que no se
 * pueda usar; un aviso es una duda que no cambia lo que se contabiliza.
 */
final readonly class RetencionDiagnostico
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

    /**
     * Primero los errores.
     *
     * @return list<string>
     */
    public function messages(): array
    {
        return [...$this->errors, ...$this->warnings];
    }

    /**
     * Lo que responde un proceso que no la puede usar, con el sitio donde se corrige.
     */
    public function refusal(): string
    {
        return sprintf(
            'La retención %s está mal parametrizada y no se puede usar: %s Corríjala en Tesorería › Recursos › Retenciones Pagos.',
            trim($this->code.' - '.$this->name, ' -'),
            implode(' ', $this->errors),
        );
    }
}
