<?php

echo number_format(is_array($_POST['v']) ? array_sum($_POST['v']) : null, 2);
echo number_format($a ?: $b, 2);
echo number_format($a . $b);
echo number_format($obj->total(), 2);
echo number_format(TOTAL, 2);
echo number_format($t = obtener(), 2);
echo number_format($x ?? '', 2);

?>
-----
<?php

echo number_format((float) (is_array($_POST['v']) ? array_sum($_POST['v']) : null), 2);
echo number_format((float) ($a ?: $b), 2);
echo number_format((float) ($a . $b));
echo number_format((float) $obj->total(), 2);
echo number_format((float) TOTAL, 2);
echo number_format((float) ($t = obtener()), 2);
echo number_format((float) ($x ?? ''), 2);

?>
