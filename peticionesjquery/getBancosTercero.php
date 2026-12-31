<?php
require_once __DIR__.'/../vendor/autoload.php';
App\Http\LoginRequired::check();
header('Content-Type: text/html; charset=utf-8');
require __DIR__ . '/../comun.inc';
require __DIR__ . '/../funciones.inc';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset('utf8');
$tercero_id = isset($_POST['tercero_id']) ? intval($_POST['tercero_id']) : 0;
if (!$tercero_id) {
    echo '<div>No hay tercero seleccionado.</div>';
    exit;
}
$sql = "SELECT tercero.numero_cuenta, tercero.tipo_cuenta, hum.nombre AS nombre_banco
        FROM teso_cuentas_terceros AS tercero
        INNER JOIN hum_bancosfun AS hum ON hum.codigo = tercero.codigo_banco
        WHERE tercero.id_tercero = '$tercero_id'";
$res = mysqli_query($linkbd, $sql);
if (!$res) {
    echo '<div>Error en la consulta.</div>';
    exit;
}
$rows = $res instanceof \mysqli_result ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
if (!$rows) {
    echo '<div>No se encontraron cuentas bancarias para este tercero.</div>';
    exit;
}
// Renderizar tabla simple. Al hacer click en la fila se invoca selectBanco(numero,tipo,nombre)
echo '<table style="width:100%; border-collapse:collapse;">';
echo '<thead><tr style="background:#f5f5f5;"><th style="padding:8px; text-align:left;">Número</th><th style="padding:8px; text-align:left;">Tipo</th><th style="padding:8px; text-align:left;">Banco</th></tr></thead>';
echo '<tbody>';
foreach ($rows as $r) {
    $num = htmlspecialchars($r['numero_cuenta']);
    $tip = htmlspecialchars($r['tipo_cuenta']);
    $ban = htmlspecialchars($r['nombre_banco']);
    echo "<tr style='cursor:pointer' onclick=\"selectBanco('{$num}','{$tip}','{$ban}')\">";
    echo "<td style='padding:8px; border-top:1px solid #eee;'>{$num}</td>";
    echo "<td style='padding:8px; border-top:1px solid #eee;'>{$tip}</td>";
    echo "<td style='padding:8px; border-top:1px solid #eee;'>{$ban}</td>";
    echo "</tr>";
}
echo '</tbody></table>';
