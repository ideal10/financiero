<?php

declare(strict_types=1);

namespace App\Navigation;

/**
 * Hides the menu options a tenant still has without llave that open a
 * deleted legacy page, handing their role grants to the option that replaced
 * it. The menu sync (Variables.php) only owns options with a llave, so these
 * older rows kept showing the retired page, under names that vary from one
 * database to another ("Gestion CDP", "Registro 2022"…).
 *
 * The grants (`rol_priv`) of each hidden option are merged into the
 * replacing option, found by its llave: a role or user without a row there
 * gets a copy; one with a row keeps every flag either row granted. Running it
 * again changes nothing, since hidden options are not picked up. Where the
 * replacing option does not exist yet (a database the menu sync never ran
 * on) nothing is touched: the sync, which runs after the migrations, links
 * those rows by name and gives them the new path, grants included.
 *
 * It works on the connection a migration receives (the legacy Mysql: select,
 * select_all, insert, update with positional placeholders), so it runs inside
 * the migration batch's transaction.
 */
final class RetiredOptions
{
    /**
     * @param  object  $con  the legacy Mysql connection, or one with its select/select_all/insert/update
     */
    public function __construct(private readonly object $con)
    {
    }

    /**
     * @param  array<string, string|null>  $replacements  retired page path (without .php) => llave of the
     *                                                     option that replaces it, null to only hide it
     * @return int the options hidden
     */
    public function retire(array $replacements): int
    {
        $hidden = 0;
        foreach ($replacements as $path => $llave) {
            $retired = $this->con->select_all(
                "SELECT id_opcion FROM opciones
                WHERE tipo = 1 AND estado = 1 AND (llave = '' OR llave IS NULL) AND ruta_opcion IN (?, ?)",
                [$path, $path.'.php'],
            );
            if (! is_array($retired) || $retired === []) {
                continue;
            }

            $target = null;
            if ($llave !== null) {
                $row = $this->con->select('SELECT id_opcion FROM opciones WHERE tipo = 1 AND llave = ?', [$llave]);
                if (! is_array($row) || ! isset($row['id_opcion'])) {
                    // A database the sync never keyed: it links these rows by name.
                    continue;
                }
                $target = (int) $row['id_opcion'];
            }

            foreach ($retired as $option) {
                $optionId = (int) $option['id_opcion'];
                if ($target !== null) {
                    $this->mergeGrants($optionId, $target);
                }
                $this->con->update('UPDATE opciones SET estado = 0 WHERE id_opcion = ?', [$optionId]);
                $hidden++;
            }
        }

        return $hidden;
    }

    /**
     * Removes the menu options nobody uses, with everything that points at
     * them: their grants, favorites and `opcion_menu` rows. Unlike retire(),
     * nothing is left to restore. Each entry names an option either way:
     *
     * - `llave`: the option the menu sync owns. Its entry must also be gone
     *   from Variables.php, or the next login creates it again.
     * - `path` (without .php): only rows without llave, because the option
     *   that replaced a page keeps the old path until the sync runs. With a
     *   `replacement` llave, a visible row's grants are merged into it first;
     *   if that option does not exist yet the row is left for the sync.
     *
     * Running it again changes nothing.
     *
     * @param  list<array{llave: string}|array{path: string, replacement?: string}>  $options
     * @return int the options deleted
     */
    public function delete(array $options): int
    {
        $deleted = 0;
        $tables = $this->dependentTables();
        foreach ($options as $option) {
            $rows = isset($option['llave'])
                ? $this->con->select_all('SELECT id_opcion, estado FROM opciones WHERE tipo = 1 AND llave = ?', [$option['llave']])
                : $this->con->select_all(
                    "SELECT id_opcion, estado FROM opciones WHERE tipo = 1 AND (llave = '' OR llave IS NULL) AND ruta_opcion IN (?, ?)",
                    [$option['path'], $option['path'].'.php'],
                );
            if (! is_array($rows) || $rows === []) {
                continue;
            }

            $target = null;
            if (isset($option['replacement'])) {
                $row = $this->con->select('SELECT id_opcion FROM opciones WHERE tipo = 1 AND llave = ?', [$option['replacement']]);
                if (! is_array($row) || ! isset($row['id_opcion'])) {
                    continue;
                }
                $target = (int) $row['id_opcion'];
            }

            foreach ($rows as $row) {
                $optionId = (int) $row['id_opcion'];
                if ($target !== null && (int) $row['estado'] === 1) {
                    $this->mergeGrants($optionId, $target);
                }
                foreach ($tables as $table) {
                    $this->con->update("DELETE FROM {$table} WHERE id_opcion = ?", [$optionId]);
                }
                $this->con->update('DELETE FROM opciones WHERE id_opcion = ?', [$optionId]);
                $deleted++;
            }
        }

        return $deleted;
    }

    /**
     * Elimina una opción cuya única acción pasó a la pantalla de otra, donde
     * la da el permiso `d` (Anular recibo de caja, que ahora se hace desde Ver).
     * Quien podía abrir la eliminada recibe `r` y `d` en la que queda, y nadie
     * más: `d` se le quita a quien lo tenía sin poder abrir la eliminada, porque
     * en esa pantalla no servía para nada. `w` y `u` no cambian.
     *
     * Se compara lo que cada quien puede de verdad: la fila de un usuario manda
     * sobre la de su rol. Si falta alguna de las dos no se toca
     * nada. Ejecutarla otra vez no cambia nada.
     *
     * @param  array{llave: string, path: string}  $kept  la opción que queda; path sin .php, para las filas sin llave
     * @param  array{llave: string, path: string}  $retired
     */
    public function moveActionToDelete(array $kept, array $retired): void
    {
        [$keptId, $retiredId] = [$this->keyedOption($kept), $this->keyedOption($retired)];
        if ($keptId === null || $retiredId === null) {
            return;
        }

        [$old, $new] = [$this->grants($retiredId), $this->grants($keptId)];
        foreach (array_keys($old + $new) as $owner) {
            [$role, $user] = array_map(intval(...), explode(':', $owner));
            $could = $old[$owner] ?? $old["{$role}:0"] ?? null;
            $canDo = (int) ($could['r'] ?? 0);
            if (isset($new[$owner])) {
                $this->con->update(
                    'UPDATE rol_priv SET r = ?, d = ? WHERE id_rolpriv = ?',
                    [max((int) $new[$owner]['r'], $canDo), $canDo, $new[$owner]['id_rolpriv']],
                );

                continue;
            }
            // Un usuario sin fila propia hereda la de su rol: se copia para no quitarle lo demás.
            $inherited = $new["{$role}:0"] ?? [];
            $this->con->insert(
                'INSERT INTO rol_priv (id_rol, id_opcion, est_rolpriv, usuario_id, r, w, u, d) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$role, $keptId, $could['est_rolpriv'] ?? '', $user, max((int) ($inherited['r'] ?? 0), $canDo), (int) ($inherited['w'] ?? 0), (int) ($inherited['u'] ?? 0), $canDo],
            );
        }

        $this->delete([['llave' => $retired['llave']]]);
    }

    /**
     * Deja una sola opción donde había dos que abrían la misma pantalla: la que
     * queda recibe los permisos y favoritos de la eliminada. Cada quien conserva
     * lo que podía hacer por cualquiera de las dos.
     *
     * A diferencia de join(), compara lo que cada quien puede de verdad: la fila
     * de un usuario manda sobre la de su rol. Sin eso, quien entraba por el
     * permiso de su rol en la eliminada lo perdería si en la que queda tiene una
     * fila propia sin permisos. Si falta alguna de las dos no se toca nada.
     * Ejecutarla otra vez no cambia nada.
     *
     * @param  array{llave: string, path: string}  $kept  path sin .php, para las filas sin llave
     * @param  array{llave: string, path: string}  $retired
     */
    public function mergeDuplicate(array $kept, array $retired): void
    {
        [$keptId, $retiredId] = [$this->keyedOption($kept), $this->keyedOption($retired)];
        if ($keptId === null || $retiredId === null) {
            return;
        }

        [$old, $new] = [$this->grants($retiredId), $this->grants($keptId)];
        foreach (array_keys($old + $new) as $owner) {
            [$role, $user] = array_map(intval(...), explode(':', $owner));
            $before = $old[$owner] ?? $old["{$role}:0"] ?? [];
            $current = $new[$owner] ?? $new["{$role}:0"] ?? [];
            $flags = array_map(
                static fn (string $flag): int => max((int) ($before[$flag] ?? 0), (int) ($current[$flag] ?? 0)),
                ['r', 'w', 'u', 'd'],
            );
            if (isset($new[$owner])) {
                $this->con->update('UPDATE rol_priv SET r = ?, w = ?, u = ?, d = ? WHERE id_rolpriv = ?', [...$flags, $new[$owner]['id_rolpriv']]);

                continue;
            }
            $this->con->insert(
                'INSERT INTO rol_priv (id_rol, id_opcion, est_rolpriv, usuario_id, r, w, u, d) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$role, $keptId, $before['est_rolpriv'] ?? '', $user, ...$flags],
            );
        }

        $this->con->update('UPDATE IGNORE opciones_favoritas SET id_opcion = ? WHERE id_opcion = ?', [$keptId, $retiredId]);
        $this->delete([['llave' => $retired['llave']]]);
    }

    /**
     * Los permisos de una opción, por "rol:usuario" (usuario 0, los del rol).
     *
     * @return array<string, array<string, mixed>>
     */
    private function grants(int $optionId): array
    {
        $rows = $this->con->select_all('SELECT id_rolpriv, id_rol, usuario_id, est_rolpriv, r, w, u, d FROM rol_priv WHERE id_opcion = ? ORDER BY id_rolpriv', [$optionId]);
        $grants = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $grants[$row['id_rol'].':'.(int) $row['usuario_id']] ??= $row;
        }

        return $grants;
    }

    /**
     * The tables holding rows of an option; an older database may lack one.
     *
     * @return list<string>
     */
    private function dependentTables(): array
    {
        $rows = $this->con->select_all(
            "SELECT table_name AS nombre FROM information_schema.tables
            WHERE table_schema = DATABASE() AND table_name IN ('rol_priv', 'opciones_favoritas', 'opcion_menu')",
            [],
        );

        return array_column(is_array($rows) ? $rows : [], 'nombre');
    }

    /**
     * Joins two options that a single one now replaces: the kept option takes
     * the grants and the favorites of the retired one, which is hidden. Rows
     * without llave are recognised by their path and given it, because the
     * sync links them by name and the kept option has a new one. Running it
     * again changes nothing.
     *
     * @param  array{llave: string, path: string}  $kept
     * @param  array{llave: string, path: string}  $retired  paths without .php
     */
    public function join(array $kept, array $retired): void
    {
        $keptId = $this->keyedOption($kept);
        $retiredId = $this->keyedOption($retired);
        if ($retiredId === null) {
            return;
        }
        if ($keptId !== null) {
            $this->mergeGrants($retiredId, $keptId);
            $this->con->update('UPDATE IGNORE opciones_favoritas SET id_opcion = ? WHERE id_opcion = ?', [$keptId, $retiredId]);
        }
        $this->con->update('UPDATE opciones SET estado = 0 WHERE id_opcion = ?', [$retiredId]);
    }

    /**
     * The option with that llave; if there is none, the key-less one that
     * opens that path, which gets the llave.
     *
     * @param  array{llave: string, path: string}  $option
     */
    private function keyedOption(array $option): ?int
    {
        $row = $this->con->select('SELECT id_opcion FROM opciones WHERE tipo = 1 AND llave = ?', [$option['llave']]);
        if (is_array($row) && isset($row['id_opcion'])) {
            return (int) $row['id_opcion'];
        }
        $row = $this->con->select(
            "SELECT id_opcion FROM opciones WHERE tipo = 1 AND (llave = '' OR llave IS NULL) AND ruta_opcion IN (?, ?) ORDER BY id_opcion LIMIT 1",
            [$option['path'], $option['path'].'.php'],
        );
        if (! is_array($row) || ! isset($row['id_opcion'])) {
            return null;
        }
        $this->con->update('UPDATE opciones SET llave = ? WHERE id_opcion = ?', [$option['llave'], $row['id_opcion']]);

        return (int) $row['id_opcion'];
    }

    private function mergeGrants(int $from, int $to): void
    {
        $grants = $this->con->select_all(
            'SELECT id_rol, est_rolpriv, usuario_id, r, w, u, d FROM rol_priv WHERE id_opcion = ? ORDER BY id_rolpriv',
            [$from],
        );
        foreach (is_array($grants) ? $grants : [] as $grant) {
            $existing = $this->con->select(
                'SELECT id_rolpriv, r, w, u, d FROM rol_priv WHERE id_opcion = ? AND id_rol = ? AND usuario_id = ?',
                [$to, $grant['id_rol'], $grant['usuario_id']],
            );

            if (! is_array($existing) || $existing === []) {
                $this->con->insert(
                    'INSERT INTO rol_priv (id_rol, id_opcion, est_rolpriv, usuario_id, r, w, u, d) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    [$grant['id_rol'], $to, $grant['est_rolpriv'], $grant['usuario_id'], $grant['r'], $grant['w'], $grant['u'], $grant['d']],
                );

                continue;
            }

            $this->con->update(
                'UPDATE rol_priv SET r = ?, w = ?, u = ?, d = ? WHERE id_rolpriv = ?',
                [
                    max((int) $existing['r'], (int) $grant['r']),
                    max((int) $existing['w'], (int) $grant['w']),
                    max((int) $existing['u'], (int) $grant['u']),
                    max((int) $existing['d'], (int) $grant['d']),
                    $existing['id_rolpriv'],
                ],
            );
        }
    }
}
