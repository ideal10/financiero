<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

use App\Audit\AuditSnapshot;

/**
 * An entry's fields with the labels staff read, for its audit entries and
 * for the before and after of a modification request.
 */
final readonly class CamposPaa
{
    private const array FIELDS = [
        'registeredOn' => 'Fecha de creación',
        'startDate' => 'Fecha estimada de inicio',
        'duration' => 'Duración estimada',
        'description' => 'Descripción',
        'method' => 'Modalidad',
        'source' => 'Fuente',
        'total' => 'Valor total estimado',
        'currentYear' => 'Valor estimado en la vigencia',
        'futureYears' => 'Requiere vigencias futuras',
        'futureStatus' => 'Estado de vigencias futuras',
        'responsible' => 'Responsable',
    ];

    public function __construct(private PaaCatalog $catalog)
    {
    }

    /**
     * @return array<string, string> label => value
     */
    public function of(Paa $entry): array
    {
        return AuditSnapshot::fields([
            ...get_object_vars($entry),
            'duration' => $entry->duration(),
            'method' => array_column($this->catalog->methods(), 'label', 'code')[$entry->method] ?? $entry->method,
            'source' => array_column($this->catalog->sources(), 'label', 'code')[$entry->source] ?? $entry->source,
        ], self::FIELDS);
    }

    /**
     * Its codes as the lines of an audit detail.
     *
     * @return list<list<string>>
     */
    public static function codes(Paa $entry): array
    {
        return array_map(static fn (string $code): array => [$code], $entry->codes);
    }
}
