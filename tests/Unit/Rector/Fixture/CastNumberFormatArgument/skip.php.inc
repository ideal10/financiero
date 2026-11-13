<?php

// The number is certainly an int or float: untouched.
echo number_format(1234.5, 2);
echo number_format(-5);
echo number_format((float) $_POST['total'], 2);
echo number_format((float) ($_POST['total'] ?? 0), 2);
echo number_format((int) $valor);
echo number_format($a - $b, 2);
echo number_format($a * 100 / $b, 1);
echo number_format(round($valor, 2), 2);
echo number_format(array_sum($valores), 2, ',', '.');
// Not number_format(): untouched.
echo $obj->number_format($valor);
$formatter = number_format(...);

?>
