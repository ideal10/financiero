<?php
/**
 * Horas mensuales y Periodos > Ver: el código con sus vecinos, el estado, quién lo usa
 * y el formulario (_formulario.php), que se edita si el usuario tiene permiso.
 *
 * @var array{editable: bool, lista: Modules\GestionHumana\ListaNomina\ListaNomina, ayuda_formulario: string} $data
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$identidad = [
    'seccion' => '',
    'listo' => 'isCargado',
    'numero' => ['nombre' => 'Código', 'ir' => 'irA', 'anterior' => 'objVecinos.anterior', 'siguiente' => 'objVecinos.siguiente', 'modelo' => 'strNumero', 'alEscribir' => 'irAlNumero()'],
    'estado' => ['texto' => "objGuardado.estado === 'S' ? 'Activo' : 'Inactivo'", 'clase' => "(objGuardado.estado === 'S' ? 'badge-success' : 'badge-danger')"],
    'datos' => ($data['lista']->tieneNombre() ? ['Nombre' => 'objGuardado.nombre'] : []) + [$data['lista']->etiqueta() => 'objGuardado.numero', 'En uso' => "usos || 'No'"],
];
require dirname(__DIR__, 3).'/Templates/identidad.php';
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea"><?= $data['editable'] ? $data['ayuda_formulario'].' No se inactiva lo que está en uso.' : 'Solo puede consultar.' ?></p>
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
