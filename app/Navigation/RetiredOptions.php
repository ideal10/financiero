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
