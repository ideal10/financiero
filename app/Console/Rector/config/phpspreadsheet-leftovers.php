<?php

declare(strict_types=1);

/**
 * Lists the PHPExcel code the migration rules did not convert, ignoring
 * comments (legacy pages keep whole commented-out export blocks).
 *
 * Run: php app/Console/Rector/config/phpspreadsheet-leftovers.php <file>...
 */
$found = false;

foreach (array_slice($argv, 1) as $path) {
    foreach (PhpToken::tokenize(file_get_contents($path)) as $token) {
        $isLeftover = match ($token->id) {
            T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED => (bool) preg_match('/^\\\\?PHPExcel\b|ByColumnAndRow$/', $token->text),
            T_CONSTANT_ENCAPSED_STRING => (bool) preg_match('/^[\'"](Excel2007|Excel5|allborders|startcolor|endcolor)[\'"]$|PHPExcel\/Classes/', $token->text),
            default => false,
        };

        if ($isLeftover) {
            echo "$path:$token->line: $token->text\n";
            $found = true;
        }
    }
}

if (! $found) {
    echo "   none\n";
}
