<?php
/**
 * Periodos > Ver: el código con sus vecinos, el estado, quién lo usa
 * y el formulario (_formulario.php), que se edita si el usuario tiene permiso.
 *
 * @var array{editable: bool} $data
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$identidad = [
    'seccion' => '',
    'listo' => 'isCargado',
    'numero' => ['nombre' => 'Código', 'ir' => 'irA', 'anterior' => 'objVecinos.anterior', 'siguiente' => 'objVecinos.siguiente', 'modelo' => 'strNumero', 'alEscribir' => 'irAlNumero()'],
    'estado' => ['texto' => "objGuardado.estado === 'S' ? 'Activo' : 'Inactivo'", 'clase' => "(objGuardado.estado === 'S' ? 'badge-success' : 'badge-danger')"],
    'datos' => ['Nombre' => 'objGuardado.nombre', 'Días' => 'objGuardado.dias', 'En uso' => "usos || 'No'"],
];
require dirname(__DIR__, 3).'/Templates/identidad.php';
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea"><?= $data['editable'] ? 'Los días dividen el salario para saber cuánto vale uno. Cambiarlos afecta las liquidaciones nuevas de los contratos que tienen este periodo. No se inactiva el que está en uso.' : 'Solo puede consultar.' ?></p>
<?php if ($data['editable']) { ?>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } ?>
        </div>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
            </div>
        </div>
    </template>
<?php footerAdmin($data); ?>
