<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Reflejo\ReciboCaja;

/**
 * One income of a cash receipt's detail, as the reflect screen listed it.
 */
final readonly class ReflectedReceiptLine
{
    public function __construct(
        public string $code,
        public string $name,
        public float $value,
    ) {
    }

    /**
     * @return array{code: string, name: string, value: float}
     */
    public function toArray(): array
    {
        return ['code' => $this->code, 'name' => $this->name, 'value' => $this->value];
    }
}
