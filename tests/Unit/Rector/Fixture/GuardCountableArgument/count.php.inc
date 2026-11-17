<?php

$total = count($request);
for ($i = 0; $i < sizeof($arreglo); $i++) {
}
$n = count($this->arrData);
$m = count($row[0]);
$o = count(obtenerFilas($id));
$p = count(mysqli_fetch_row($res));
$q = count(explode(',', $lista));

?>
-----
<?php

$total = count(is_countable($request) ? $request : (array) $request);
for ($i = 0; $i < sizeof(is_countable($arreglo) ? $arreglo : (array) $arreglo); $i++) {
}
$n = count(is_countable($this->arrData) ? $this->arrData : (array) $this->arrData);
$m = count(is_countable($row[0]) ? $row[0] : (array) $row[0]);
$o = count(is_countable($legacyCountable = obtenerFilas($id)) ? $legacyCountable : (array) $legacyCountable);
$p = count((array) mysqli_fetch_row($res));
$q = count(explode(',', $lista));

?>
