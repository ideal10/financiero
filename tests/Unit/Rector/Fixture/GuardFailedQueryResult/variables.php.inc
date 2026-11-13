<?php

$res = mysqli_query($linkbd, $sql);
$row = mysqli_fetch_row($res);
while ($row = mysqli_fetch_assoc($resp)) {
}
$total = mysqli_num_rows($res);
if (mysqli_num_rows($res) > 0) {
}
$nombre = mysqli_fetch_row($res)[0];
$filas = mysqli_fetch_all($this->resultado, MYSQLI_ASSOC);
$fila = mysqli_fetch_array($resultados[$i]);
mysqli_free_result($res);

?>
-----
<?php

$res = mysqli_query($linkbd, $sql);
$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_assoc($resp) : null) {
}
$total = $res instanceof \mysqli_result ? mysqli_num_rows($res) : null;
if (($res instanceof \mysqli_result ? mysqli_num_rows($res) : null) > 0) {
}
$nombre = ($res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)[0];
$filas = $this->resultado instanceof \mysqli_result ? mysqli_fetch_all($this->resultado, MYSQLI_ASSOC) : null;
$fila = $resultados[$i] instanceof \mysqli_result ? mysqli_fetch_array($resultados[$i]) : null;
$res instanceof \mysqli_result ? mysqli_free_result($res) : null;

?>
