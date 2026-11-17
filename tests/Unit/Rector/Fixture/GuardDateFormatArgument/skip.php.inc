<?php

$fecha = new DateTime();
$a = date_format($fecha, 'Y');
$b = date_format(new DateTimeImmutable('now'), 'Y');
$c = ($legacyDate = date_create($x)) instanceof \DateTimeInterface ? date_format($legacyDate, 'Y') : false;
$d = ((($__d = date_create($x)) !== false) ? date_format($__d, "Y-m-d") : "");
$e = $strFecha !== false ? date_format($strFecha, "d/m/Y") : $row['fecha'];
$f = !empty($x) && ($legacyDate = date_create($x)) instanceof \DateTimeInterface ? date_format($legacyDate, "d/m/Y") : "";

?>
