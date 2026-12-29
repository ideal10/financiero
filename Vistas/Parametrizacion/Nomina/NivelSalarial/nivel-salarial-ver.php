<?php
/**
 * Nivel salarial > Ver: el código con sus vecinos, el estado, los cargos que lo tienen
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
    'datos' => ['Nombre' => 'objGuardado.nombre', 'Cargos activos' => 'usos.length'],
];
require dirname(__DIR__, 3).'/Templates/identidad.php';
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea"><?= $data['editable'] ? 'Para un año nuevo use Agregar año: así el anterior no cambia. Un salario rige hasta el año en que registre otro. Las liquidaciones guardadas no cambian.' : 'Solo puede consultar el nivel.' ?></p>
<?php if ($data['editable']) { ?>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } ?>
        </div>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Cargos activos con este nivel</h2><span class="panel-formulario__contador">{{ usos.length }}</span></header>
                    <p v-if="usos.length">{{ usos.join(', ') }}</p>
                    <p v-else class="panel-formulario__vacio">Ningún cargo activo lo tiene.</p>
                </section>
            </div>
        </div>
    </template>
<?php footerAdmin($data); ?>
