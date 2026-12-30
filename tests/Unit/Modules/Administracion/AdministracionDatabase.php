<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion;

use App\Audit\AuditContext;
use App\Identity\Legacy\LegacyUserAccounts;
use App\Navigation\PermissionMenu;
use App\Navigation\PermissionMenuRepository;
use Modules\Administracion\Perfil\PerfilRecorder;
use Modules\Administracion\Perfil\PerfilRepository;
use Modules\Administracion\Permiso\Permiso;
use Modules\Administracion\Usuario\UsuarioRecorder;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * Un menú pequeño (opciones 10 y 11 sueltas, 21 y 22 en la sección 20) y el
 * perfil 5 con tres usuarios: 2 y 3 lo siguen y 4 tiene permisos
 * individuales. El 6 está en otro perfil.
 */
trait AdministracionDatabase
{
    use ThrowawayDatabase;

    private function createAdministracion(): mysqli
    {
        $con = $this->throwawayDatabase();
        $flags = 'r TINYINT NOT NULL DEFAULT 1, w TINYINT NOT NULL DEFAULT 1, u TINYINT NOT NULL DEFAULT 1, d TINYINT NOT NULL DEFAULT 1';
        foreach ([
            'CREATE TABLE usuarios (id_usu INT AUTO_INCREMENT PRIMARY KEY, nom_usu VARCHAR(100) NOT NULL, cc_usu VARCHAR(20) NOT NULL, usu_usu VARCHAR(50) NOT NULL UNIQUE, pass_usu VARCHAR(200) NOT NULL, id_rol INT NOT NULL, est_usu VARCHAR(1) NOT NULL, foto_usu VARCHAR(100) NOT NULL, correo VARCHAR(200) NOT NULL)',
            'CREATE TABLE roles (id_rol INT AUTO_INCREMENT PRIMARY KEY, nom_rol VARCHAR(100) NOT NULL, est_rol VARCHAR(1) NOT NULL, desc_rol VARCHAR(100) NOT NULL)',
            "CREATE TABLE rol_priv (id_rolpriv INT AUTO_INCREMENT PRIMARY KEY, id_rol INT NOT NULL, id_opcion INT NOT NULL, est_rolpriv VARCHAR(1) NOT NULL, usuario_id INT NOT NULL, {$flags})",
            "CREATE TABLE modulo_rol (id INT AUTO_INCREMENT PRIMARY KEY, id_modulo INT NOT NULL, id_rol INT NOT NULL, estado VARCHAR(1) NOT NULL, usuario_id INT NOT NULL, {$flags})",
            "CREATE TABLE modulos_niveles_permisos (id INT AUTO_INCREMENT PRIMARY KEY, rol_id INT NOT NULL, usuario_id INT NOT NULL, nivel_id INT NOT NULL, {$flags})",
            "CREATE TABLE modulos_secciones_permisos (id INT AUTO_INCREMENT PRIMARY KEY, rol_id INT NOT NULL, usuario_id INT NOT NULL, seccion_id INT NOT NULL, {$flags})",
            "CREATE TABLE modulos (id INT AUTO_INCREMENT PRIMARY KEY, id_modulo INT NOT NULL, nombre VARCHAR(50) NOT NULL, libre VARCHAR(300) NOT NULL DEFAULT '', estado VARCHAR(1) NOT NULL, img VARCHAR(200) NOT NULL DEFAULT '', descripcion VARCHAR(200) NOT NULL DEFAULT '', orden INT NOT NULL DEFAULT 1)",
            'CREATE TABLE niveles (id INT AUTO_INCREMENT PRIMARY KEY, id_nivel INT NOT NULL, id_modulo INT NOT NULL, nombre VARCHAR(50) NOT NULL, estado VARCHAR(1) NOT NULL, orden INT NOT NULL DEFAULT 1)',
            'CREATE TABLE opciones (id_opcion INT PRIMARY KEY, nom_opcion VARCHAR(255) NOT NULL, ruta_opcion VARCHAR(100), niv_opcion INT NOT NULL, orden INT NOT NULL DEFAULT 1, modulo INT NOT NULL, menu_principal INT NOT NULL DEFAULT 0, orden_sub_menu INT NOT NULL DEFAULT 0, estado INT NOT NULL DEFAULT 1, tipo INT NOT NULL DEFAULT 1)',
            'CREATE TABLE dominios (valor_inicial VARCHAR(20), valor_final VARCHAR(20), descripcion_valor VARCHAR(100), nombre_dominio VARCHAR(100) NOT NULL, tipo VARCHAR(10), descripcion_dominio VARCHAR(200))',
            'CREATE TABLE auditoria (id INT AUTO_INCREMENT PRIMARY KEY, modulo_id INT, opcion_id INT NOT NULL, usuario_id INT NOT NULL, accion VARCHAR(20), ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300), fecha DATETIME NOT NULL, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)',
            'CREATE TABLE adm_firma (id INT PRIMARY KEY, nombre VARCHAR(200) NOT NULL, estado INT NOT NULL)',
            'CREATE TABLE adm_firma_det (id INT AUTO_INCREMENT PRIMARY KEY, firma_id INT NOT NULL, usuario INT NOT NULL, cargo VARCHAR(200) NOT NULL, fecha_inicial DATE NOT NULL, fecha_final DATE NOT NULL)',
            "INSERT INTO modulos (id_modulo, nombre, estado) VALUES (3, 'Presupuesto', '1')",
            "INSERT INTO niveles (id_nivel, id_modulo, nombre, estado) VALUES (1, 3, 'Procesos', 'S')",
            "INSERT INTO opciones (id_opcion, nom_opcion, ruta_opcion, niv_opcion, modulo, menu_principal, orden_sub_menu, estado, tipo, orden) VALUES
                (10, 'CDP', 'cdp', 1, 3, 0, 0, 1, 1, 1), (11, 'RP', 'rp', 1, 3, 0, 0, 1, 1, 2), (12, 'Retirada', 'x', 1, 3, 0, 0, 0, 1, 3),
                (20, 'Informes', '', 1, 3, 1, 0, 1, 2, 1), (21, 'Ejecución', 'eje', 1, 3, 0, 20, 1, 1, 1), (22, 'Saldos', 'sal', 1, 3, 0, 20, 1, 1, 2)",
            "INSERT INTO roles VALUES (5, 'Presupuesto', '1', 'El área'), (6, 'Consulta', '1', '')",
            "INSERT INTO usuarios VALUES (1, 'Admin', '1', 'ADMIN', 'h', 5, '1', '', 'admin@x.co'), (2, 'Ana ruiz', '200', 'ANA', 'h', 5, '1', '', 'ana@x.co'), (3, 'Beto gil', '300', 'BETO', 'h', 5, '1', '', 'beto@x.co'),
                (4, 'Caro paz', '400', 'CARO', 'h', 5, '1', '', 'caro@x.co'), (6, 'Dora luz', '600', 'DORA', 'h', 6, '1', '', 'dora@x.co')",
            "INSERT INTO dominios VALUES ('200', '2026-03-01', 'ANA', 'PERMISO_MODIFICA_DOC', '2026', 'usuarios del sistema')",
        ] as $sql) {
            $con->query($sql);
        }
        $this->seedPermissions($con, 5, 0, ['10' => 'r', '11' => '', '21' => 'r', '22' => 'r']);
        $this->seedPermissions($con, 5, 4, ['10' => 'rw', '11' => 'r', '21' => '', '22' => 'r']);
        $this->seedPermissions($con, 6, 0, ['10' => '', '11' => '', '21' => '', '22' => 'r']);

        return $con;
    }

    /**
     * @param  array<array-key, string>  $options  opción => "rwud", solo las letras permitidas
     */
    private function seedPermissions(mysqli $con, int $roleId, int $userId, array $options): void
    {
        foreach (self::permissions($options) as $option => $permission) {
            ['r' => $r, 'w' => $w, 'u' => $u, 'd' => $d] = $permission->toRow();
            $con->query("INSERT INTO rol_priv (id_rol, id_opcion, est_rolpriv, usuario_id, r, w, u, d) VALUES ({$roleId}, {$option}, '', {$userId}, {$r}, {$w}, {$u}, {$d})");
        }
    }

    /**
     * @param  array<array-key, string>  $options
     * @return array<int, Permiso>
     */
    private static function permissions(array $options): array
    {
        return array_map(static fn (string $flags): Permiso => new Permiso(str_contains($flags, 'r'), str_contains($flags, 'w'), str_contains($flags, 'u'), str_contains($flags, 'd')), $options);
    }

    /**
     * Lo que el usuario puede hacer de verdad: lo que dice el menú de la
     * aplicación, no las clases que se prueban.
     *
     * @return array<int, string> opción => "rwud"
     */
    private function effective(int $userId, int $roleId = 5, bool $legacy = false): array
    {
        $menu = ($legacy ? PermissionMenu::forLegacyPages() : PermissionMenu::forMvcScreens())
            ->build((new PermissionMenuRepository($this->throwawayConnection()))->rows((string) $roleId), $userId, false, '');
        $effective = [];
        foreach ($menu['options'] as $option) {
            $effective[(int) $option['id']] = self::flags($option);
        }
        foreach ($menu['navigation'][0]['niveles']['data'][0]['secciones']['data'] as $section) {
            $effective[(int) $section['id']] = self::flags($section);
        }
        ksort($effective);

        return $effective;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private static function flags(array $item): string
    {
        return implode('', array_filter(['r', 'w', 'u', 'd'], static fn (string $flag): bool => (bool) $item[$flag]));
    }

    /**
     * @return list<array{0: string, 1: string, 2: string, 3: array<string, string>, 4: list<string>}> función, acción, consecutivo, cabecera y líneas
     */
    private function audited(): array
    {
        $entries = [];
        foreach ($this->con->query('SELECT * FROM auditoria ORDER BY id') as $row) {
            $this->assertSame(['0', '3', '9', '10.0.0.1', '2026-12-30 08:00:00'], [(string) $row['modulo_id'], (string) $row['opcion_id'], (string) $row['usuario_id'], $row['ip'], $row['fecha']]);
            $detail = json_decode($row['detalle'], true);
            $header = [];
            foreach ($detail['cabecera'] as $pair) {
                [$label, $value] = explode('|', $pair, 2);
                $header[$label] = $value;
            }
            $entries[] = [$row['nombre_funcion'], $row['accion'], $row['consecutivo'], $header, $detail['detalle']['contenido']];
        }

        return $entries;
    }

    private function auditContext(int $userId = 9): AuditContext
    {
        return new AuditContext(0, 3, $userId, '10.0.0.1', '2026-12-30 08:00:00');
    }

    private function perfiles(): PerfilRecorder
    {
        return new PerfilRecorder($this->throwawayConnection(), $this->repository(), $this->accounts());
    }

    private function usuarios(): UsuarioRecorder
    {
        return new UsuarioRecorder($this->throwawayConnection(), $this->accounts(), $this->repository());
    }

    private function repository(): PerfilRepository
    {
        return new PerfilRepository($this->throwawayConnection(), $this->accounts());
    }

    private function accounts(): LegacyUserAccounts
    {
        return new LegacyUserAccounts($this->throwawayConnection());
    }
}
