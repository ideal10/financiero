<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ClasificadorCpc;

/**
 * Un renglón de un catálogo del CPC. El largo de su código dice de qué nivel es.
 */
final readonly class RenglonCpc
{
    /** largo del código => nivel */
    private const array LEVELS = [1 => 'Sección', 2 => 'División', 3 => 'Grupo', 4 => 'Clase', 5 => 'Subclase', 7 => 'Producto'];

    public function __construct(
        public string $code,
        public string $parent,
        public string $name,
        public string $unit,
        public string $ciiu,
        public string $harmonizedSystem,
        public string $cpc,
    ) {
    }

    /**
     * @param  object  $row  una fila de CatalogoCpc::table(); la de servicios no trae ud ni sistema_armonizado
     */
    public static function fromRow(object $row): self
    {
        return new self(
            (string) $row->grupo,
            (string) $row->padre,
            (string) $row->titulo,
            (string) ($row->ud ?? ''),
            (string) $row->ciiu,
            (string) ($row->sistema_armonizado ?? ''),
            (string) $row->cpc,
        );
    }

    /**
     * Los códigos que lo contienen, de la sección hacia abajo, sin el suyo.
     *
     * @return list<string>
     */
    public static function ancestorCodes(string $code): array
    {
        return array_values(array_map(
            fn (int $length): string => substr($code, 0, $length),
            array_filter(array_keys(self::LEVELS), fn (int $length): bool => $length < strlen($code)),
        ));
    }

    public function level(): string
    {
        return self::LEVELS[strlen($this->code)] ?? '';
    }

    /**
     * @return array{code: string, parent: string, name: string, level: string, unit: string, ciiu: string, harmonized_system: string, cpc: string}
     */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'parent' => $this->parent,
            'name' => $this->name,
            'level' => $this->level(),
            'unit' => $this->unit,
            'ciiu' => $this->ciiu,
            'harmonized_system' => $this->harmonizedSystem,
            'cpc' => $this->cpc,
        ];
    }
}
