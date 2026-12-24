<?php

declare(strict_types=1);

namespace Modules\Planeacion\Poai;

use App\Search\SearchInput;

/**
 * El plan y la vigencia del POAI, que son obligatorios, y lo que lo reduce:
 * la línea estratégica, el sector, la dependencia responsable y la fuente.
 */
final readonly class FiltrosPoai
{
    public function __construct(
        public int $plan,
        public int $vigencia,
        public string $linea = '',
        public string $sector = '',
        public string $dependencia = '',
        public string $fuente = '',
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidPoai si falta el plan o la vigencia
     */
    public static function fromInput(array $input): self
    {
        $leido = new SearchInput($input);
        $plan = $leido->number('plan');
        $vigencia = $leido->number('vigencia');
        if ($plan === null || $plan === 0) {
            throw new InvalidPoai('Elija el plan de desarrollo.');
        }
        if ($vigencia === null || strlen((string) $vigencia) !== 4) {
            throw new InvalidPoai('Elija la vigencia.');
        }

        return new self($plan, $vigencia, $leido->text('linea'), $leido->text('sector'), $leido->text('dependencia'), $leido->text('fuente'));
    }

    public function incluye(RenglonPoai $renglon): bool
    {
        return ($this->linea === '' || isset($renglon->lineas[$this->linea]))
            && ($this->sector === '' || $renglon->sector === $this->sector)
            && ($this->dependencia === '' || (string) $renglon->dependencia === $this->dependencia)
            && ($this->fuente === '' || $renglon->fuente === $this->fuente);
    }
}
