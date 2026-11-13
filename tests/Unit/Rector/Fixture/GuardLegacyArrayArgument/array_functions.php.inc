<?php

unset($_POST['dcuentas'][$posi]);
$_POST['dcuentas'] = array_values($_POST['dcuentas']);
$total = array_sum($_POST['dvalores']);
if (in_array($codigo, $_POST['seleccionados'])) {
}
$lista = implode(',', $_POST['ids']);
$todo = array_merge($base, $_POST['extra']);
sort($_POST['meses']);
$mayor = max($_POST['valores']);
$suma = array_sum($_POST['a']) * 2 + 1;

?>
-----
<?php

unset($_POST['dcuentas'][$posi]);
$_POST['dcuentas'] = is_array($_POST['dcuentas']) ? array_values($_POST['dcuentas']) : null;
$total = is_array($_POST['dvalores']) ? array_sum($_POST['dvalores']) : null;
if (is_array($_POST['seleccionados']) ? in_array($codigo, $_POST['seleccionados']) : null) {
}
$lista = is_array($_POST['ids']) ? implode(',', $_POST['ids']) : null;
$todo = is_array($_POST['extra']) ? array_merge($base, $_POST['extra']) : null;
is_array($_POST['meses']) ? sort($_POST['meses']) : null;
$mayor = is_array($_POST['valores']) ? max($_POST['valores']) : null;
$suma = (is_array($_POST['a']) ? array_sum($_POST['a']) : null) * 2 + 1;

?>
