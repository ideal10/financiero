<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

use Illuminate\Database\Connection;

/**
 * The event types and priorities the agenda offers, from `dominios`.
 */
final class AgendaCatalog
{
    public const string EVENT_TYPES = 'TIPO_EVENTO_AG';

    /** `opciones.llave` of "Agenda Spid", in Herramientas MIPG. */
    private const string MENU_OPTION = 'opciones.legacy.257';

    private const string PRIORITIES = 'PRIORIDAD_EVENTOS_AG';

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * Every type, those switched off in Parametrización › MIPG › Eventos
     * Agenda included: old events still show their name.
     *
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
     * The menu option the audit report lists the agenda under. Everybody has
     * an agenda, so its page asks for no permission and is not in the menu;
     * its old option, hidden, still names it.
     *
     * @return array{module: int, option: int}
     */
    public function auditOption(): array
    {
        $row = $this->db->table('opciones')->select('id_opcion', 'modulo')->where('llave', self::MENU_OPTION)->first();

        return ['module' => (int) ($row->modulo ?? 0), 'option' => (int) ($row->id_opcion ?? 0)];
    }

    /**
     * @return array<string, ValorDominio>
     */
    private function domain(string $name): array
    {
        $rows = $this->db->table('dominios')
            ->select('valor_inicial', 'valor_final', 'descripcion_valor', 'tipo')
            ->where('nombre_dominio', $name)
            ->orderByRaw('valor_inicial + 0')
            ->get()
            ->map(fn (object $row): array => (array) $row);

        $values = [];
        foreach ($rows as $row) {
            $values[(string) $row['valor_inicial']] = new ValorDominio(
                label: (string) $row['descripcion_valor'],
                color: (string) ($row['valor_final'] ?? ''),
                active: ($row['tipo'] ?? '') !== 'N',
            );
        }

        return $values;
    }
}
