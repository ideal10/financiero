<?php

// Not request data, or not in the array parameter: untouched.
$a = array_values($rows);
$b = implode($_POST['separador'], $rows);
$c = max($_POST['a'], $_POST['b']);
$d = in_array($_POST['codigo'], $lista);
$e = array_map('trim', $rows);
$f = array_keys($_POST);
$g = explode(',', $_POST['ids']);
// Already guarded by this rule or by hand: untouched.
$h = is_array($_POST['dvalores']) ? array_sum($_POST['dvalores']) : null;
$i = is_array($_POST['a']) && is_array($_POST['b']) ? array_merge($_POST['a'], $_POST['b']) : null;
$j = (!empty($_POST['fuentes']) && is_array($_POST['fuentes'])) ? array_values($_POST['fuentes']) : [];
$k = isset($_POST['cuentas']) && is_array($_POST['cuentas']) ? count($_POST['cuentas']) : 0;

?>
