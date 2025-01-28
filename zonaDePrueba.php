<?php

require __DIR__ . '/vendor/autoload.php';

$tenant_db = \Laravel\DB::connectWithDomain(\Laravel\Route::currentDomain());

$_POST['codcatastral'] = '0000000000000000000000000';
$_POST['idrecaudo'] = '1';
$rq[1] = '2025';

$stmt = $tenant_db->prepare('SELECT `id` FROM `predios` WHERE `codigo_catastro` = ? LIMIT 1');
$stmt->bind_param('s', $_POST['codcatastral']);
if (! $stmt->execute()) {
    echo($tenant_db->error);
}
echo($stmt->num_rows);
echo('<br>');

if ($stmt->num_rows <= 0) {
    echo('No se encontró el predio');
    echo('<br>');
} else {
    echo('Predio encontrado');
    echo('<br>');
}

$result = $stmt->get_result();
$predio_id = $result->fetch_array(MYSQLI_NUM)[0];

echo($predio_id);

$stmt = $tenant_db->prepare('UPDATE `factura_predials` SET `data` = (SELECT JSON_REPLACE(data, \'$.factura_pagada\', true) FROM `factura_predials` WHERE `id` = ?) WHERE `id` = ?');
$stmt->bind_param('ii', $_POST['idrecaudo'], $_POST['idrecaudo']);
if (! $stmt->execute()) {
    echo($tenant_db->error);
    die;
}

echo($stmt->affected_rows);
echo('<br>');

$stmt = $tenant_db->prepare('UPDATE `predio_avaluos` SET `pagado` = 1 WHERE `predio_id` = ? AND `vigencia` = ?');
$stmt->bind_param('ii', $predio_id, $rq[1]);
if (! $stmt->execute()) {
    echo($tenant_db->error);
    die;
}

echo($stmt->affected_rows);
