<?php

declare(strict_types=1);

namespace Modules\Mipg\EventosAgenda;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Planeacion\Agenda\AgendaCatalog;

/**
 * The types of agenda event (`dominios`, TIPO_EVENTO_AG), by code. A type
 * whose `tipo` was never set is active: no database had it, and the agenda
 * offered them all.
 */
final readonly class TipoEventoRepository
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @return list<array{code: string, name: string, description: string, active: bool}>
     */
    public function all(): array
    {
        return $this->query()->orderByRaw('valor_inicial + 0')->get()->map(self::type(...))->all();
    }

    /**
     * @return array{code: string, name: string, description: string, active: bool}|null
     */
    public function find(string $code): ?array
    {
        $row = $this->query()->where('valor_inicial', $code)->first();

        return $row === null ? null : self::type($row);
    }

    private function query(): Builder
    {
        return $this->db->table('dominios')->where('nombre_dominio', AgendaCatalog::EVENT_TYPES);
    }

    /**
     * @return array{code: string, name: string, description: string, active: bool}
     */
    private static function type(object $row): array
    {
        return [
            'code' => (string) $row->valor_inicial,
            'name' => (string) $row->descripcion_valor,
            'description' => (string) $row->descripcion_dominio,
            'active' => (string) $row->tipo !== 'N',
        ];
    }
}
