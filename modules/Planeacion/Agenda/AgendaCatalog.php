<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

use App\Query;
use mysqli;

/**
 * The event types and priorities the agenda offers, from `dominios`.
 */
final class AgendaCatalog
{
    private const string EVENT_TYPES = 'TIPO_EVENTO_AG';

    private const string PRIORITIES = 'PRIORIDAD_EVENTOS_AG';

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @return array<string, ValorDominio> keyed by type code
     */
    public function eventTypes(): array
    {
        return $this->domain(self::EVENT_TYPES);
    }

    /**
     * @return array<string, ValorDominio> keyed by priority code
     */
    public function priorities(): array
    {
        return $this->domain(self::PRIORITIES);
    }

    /**
     * @return array<string, ValorDominio>
     */
    private function domain(string $name): array
    {
        $rows = Query::select(
            $this->connection,
            'SELECT valor_inicial, valor_final, descripcion_valor FROM dominios WHERE nombre_dominio = ? ORDER BY valor_inicial + 0',
            [$name],
        );

        $values = [];
        foreach ($rows as $row) {
            $values[(string) $row['valor_inicial']] = new ValorDominio(
                label: (string) $row['descripcion_valor'],
                color: (string) ($row['valor_final'] ?? ''),
            );
        }

        return $values;
    }
}
