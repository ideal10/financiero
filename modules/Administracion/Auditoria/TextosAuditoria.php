<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

/**
 * Los nombres, los colores y las frases que el PDF y el Excel escriben igual
 * que la pantalla (assets/js/Administracion/Reportes/auditoria.js y
 * auditoria_graficas.js).
 */
final readonly class TextosAuditoria
{
    public const string COLOR = '#00bc7d';

    public const string INDICADORES = 'Indicadores de actividad inusual. Orientan una revisión: no indican que algo esté mal';

    /** El color de cada tipo de acción (COLOR_ACCION en pantalla). */
    public const array COLOR_ACCION = [
        'Crear' => self::COLOR,
        'Editar' => '#004aad',
        'Anular' => '#dc3545',
        'Reversar' => '#f8ba00',
        'Reflejar' => '#8b5cf6',
        'Eliminar' => '#7f1d1d',
        'Exportar' => '#0ea5e9',
        'Cerrar' => '#475569',
        'Reabrir' => '#f97316',
        'Sin clasificar' => '#94a3b8',
    ];

    public const array DIAS = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

    private const array DESTACADOS = ['modulo' => 'Módulo más activo', 'funcion' => 'Función más utilizada', 'accion' => 'Acción más frecuente'];

    private const array AGRUPACIONES = ['dia' => 'día', 'semana' => 'semana', 'mes' => 'mes', 'anio' => 'año'];

    /** "1 acción", "1,234 acciones" */
    public static function actions(int $total): string
    {
        return number_format($total).($total === 1 ? ' acción' : ' acciones');
    }

    /**
     * La tarjeta que depende de los filtros; null cuando no sale.
     *
     * @return array{titulo: string, valor: string}|null
     */
    public static function highlight(ResumenAuditoria $summary): ?array
    {
        $highlight = $summary->toArray()['destacado'];
        if ($highlight === null) {
            return null;
        }
        $tied = $highlight['empatados'] > 0 ? " · empate con {$highlight['empatados']} más" : '';

        return [
            'titulo' => self::DESTACADOS[$highlight['tipo']],
            'valor' => "{$highlight['nombre']}: ".self::actions($highlight['total'])." · {$highlight['porcentaje']}% del total{$tied}",
        ];
    }

    /**
     * Lo que encontró un indicador: "9 días", o "No aplica" con estos filtros.
     *
     * @param  array<string, mixed>  $indicator  de IndicadoresActividad::of()
     */
    public static function found(array $indicator): string
    {
        return $indicator['cantidad'] === null ? 'No aplica' : number_format($indicator['cantidad'])." {$indicator['unidad']}";
    }

    /**
     * El título de una gráfica, con cuántas barras muestra si no van todas.
     *
     * @param  array{cuantos: int, barras: list<array{nombre: string, total: int}>}  $top
     */
    public static function topTitle(string $title, array $top): string
    {
        $shown = count($top['barras']);

        return $title.($top['cuantos'] > $shown ? ". Los {$shown} con más, de {$top['cuantos']}" : '');
    }

    /** @param  array{tipo: string}  $breakdown */
    public static function breakdownTitle(array $breakdown): string
    {
        return $breakdown['tipo'] === 'modulo' ? 'Acciones por módulo' : 'Acciones por función';
    }

    /**
     * @param  array{nombre: string, total: int, cuantas: int, funciones: list<mixed>}  $role
     */
    public static function roleTitle(array $role): string
    {
        $shown = count($role['funciones']);

        return "Actividad por rol: {$role['nombre']}, ".self::actions($role['total']).($role['cuantas'] > $shown ? ". {$shown} de {$role['cuantas']} funciones" : '');
    }

    /**
     * Los tipos de acción que aparecen en las funciones de un rol, con su color.
     *
     * @param  array{funciones: list<array{acciones: array<string, int>}>}  $role
     * @return array<string, string>
     */
    public static function roleActions(array $role): array
    {
        return array_intersect_key(self::COLOR_ACCION, array_merge(...array_column($role['funciones'], 'acciones')));
    }

    public static function timelineTitle(string $grouping): string
    {
        return 'Actividad por mes/día. Agrupada por '.self::AGRUPACIONES[$grouping];
    }
}
