<?php

$lista = [1, 2, 3];
$a = count($lista);
$b = count([1, 2]);
$c = count((array) $_POST['filas']);
$d = count($x ?? []);
$e = is_array($rows) ? count($rows) : 0;
$f = is_array($rows) && count($rows) > 0;
$g = count(is_countable($rows) ? $rows : (array) $rows);
$h = is_array($rows) ? array_filter($rows) : [];
$i = array_filter([1, 0, 2]);
$j = count(is_array($rows ?? null) ? $rows : []);
function contar(array $filas): int
{
    return count($filas);
}

?>
