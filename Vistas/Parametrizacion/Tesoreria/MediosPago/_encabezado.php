<?php
/**
 * La ficha del medio, con sus vecinos: va en Ver y Editar (medios_pago.js).
 *
 * @var array{codigo: string} $data
 */
$identidad = [
    'seccion' => 'Parametrización › Tesorería',
    'listo' => 'isCargado',
    'numero' => ['nombre' => 'Medio', 'ir' => 'irA', 'anterior' => 'objVecinos.previous', 'siguiente' => 'objVecinos.next', 'texto' => 'objGuardado.number'],
    'estado' => ['texto' => "objGuardado.active ? 'Activo' : 'Inactivo'", 'clase' => "objGuardado.active ? 'badge-success' : 'badge-danger'"],
    'datos' => ['Uso' => 'objGuardado.use_label', 'Nombre' => 'objGuardado.name', 'Cuenta contable' => 'objGuardado.account.code'],
];
?>
    <input type="hidden" value="<?= htmlspecialchars($data['codigo'], ENT_QUOTES, 'UTF-8') ?>" ref="strCodigo">
<?php require dirname(__DIR__, 3).'/Templates/identidad.php'; ?>
