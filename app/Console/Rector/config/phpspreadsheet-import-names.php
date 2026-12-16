<?php

declare(strict_types=1);

/**
 * Replaces the fully qualified \PhpOffice\PhpSpreadsheet\... names that
 * app/Console/Rector/config/phpspreadsheet.php writes with short names plus `use` imports.
 *
 * Rector's own withImportNames() reprints any file whose only top-level
 * statement is a class indented under `<?php`, turning a 10-line change into
 * a 300-line whitespace diff. This edits the text instead, so the rest of
 * the file is left byte for byte.
 *
 * A name stays fully qualified when its short name would clash with another
 * imported or declared class in the same file.
 *
 * Run: php app/Console/Rector/config/phpspreadsheet-import-names.php <file>...
 */
foreach (array_slice($argv, 1) as $path) {
    $code = file_get_contents($path);
    if (! preg_match_all('/\\\\(PhpOffice\\\\PhpSpreadsheet(?:\\\\\w+)+)\b/', $code, $matches)) {
        continue;
    }

    $taken = [];
    preg_match_all('/^\s*use\s+([\w\\\\]+)(?:\s+as\s+(\w+))?\s*;/mi', $code, $uses, PREG_SET_ORDER);
    foreach ($uses as $use) {
        $alias = ($use[2] ?? '') !== '' ? $use[2] : basename(str_replace('\\', '/', $use[1]));
        $taken[strtolower($alias)] = $use[1];
    }
    preg_match_all('/\b(?:class|interface|trait|enum)\s+(\w+)/i', $code, $declared);
    foreach ($declared[1] as $name) {
        $taken[strtolower($name)] ??= $name;
    }

    $imports = [];
    foreach (array_unique($matches[1]) as $fqn) {
        $short = basename(str_replace('\\', '/', $fqn));
        $owner = $taken[strtolower($short)] ?? null;
        if ($owner !== null && strcasecmp($owner, $fqn) !== 0) {
            continue;
        }
        if ($owner === null) {
            $imports[] = $fqn;
            $taken[strtolower($short)] = $fqn;
        }
        $code = preg_replace('/\\\\'.preg_quote($fqn, '/').'\b(?!\\\\)/', $short, $code);
    }

    if ($imports !== []) {
        sort($imports);
        $code = addImports($path, $code, $imports);
    }

    file_put_contents($path, $code);
}

/**
 * Puts the `use` lines after the namespace/declare line, or after `<?php`,
 * indented like the statement that follows.
 *
 * @param  list<string>  $imports
 */
function addImports(string $path, string $code, array $imports): string
{
    if (preg_match('/^[ \t]*(?:namespace\s+[\w\\\\]+|declare\s*\([^)]*\))\s*;[^\n]*\n/m', $code, $at, PREG_OFFSET_CAPTURE)) {
        $offset = $at[0][1] + strlen($at[0][0]);
    } elseif (preg_match('/<\?php[ \t]*/', $code, $at, PREG_OFFSET_CAPTURE)) {
        $offset = $at[0][1] + strlen($at[0][0]);
        $line = substr($code, $offset, strcspn($code, "\n", $offset));
        if (str_contains($line, '?'.'>')) {
            // The block opens and closes on one line: stay inside it.
            return substr_replace($code, implode(' ', array_map(fn (string $fqn) => "use $fqn;", $imports)).' ', $offset, 0);
        }
        $offset = strpos($code, "\n", $offset) + 1;
    } else {
        fwrite(STDERR, "$path: no <?php tag to put the imports after\n");
        exit(1);
    }

    preg_match('/\G(?:[ \t]*\n)*([ \t]*)/', $code, $indent, 0, $offset);
    $block = implode('', array_map(fn (string $fqn) => "{$indent[1]}use $fqn;\n", $imports))."\n";

    return substr_replace($code, $block, $offset, 0);
}
