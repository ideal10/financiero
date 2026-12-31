<?php

declare(strict_types=1);

namespace App\Identity\Inventory;

use FilesystemIterator;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Finds the SQL that reads or writes the legacy `usuarios` table, so the
 * table can be retired behind App\Identity\UserDirectory.
 *
 * Works on PHP tokens, not lines: the string literals of one PHP statement
 * (up to `;`, `{` or `}`) are joined into one text, interpolated variables
 * reading as `?`, and that text is the unit that references the table or not.
 * So SQL split over several lines or concatenations counts once, and SQL in
 * comments (dead code) does not count at all.
 *
 * A statement references the table when it names it where SQL puts a table
 * (after FROM, JOIN, INTO, UPDATE, TABLE or a comma) or qualifies one of its
 * columns (`usuarios.cc_usu`). `usuarios_privilegios`, `usuarios.js` and
 * screen labels such as "Usuarios" do not match.
 *
 * Known limits: SQL built from variables that each hold a fragment
 * (`$from = 'usuarios'; "SELECT … FROM $from"`) is not found, and the
 * columns are the known `usuarios` column names found anywhere in the
 * statement, so `id_rol` or `correo` of a joined table also count.
 */
final class UserTableScanner
{
    /** The columns of `usuarios`, in table order. */
    public const array COLUMNS = ['id_usu', 'nom_usu', 'usu_usu', 'cc_usu', 'pass_usu', 'est_usu', 'id_rol', 'foto_usu', 'correo'];

    /** Directories never scanned: dependencies, tests, documentation and `.claude` (worktrees of other branches). */
    public const array EXCLUDED_DIRECTORIES = ['.claude', '.git', '.phpunit.cache', 'docs', 'node_modules', 'tests', 'vendor'];

    /** Paths that may query `usuarios` without being allowlisted: the legacy directory behind App\Identity. */
    public const array EXEMPT_PREFIXES = ['app/Identity/Legacy'];

    private const string TABLE = '`?usuarios`?(?![\w.])';

    /**
     * @return list<UserTableReference> sorted by path, then line
     */
    public function scanTree(string $root): array
    {
        $root = rtrim($root, '/');
        $files = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            static fn (SplFileInfo $file): bool => ! ($file->isDir() && in_array($file->getFilename(), self::EXCLUDED_DIRECTORIES, true)),
        ));

        $references = [];
        foreach ($files as $file) {
            /** @var SplFileInfo $file */
            if (! $file->isFile() || ! in_array($file->getExtension(), ['php', 'inc'], true)) {
                continue;
            }
            $source = (string) file_get_contents($file->getPathname());
            if (stripos($source, 'usuarios') === false) {
                continue;
            }
            $path = substr($file->getPathname(), strlen($root) + 1);
            array_push($references, ...$this->scanSource($path, $source));
        }

        usort($references, static fn (UserTableReference $a, UserTableReference $b): int => [$a->path, $a->line] <=> [$b->path, $b->line]);

        return $references;
    }

    /**
     * @return list<UserTableReference> in source order
     */
    public function scanSource(string $path, string $source): array
    {
        $references = [];
        foreach ($this->statements($source) as [$line, $text]) {
            $access = $this->access($text);
            if ($access !== null) {
                $references[] = new UserTableReference($path, $line, $access, $this->columns($text));
            }
        }

        return $references;
    }

    /**
     * Whether a file is exempt from the guard test and its allowlist.
     */
    public static function isExempt(string $path): bool
    {
        foreach (self::EXEMPT_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Per-file reference counts, the shape of the guard test's allowlist.
     *
     * @param  list<UserTableReference>  $references
     * @return array<string, int>
     */
    public static function countByPath(array $references): array
    {
        $counts = [];
        foreach ($references as $reference) {
            $counts[$reference->path] = ($counts[$reference->path] ?? 0) + 1;
        }
        ksort($counts);

        return $counts;
    }

    /**
     * The joined string literals of each PHP statement that has any.
     *
     * @return list<array{int, string}> [line of the first literal, text]
     */
    private function statements(string $source): array
    {
        $statements = [];
        $text = '';
        $line = null;
        $inString = false;
        $interpolationDepth = 0;

        foreach (token_get_all($source) as $token) {
            if (is_array($token)) {
                [$id, $content, $tokenLine] = $token;
                if ($id === T_CONSTANT_ENCAPSED_STRING) {
                    $line ??= $tokenLine;
                    $text .= ' '.substr($content, 1, -1);
                } elseif ($id === T_ENCAPSED_AND_WHITESPACE) {
                    $line ??= $tokenLine;
                    $text .= $content;
                } elseif ($id === T_START_HEREDOC) {
                    $line ??= $tokenLine;
                    $inString = true;
                } elseif ($id === T_END_HEREDOC) {
                    $inString = false;
                } elseif ($id === T_CURLY_OPEN || $id === T_DOLLAR_OPEN_CURLY_BRACES) {
                    $interpolationDepth++;
                } elseif ($inString && $interpolationDepth === 0 && $id === T_VARIABLE) {
                    $text .= '?';
                }

                continue;
            }

            if ($token === '"') {
                $inString = ! $inString;
                $text .= ' ';
            } elseif ($interpolationDepth > 0 && $token === '{') {
                $interpolationDepth++;
            } elseif ($interpolationDepth > 0 && $token === '}') {
                $interpolationDepth--;
                if ($interpolationDepth === 0 && $inString) {
                    $text .= '?';
                }
            } elseif (! $inString && in_array($token, [';', '{', '}'], true)) {
                if ($line !== null) {
                    $statements[] = [$line, $text];
                }
                $text = '';
                $line = null;
            }
        }

        if ($line !== null) {
            $statements[] = [$line, $text];
        }

        return $statements;
    }

    private function access(string $sql): ?UserTableAccess
    {
        $table = self::TABLE;
        $columns = implode('|', self::COLUMNS);

        $references = preg_match("/(?:\\b(?:from|join|into|update|table)\\s+|,\\s*){$table}/i", $sql)
            || preg_match("/\\busuarios\\.(?:{$columns}|\\*)\\b/i", $sql);
        if (! $references) {
            return null;
        }

        return match (true) {
            (bool) preg_match("/\\binsert\\s+(?:ignore\\s+)?into\\s+{$table}/i", $sql) => UserTableAccess::Insert,
            (bool) preg_match("/\\bupdate\\s+{$table}/i", $sql) => UserTableAccess::Update,
            (bool) preg_match("/\\bdelete\\s+from\\s+{$table}/i", $sql) => UserTableAccess::Delete,
            (bool) preg_match('/\bpass_usu\b/i', $sql) => UserTableAccess::Credentials,
            $this->joinsOtherTables($sql) => UserTableAccess::Join,
            default => UserTableAccess::Lookup,
        };
    }

    private function joinsOtherTables(string $sql): bool
    {
        $keywords = 'where|order|group|limit|inner|left|right|cross|join|on';

        return preg_match('/\bjoin\b/i', $sql)
            || preg_match('/,\s*'.self::TABLE.'/i', $sql)
            || preg_match("/\\bfrom\\s+`?\\w+`?(?:\\s+(?:as\\s+)?(?!(?:{$keywords})\\b)\\w+)?\\s*,/i", $sql);
    }

    /**
     * @return list<string>
     */
    private function columns(string $sql): array
    {
        $found = [];
        if (preg_match('/\bselect\s+(?:\w+\.)?\*/i', $sql) || preg_match('/\busuarios\.\*/i', $sql)) {
            $found[] = '*';
        }
        foreach (self::COLUMNS as $column) {
            if (preg_match("/\\b{$column}\\b/i", $sql)) {
                $found[] = $column;
            }
        }

        return $found;
    }
}
