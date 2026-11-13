<?php

$pdf->Cell(63, 4, ''.number_format($_POST['totalresumen2'], 2), 'B', 1, 'R');
echo number_format($row[8], 2);
echo number_format($valor);
echo number_format($this->total, 2, ',', '.');
echo NUMBER_FORMAT($fila['valor'], 0);
echo number_format($a + $b, 2);
echo number_format(obtenerValor($id), 2);
echo number_format(10, $_POST['decimales']);

?>
-----
<?php

$pdf->Cell(63, 4, ''.number_format((float) ($_POST['totalresumen2'] ?? 0), 2), 'B', 1, 'R');
echo number_format((float) ($row[8] ?? 0), 2);
echo number_format((float) ($valor ?? 0));
echo number_format((float) ($this->total ?? 0), 2, ',', '.');
echo NUMBER_FORMAT((float) ($fila['valor'] ?? 0), 0);
echo number_format((float) ($a + $b), 2);
echo number_format((float) obtenerValor($id), 2);
echo number_format(10, (int) ($_POST['decimales'] ?? 0));

?>
