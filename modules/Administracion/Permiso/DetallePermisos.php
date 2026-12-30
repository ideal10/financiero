<?php

declare(strict_types=1);

namespace Modules\Administracion\Permiso;

use App\Audit\AuditDetail;

/**
 * Los permisos como los guarda Auditoría: cada opción que cambió con su
 * antes y su después, o la lista de lo permitido al crear y al eliminar.
 */
final readonly class DetallePermisos
{
    public function __construct(private PermisoCatalog $catalog)
    {
    }

    /**
     * @param  array<string, string>  $context  de qué perfil o usuario es
     * @param  array<int, Permiso>  $before
     * @param  array<int, Permiso>  $after
     */
    public function changes(array $context, array $before, array $after): AuditDetail
    {
        $changed = PermisosPerfil::changed($before, $after);

        return AuditDetail::changes($context, $this->labels(array_intersect_key($before, $changed)), $this->labels($changed));
    }

    /**
     * @param  array<string, string>  $header
     * @param  array<int, Permiso>  $permissions
     */
    public function listing(array $header, array $permissions): AuditDetail
    {
        $rows = [];
        foreach ($this->catalog->options() as $id => $option) {
            if (isset($permissions[$id]) && ! $permissions[$id]->isEmpty()) {
                $rows[] = [$option['modulo'], $option['seccion'], $option['opcion'], $permissions[$id]->label()];
            }
        }

        return new AuditDetail($header, $rows === [] ? [] : ['Módulo', 'Sección', 'Opción', 'Permisos'], $rows);
    }

    /**
     * @param  array<int, Permiso>  $permissions
     * @return array<string, string> dónde está la opción => su permiso
     */
    private function labels(array $permissions): array
    {
        $labels = [];
        foreach ($this->catalog->options() as $id => $option) {
            if (! isset($permissions[$id])) {
                continue;
            }
            $label = implode(' / ', $option);
            // Hay opciones que se llaman igual en la misma sección.
            $labels[isset($labels[$label]) ? "{$label} ({$id})" : $label] = $permissions[$id]->label();
        }

        return $labels;
    }
}
