<?php

$row = mysqli_fetch_assoc(mysqli_query($linkbd, $sql));
$n = mysqli_num_rows(mysqli_query($linkbd, "SELECT * FROM t WHERE id = $id"));
$valor = mysqli_fetch_row(mysqli_query($linkbd, $sql))[0];
$otro = mysqli_fetch_row(obtenerResultado($id));

?>
-----
<?php

$row = ($legacyQueryResult = mysqli_query($linkbd, $sql)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
$n = ($legacyQueryResult = mysqli_query($linkbd, "SELECT * FROM t WHERE id = $id")) instanceof \mysqli_result ? mysqli_num_rows($legacyQueryResult) : null;
$valor = (($legacyQueryResult = mysqli_query($linkbd, $sql)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null)[0];
$otro = ($legacyQueryResult = obtenerResultado($id)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

?>
