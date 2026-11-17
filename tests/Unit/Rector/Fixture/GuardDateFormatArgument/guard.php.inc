<?php

$this->Cell(30, 7, " FECHA: " . date_format(date_create(FECHA), 'd/m/Y'), "L", 0, 'L');
$dateInicio = date_format(date_create($arr[2] . "-" . $arr[1] . "-" . $arr[0]), "Y-m-d");
$strFechaFormat = date_format($strFecha, "d/m/Y");
$otra = date_format($row['fecha'], "d/m/Y");

?>
-----
<?php

$this->Cell(30, 7, " FECHA: " . (($legacyDate = date_create(FECHA)) instanceof \DateTimeInterface ? date_format($legacyDate, 'd/m/Y') : false), "L", 0, 'L');
$dateInicio = ($legacyDate = date_create($arr[2] . "-" . $arr[1] . "-" . $arr[0])) instanceof \DateTimeInterface ? date_format($legacyDate, "Y-m-d") : false;
$strFechaFormat = $strFecha instanceof \DateTimeInterface ? date_format($strFecha, "d/m/Y") : false;
$otra = $row['fecha'] instanceof \DateTimeInterface ? date_format($row['fecha'], "d/m/Y") : false;

?>
