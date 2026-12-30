<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion\Auditoria;

use Modules\Administracion\Auditoria\ActividadPorRol;
use PHPUnit\Framework\TestCase;

final class ActividadPorRolTest extends TestCase
{
    public function test_each_role_has_only_its_own_functions_split_by_action(): void
    {
        $this->assertSame([
            ['id' => 5, 'nombre' => 'Contador', 'total' => 9, 'cuantas' => 2, 'funciones' => [
                ['nombre' => 'Cdp', 'total' => 6, 'acciones' => ['Crear' => 5, 'Anular' => 1]],
                ['nombre' => 'Sin función', 'total' => 3, 'acciones' => ['Sin clasificar' => 3]],
            ]],
            ['id' => 8, 'nombre' => 'Almacenista', 'total' => 4, 'cuantas' => 1, 'funciones' => [
                ['nombre' => 'Cdp', 'total' => 4, 'acciones' => ['Crear' => 4]],
            ]],
        ], ActividadPorRol::of([
            self::total(5, 'Contador', 'Cdp', 'crear', 5),
            self::total(8, 'Almacenista', 'Cdp', 'crear', 4),
            self::total(5, 'Contador', '', '', 3),
            self::total(5, 'Contador', 'Cdp', 'anular', 1),
        ], 10));
    }

    public function test_users_of_one_role_add_up_and_a_function_is_one_whatever_its_case(): void
    {
        $roles = ActividadPorRol::of([
            self::total(6, 'Recaudo', 'Nómina', 'crear', 3),
            self::total(6, 'Recaudo', 'NOMINA', 'crear', 2),
        ], 10);

        $this->assertSame([['nombre' => 'Nómina', 'total' => 5, 'acciones' => ['Crear' => 5]]], $roles[0]['funciones']);
    }

    public function test_only_the_top_functions_go_but_the_role_counts_them_all(): void
    {
        $role = ActividadPorRol::of([
            self::total(6, 'Recaudo', 'A', 'crear', 3),
            self::total(6, 'Recaudo', 'B', 'crear', 2),
            self::total(6, 'Recaudo', 'C', 'crear', 1),
        ], 2)[0];

        $this->assertSame([6, 3, ['A', 'B']], [$role['total'], $role['cuantas'], array_column($role['funciones'], 'nombre')]);
    }

    public function test_a_removed_user_has_no_role(): void
    {
        $this->assertSame('Sin rol', ActividadPorRol::of([self::total(0, '', 'A', 'crear', 1)], 10)[0]['nombre']);
        $this->assertSame([], ActividadPorRol::of([], 10));
    }

    /**
     * @return array{rol_id: int, rol: string, funcion: string, accion: string, total: int}
     */
    private static function total(int $roleId, string $role, string $function, string $action, int $total): array
    {
        return ['rol_id' => $roleId, 'rol' => $role, 'funcion' => $function, 'accion' => $action, 'total' => $total];
    }
}
