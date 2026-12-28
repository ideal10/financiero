<?php
/**
 * La ficha de la cuenta, con sus vecinas: va en Ver y Editar (cuentas_bancarias.js).
 *
 * @var array{codigo: string} $data
 */
$identidad = [
    'seccion' => 'Parametrización › Tesorería',
    'listo' => 'isCargado',
    'numero' => ['nombre' => 'Cuenta', 'ir' => 'irA', 'anterior' => 'objVecinos.previous', 'siguiente' => 'objVecinos.next', 'texto' => 'objGuardada.code'],
    'estado' => ['texto' => "objGuardada.active ? 'Activa' : 'Inactiva'", 'clase' => "objGuardada.active ? 'badge-success' : 'badge-danger'"],
    'datos' => ['Número' => 'objGuardada.number', 'Banco' => 'objGuardada.bank_name || objGuardada.bank', 'Tipo' => 'objGuardada.type', 'Saldo contable' => 'pesos(objGuardada.balance)'],
];
?>
    <input type="hidden" value="<?= htmlspecialchars($data['codigo'], ENT_QUOTES, 'UTF-8') ?>" ref="strCodigo">
<?php require dirname(__DIR__, 3).'/Templates/identidad.php'; ?>
