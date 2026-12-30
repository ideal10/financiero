<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario;

use App\Database;
use Illuminate\Database\Connection;

/**
 * Si la entidad ya pasó al inventario permanente (`inventario_corte`). Hasta
 * entonces trabaja con las tablas y pantallas de almacén de antes, que después
 * solo sirven para consultar.
 */
final readonly class Corte
{
    public const string MENSAJE = 'Almacén ya usa el Inventario permanente: esta pantalla es solo para consultar. Registre en Almacén, Inventario permanente.';

    /** Opciones de antes que el inventario permanente reemplaza. */
    public const array REEMPLAZADAS = ['opciones.legacy.197', 'opciones.legacy.221', 'opciones.legacy.222', 'opciones.legacy.412', 'opciones.legacy.413', 'opciones.legacy.414'];

    /** Las que quedan para consultar, en el orden del menú Inventario anterior. */
    public const array HISTORIAL = ['opciones.legacy.212', 'opciones.legacy.214', 'opciones.legacy.226', 'opciones.legacy.224', 'opciones.legacy.227', 'opciones.legacy.225'];

    /** Las del inventario permanente que solo se ven después del corte. */
    public const array NUEVAS = ['opciones.inventario.1', 'opciones.inventario.2', 'opciones.inventario.3', 'opciones.inventario.4', 'opciones.inventario.5', 'opciones.inventario.6'];

    /** Cada opción nueva recibe los permisos de la que hacía lo mismo. */
    public const array PERMISOS = [
        'opciones.inventario.1' => 'opciones.legacy.212',
        'opciones.inventario.2' => 'opciones.legacy.212',
        'opciones.inventario.3' => 'opciones.legacy.212',
        'opciones.inventario.4' => 'opciones.legacy.197',
        'opciones.inventario.5' => 'opciones.legacy.224',
        'opciones.inventario.6' => 'opciones.legacy.225',
        'opciones.inventario.7' => 'opciones.legacy.414',
        'opciones.inventario.8' => 'opciones.legacy.412',
    ];

    private const string MENU = 'menus.inventario.1';

    private const string MENU_HISTORIAL = 'menus.inventario.2';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return string|null Y-m-d; null si sigue con las tablas de antes
     */
    public function fecha(): ?string
    {
        // Una entidad a la que nadie ha entrado todavía no tiene la tabla.
        return $this->db->getSchemaBuilder()->hasTable('inventario_corte') ? $this->db->table('inventario_corte')->value('fecha') : null;
    }

    /**
     * Deja el menú de Almacén como corresponde a la entidad. Va después de
     * sincronizarlo con Variables.php, que lo pone como antes del corte.
     */
    public function ajustarMenu(): void
    {
        if ($this->fecha() === null) {
            return;
        }
        $this->db->table('niveles')->whereIn('llave', [self::MENU, self::MENU_HISTORIAL])->update(['estado' => 1]);
        $this->db->table('opciones')->whereIn('llave', self::NUEVAS)->update(['estado' => 1]);
        $this->db->table('opciones')->whereIn('llave', self::REEMPLAZADAS)->update(['estado' => 0]);
        $historial = $this->db->table('niveles')->where('llave', self::MENU_HISTORIAL)->value('id_nivel');
        if ($historial === null) {
            return;
        }
        foreach (self::HISTORIAL as $orden => $llave) {
            $this->db->table('opciones')->where('llave', $llave)->update(['menu_principal' => $historial, 'niv_opcion' => $historial, 'orden' => $orden + 1]);
        }
    }

    /**
     * En una pantalla de antes, justo donde guarda o anula: después del corte
     * termina la petición con el motivo.
     */
    public static function detenerEscritura(): void
    {
        if ((new self(Database::connection()))->fecha() === null) {
            return;
        }
        if (isset($_POST['oculto'])) {
            // Las páginas que se envían a sí mismas.
            echo '<p>'.self::MENSAJE.'</p>';
            die();
        }
        // Las pantallas de antes miran una u otra de estas claves.
        echo json_encode(['status' => false, 'msg' => self::MENSAJE, 'error' => true, 'insertaBien' => false], JSON_UNESCAPED_UNICODE);
        die();
    }
}
