<?php

declare(strict_types=1);

namespace App\Navigation;

/**
 * Gives a menu option of its own to an action that shared the permission of
 * another one. Every role and user keeps what it had: the new option starts
 * with a copy of the grants of the option it leaves, and the entity separates
 * them later in Perfiles.
 *
 * The migration runs before the menu sync (Variables.php), so it creates the
 * row with its llave and the sync fills in its place in the menu. Where the
 * original option does not exist nothing is touched. Running it again changes
 * nothing: an option that already has grants keeps them.
 */
final class SplitOption
{
    /**
     * @param  object  $con  the legacy Mysql connection, or one with its select/insert
     */
    public function __construct(private readonly object $con)
    {
    }

    /**
     * @param  array{llave: string, path: string}  $from  the option the action leaves
     * @param  array{llave: string, path: string, name: string}  $new
     */
    public function split(array $from, array $new): void
    {
        $source = $this->con->select(
            "SELECT id_opcion, niv_opcion, est_opcion, orden, modulo, especial, menu_principal, vinculado_menu, orden_sub_menu
            FROM opciones WHERE tipo = 1 AND estado = 1 AND (llave = ? OR ((llave = '' OR llave IS NULL) AND ruta_opcion = ?))
            ORDER BY llave = ? DESC, id_opcion LIMIT 1",
            [$from['llave'], $from['path'], $from['llave']],
        );
        if (! is_array($source) || ! isset($source['id_opcion'])) {
            return;
        }

        $existing = $this->con->select('SELECT id_opcion FROM opciones WHERE tipo = 1 AND llave = ?', [$new['llave']]);
        $newId = is_array($existing) && isset($existing['id_opcion'])
            ? (int) $existing['id_opcion']
            : (int) $this->con->insert(
                "INSERT INTO opciones (nom_opcion, ruta_opcion, niv_opcion, est_opcion, orden, modulo, especial, comando, menu_principal, vinculado_menu, orden_sub_menu, estado, tipo, llave)
                VALUES (?, ?, ?, ?, ?, ?, ?, '', ?, ?, ?, 1, 1, ?)",
                [
                    $new['name'], $new['path'], $source['niv_opcion'], $source['est_opcion'], $source['orden'], $source['modulo'], $source['especial'],
                    $source['menu_principal'], $source['vinculado_menu'], $source['orden_sub_menu'], $new['llave'],
                ],
            );

        $this->con->insert(
            'INSERT INTO rol_priv (id_rol, id_opcion, est_rolpriv, usuario_id, r, w, u, d)
            SELECT id_rol, ?, est_rolpriv, usuario_id, r, w, u, d FROM rol_priv p
            WHERE p.id_opcion = ? AND NOT EXISTS (SELECT 1 FROM (SELECT id_opcion FROM rol_priv) g WHERE g.id_opcion = ?)
            ORDER BY p.id_rolpriv',
            [$newId, $source['id_opcion'], $newId],
        );
    }
}
