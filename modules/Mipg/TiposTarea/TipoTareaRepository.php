<?php

declare(strict_types=1);

namespace Modules\Mipg\TiposTarea;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Mipg\AtencionCiudadano\PlazoRespuesta;
use Modules\Mipg\AtencionCiudadano\RadicacionCatalog;

/**
 * The types of internal task (`plantiporadicacion`, radotar TA), in the
 * order of plan-tipotareabuscar.php. The types of filing are in the same
 * table and are never read here.
 */
final readonly class TipoTareaRepository
{
    public const string KIND = 'TA';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return list<array{code: string, name: string, description: string, needs_answer: bool, days: int, day_type: string, term: string, needs_file: bool, file_label: string, classification: string, classification_label: string, active: bool}>
     */
    public function all(): array
    {
        return $this->query()->orderBy('codigo')->get()->map(fn (object $row): array => self::type($row))->all();
    }

    /**
     * @return array{code: string, name: string, description: string, needs_answer: bool, days: int, day_type: string, term: string, needs_file: bool, file_label: string, classification: string, classification_label: string, active: bool}|null
     */
    public function find(string $code): ?array
    {
        $row = $this->query()->where('codigo', $code)->first();

        return $row === null ? null : self::type($row);
    }

    private function query(): Builder
    {
        return $this->db->table('plantiporadicacion')->where('radotar', self::KIND);
    }

    /**
     * @return array{code: string, name: string, description: string, needs_answer: bool, days: int, day_type: string, term: string, needs_file: bool, file_label: string, classification: string, classification_label: string, active: bool}
     */
    private static function type(object $row): array
    {
        return [
            'code' => (string) $row->codigo,
            'name' => (string) $row->nombre,
            'description' => (string) $row->descripcion,
            'needs_answer' => (string) $row->slectura === 'S',
            'days' => (int) $row->dias,
            'day_type' => (string) $row->tdias,
            'term' => PlazoRespuesta::label((int) $row->dias, (string) $row->tdias),
            'needs_file' => (string) $row->adjunto === 'S',
            'file_label' => (string) $row->adjunto === 'S' ? 'Sí' : 'No',
            'classification' => (string) $row->clasificacion,
            'classification_label' => RadicacionCatalog::CLASSIFICATIONS[(string) $row->clasificacion] ?? '',
            'active' => (string) $row->estado === 'S',
        ];
    }
}
