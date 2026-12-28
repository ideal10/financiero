<?php
/**
 * La ficha del código, con sus vecinos, y lo que está mal parametrizado: va en
 * Ver y Editar (codigos_notas_bancarias.js).
 *
 * @var array{codigo: string} $data
 */
$identidad = [
    'seccion' => 'Tesorería › Recursos',
    'listo' => 'isCargado',
    'numero' => ['nombre' => 'Código', 'ir' => 'irA', 'anterior' => 'objVecinos.previous', 'siguiente' => 'objVecinos.next', 'texto' => 'strCodigo'],
    'estado' => ['texto' => "objCodigo.active ? 'Activo' : 'Inactivo'", 'clase' => "objCodigo.active ? 'badge-success' : 'badge-danger'"],
    'datos' => ['Nombre' => 'objCodigo.name', 'Tipo' => 'objCodigo.type_label', 'Rige desde' => "objCodigo.settings ? objCodigo.settings.year : 'Sin configurar'"],
];
?>
    <input type="hidden" value="<?= htmlspecialchars($data['codigo'], ENT_QUOTES, 'UTF-8') ?>" ref="strCodigo">
<?php require dirname(__DIR__, 3).'/Templates/identidad.php'; ?>
