<?php

declare(strict_types=1);

namespace Modules\Administracion\Permiso;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Administracion\NombreModulo;

/**
 * Lo que se puede permitir: los módulos activos con sus niveles, secciones y
 * opciones, en el orden del menú. Solo lee: el menú se administra en otras
 * pantallas.
 *
 * @phpstan-type Opcion array{id: int, nombre: string}
 * @phpstan-type Seccion array{id: int, nombre: string, opciones: list<Opcion>}
 * @phpstan-type Nivel array{id: int, nombre: string, opciones: list<Opcion>, secciones: list<Seccion>}
 */
final class PermisoCatalog
{
    /** @var list<array{id: int, nombre: string, niveles: list<Nivel>}>|null */
    private ?array $tree = null;

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * @return list<array{id: int, nombre: string, niveles: list<Nivel>}> sin los niveles ni las secciones que no tienen opciones
     */
    public function tree(): array
    {
        if ($this->tree !== null) {
            return $this->tree;
        }
        $levels = $this->db->table('niveles')
            ->where(static fn (Builder $query): Builder => $query->where('estado', '1')->orWhere('estado', 'S'))
            ->orderBy('orden')->orderBy('id')
            ->get(['id_nivel', 'id_modulo', 'nombre'])->groupBy('id_modulo');
        $items = $this->db->table('opciones')->where('estado', 1)->orderBy('orden')->orderBy('id_opcion')
            ->get(['id_opcion', 'nom_opcion', 'niv_opcion', 'menu_principal', 'modulo', 'orden_sub_menu', 'tipo']);
        $sections = $direct = $inSection = [];
        foreach ($items as $item) {
            $option = ['id' => (int) $item->id_opcion, 'nombre' => trim((string) $item->nom_opcion)];
            if ((int) $item->tipo === 2) {
                $sections[$item->modulo.'|'.$item->menu_principal][] = $option;
            } elseif ((int) $item->tipo === 1 && (int) $item->orden_sub_menu === 0) {
                $direct[$item->modulo.'|'.$item->niv_opcion][] = $option;
            } elseif ((int) $item->tipo === 1) {
                $inSection[$item->modulo.'|'.$item->orden_sub_menu][] = $option;
            }
        }

        $tree = [];
        foreach ($this->db->table('modulos')->where('estado', '1')->orderBy('orden')->orderBy('id')->get(['id_modulo', 'nombre']) as $module) {
            $moduleLevels = [];
            foreach ($levels->get($module->id_modulo) ?? [] as $level) {
                $key = $module->id_modulo.'|'.$level->id_nivel;
                $levelSections = array_map(
                    static fn (array $section): array => [...$section, 'opciones' => $inSection[$module->id_modulo.'|'.$section['id']] ?? []],
                    $sections[$key] ?? [],
                );
                $levelSections = array_values(array_filter($levelSections, static fn (array $section): bool => $section['opciones'] !== []));
                if ($levelSections !== [] || isset($direct[$key])) {
                    $moduleLevels[] = ['id' => (int) $level->id_nivel, 'nombre' => trim((string) $level->nombre), 'opciones' => $direct[$key] ?? [], 'secciones' => $levelSections];
                }
            }
            $tree[] = ['id' => (int) $module->id_modulo, 'nombre' => NombreModulo::shown(trim((string) $module->nombre)), 'niveles' => $moduleLevels];
        }

        return $this->tree = $tree;
    }

    /**
     * Cada opción con el camino que la ubica en el menú.
     *
     * @return array<int, array{modulo: string, seccion: string, opcion: string}>
     */
    public function options(): array
    {
        $options = [];
        foreach ($this->tree() as $module) {
            foreach ($module['niveles'] as $level) {
                foreach ($level['opciones'] as $option) {
                    $options[$option['id']] = ['modulo' => $module['nombre'], 'seccion' => $level['nombre'], 'opcion' => $option['nombre']];
                }
                foreach ($level['secciones'] as $section) {
                    foreach ($section['opciones'] as $option) {
                        $options[$option['id']] = ['modulo' => $module['nombre'], 'seccion' => $level['nombre'].' / '.$section['nombre'], 'opcion' => $option['nombre']];
                    }
                }
            }
        }

        return $options;
    }

    /**
     * @return array<int, list<int>> sección => sus opciones
     */
    public function sections(): array
    {
        $sections = [];
        foreach ($this->tree() as $module) {
            foreach ($module['niveles'] as $level) {
                foreach ($level['secciones'] as $section) {
                    $sections[$section['id']] = array_column($section['opciones'], 'id');
                }
            }
        }

        return $sections;
    }

    /**
     * @return array<int, list<int>> módulo => sus opciones
     */
    public function modules(): array
    {
        $modules = [];
        foreach ($this->tree() as $module) {
            $modules[$module['id']] = [];
            foreach ($module['niveles'] as $level) {
                $modules[$module['id']] = array_merge($modules[$module['id']], array_column($level['opciones'], 'id'), ...array_map(
                    static fn (array $section): array => array_column($section['opciones'], 'id'),
                    $level['secciones'],
                ));
            }
        }

        return $modules;
    }
}
