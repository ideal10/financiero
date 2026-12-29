<?php
/**
 * Variables generales > Ver: la vigencia con sus vecinas y el formulario
 * (_formulario.php), que se edita si el usuario tiene permiso.
 *
 * @var array{editable: bool} $data
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$identidad = [
    'seccion' => '',
    'listo' => 'isCargado',
    'numero' => ['nombre' => 'Vigencia', 'ir' => 'irA', 'anterior' => 'objVecinos.anterior', 'siguiente' => 'objVecinos.siguiente', 'texto' => 'objGuardado.vigencia'],
];
require dirname(__DIR__, 3).'/Templates/identidad.php';
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea"><?= $data['editable'] ? 'Lo que guarde se usa en las liquidaciones nuevas; las guardadas no cambian. El botón Norma dice de dónde sale cada valor.' : 'Solo puede consultar las variables. El botón Norma dice de dónde sale cada valor.' ?></p>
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
