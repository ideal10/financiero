<?php
/**
 * Lo que abre Ver en las pantallas de exógena: si se puede editar, y la ficha
 * con los vecinos y el estado. La pantalla pone $datosIdentidad y, si no lleva
 * estado activo o inactivo, $estadoIdentidad.
 *
 * @var array{editable: bool} $data
 * @var string $numeroIdentidad  la expresión de Vue con lo que lo identifica
 * @var string $nombreNumero
 * @var array<string, string> $datosIdentidad
 * @var array{texto: string, clase: string}|null $estadoIdentidad
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$identidad = [
    'seccion' => '',
    'listo' => 'isCargado',
    'numero' => ['nombre' => $nombreNumero, 'ir' => 'irA', 'anterior' => 'objVecinos.previous', 'siguiente' => 'objVecinos.next', 'texto' => $numeroIdentidad],
    'estado' => $estadoIdentidad ?? ['texto' => "objRegistro.active ? 'Activo' : 'Inactivo'", 'clase' => "objRegistro.active ? 'badge-success' : 'badge-danger'"],
    'datos' => $datosIdentidad,
];
?>
    <input type="hidden" value="<?= $data['editable'] ? '1' : '0' ?>" ref="puedeEditar">
<?php require dirname(__DIR__, 3).'/Templates/identidad.php'; ?>
